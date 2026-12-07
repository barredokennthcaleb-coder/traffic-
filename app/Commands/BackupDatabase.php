<?php

namespace App\Commands;

use App\Libraries\DatabaseBackupService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * Automatic/manual database backup entry point for Spark and the Windows task.
 *
 * `php spark backup:database` always creates a signed ZIP.
 * `php spark backup:database --auto` creates one only when the schedule saved
 * in Settings > Backup is due, so a daily task can serve a weekly setting too.
 */
class BackupDatabase extends BaseCommand
{
    protected $group       = 'Database';
    protected $name        = 'backup:database';
    protected $description = 'Creates a signed ZIP database backup in writable/backups/database.';
    protected $usage       = 'backup:database [--auto]';

    protected $arguments = [];

    protected $options = [
        '--auto' => 'Create a backup only when the automatic schedule is due.',
    ];

    public function run(array $params)
    {
        $service = new DatabaseBackupService();
        $result  = CLI::getOption('auto')
            ? $service->runAutoIfDue()
            : $service->createBackup('cli');

        if (empty($result['ok'])) {
            CLI::error((string) ($result['message'] ?? 'The database backup failed.'));

            return EXIT_ERROR;
        }

        if (! empty($result['skipped'])) {
            CLI::write((string) ($result['message'] ?? 'No backup was due.'), 'yellow');

            if (! empty($result['next_due'])) {
                CLI::write('Next due: ' . $result['next_due'], 'light_gray');
            }

            return EXIT_SUCCESS;
        }

        CLI::write((string) ($result['message'] ?? 'Backup created.'), 'green');

        $backup = is_array($result['backup'] ?? null) ? $result['backup'] : [];

        if (isset($backup['name'])) {
            CLI::write('File: ' . $backup['name'], 'white');
        }

        if (isset($backup['size'])) {
            CLI::write('Size: ' . DatabaseBackupService::bytesLabel((int) $backup['size']), 'white');
        }

        return EXIT_SUCCESS;
    }
}
