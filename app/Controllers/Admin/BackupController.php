<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\DatabaseBackupService;
use App\Libraries\RememberMe;
use CodeIgniter\Exceptions\PageNotFoundException;
use Throwable;

/**
 * Admin-only database backup and restore screen.
 *
 * The browser only ever downloads or uploads ZIP archives. Raw SQL stays in
 * the private writable directory, and a restore always creates a safety copy
 * before the live database is replaced.
 */
class BackupController extends BaseController
{
    public function index()
    {
        $service        = new DatabaseBackupService();
        $status         = $service->toolStatus();
        $restoreFailure = session()->getFlashdata('backup_restore_failure');
        $restoreFailure = is_array($restoreFailure) ? $restoreFailure : null;

        // The fallback scheduler runs only on this screen. A separate CLI
        // command covers hosts that can run a real daily task. Never let a
        // missing MySQL binary turn the settings page into a fatal error.
        //
        // Do not start a new dump while a failed-restore explanation is being
        // shown: the database may be mid-rollback, and the admin needs the
        // failure details before another operation touches it.
        if ($restoreFailure === null
            && ($status['mysqldump']['ok'] ?? false)
            && ($status['directory']['ok'] ?? false)
            && strcasecmp((string) ($status['driver'] ?? ''), 'MySQLi') === 0
        ) {
            $auto = $service->runAutoIfDue();

            if (! ($auto['ok'] ?? false)) {
                session()->setFlashdata('error', (string) ($auto['message'] ?? 'Automatic backup failed.'));
            } elseif (empty($auto['skipped'])) {
                session()->setFlashdata('success', (string) ($auto['message'] ?? 'Automatic backup created.'));
            }
        }

        $settings   = $service->settings();
        $backupPath = (string) ($status['directory']['path'] ?? '');

        return view('admin/settings/backup', [
            'title'          => 'Backup - Admin',
            'settings'       => $settings,
            'schedule'       => $service->autoSchedule(),
            'backups'        => $service->listBackups(),
            'status'         => $status,
            'backupPath'     => $backupPath,
            'restoreFailure' => is_array($restoreFailure) ? $restoreFailure : null,
        ]);
    }

    public function create()
    {
        $result = (new DatabaseBackupService())->createBackup('manual');

        return redirect()
            ->to(base_url('settings/backup'))
            ->with($result['ok'] ? 'success' : 'error', (string) $result['message']);
    }

    public function runAuto()
    {
        $result = (new DatabaseBackupService())->runAutoIfDue();

        if (! ($result['ok'] ?? false)) {
            return redirect()->to(base_url('settings/backup'))
                ->with('error', (string) ($result['message'] ?? 'Automatic backup failed.'));
        }

        if (! empty($result['skipped'])) {
            return redirect()->to(base_url('settings/backup'))
                ->with('success', (string) ($result['message'] ?? 'No automatic backup is due yet.'));
        }

        return redirect()->to(base_url('settings/backup'))
            ->with('success', (string) ($result['message'] ?? 'Automatic backup created.'));
    }

    public function saveSettings()
    {
        $frequency = $this->postString('auto_frequency');
        $retention = (int) $this->postString('retention');

        if (! in_array($frequency, ['daily', 'weekly'], true)) {
            return redirect()->to(base_url('settings/backup'))
                ->with('error', 'Choose a valid automatic backup frequency.');
        }

        if ($retention < 3 || $retention > 50) {
            return redirect()->to(base_url('settings/backup'))
                ->with('error', 'Keep between 3 and 50 ZIP backups.');
        }

        $result = (new DatabaseBackupService())->saveSettings([
            'auto_enabled'   => filter_var($this->postString('auto_enabled'), FILTER_VALIDATE_BOOL),
            'auto_frequency' => $frequency,
            'retention'      => $retention,
        ]);

        if (($result['ok'] ?? false) && ! empty($result['settings'])) {
            log_message('info', 'Database backup schedule updated by administrator {id}.', [
                'id' => (int) (session()->get('id') ?? 0),
            ]);
        }

        return redirect()
            ->to(base_url('settings/backup'))
            ->with($result['ok'] ? 'success' : 'error', (string) $result['message']);
    }

    public function download($name = null)
    {
        $service = new DatabaseBackupService();
        $path    = $service->backupPath(is_string($name) ? $name : '');

        if ($path === null) {
            throw PageNotFoundException::forPageNotFound('That backup could not be found.');
        }

        log_message('info', 'Database backup downloaded: {name} by administrator {id}.', [
            'name' => basename($path),
            'id'   => (int) (session()->get('id') ?? 0),
        ]);

        $response = $this->response->download($path, null);

        if ($response === null) {
            throw PageNotFoundException::forPageNotFound('That backup could not be prepared.');
        }

        // The backup directory only ever serves ZIP archives. State the type
        // explicitly instead of relying on host MIME detection.
        return $response
            ->setFileName(basename($path))
            ->setHeader('Content-Type', 'application/zip')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setHeader('Cache-Control', 'private, no-store, max-age=0');
    }

