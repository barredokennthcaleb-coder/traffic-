<?php

namespace Tests\Unit;

use CodeIgniter\Test\CIUnitTestCase;

/**
 * The backup page must expose ZIP-only downloads, an upload/restore path, and
 * the automatic schedule without rendering raw SQL or secret material.
 *
 * @internal
 */
final class BackupSettingsViewTest extends CIUnitTestCase
{
    public function testDirectoryAndFormsRender(): void
    {
        $html = view('admin/settings/backup', $this->viewData());

        $decoded = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        $this->assertStringContainsString('Backup & Restore', $decoded);
        $this->assertStringContainsString('ZIP downloads only', $decoded);
        $this->assertStringContainsString('Signed manifest', $decoded);
        $this->assertStringContainsString('Backup directory', $decoded);
        $this->assertStringContainsString('traffic-db-20261207-031500-abcd.zip', $decoded);
        $this->assertStringContainsString('Download ZIP', $decoded);
        $this->assertStringContainsString('settings/backup/download/traffic-db-20261207-031500-abcd.zip', $decoded);
        $this->assertStringContainsString('Signed', $decoded);
        $this->assertStringContainsString('Create backup now', $decoded);
        $this->assertStringContainsString('Automatic backups', $decoded);
        $this->assertStringContainsString('name="auto_enabled"', $html);
        $this->assertStringContainsString('name="auto_frequency"', $html);
        $this->assertStringContainsString('name="retention"', $html);
        $this->assertStringContainsString('Restore from ZIP', $decoded);
        $this->assertStringContainsString('name="backup_file"', $html);
        $this->assertStringContainsString('name="confirm_restore"', $html);
        $this->assertStringContainsString('name="confirm_word"', $html);
        $this->assertStringContainsString('settings/backup/restore', $html);
        $this->assertStringContainsString('safety ZIP', $decoded);
        $this->assertStringContainsString('writable/backups/.backup-signing.key', $decoded);
        $this->assertStringContainsString('mysqldump ready', $decoded);
        $this->assertStringContainsString('mysql client ready', $decoded);
        $this->assertStringContainsString('This page also runs a due check when it opens', $decoded);

        // The page offers no raw SQL download and never prints the DB password.
        $this->assertStringNotContainsString('settings/backup/download/database.sql', $html);
        $this->assertStringNotContainsString('download="database.sql"', $html);
        $this->assertStringNotContainsString('super-secret-password', $html);
    }

    public function testRestoreFailureExplainsRollbackAndSafetyCopy(): void
    {
        $data = $this->viewData();
        $data['restoreFailure'] = [
            'message'       => 'Restore failed: MySQL import failed: ERROR 1064 near line 12.',
            'detail'        => 'The automatic rollback also failed: connection lost.',
            'safety_backup' => 'traffic-db-20261207-031000-aa11.zip',
            'rollback'      => [
                'attempted' => true,
                'ok'        => false,
                'message'   => 'The automatic rollback also failed: connection lost.',
            ],
            'file'          => 'previous-backup.zip',
        ];

        $decoded = html_entity_decode(view('admin/settings/backup', $data), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        $this->assertStringContainsString('Restore did not complete: previous-backup.zip', $decoded);
        $this->assertStringContainsString('ERROR 1064', $decoded);
        $this->assertStringContainsString('Automatic rollback:', $decoded);
        $this->assertStringContainsString('connection lost', $decoded);
        $this->assertStringContainsString('traffic-db-20261207-031000-aa11.zip', $decoded);
    }

    public function testRestoreFailureWithoutSafetyCopySaysRollbackWasNotAttempted(): void
    {
        $data = $this->viewData();
        $data['restoreFailure'] = [
            'message'       => 'Restore failed: The uploaded ZIP is not a signed backup.',
            'detail'        => 'No safety backup was available.',
            'safety_backup' => '',
            'rollback'      => [
                'attempted' => false,
                'ok'        => false,
                'message'   => 'No safety backup was available.',
            ],
            'file'          => 'foreign-backup.zip',
        ];

        $decoded = html_entity_decode(view('admin/settings/backup', $data), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        $this->assertStringContainsString('Rollback not attempted:', $decoded);
        $this->assertStringContainsString('No safety backup was available.', $decoded);
        $this->assertStringNotContainsString('Automatic rollback:', $decoded);
    }

    /**
     * @return array<string, mixed>
     */
    private function viewData(): array
    {
        return [
            'title'      => 'Backup & Restore - Admin',
            'backupPath' => 'C:\\xampp\\htdocs\\traffic-\\writable\\backups\\database',
            'backups'    => [[
                'name'         => 'traffic-db-20261207-031500-abcd.zip',
                'size'         => 2_621_440,
                'size_label'   => '2.5 MB',
                'created_at'   => '2026-12-07 03:15',
                'created_iso'  => '2026-12-07T03:15:00+00:00',
                'source'       => 'auto',
                'source_label' => 'Automatic',
                'database'     => 'traffic_live',
                'tables'       => 24,
                'verified'     => true,
                'manifest'     => [
                    'format'         => 'ctramo-traffic-database-backup',
                    'format_version' => 1,
                    'created_at'     => '2026-12-07T03:15:00+00:00',
                    'source'         => 'auto',
                    'database'       => 'traffic_live',
                    'sql'            => [
                        'name'   => 'database.sql',
                        'bytes'  => 8_388_608,
                        'sha256' => str_repeat('a', 64),
                    ],
                    'counts'         => ['tables' => 24, 'inserts' => 1200],
                    'key_id'         => 'abc123def456',
                    'signature'      => str_repeat('b', 64),
                ],
                'error'        => null,
            ]],
            'settings'   => [
                'auto_enabled'      => true,
                'auto_frequency'    => 'daily',
                'retention'         => 10,
                'last_backup_at'    => '2026-12-07T03:15:00+00:00',
                'last_backup_name'  => 'traffic-db-20261207-031500-abcd.zip',
                'last_auto_at'      => '2026-12-07T03:15:00+00:00',
                'last_auto_name'    => 'traffic-db-20261207-031500-abcd.zip',
                'last_restore_at'   => null,
                'last_restore_name' => null,
                'last_restore_from' => null,
                'last_restore_by'   => null,
                'last_error_at'     => null,
                'last_error'        => null,
            ],
            'schedule'   => [
                'last_at'   => '2026-12-07T03:15:00+00:00',
                'next_at'   => '2026-12-08T03:15:00+00:00',
                'due'       => false,
                'enabled'   => true,
                'frequency' => 'daily',
            ],
            'status'     => [
                'mysqldump' => [
                    'ok'   => true,
                    'path' => 'C:\\xampp\\mysql\\bin\\mysqldump.exe',
                ],
                'mysql' => [
                    'ok'   => true,
                    'path' => 'C:\\xampp\\mysql\\bin\\mysql.exe',
                ],
                'directory' => [
                    'ok'   => true,
                    'path' => 'C:\\xampp\\htdocs\\traffic-\\writable\\backups\\database',
                ],
                'database'     => 'traffic_live',
                'driver'       => 'MySQLi',
                'key_id'       => 'abc123def456',
                'upload_max'   => 41_943_040,
                'upload_label' => '40.0 MB',
            ],
            'restoreFailure' => null,
        ];
    }
}
