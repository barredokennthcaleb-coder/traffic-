<?php

namespace App\Libraries;

use CodeIgniter\CodeIgniter;
use Config\Database;
use RuntimeException;
use Throwable;

/**
 * Database backup and restore for the admin Backup screen.
 *
 * A backup is always a single ZIP file. Inside it are:
 *   - database.sql  (a complete, consistent mysqldump of the live database)
 *   - manifest.json (counts, checksums and an HMAC signature)
 *
 * Downloads are therefore always ZIP files, never raw SQL. Restores accept
 * only signed archives produced by this installation, verify the SQL SHA-256,
 * create a safety backup first, and roll back automatically if the import
 * fails partway through.
 *
 * The web server's PHP build has no `zip` extension, so the archive format is
 * handled by ZipKit. The dump/import commands use the MySQL client binaries,
 * with credentials in a temporary option file rather than on the command line.
 */
class DatabaseBackupService
{
    public const FORMAT         = 'ctramo-traffic-database-backup';
    public const FORMAT_VERSION = 1;

    private const MAX_SQL_BYTES       = 536_870_912; // 512 MB uncompressed
    private const MAX_COMPRESSION_RATIO = 250;
    private const DEFAULT_RETENTION   = 10;
    private const LOCK_WAIT_SECONDS   = 900;

    private string $backupDir;
    private string $tempDir;
    private string $settingsPath;
    private string $logPath;
    private string $lockPath;
    private string $keyPath;
    private ZipKit $zip;
    private array $dbConfig;
    private string $databaseName;
    private ?string $signingKey = null;
    private array $toolCache = [];

    public function __construct(?string $backupDir = null)
    {
        $config = config('Database');
        $group  = $config->defaultGroup;
        $this->dbConfig = is_array($config->{$group} ?? null) ? $config->{$group} : [];
        $this->databaseName = (string) ($this->dbConfig['database'] ?? '');

        $this->backupDir    = $backupDir ?? (WRITEPATH . 'backups' . DIRECTORY_SEPARATOR . 'database');
        $this->tempDir      = $this->backupDir . DIRECTORY_SEPARATOR . '.tmp';
        $this->settingsPath = $this->backupDir . DIRECTORY_SEPARATOR . 'settings.json';
        $this->logPath      = $this->backupDir . DIRECTORY_SEPARATOR . 'backup.log';
        $this->lockPath     = $this->backupDir . DIRECTORY_SEPARATOR . '.backup.lock';
        $this->keyPath      = WRITEPATH . 'backups' . DIRECTORY_SEPARATOR . '.backup-signing.key';
        $this->zip          = new ZipKit();
    }

    /**
     * @return array<string, mixed>
     */
    public function settings(): array
    {
        $defaults = $this->defaultSettings();

        if (! is_file($this->settingsPath)) {
            return $defaults;
        }

        $raw = @file_get_contents($this->settingsPath);

        if ($raw === false || trim($raw) === '') {
            return $defaults;
        }

        $data = json_decode($raw, true);

        if (! is_array($data)) {
            log_message('error', 'Backup settings file is not valid JSON: {path}', ['path' => $this->settingsPath]);

            return $defaults;
        }

        return $this->sanitiseSettings(array_replace($defaults, $data));
    }