    public function restore()
    {
        if (! filter_var($this->postString('confirm_restore'), FILTER_VALIDATE_BOOL)) {
            return redirect()->to(base_url('settings/backup'))
                ->with('error', 'Confirm that you understand this replaces the live database before restoring.');
        }

        if (strtoupper(trim($this->postString('confirm_word'))) !== 'RESTORE') {
            return redirect()->to(base_url('settings/backup'))
                ->with('error', 'Type RESTORE to confirm the database restore.');
        }

        $file = $this->request->getFile('backup_file');

        if ($file === null) {
            return redirect()->to(base_url('settings/backup'))
                ->with('error', 'Choose a ZIP backup to restore.');
        }

        if ($file->getError() !== UPLOAD_ERR_OK || ! $file->isValid()) {
            return redirect()->to(base_url('settings/backup'))
                ->with('error', $this->uploadErrorMessage($file->getError()));
        }

        $originalName = $this->uploadName($file->getClientName());

        if (strtolower(pathinfo($originalName, PATHINFO_EXTENSION)) !== 'zip') {
            return redirect()->to(base_url('settings/backup'))
                ->with('error', 'Only ZIP backup archives can be restored.');
        }

        $service = new DatabaseBackupService();
        $tools   = $service->toolStatus();
        $maximum = (int) ($tools['upload_max'] ?? 0);
        $path    = $file->getTempName();

        if ($path === '' || ! is_file($path)) {
            return redirect()->to(base_url('settings/backup'))
                ->with('error', 'The uploaded ZIP could not be read. Please choose it again.');
        }

        $actualSize = (int) @filesize($path);

        if ($actualSize <= 0) {
            return redirect()->to(base_url('settings/backup'))
                ->with('error', 'The uploaded ZIP was empty.');
        }

        if ($maximum > 0 && $actualSize > $maximum) {
            return redirect()->to(base_url('settings/backup'))
                ->with(
                    'error',
                    'The uploaded ZIP is larger than this server accepts ('
                    . DatabaseBackupService::bytesLabel($maximum)
                    . ').'
                );
        }

        $magic = @file_get_contents($path, false, null, 0, 4);

        if (! is_string($magic) || ! str_starts_with($magic, 'PK')) {
            return redirect()->to(base_url('settings/backup'))
                ->with('error', 'That file is not a ZIP archive. Choose a .zip backup created by this system.');
        }

        $result = $service->restoreFromZip($path, $originalName, $this->adminName());

        if (! ($result['ok'] ?? false)) {
            $failure = [
                'message'       => (string) ($result['message'] ?? 'The database could not be restored.'),
                'detail'        => (string) ($result['detail'] ?? ''),
                'safety_backup' => (string) ($result['safety_backup'] ?? ''),
                'rollback'      => is_array($result['rollback'] ?? null) ? $result['rollback'] : null,
                'file'          => $originalName,
            ];

            session()->setFlashdata('backup_restore_failure', $failure);
            session()->setFlashdata('error', $failure['message']);

            return redirect()->to(base_url('settings/backup'));
        }

        // The restored users table may not contain the signed-in account, and
        // its old remember-me token must not quietly sign anyone back in.
        $userId = (int) (session()->get('id') ?? 0);

        try {
            RememberMe::revoke($userId > 0 ? $userId : null);
        } catch (Throwable $e) {
            log_message('warning', 'Remember-me token could not be revoked after restore: {message}', [
                'message' => $e->getMessage(),
            ]);
        }

        session()->destroy();

        return redirect()
            ->to(base_url('login'))
            ->with(
                'success',
                'Database restored successfully from the uploaded ZIP. '
                . 'Sign in with an account from the restored backup. '
                . 'Safety copy: ' . (string) ($result['safety_backup'] ?? 'created')
            );
    }

    public function delete()
    {
        $name   = $this->postString('name');
        $result = (new DatabaseBackupService())->deleteBackup($name);

        if ($result['ok']) {
            log_message('info', 'Database backup deleted: {name} by administrator {id}.', [
                'name' => basename($name),
                'id'   => (int) (session()->get('id') ?? 0),
            ]);
        }

        return redirect()
            ->to(base_url('settings/backup'))
            ->with($result['ok'] ? 'success' : 'error', (string) $result['message']);
    }

    private function postString(string $key): string
    {
        $value = $this->request->getPost($key);

        return is_string($value) ? $value : '';
    }

    private function uploadName(string $name): string
    {
        $name = basename(str_replace('\\', '/', trim($name)));
        $name = (string) preg_replace('/[\x00-\x1F\x7F]+/', '', $name);
        $name = trim($name, " .\t\n\r\0\x0B");

        if ($name === '') {
            return 'uploaded-backup.zip';
        }

        if (strlen($name) > 120) {
            $extension = (string) pathinfo($name, PATHINFO_EXTENSION);
            $base      = (string) pathinfo($name, PATHINFO_FILENAME);
            $name      = substr($base, 0, 110) . ($extension !== '' ? '.' . $extension : '');
        }

        return $name;
    }

    private function adminName(): string
    {
        $name = trim((string) (session()->get('full_name') ?? ''));

        if ($name === '') {
            $name = trim((string) (session()->get('username') ?? ''));
        }

        return $name !== '' ? $name : 'Administrator';
    }

    private function uploadErrorMessage(int $error): string
    {
        return match ($error) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE
                => 'The uploaded ZIP is larger than this server accepts.',
            UPLOAD_ERR_PARTIAL => 'The ZIP upload did not finish. Please try again.',
            UPLOAD_ERR_NO_FILE => 'Choose a ZIP backup to restore.',
            UPLOAD_ERR_NO_TMP_DIR => 'The server has no temporary folder for the upload.',
            UPLOAD_ERR_CANT_WRITE => 'The server could not write the uploaded ZIP.',
            UPLOAD_ERR_EXTENSION => 'A server extension stopped the ZIP upload.',
            default => 'The ZIP upload failed. Please try again.',
        };
    }
}
