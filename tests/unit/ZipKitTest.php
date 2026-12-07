<?php

namespace Tests\Unit;

use App\Libraries\ZipKit;
use CodeIgniter\Test\CIUnitTestCase;
use RuntimeException;

/**
 * Exercises the dependency-free ZIP writer/reader used by the backup tool.
 *
 * @internal
 */
final class ZipKitTest extends CIUnitTestCase
{
    /** @var list<string> */
    private array $tempDirs = [];

    protected function tearDown(): void
    {
        foreach ($this->tempDirs as $dir) {
            foreach (glob($dir . DIRECTORY_SEPARATOR . '*') ?: [] as $file) {
                @unlink($file);
            }

            @rmdir($dir);
        }

        $this->tempDirs = [];

        parent::tearDown();
    }

    public function testCreateReadAndExtractRoundTripAcrossChunks(): void
    {
        $dir      = $this->tempDir();
        $sqlPath  = $dir . DIRECTORY_SEPARATOR . 'source.sql';
        $manifest = $dir . DIRECTORY_SEPARATOR . 'source.json';
        $zipPath  = $dir . DIRECTORY_SEPARATOR . 'backup.zip';
        $outPath  = $dir . DIRECTORY_SEPARATOR . 'out.sql';

        // Cross the 1 MB streaming chunk boundary so the writer, reader and
        // extractor all exercise their loop paths.
        $sql = str_repeat("INSERT INTO violations (id) VALUES (1);\n", 45_000);
        $sql .= "-- Dump completed\n";

        file_put_contents($sqlPath, $sql);
        file_put_contents($manifest, '{"format":"test","tables":1}');

        $kit = new ZipKit();
        $kit->create($zipPath, [
            'database.sql'  => $sqlPath,
            'manifest.json' => $manifest,
        ]);

        $this->assertFileExists($zipPath);

        $entries = $kit->entries($zipPath);

        $this->assertSame(['database.sql', 'manifest.json'], array_keys($entries));
        $this->assertSame(strlen($sql), $entries['database.sql']['uncompressed']);
        $this->assertSame(hash('sha256', $sql), hash_file('sha256', $sqlPath));
        $this->assertSame('{"format":"test","tables":1}', $kit->read($zipPath, 'manifest.json'));

        $result = $kit->extract($zipPath, 'database.sql', $outPath, 8 * 1024 * 1024);

        $this->assertSame(strlen($sql), $result['bytes']);
        $this->assertSame(hash('sha256', $sql), $result['sha256']);
        $this->assertSame($sql, file_get_contents($outPath));
    }

    public function testCreateRejectsTraversalEntryNames(): void
    {
        $dir     = $this->tempDir();
        $source  = $dir . DIRECTORY_SEPARATOR . 'source.sql';
        $zipPath = $dir . DIRECTORY_SEPARATOR . 'unsafe.zip';

        file_put_contents($source, 'SELECT 1;');

        $kit = new ZipKit();

        try {
            $kit->create($zipPath, ['../outside.sql' => $source]);
            $this->fail('A traversal entry name should have been rejected.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('unsafe file name', $e->getMessage());
        }

        $this->assertFileDoesNotExist($zipPath);
    }

    public function testExtractRefusesAnEntryLargerThanTheCallersLimit(): void
    {
        $dir     = $this->tempDir();
        $source  = $dir . DIRECTORY_SEPARATOR . 'source.sql';
        $zipPath = $dir . DIRECTORY_SEPARATOR . 'backup.zip';
        $outPath = $dir . DIRECTORY_SEPARATOR . 'out.sql';

        file_put_contents($source, str_repeat('x', 4096));

        $kit = new ZipKit();
        $kit->create($zipPath, ['database.sql' => $source]);

        try {
            $kit->extract($zipPath, 'database.sql', $outPath, 128);
            $this->fail('An oversized entry should have been rejected.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('too large', $e->getMessage());
        }

        $this->assertFileDoesNotExist($outPath);
    }

    private function tempDir(): string
    {
        $dir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'traffic-zipkit-' . bin2hex(random_bytes(6));

        if (! mkdir($dir, 0700, true) && ! is_dir($dir)) {
            $this->fail('Could not create the ZIP test directory.');
        }

        $this->tempDirs[] = $dir;

        return $dir;
    }
}
