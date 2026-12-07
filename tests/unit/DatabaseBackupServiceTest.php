<?php

namespace Tests\Unit;

use App\Libraries\DatabaseBackupService;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * File-based settings and labels for the database backup service. These tests
 * never start mysqldump, mysql, or a database connection.
 *
 * @internal
 */
final class DatabaseBackupServiceTest extends CIUnitTestCase
{
    private string $tempDir = '';

    protected function setUp(): void
    {
        parent::setUp();

        $this->tempDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'traffic-backup-service-' . bin2hex(random_bytes(6));

        if (! mkdir($this->tempDir, 0700, true) && ! is_dir($this->tempDir)) {
            $this->fail('Could not create the backup service test directory.');
        }
    }

    protected function tearDown(): void
    {
        if ($this->tempDir !== '') {
            foreach (glob($this->tempDir . DIRECTORY_SEPARATOR . '*') ?: [] as $path) {
                if (is_dir($path)) {
                    foreach (glob($path . DIRECTORY_SEPARATOR . '*') ?: [] as $nested) {
                        @unlink($nested);
                    }

                    @rmdir($path);
                    continue;
                }

                @unlink($path);
            }

            @rmdir($this->tempDir);
        }

        parent::tearDown();
    }

    public function testSettingsDefaultsAndSaveRoundTrip(): void
    {
        $service = new DatabaseBackupService($this->tempDir);
        $defaults = $service->settings();

        $this->assertTrue($defaults['auto_enabled']);
        $this->assertSame('daily', $defaults['auto_frequency']);
        $this->assertSame(10, $defaults['retention']);
        $this->assertNull($defaults['last_auto_attempt_at']);

        $result = $service->saveSettings([
            'auto_enabled'   => true,
            'auto_frequency' => 'weekly',
            'retention'      => 50,
        ]);

        $this->assertTrue($result['ok']);

        $saved = $service->settings();
        $this->assertTrue($saved['auto_enabled']);
        $this->assertSame('weekly', $saved['auto_frequency']);
        $this->assertSame(50, $saved['retention']);
        $this->assertFileExists($this->tempDir . DIRECTORY_SEPARATOR . 'settings.json');
    }

    public function testSettingsClampRetentionAndInvalidFrequency(): void
    {
        $service = new DatabaseBackupService($this->tempDir);

        $service->saveSettings([
            'auto_enabled'   => false,
            'auto_frequency' => 'hourly',
            'retention'      => 500,
        ]);

        $saved = $service->settings();
        $this->assertSame('daily', $saved['auto_frequency']);
        $this->assertSame(50, $saved['retention']);

        $service->saveSettings([
            'auto_enabled'   => false,
            'auto_frequency' => 'weekly',
            'retention'      => 1,
        ]);

        $this->assertSame(3, $service->settings()['retention']);
    }

    public function testAutoScheduleBecomesDueAfterTheConfiguredInterval(): void
    {
        $service = new DatabaseBackupService($this->tempDir);

        $service->saveSettings([
            'auto_enabled'   => true,
            'auto_frequency' => 'daily',
            'retention'      => 10,
        ]);

        $never = $service->autoSchedule();
        $this->assertTrue($never['enabled']);
        $this->assertTrue($never['due']);
        $this->assertNull($never['next_at']);

        $settingsFile = $this->tempDir . DIRECTORY_SEPARATOR . 'settings.json';
        $settings     = json_decode((string) file_get_contents($settingsFile), true);
        $settings['last_auto_at'] = gmdate('c', time() - 172800);
        file_put_contents($settingsFile, json_encode($settings, JSON_PRETTY_PRINT));

        $overdue = $service->autoSchedule();
        $this->assertTrue($overdue['due']);
        $this->assertNotNull($overdue['next_at']);

        $settings['last_auto_at'] = gmdate('c');
        file_put_contents($settingsFile, json_encode($settings, JSON_PRETTY_PRINT));

        $waiting = $service->autoSchedule();
        $this->assertFalse($waiting['due']);
        $this->assertNotNull($waiting['next_at']);
    }

    public function testFailedAutomaticAttemptPostponesTheNextDueRun(): void
    {
        $service = new DatabaseBackupService($this->tempDir);
        $service->saveSettings([
            'auto_enabled'   => true,
            'auto_frequency' => 'daily',
            'retention'      => 10,
        ]);

        $settingsFile = $this->tempDir . DIRECTORY_SEPARATOR . 'settings.json';
        $settings     = json_decode((string) file_get_contents($settingsFile), true);
        $settings['last_auto_attempt_at'] = gmdate('c');
        file_put_contents($settingsFile, json_encode($settings, JSON_PRETTY_PRINT));

        $schedule = $service->autoSchedule();
        $this->assertFalse($schedule['due']);
        $this->assertNotNull($schedule['last_attempt_at']);
        $this->assertNotNull($schedule['next_at']);
    }

    public function testRestoreRejectsAFileThatIsNotAZipArchive(): void
    {
        $service = new DatabaseBackupService($this->tempDir);
        $bad     = $this->tempDir . DIRECTORY_SEPARATOR . 'not-a-backup.zip';

        file_put_contents($bad, 'This is not a ZIP archive.');

        $result = $service->restoreFromZip($bad, 'not-a-backup.zip', 'Test Administrator');

        $this->assertFalse($result['ok']);
        $this->assertStringContainsString('not a valid ZIP', (string) $result['message']);
        $this->assertStringContainsString('No safety backup was available', (string) $result['detail']);
    }

    public function testByteAndSourceLabels(): void
    {
        $this->assertSame('512 B', DatabaseBackupService::bytesLabel(512));
        $this->assertSame('1.0 KB', DatabaseBackupService::bytesLabel(1024));
        $this->assertSame('1.0 MB', DatabaseBackupService::bytesLabel(1_048_576));
        $this->assertSame('1.00 GB', DatabaseBackupService::bytesLabel(1_073_741_824));

        $this->assertSame('Manual', DatabaseBackupService::sourceLabel('manual'));
        $this->assertSame('Automatic', DatabaseBackupService::sourceLabel('auto'));
        $this->assertSame('Before restore', DatabaseBackupService::sourceLabel('pre-restore'));
        $this->assertSame('Command line', DatabaseBackupService::sourceLabel('cli'));
        $this->assertSame('Unrecognised', DatabaseBackupService::sourceLabel('something-else'));
    }
}