    /**
     * @param array<string, mixed> $input
     *
     * @return array{ok:bool, message:string, settings?:array<string, mixed>}
     */
    public function saveSettings(array $input): array
    {
        try {
            $settings = $this->settings();

            $settings['auto_enabled']   = filter_var($input['auto_enabled'] ?? false, FILTER_VALIDATE_BOOL);
            $settings['auto_frequency'] = (string) ($input['auto_frequency'] ?? 'daily');
            $settings['retention']      = (int) ($input['retention'] ?? self::DEFAULT_RETENTION);
            $settings                   = $this->sanitiseSettings($settings);

            $this->writeSettings($settings);

            return [
                'ok'       => true,
                'message'  => 'Automatic backup settings saved.',
                'settings' => $settings,
            ];
        } catch (Throwable $e) {
            return [
                'ok'      => false,
                'message' => 'The backup settings could not be saved: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * @return array{last_at:?string, last_attempt_at:?string, next_at:?string, due:bool, enabled:bool, frequency:string}
     */
    public function autoSchedule(): array
    {
        $settings  = $this->settings();
        $frequency = (string) $settings['auto_frequency'];
        $last      = $this->timestamp($settings['last_auto_at'] ?? null);
        $attempt   = $this->timestamp($settings['last_auto_attempt_at'] ?? null);
        $interval  = $frequency === 'weekly' ? 7 * 86_400 : 86_400;

        // A failed automatic run still counts as the latest attempt. Without
        // this, a broken MySQL tool would be retried on every page load.
        $reference = max($last ?? 0, $attempt ?? 0);
        $next      = $reference > 0 ? $reference + $interval : null;

        return [
            'last_at'         => $last !== null ? gmdate('c', $last) : null,
            'last_attempt_at' => $attempt !== null ? gmdate('c', $attempt) : null,
            'next_at'         => $next !== null ? gmdate('c', $next) : null,
            'due'             => (bool) $settings['auto_enabled'] && ($next === null || time() >= $next),
            'enabled'         => (bool) $settings['auto_enabled'],
            'frequency'       => $frequency,
        ];
    }

    /**
     * Run the automatic generator only when the configured interval is due.
     *
     * @return array<string, mixed>
     */
    public function runAutoIfDue(): array
    {
        $schedule = $this->autoSchedule();

        if (! $schedule['enabled']) {
            return [
                'ok'      => true,
                'skipped' => true,
                'message' => 'Automatic backups are turned off.',
            ];
        }

        if (! $schedule['due']) {
            return [
                'ok'       => true,
                'skipped'  => true,
                'message'  => 'The next automatic backup is not due yet.',
                'next_due' => $schedule['next_at'],
            ];
        }

        // Record the attempt before starting the process. If mysqldump is
        // missing or the host times out, autoSchedule() will wait for the next
        // interval instead of hitting the broken tool on every page load.
        try {
            $settings = $this->settings();
            $settings['last_auto_attempt_at'] = gmdate('c');
            $this->writeSettings($settings);
        } catch (Throwable $e) {
            return [
                'ok'      => false,
                'message' => 'The automatic backup attempt could not be recorded: ' . $e->getMessage(),
            ];
        }

        return $this->createBackup('auto');
    }

    /**
     * Create a signed ZIP backup of the whole database.
     *
     * @return array<string, mixed>
     */
    public function createBackup(string $source = 'manual', bool $alreadyLocked = false): array
    {
        $source = in_array($source, ['manual', 'auto', 'pre-restore', 'cli'], true) ? $source : 'manual';

        $lock = null;

        try {
            $this->ensureDirectory();

            if (strcasecmp((string) ($this->dbConfig['DBDriver'] ?? ''), 'MySQLi') !== 0) {
                throw new RuntimeException('Database backups require the MySQLi database driver.');
            }

            if (! $alreadyLocked) {
                $lock = $this->acquireLock();

                if ($lock === null) {
                    return [
                        'ok'      => false,
                        'message' => 'Another backup is already running. Wait for it to finish and try again.',
                    ];
                }
            }

            $dumpBinary = $this->binary('mysqldump');

            if ($dumpBinary === null) {
                throw new RuntimeException(
                    'mysqldump was not found. Set backup.mysqldumpPath in .env or install the MySQL client tools.'
                );
            }

            if ($this->databaseName === '') {
                throw new RuntimeException('The database name is missing from the database configuration.');
            }

            $sqlPath      = null;
            $manifestPath = null;
            $zipPath      = null;
            $zipName      = null;

            $sqlPath      = $this->tempFile('traffic-db-dump-', '.sql');
            $manifestPath = $this->tempFile('traffic-db-manifest-', '.json');

            try {
                $credentials = $this->createCredentialsFile();

                try {
                    [$stdout, $stderr, $exit] = $this->runProcess(
                        [
                            $dumpBinary,
                            '--defaults-extra-file=' . $credentials,
                            '--protocol=TCP',
                            '--single-transaction',
                            '--quick',
                            '--no-tablespaces',
                            '--hex-blob',
                            '--default-character-set=utf8mb4',
                            '--result-file=' . $sqlPath,
                            $this->databaseName,
                        ],
                        null,
                        self::LOCK_WAIT_SECONDS
                    );
                } finally {
                    @unlink($credentials);
                }

                if ($exit !== 0) {
                    throw new RuntimeException('mysqldump failed: ' . $this->shortError($stderr, $stdout));
                }

                $counts = $this->validateDump($sqlPath);
                $bytes  = (int) filesize($sqlPath);
                $sha256 = hash_file('sha256', $sqlPath);

                if ($sha256 === false) {
                    throw new RuntimeException('The database dump could not be checksummed.');
                }

                $manifest = [
                    'format'         => self::FORMAT,
                    'format_version' => self::FORMAT_VERSION,
                    'application'    => 'Traffic System',
                    'created_at'     => gmdate('c'),
                    'source'         => $source,
                    'database'       => $this->databaseName,
                    'php_version'    => PHP_VERSION,
                    'ci_version'     => CodeIgniter::CI_VERSION,
                    'sql'            => [
                        'name'   => 'database.sql',
                        'bytes'  => $bytes,
                        'sha256' => $sha256,
                    ],
                    'counts'         => [
                        'tables'  => $counts['tables'],
                        'inserts' => $counts['inserts'],
                    ],
                    'key_id'         => $this->keyId(),
                ];

                $manifest['signature'] = $this->signManifest($manifest);

                $encoded = json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

                if ($encoded === false || @file_put_contents($manifestPath, $encoded . PHP_EOL, LOCK_EX) === false) {
                    throw new RuntimeException('The backup manifest could not be written.');
                }

                $zipName = $this->newBackupName();
                $zipPath = $this->backupDir . DIRECTORY_SEPARATOR . $zipName;

                $this->zip->create($zipPath, [
                    'database.sql'  => $sqlPath,
                    'manifest.json' => $manifestPath,
                ]);

                // Read the archive back once before it is offered for download.
                $entries = $this->zip->entries($zipPath);

                if (! isset($entries['database.sql'], $entries['manifest.json'])) {
                    throw new RuntimeException('The new archive did not contain the expected files.');
                }
            } catch (Throwable $e) {
                if ($zipPath !== null) {
                    @unlink($zipPath);
                }

                throw $e;
            } finally {
                if ($sqlPath !== null) {
                    @unlink($sqlPath);
                }

                if ($manifestPath !== null) {
                    @unlink($manifestPath);
                }
            }

            $settings = $this->settings();
            $settings['last_backup_at']   = gmdate('c');
            $settings['last_backup_name'] = $zipName;
            $settings['last_error_at']    = null;
            $settings['last_error']       = null;

            if ($source === 'auto') {
                $settings['last_auto_at']         = gmdate('c');
                $settings['last_auto_name']       = $zipName;
                $settings['last_auto_attempt_at'] = gmdate('c');
            }

            try {
                $this->writeSettings($settings);
                $this->prune();
            } catch (Throwable $e) {
                // The ZIP already exists and is usable; a settings/prune
                // failure must not turn a successful backup into an error.
                $this->writeLog('WARNING', 'Backup created but housekeeping failed: ' . $e->getMessage(), $source);
            }

            $size = (int) filesize($zipPath);
            $this->writeLog(
                'INFO',
                sprintf('Backup created: %s (%s, %d tables)', $zipName, self::bytesLabel($size), $counts['tables']),
                $source
            );

            return [
                'ok'      => true,
                'message' => 'Backup created: ' . $zipName . ' (' . self::bytesLabel($size) . ').',
                'backup'  => [
                    'name'     => $zipName,
                    'size'     => $size,
                    'source'   => $source,
                    'tables'   => $counts['tables'],
                    'created'  => gmdate('c'),
                ],
            ];
        } catch (Throwable $e) {
            $this->rememberError($e->getMessage());
            $this->writeLog('ERROR', $e->getMessage(), $source);

            return [
                'ok'      => false,
                'message' => 'Backup failed: ' . $e->getMessage(),
            ];
        } finally {
            if ($lock !== null) {
                $this->releaseLock($lock);
            }
        }
    }

    /**
     * Validate an uploaded archive, take a safety backup, then import it.
     *
     * @return array<string, mixed>
     */
    public function restoreFromZip(string $zipPath, string $originalName = '', string $actorName = 'Administrator'): array
    {
        $lock = $this->acquireLock();

        if ($lock === null) {
            return [
                'ok'      => false,
                'message' => 'Another backup or restore is already running. Wait for it to finish and try again.',
            ];
        }

        $displayName = $originalName !== ''
            ? basename(str_replace('\\', '/', $originalName))
            : basename($zipPath);
        $displayName     = mb_substr($displayName, 0, 120);
        $validated       = null;
        $rollbackArchive = null;
        $safetyName      = null;
        $safetyPath      = null;

        try {
            $this->ensureDirectory();
            $validated = $this->validateArchive($zipPath);

            if ($this->binary('mysql') === null) {
                throw new RuntimeException(
                    'The mysql client was not found. Set backup.mysqlPath in .env or install the MySQL client tools.'
                );
            }

            $safety = $this->createBackup('pre-restore', true);

            if (empty($safety['ok'])) {
                throw new RuntimeException(
                    'The safety backup could not be created, so the restore was stopped. ' . ($safety['message'] ?? '')
                );
            }

            $safetyName = (string) ($safety['backup']['name'] ?? '');
            $safetyPath = $this->backupPath($safetyName);

            if ($safetyPath === null) {
                throw new RuntimeException('The safety backup could not be located after it was created.');
            }

            $this->importSql($validated['sql_path']);
            $this->verifyDatabase();

            $settings = $this->settings();
            $settings['last_restore_at']   = gmdate('c');
            $settings['last_restore_name'] = $displayName;
            $settings['last_restore_from'] = (string) ($validated['manifest']['created_at'] ?? '');
            $settings['last_restore_by']   = $actorName;

            // The database has already imported and verified successfully. A
            // bookkeeping write failure must not trigger a second import of
            // the safety copy; report the restore as successful and log the
            // missing metadata instead.
            try {
                $this->writeSettings($settings);
            } catch (Throwable $e) {
                $this->writeLog(
                    'WARNING',
                    'Database restored but restore bookkeeping could not be saved: ' . $e->getMessage(),
                    'restore'
                );
            }

            $this->writeLog(
                'INFO',
                sprintf(
                    'Database restored from %s (backup from %s) by %s. Safety copy: %s',
                    $displayName,
                    (string) ($validated['manifest']['created_at'] ?? 'unknown'),
                    $actorName,
                    $safetyName
                ),
                'restore'
            );

            return [
                'ok'            => true,
                'message'       => 'Database restored successfully from the uploaded ZIP. Safety copy: ' . $safetyName,
                'safety_backup' => $safetyName,
                'manifest'      => $validated['manifest'],
            ];
        } catch (Throwable $e) {
            $rollback = [
                'attempted' => false,
                'ok'        => false,
                'message'   => 'No safety backup was available.',
            ];

            if ($safetyPath !== null) {
                $rollback['attempted'] = true;

                try {
                    $rollbackArchive = $this->validateArchive($safetyPath);
                    $this->importSql($rollbackArchive['sql_path']);
                    $this->verifyDatabase();

                    $rollback['ok']      = true;
                    $rollback['message'] = 'The safety backup was imported again; the previous database state was recovered.';
                } catch (Throwable $rollbackError) {
                    $rollback['message'] = 'The automatic rollback also failed: ' . $rollbackError->getMessage();
                }
            }

            $this->rememberError($e->getMessage());
            $this->writeLog(
                'ERROR',
                'Restore failed: ' . $e->getMessage() . ' | Rollback: ' . $rollback['message'],
                'restore'
            );

            return [
                'ok'            => false,
                'message'       => 'Restore failed: ' . $e->getMessage(),
                'detail'        => $rollback['message'],
                'rollback'      => $rollback,
                'safety_backup' => $safetyName,
            ];
        } finally {
            if (is_array($validated) && isset($validated['sql_path'])) {
                @unlink($validated['sql_path']);
            }

            if (is_array($rollbackArchive) && isset($rollbackArchive['sql_path'])) {
                @unlink($rollbackArchive['sql_path']);
            }

            $this->releaseLock($lock);
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listBackups(): array
    {
        if (! is_dir($this->backupDir)) {
            return [];
        }

        $files = glob($this->backupDir . DIRECTORY_SEPARATOR . '*.zip') ?: [];
        $items = [];

        foreach ($files as $path) {
            if (! is_file($path) || is_link($path)) {
                continue;
            }

            $name = basename($path);
            $stat = @stat($path);

            if ($stat === false) {
                continue;
            }

            $manifest = null;
            $error    = null;

            try {
                $manifest = $this->readManifest($path);
            } catch (Throwable $e) {
                $error = $e->getMessage();
            }

            $verified = is_array($manifest) && $this->verifyManifestSignature($manifest);
            $source   = is_array($manifest) ? (string) ($manifest['source'] ?? 'unknown') : 'unknown';

            $items[] = [
                'name'         => $name,
                'size'         => (int) $stat['size'],
                'size_label'   => self::bytesLabel((int) $stat['size']),
                'created_at'   => date('Y-m-d H:i', (int) $stat['mtime']),
                'created_iso'  => gmdate('c', (int) $stat['mtime']),
                'source'       => $source,
                'source_label' => self::sourceLabel($source),
                'database'     => is_array($manifest) ? (string) ($manifest['database'] ?? '') : '',
                'tables'       => is_array($manifest) ? (int) ($manifest['counts']['tables'] ?? 0) : 0,
                'verified'     => $verified,
                'manifest'     => $manifest,
                'error'        => $error,
                'mtime'        => (int) $stat['mtime'],
            ];
        }

        usort($items, static fn (array $a, array $b): int => $b['mtime'] <=> $a['mtime']);

        return array_map(static function (array $item): array {
            unset($item['mtime']);

            return $item;
        }, $items);
    }

    public function backupPath(string $name): ?string
    {
        if ($name === '' || str_contains($name, "\0")) {
            return null;
        }

        $name = basename($name);

        if (preg_match('/^[A-Za-z0-9._-]+\.zip$/i', $name) !== 1) {
            return null;
        }

        $path = $this->backupDir . DIRECTORY_SEPARATOR . $name;

        if (! is_file($path) || is_link($path)) {
            return null;
        }

        $realPath = realpath($path);
        $realDir  = realpath($this->backupDir);

        if ($realPath === false || $realDir === false) {
            return null;
        }

        $prefix = rtrim($realDir, '\\/') . DIRECTORY_SEPARATOR;

        if (strncasecmp($realPath, $prefix, strlen($prefix)) !== 0) {
            return null;
        }

        return $realPath;
    }

    /**
     * @return array{ok:bool, message:string}
     */
    public function deleteBackup(string $name): array
    {
        $path = $this->backupPath($name);

        if ($path === null) {
            return ['ok' => false, 'message' => 'That backup could not be found in the backup directory.'];
        }

        if (! @unlink($path)) {
            return ['ok' => false, 'message' => 'The backup could not be deleted. Check file permissions.'];
        }

        $settings = $this->settings();

        if (($settings['last_backup_name'] ?? null) === $name) {
            $settings['last_backup_name'] = null;
        }

        if (($settings['last_auto_name'] ?? null) === $name) {
            $settings['last_auto_name'] = null;
        }

        try {
            $this->writeSettings($settings);
        } catch (Throwable $e) {
            log_message('warning', 'Backup deleted but settings could not be updated: {message}', [
                'message' => $e->getMessage(),
            ]);
        }

        $this->writeLog('INFO', 'Backup deleted: ' . $name, 'manual');

        return ['ok' => true, 'message' => 'Backup deleted: ' . $name];
    }

    /**
     * @return array<string, mixed>
     */
    public function toolStatus(): array
    {
        $this->ensureDirectoryQuietly();

        $dump  = $this->binary('mysqldump');
        $mysql = $this->binary('mysql');

        return [
            'mysqldump' => [
                'ok'   => $dump !== null,
                'path' => $dump,
            ],
            'mysql' => [
                'ok'   => $mysql !== null,
                'path' => $mysql,
            ],
            'directory' => [
                'ok'   => is_dir($this->backupDir) && is_writable($this->backupDir),
                'path' => $this->backupDir,
            ],
            'database'    => $this->databaseName,
            'driver'      => (string) ($this->dbConfig['DBDriver'] ?? ''),
            'key_id'      => $this->keyId(),
            'upload_max'  => $this->uploadLimitBytes(),
            'upload_label' => self::bytesLabel($this->uploadLimitBytes()),
        ];
    }

    public static function bytesLabel(int $bytes): string
    {
        if ($bytes < 1024) {
            return $bytes . ' B';
        }

        if ($bytes < 1_048_576) {
            return number_format($bytes / 1024, 1) . ' KB';
        }

        if ($bytes < 1_073_741_824) {
            return number_format($bytes / 1_048_576, 1) . ' MB';
        }

        return number_format($bytes / 1_073_741_824, 2) . ' GB';
    }

    public static function sourceLabel(string $source): string
    {
        return match ($source) {
            'manual'      => 'Manual',
            'auto'        => 'Automatic',
            'pre-restore' => 'Before restore',
            'cli'         => 'Command line',
            default       => 'Unrecognised',
        };
    }

    /**
     * @return array<string, mixed>
     */
    private function defaultSettings(): array
    {
        return [
            'auto_enabled'         => true,
            'auto_frequency'       => 'daily',
            'retention'            => self::DEFAULT_RETENTION,
            'last_backup_at'       => null,
            'last_backup_name'     => null,
            'last_auto_at'         => null,
            'last_auto_name'       => null,
            'last_auto_attempt_at' => null,
            'last_restore_at'      => null,
            'last_restore_name'    => null,
            'last_restore_from'    => null,
            'last_restore_by'      => null,
            'last_error_at'        => null,
            'last_error'           => null,
        ];
    }

    /**
     * @param array<string, mixed> $settings
     *
     * @return array<string, mixed>
     */
    private function sanitiseSettings(array $settings): array
    {
        $settings['auto_enabled']   = filter_var($settings['auto_enabled'] ?? false, FILTER_VALIDATE_BOOL);
        $settings['auto_frequency'] = in_array($settings['auto_frequency'] ?? '', ['daily', 'weekly'], true)
            ? (string) $settings['auto_frequency']
            : 'daily';
        $settings['retention'] = max(3, min(50, (int) ($settings['retention'] ?? self::DEFAULT_RETENTION)));

        foreach ([
            'last_backup_at',
            'last_backup_name',
            'last_auto_at',
            'last_auto_name',
            'last_auto_attempt_at',
            'last_restore_at',
            'last_restore_name',
            'last_restore_from',
            'last_restore_by',
            'last_error_at',
        ] as $key) {
            if (! isset($settings[$key]) || ! is_string($settings[$key]) || $settings[$key] === '') {
                $settings[$key] = null;
            }
        }

        if (isset($settings['last_error']) && is_string($settings['last_error'])) {
            $settings['last_error'] = mb_substr(trim($settings['last_error']), 0, 1000);
        } else {
            $settings['last_error'] = null;
        }

        return $settings;
    }

    /**
     * @param array<string, mixed> $settings
     */
    private function writeSettings(array $settings): void
    {
        $this->ensureDirectory();

        $encoded = json_encode($settings, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        if ($encoded === false) {
            throw new RuntimeException('The backup settings could not be encoded.');
        }

        $temporary = $this->settingsPath . '.' . bin2hex(random_bytes(4)) . '.tmp';

        if (@file_put_contents($temporary, $encoded . PHP_EOL, LOCK_EX) === false) {
            @unlink($temporary);

            throw new RuntimeException('The backup settings file could not be written.');
        }

        @chmod($temporary, 0600);

        if (! @rename($temporary, $this->settingsPath)) {
            @unlink($temporary);

            throw new RuntimeException('The backup settings file could not be replaced.');
        }
    }

    /**
     * Validate an archive and extract its SQL into a temporary file.
     *
     * @return array{manifest:array<string, mixed>, sql_path:string, sha256:string, bytes:int}
     */
    private function validateArchive(string $zipPath): array
    {
        if (! is_file($zipPath) || ! is_readable($zipPath)) {
            throw new RuntimeException('The uploaded ZIP could not be read.');
        }

        $entries = $this->zip->entries($zipPath);
        $names   = array_keys($entries);
        sort($names);

        if ($names !== ['database.sql', 'manifest.json']) {
            throw new RuntimeException(
                'This is not a supported backup archive. A valid backup must contain exactly database.sql and manifest.json.'
            );
        }

        $manifest = $this->readManifest($zipPath);

        if (($manifest['format'] ?? '') !== self::FORMAT) {
            throw new RuntimeException('This ZIP was not created by the Traffic System backup tool.');
        }

        if ((int) ($manifest['format_version'] ?? 0) !== self::FORMAT_VERSION) {
            throw new RuntimeException('This backup format version is not supported by this installation.');
        }

        if (strcasecmp((string) ($manifest['database'] ?? ''), $this->databaseName) !== 0) {
            throw new RuntimeException(
                'This backup belongs to a different database ("'
                . (string) ($manifest['database'] ?? 'unknown')
                . '"). It can only be restored into "'
                . $this->databaseName
                . '".'
            );
        }

        if (! $this->verifyManifestSignature($manifest)) {
            throw new RuntimeException(
                'The backup signature is not valid for this installation. Use a backup created here, or restore the matching .backup-signing.key file.'
            );
        }

        $sqlEntry = $entries['database.sql'];

        if ($sqlEntry['uncompressed'] < 1024) {
            throw new RuntimeException('The database dump in this archive is empty.');
        }

        if ($sqlEntry['uncompressed'] > self::MAX_SQL_BYTES) {
            throw new RuntimeException('The database dump in this archive is larger than this tool allows.');
        }

        if ($sqlEntry['compressed'] > 0
            && ($sqlEntry['uncompressed'] / $sqlEntry['compressed']) > self::MAX_COMPRESSION_RATIO
        ) {
            throw new RuntimeException('The archive has an unsafe compression ratio.');
        }

        $manifestBytes = (int) ($manifest['sql']['bytes'] ?? -1);

        if ($manifestBytes !== $sqlEntry['uncompressed']) {
            throw new RuntimeException('The archive manifest does not match the database dump size.');
        }

        $expectedSha = strtolower((string) ($manifest['sql']['sha256'] ?? ''));

        if (preg_match('/^[a-f0-9]{64}$/', $expectedSha) !== 1) {
            throw new RuntimeException('The archive manifest does not contain a valid checksum.');
        }

        $sqlPath = $this->tempFile('traffic-restore-', '.sql');

        try {
            $extracted = $this->zip->extract($zipPath, 'database.sql', $sqlPath, self::MAX_SQL_BYTES);

            if (! hash_equals($expectedSha, $extracted['sha256'])) {
                throw new RuntimeException('The database dump failed its SHA-256 verification.');
            }

            $this->validateDump($sqlPath);

            return [
                'manifest' => $manifest,
                'sql_path' => $sqlPath,
                'sha256'   => $extracted['sha256'],
                'bytes'    => $extracted['bytes'],
            ];
        } catch (Throwable $e) {
            @unlink($sqlPath);

            throw $e;
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function readManifest(string $zipPath): array
    {
        $json = $this->zip->read($zipPath, 'manifest.json', 65_536);
        $data = json_decode($json, true, 32, JSON_THROW_ON_ERROR);

        if (! is_array($data)) {
            throw new RuntimeException('The backup manifest is not a JSON object.');
        }

        return $data;
    }

    /**
     * @param array<string, mixed> $manifest
     */
    private function verifyManifestSignature(array $manifest): bool
    {
        $signature = (string) ($manifest['signature'] ?? '');

        if (preg_match('/^[a-f0-9]{64}$/', $signature) !== 1) {
            return false;
        }

        return hash_equals($this->signManifest($manifest), $signature);
    }

    /**
     * @param array<string, mixed> $manifest
     */
    private function signManifest(array $manifest): string
    {
        unset($manifest['signature']);
        $manifest = $this->sortRecursive($manifest);

        return hash_hmac(
            'sha256',
            json_encode($manifest, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            $this->signingKey()
        );
    }

    private function signingKey(): string
    {
        if ($this->signingKey !== null) {
            return $this->signingKey;
        }

        $configured = trim((string) env('backup.signingKey', ''));

        if ($configured !== '') {
            return $this->signingKey = hash('sha256', $configured, true);
        }

        if (is_file($this->keyPath)) {
            $stored = @file_get_contents($this->keyPath);

            if (is_string($stored) && strlen($stored) >= 32) {
                return $this->signingKey = $stored;
            }
        }

        $this->ensureDirectoryQuietly();

        try {
            $this->ensureBackupRoot();

            $key      = random_bytes(32);
            $temporary = $this->keyPath . '.' . bin2hex(random_bytes(4)) . '.tmp';

            if (@file_put_contents($temporary, $key, LOCK_EX) === false) {
                throw new RuntimeException('The signing key could not be written.');
            }

            @chmod($temporary, 0600);

            if (! @rename($temporary, $this->keyPath)) {
                @unlink($temporary);

                throw new RuntimeException('The signing key could not be installed.');
            }

            return $this->signingKey = $key;
        } catch (Throwable $e) {
            // A missing key file should not make the feature unusable. The
            // app encryption key is still installation-specific and secret.
            $encryption = config('Encryption');
            $fallback   = is_string($encryption->key) && $encryption->key !== ''
                ? $encryption->key
                : ROOTPATH . '|' . (string) config('App')->baseURL;

            log_message('warning', 'Backup signing key file could not be created: {message}', [
                'message' => $e->getMessage(),
            ]);

            return $this->signingKey = hash('sha256', 'traffic-database-backup|' . $fallback, true);
        }
    }

    private function keyId(): string
    {
        return substr(hash('sha256', $this->signingKey()), 0, 12);
    }

    /**
     * @param array<string, mixed> $value
     *
     * @return array<string, mixed>
     */
    private function sortRecursive(array $value): array
    {
        foreach ($value as &$item) {
            if (is_array($item)) {
                $item = $this->sortRecursive($item);
            }
        }
        unset($item);

        ksort($value);

        return $value;
    }

    /**
     * @return array{tables:int, inserts:int}
     */
    private function validateDump(string $sqlPath): array
    {
        $size = is_file($sqlPath) ? (int) filesize($sqlPath) : 0;

        if ($size < 1024) {
            throw new RuntimeException('The database dump is empty or too small.');
        }

        $handle = fopen($sqlPath, 'rb');

        if ($handle === false) {
            throw new RuntimeException('The database dump could not be read.');
        }

        try {
            fseek($handle, max(0, $size - 8192));
            $tail = stream_get_contents($handle);

            if ($tail === false || stripos($tail, 'Dump completed') === false) {
                throw new RuntimeException(
                    'The database dump did not include the completion marker. The backup was discarded.'
                );
            }

            rewind($handle);
            $tables  = 0;
            $inserts = 0;

            while (($line = fgets($handle)) !== false) {
                $trimmed = ltrim($line);

                if (stripos($trimmed, 'CREATE TABLE') === 0) {
                    $tables++;
                } elseif (stripos($trimmed, 'INSERT INTO') === 0) {
                    $inserts++;
                }
            }
        } finally {
            fclose($handle);
        }

        if ($tables < 1) {
            throw new RuntimeException('The database dump did not contain any tables.');
        }

        return [
            'tables'  => $tables,
            'inserts' => $inserts,
        ];
    }

    private function importSql(string $sqlPath): void
    {
        if (! is_file($sqlPath) || ! is_readable($sqlPath)) {
            throw new RuntimeException('The extracted SQL file could not be read.');
        }

        $mysql = $this->binary('mysql');

        if ($mysql === null) {
            throw new RuntimeException(
                'The mysql client was not found. Set backup.mysqlPath in .env or install the MySQL client tools.'
            );
        }

        $credentials = $this->createCredentialsFile();

        try {
            [$stdout, $stderr, $exit] = $this->runProcess(
                [
                    $mysql,
                    '--defaults-extra-file=' . $credentials,
                    '--protocol=TCP',
                    '--default-character-set=utf8mb4',
                    '--binary-mode',
                    '--database=' . $this->databaseName,
                ],
                $sqlPath,
                self::LOCK_WAIT_SECONDS
            );
        } finally {
            @unlink($credentials);
        }

        if ($exit !== 0 || stripos($stderr, 'ERROR') !== false) {
            throw new RuntimeException('MySQL import failed: ' . $this->shortError($stderr, $stdout));
        }
    }

    private function verifyDatabase(): void
    {
        $connection = Database::connect(null, false);

        try {
            $connection->initialize();
            $query  = $connection->query('SHOW TABLES');
            $tables = $query !== false ? $query->getResultArray() : [];
        } catch (Throwable $e) {
            throw new RuntimeException('The restored database could not be verified: ' . $e->getMessage());
        } finally {
            $connection->close();
        }

        $names = [];

        foreach ($tables as $row) {
            $names[] = (string) reset($row);
        }

        foreach (['users', 'violations'] as $required) {
            if (! in_array($required, $names, true)) {
                throw new RuntimeException('The restored database is missing the "' . $required . '" table.');
            }
        }
    }

    private function createCredentialsFile(): string
    {
        $path = $this->tempFile('traffic-db-client-', '.cnf');

        $values = [
            'user'     => (string) ($this->dbConfig['username'] ?? ''),
            'password' => (string) ($this->dbConfig['password'] ?? ''),
            'host'     => (string) ($this->dbConfig['hostname'] ?? '127.0.0.1'),
            'port'     => (string) ($this->dbConfig['port'] ?? 3306),
        ];

        $lines = ['[client]'];

        foreach ($values as $key => $value) {
            $escaped = str_replace(
                ["\\", "\"", "\n", "\r", "\t", "\0"],
                ["\\\\", "\\\"", "\\n", "\\r", "\\t", "\\0"],
                $value
            );
            $lines[] = $key . '="' . $escaped . '"';
        }

        $lines[] = 'default-character-set=utf8mb4';

        if (@file_put_contents($path, implode(PHP_EOL, $lines) . PHP_EOL, LOCK_EX) === false) {
            @unlink($path);

            throw new RuntimeException('The temporary database credentials file could not be written.');
        }

        @chmod($path, 0600);

        return $path;
    }

    /**
     * @param list<string> $command
     *
     * @return array{0:string, 1:string, 2:int}
     */
    private function runProcess(array $command, ?string $stdinFile = null, int $timeout = 300): array
    {
        $stdoutPath = $this->tempFile('traffic-process-out-', '.log');
        $stderrPath = $this->tempFile('traffic-process-err-', '.log');

        $descriptors = [
            0 => $stdinFile !== null
                ? ['file', $stdinFile, 'r']
                : ['file', $this->nullDevice(), 'r'],
            1 => ['file', $stdoutPath, 'w'],
            2 => ['file', $stderrPath, 'w'],
        ];

        $process = @proc_open($command, $descriptors, $pipes, ROOTPATH, null, ['bypass_shell' => true]);

        if (! is_resource($process)) {
            @unlink($stdoutPath);
            @unlink($stderrPath);

            throw new RuntimeException('The command "' . basename($command[0]) . '" could not be started.');
        }

        $started  = microtime(true);
        $timedOut = false;

        try {
            while (true) {
                $status = proc_get_status($process);

                if ($status === false) {
                    throw new RuntimeException('The database command status could not be read.');
                }

                if (! $status['running']) {
                    break;
                }

                if ($timeout > 0 && (microtime(true) - $started) > $timeout) {
                    $timedOut = true;
                    @proc_terminate($process);
                    usleep(200_000);

                    $status = proc_get_status($process);

                    if ($status['running']) {
                        @proc_terminate($process, 9);
                    }

                    break;
                }

                usleep(100_000);
            }

            $exitCode = (int) ($status['exitcode'] ?? -1);
            @proc_close($process);

            $stdout = (string) @file_get_contents($stdoutPath);
            $stderr = (string) @file_get_contents($stderrPath);
        } finally {
            if (is_resource($process)) {
                @proc_close($process);
            }

            @unlink($stdoutPath);
            @unlink($stderrPath);
        }

        if ($timedOut) {
            throw new RuntimeException('The database command timed out after ' . $timeout . ' seconds.');
        }

        return [$stdout, $stderr, $exitCode];
    }

    private function nullDevice(): string
    {
        return PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null';
    }

    private function binary(string $kind): ?string
    {
        if (array_key_exists($kind, $this->toolCache)) {
            return $this->toolCache[$kind];
        }

        $envKey   = $kind === 'mysqldump' ? 'backup.mysqldumpPath' : 'backup.mysqlPath';
        $configured = trim((string) env($envKey, ''), " \t\n\r\0\x0B\"'");

        if ($configured !== '' && is_file($configured)) {
            return $this->toolCache[$kind] = $configured;
        }

        $executable = PHP_OS_FAMILY === 'Windows' ? $kind . '.exe' : $kind;
        $root       = rtrim(ROOTPATH, '\\/');
        $xampp      = dirname(dirname($root)) . DIRECTORY_SEPARATOR . 'mysql' . DIRECTORY_SEPARATOR . 'bin';

        $candidates = PHP_OS_FAMILY === 'Windows'
            ? [
                $xampp . DIRECTORY_SEPARATOR . $executable,
                'C:\\xampp\\mysql\\bin\\' . $executable,
                'D:\\xampp\\mysql\\bin\\' . $executable,
                'C:\\Program Files\\MySQL\\MySQL Server 8.0\\bin\\' . $executable,
            ]
            : [
                '/usr/bin/' . $executable,
                '/usr/local/bin/' . $executable,
                '/usr/local/mysql/bin/' . $executable,
            ];

        foreach ($candidates as $candidate) {
            if (is_file($candidate)) {
                return $this->toolCache[$kind] = $candidate;
            }
        }

        $which = PHP_OS_FAMILY === 'Windows' ? 'where.exe' : 'which';

        try {
            [$stdout, , $exit] = $this->runProcess([$which, $kind], null, 15);

            if ($exit === 0) {
                foreach (preg_split('/\R/', trim($stdout)) ?: [] as $line) {
                    $line = trim($line);

                    if ($line !== '' && is_file($line)) {
                        return $this->toolCache[$kind] = $line;
                    }
                }
            }
        } catch (Throwable $e) {
            log_message('warning', 'Could not look up {binary}: {message}', [
                'binary'  => $kind,
                'message' => $e->getMessage(),
            ]);
        }

        return $this->toolCache[$kind] = null;
    }

    private function newBackupName(): string
    {
        return 'traffic-db-' . date('Ymd-His') . '-' . bin2hex(random_bytes(2)) . '.zip';
    }

    private function prune(): void
    {
        $settings = $this->settings();
        $keep     = max(3, min(50, (int) $settings['retention']));
        $files    = glob($this->backupDir . DIRECTORY_SEPARATOR . 'traffic-db-*.zip') ?: [];

        $ours = array_values(array_filter($files, static function (string $path): bool {
            return preg_match(
                '/^traffic-db-\d{8}-\d{6}-[a-f0-9]{4}\.zip$/',
                basename($path)
            ) === 1;
        }));

        usort($ours, static fn (string $a, string $b): int => (int) @filemtime($b) <=> (int) @filemtime($a));

        foreach (array_slice($ours, $keep) as $old) {
            if (@unlink($old)) {
                $this->writeLog('INFO', 'Pruned old backup: ' . basename($old), 'retention');
            }
        }
    }

    private function ensureBackupRoot(): void
    {
        $root = WRITEPATH . 'backups';

        if (! is_dir($root) && ! @mkdir($root, 0700, true) && ! is_dir($root)) {
            throw new RuntimeException('The writable backup folder could not be created.');
        }
    }

    private function ensureDirectory(): void
    {
        $this->ensureBackupRoot();

        if (! is_dir($this->backupDir) && ! @mkdir($this->backupDir, 0700, true) && ! is_dir($this->backupDir)) {
            throw new RuntimeException('The database backup directory could not be created.');
        }

        if (! is_writable($this->backupDir)) {
            throw new RuntimeException('The database backup directory is not writable: ' . $this->backupDir);
        }
    }

    private function ensureDirectoryQuietly(): void
    {
        try {
            $this->ensureDirectory();
        } catch (Throwable $e) {
            log_message('warning', 'Backup directory check failed: {message}', ['message' => $e->getMessage()]);
        }
    }

    /**
     * @return resource|null
     */
    private function acquireLock()
    {
        try {
            $this->ensureDirectory();
        } catch (Throwable $e) {
            return null;
        }

        $handle = @fopen($this->lockPath, 'c');

        if ($handle === false) {
            return null;
        }

        if (! @flock($handle, LOCK_EX | LOCK_NB)) {
            fclose($handle);

            return null;
        }

        return $handle;
    }

    /**
     * @param resource $handle
     */
    private function releaseLock($handle): void
    {
        @flock($handle, LOCK_UN);
        @fclose($handle);
    }

    private function tempFile(string $prefix, string $suffix): string
    {
        $this->ensureDirectory();

        if (! is_dir($this->tempDir) && ! @mkdir($this->tempDir, 0700, true) && ! is_dir($this->tempDir)) {
            throw new RuntimeException('The backup temporary folder could not be created.');
        }

        $path = tempnam($this->tempDir, $prefix);

        if ($path === false) {
            throw new RuntimeException('A temporary file could not be created.');
        }

        if ($suffix !== '') {
            $renamed = $path . $suffix;

            if (! @rename($path, $renamed)) {
                @unlink($path);

                throw new RuntimeException('A temporary file could not be prepared.');
            }

            return $renamed;
        }

        return $path;
    }

    private function timestamp(mixed $value): ?int
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        $timestamp = strtotime($value);

        return $timestamp === false ? null : $timestamp;
    }

    private function shortError(string $stderr, string $stdout = ''): string
    {
        $text = trim($stderr) !== '' ? trim($stderr) : trim($stdout);
        $text = trim((string) preg_replace('/\s+/', ' ', $text));

        return $text !== '' ? mb_substr($text, 0, 700) : 'The database command returned an error.';
    }

    private function rememberError(string $message): void
    {
        try {
            $settings = $this->settings();
            $settings['last_error_at'] = gmdate('c');
            $settings['last_error']    = mb_substr(trim($message), 0, 1000);
            $this->writeSettings($settings);
        } catch (Throwable $e) {
            log_message('error', 'Could not record backup failure: {message}', ['message' => $e->getMessage()]);
        }
    }

    private function writeLog(string $level, string $message, string $source): void
    {
        $message = trim((string) preg_replace('/\s+/', ' ', $message));
        $line    = sprintf('[%s] [%s] [%s] %s', gmdate('Y-m-d H:i:s'), $level, $source, $message) . PHP_EOL;

        try {
            if (! is_dir($this->backupDir)) {
                return;
            }

            @file_put_contents($this->logPath, $line, FILE_APPEND | LOCK_EX);

            if (is_file($this->logPath) && (int) filesize($this->logPath) > 1_048_576) {
                @rename($this->logPath, $this->logPath . '.1');
            }
        } catch (Throwable $e) {
            log_message('warning', 'Backup log could not be written: {message}', ['message' => $e->getMessage()]);
        }

        log_message($level === 'ERROR' ? 'error' : 'info', 'Backup: ' . $message);
    }

    private function uploadLimitBytes(): int
    {
        $upload = $this->iniBytes((string) ini_get('upload_max_filesize'));
        $post   = $this->iniBytes((string) ini_get('post_max_size'));
        $limits = array_filter([$upload, $post], static fn (int $value): bool => $value > 0);

        return $limits === [] ? self::MAX_SQL_BYTES : min(self::MAX_SQL_BYTES, min($limits));
    }

    private function iniBytes(string $value): int
    {
        $value = trim($value);

        if ($value === '' || $value === '-1') {
            return 0;
        }

        $unit  = strtolower(substr($value, -1));
        $bytes = (int) $value;

        return match ($unit) {
            'g'     => $bytes * 1_073_741_824,
            'm'     => $bytes * 1_048_576,
            'k'     => $bytes * 1024,
            default => $bytes,
        };
    }
}
