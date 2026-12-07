<?php

namespace App\Libraries;

use RuntimeException;

/**
 * Minimal, dependency-free ZIP reader/writer.
 *
 * The production XAMPP build does not ship the `zip` extension, and shelling
 * out to `tar`/`Compress-Archive` for every request would make the backup tool
 * depend on the host OS. This class writes standard ZIP archives with raw
 * deflate (zlib is available because the app already gzips responses) and
 * reads only what the backup service explicitly asks for.
 *
 * It deliberately does not support encryption, ZIP64, multi-disk archives or
 * arbitrary entry paths. Backups contain exactly two small files, so refusing
 * those extra features keeps the parser small and the restore path auditable.
 */
final class ZipKit
{
    private const LOCAL_SIGNATURE   = "PK\x03\x04";
    private const CENTRAL_SIGNATURE = "PK\x01\x02";
    private const END_SIGNATURE     = "PK\x05\x06";
    private const MAX_ENTRIES       = 64;
    private const CHUNK_BYTES       = 1_048_576;

    /**
     * Create a ZIP archive from a name => absolute file path map.
     *
     * @param array<string, string> $files
     */
    public function create(string $destination, array $files): void
    {
        if ($files === []) {
            throw new RuntimeException('The archive needs at least one file.');
        }

        if (count($files) > self::MAX_ENTRIES) {
            throw new RuntimeException('The archive has too many entries.');
        }

        $directory = dirname($destination);

        if (! is_dir($directory) && ! @mkdir($directory, 0700, true) && ! is_dir($directory)) {
            throw new RuntimeException('The backup directory could not be created.');
        }

        $temporary = $destination . '.' . bin2hex(random_bytes(4)) . '.part';
        $handle    = @fopen($temporary, 'wb');

        if ($handle === false) {
            throw new RuntimeException('The archive could not be opened for writing.');
        }

        $central = [];

        try {
            foreach ($files as $entryName => $sourcePath) {
                $entryName = $this->normaliseEntryName((string) $entryName);

                if (! is_file($sourcePath) || ! is_readable($sourcePath)) {
                    throw new RuntimeException('Archive source file is missing: ' . basename($sourcePath));
                }

                $uncompressed = (int) filesize($sourcePath);

                if ($uncompressed < 0 || $uncompressed > 0xFFFFFFFF) {
                    throw new RuntimeException('Archive entries cannot be 4 GB or larger.');
                }

                [$crc, $compressedBytes, $compressedPath] = $this->compressFile($sourcePath, $directory);

                if ($compressedBytes > 0xFFFFFFFF) {
                    throw new RuntimeException('The compressed entry is too large for this ZIP format.');
                }

                $timestamp = @filemtime($sourcePath) ?: time();
                [$dosTime, $dosDate] = $this->dosTimestamp($timestamp);
                $nameBytes = strlen($entryName);
                $offset    = ftell($handle);

                if ($offset === false || $offset > 0xFFFFFFFF) {
                    throw new RuntimeException('The archive is too large for this ZIP format.');
                }

                $local = pack(
                    'VvvvvvVVVvv',
                    0x04034b50,
                    20,
                    0,
                    8,
                    $dosTime,
                    $dosDate,
                    $crc,
                    $compressedBytes,
                    $uncompressed,
                    $nameBytes,
                    0
                );

                $this->writeAll($handle, $local . $entryName);

                $compressedHandle = fopen($compressedPath, 'rb');

                if ($compressedHandle === false) {
                    @unlink($compressedPath);

                    throw new RuntimeException('The compressed entry could not be read back.');
                }

                try {
                    if (stream_copy_to_stream($compressedHandle, $handle) === false) {
                        throw new RuntimeException('The compressed entry could not be written.');
                    }
                } finally {
                    fclose($compressedHandle);
                    @unlink($compressedPath);
                }

                $central[] = [
                    'name'         => $entryName,
                    'crc'          => $crc,
                    'compressed'   => $compressedBytes,
                    'uncompressed' => $uncompressed,
                    'time'         => $dosTime,
                    'date'         => $dosDate,
                    'offset'       => $offset,
                ];
            }

            $centralStart = ftell($handle);

            if ($centralStart === false) {
                throw new RuntimeException('The archive directory could not be measured.');
            }

            foreach ($central as $entry) {
                $this->writeAll($handle, pack(
                    'VvvvvvvVVVvvvvvVV',
                    0x02014b50,
                    20,
                    20,
                    0,
                    8,
                    $entry['time'],
                    $entry['date'],
                    $entry['crc'],
                    $entry['compressed'],
                    $entry['uncompressed'],
                    strlen($entry['name']),
                    0,
                    0,
                    0,
                    0,
                    0,
                    $entry['offset']
                ) . $entry['name']);
            }

            $centralEnd = ftell($handle);

            if ($centralEnd === false) {
                throw new RuntimeException('The archive directory could not be measured.');
            }

            $centralSize = $centralEnd - $centralStart;
            $count       = count($central);

            $this->writeAll($handle, pack(
                'VvvvvVVv',
                0x06054b50,
                0,
                0,
                $count,
                $count,
                $centralSize,
                $centralStart,
                0
            ));
        } catch (\Throwable $e) {
            fclose($handle);
            @unlink($temporary);

            throw $e;
        }

        if (! fclose($handle)) {
            @unlink($temporary);

            throw new RuntimeException('The archive could not be closed.');
        }

        if (! @rename($temporary, $destination)) {
            @unlink($temporary);

            throw new RuntimeException('The archive could not be moved into the backup directory.');
        }

        @chmod($destination, 0600);
    }

    /**
     * List and validate the central directory of an archive.
     *
     * @return array<string, array{method:int, flags:int, crc:int, compressed:int, uncompressed:int, offset:int, local_name:string}>
     */
    public function entries(string $zipPath): array
    {
        if (! is_file($zipPath) || ! is_readable($zipPath)) {
            throw new RuntimeException('The archive could not be read.');
        }

        $size = (int) filesize($zipPath);

        if ($size < 22) {
            throw new RuntimeException('This is not a valid ZIP archive.');
        }

        $handle = fopen($zipPath, 'rb');

        if ($handle === false) {
            throw new RuntimeException('The archive could not be opened.');
        }

        try {
            $tailLength = min($size, 65_557);
            fseek($handle, $size - $tailLength);
            $tail = $this->readExactly($handle, $tailLength);

            $endPosition = strrpos($tail, self::END_SIGNATURE);

            if ($endPosition === false) {
                throw new RuntimeException('This is not a valid ZIP archive.');
            }

            $end = unpack(
                'Vsig/vdisk/vdirectoryDisk/ventriesHere/ventries/VdirectorySize/VdirectoryOffset/vcommentLength',
                substr($tail, $endPosition, 22)
            );

            if ($end === false || ($end['sig'] ?? 0) !== 0x06054b50) {
                throw new RuntimeException('The ZIP directory is damaged.');
            }

            if ($endPosition + 22 + $end['commentLength'] !== $tailLength) {
                throw new RuntimeException('The ZIP directory is damaged.');
            }

            if ($end['disk'] !== 0 || $end['directoryDisk'] !== 0 || $end['entriesHere'] !== $end['entries']) {
                throw new RuntimeException('Multi-disk ZIP archives are not supported.');
            }

            if ($end['entries'] > self::MAX_ENTRIES) {
                throw new RuntimeException('The archive contains too many entries.');
            }

            if ($end['entries'] === 0xFFFF
                || $end['directorySize'] === 0xFFFFFFFF
                || $end['directoryOffset'] === 0xFFFFFFFF
            ) {
                throw new RuntimeException('ZIP64 archives are not supported.');
            }

            if ($end['directoryOffset'] + $end['directorySize'] > $size) {
                throw new RuntimeException('The ZIP directory is outside the archive.');
            }

            fseek($handle, $end['directoryOffset']);

            $entries = [];

            for ($i = 0; $i < $end['entries']; $i++) {
                $header = $this->readExactly($handle, 46);
                $item   = unpack(
                    'Vsig/vmadeBy/vneeded/vflags/vmethod/vtime/vdate/Vcrc/Vcompressed/Vuncompressed/'
                    . 'vnameLength/vextraLength/vcommentLength/vdiskStart/vinternal/Vexternal/Voffset',
                    $header
                );

                if ($item === false || ($item['sig'] ?? 0) !== 0x02014b50) {
                    throw new RuntimeException('The ZIP directory contains an invalid entry.');
                }

                if ($item['nameLength'] === 0 || $item['nameLength'] > 255) {
                    throw new RuntimeException('The ZIP directory contains an invalid file name.');
                }

                $localName = $this->readExactly($handle, $item['nameLength']);
                $name      = $this->normaliseReadName($localName, $item['uncompressed']);

                if ($item['flags'] & 0x0001) {
                    throw new RuntimeException('Encrypted ZIP archives are not supported.');
                }

                if (! in_array($item['method'], [0, 8], true)) {
                    throw new RuntimeException('The archive uses an unsupported compression method.');
                }

                if ($item['compressed'] === 0xFFFFFFFF || $item['uncompressed'] === 0xFFFFFFFF) {
                    throw new RuntimeException('ZIP64 archives are not supported.');
                }

                if ($item['extraLength'] > 0) {
                    fseek($handle, $item['extraLength'], SEEK_CUR);
                }

                if ($item['commentLength'] > 0) {
                    fseek($handle, $item['commentLength'], SEEK_CUR);
                }

                // Directory records ("./", "folder/") are common in archives
                // produced by other tools. They carry no data and are ignored.
                if ($name === null) {
                    continue;
                }

                if (isset($entries[$name])) {
                    throw new RuntimeException('The archive contains duplicate entries.');
                }

                $entries[$name] = [
                    'method'       => (int) $item['method'],
                    'flags'        => (int) $item['flags'],
                    'crc'          => (int) $item['crc'],
                    'compressed'   => (int) $item['compressed'],
                    'uncompressed' => (int) $item['uncompressed'],
                    'offset'       => (int) $item['offset'],
                    'local_name'   => $localName,
                ];
            }

            return $entries;
        } finally {
            fclose($handle);
        }
    }

    /**
     * Read one entry into memory. Used only for the tiny manifest.json.
     */
    public function read(string $zipPath, string $entryName, int $maxBytes = 65_536): string
    {
        $entries = $this->entries($zipPath);

        if (! isset($entries[$entryName])) {
            throw new RuntimeException('The archive is missing ' . $entryName . '.');
        }

        $entry = $entries[$entryName];

        if ($entry['uncompressed'] > $maxBytes) {
            throw new RuntimeException('The archive entry is larger than expected.');
        }

        $stream = $this->openEntry($zipPath, $entryName, $entry);

        try {
            $contents = '';

            while (! feof($stream)) {
                $chunk = fread($stream, self::CHUNK_BYTES);

                if ($chunk === false) {
                    throw new RuntimeException('The archive entry could not be read.');
                }

                $contents .= $chunk;

                if (strlen($contents) > $maxBytes) {
                    throw new RuntimeException('The archive entry is larger than expected.');
                }
            }

            return $contents;
        } finally {
            fclose($stream);
        }
    }

    /**
     * Extract one entry to a file, verifying its size and CRC as it streams.
     *
     * @return array{bytes:int, sha256:string}
     */
    public function extract(string $zipPath, string $entryName, string $destination, int $maxBytes): array
    {
        $entries = $this->entries($zipPath);

        if (! isset($entries[$entryName])) {
            throw new RuntimeException('The archive is missing ' . $entryName . '.');
        }

        $entry = $entries[$entryName];

        if ($entry['uncompressed'] > $maxBytes) {
            throw new RuntimeException('The archive entry is too large to restore.');
        }

        $stream = $this->openEntry($zipPath, $entryName, $entry);
        $out    = fopen($destination, 'wb');

        if ($out === false) {
            fclose($stream);

            throw new RuntimeException('The extracted file could not be created.');
        }

        $crc     = hash_init('crc32b');
        $sha     = hash_init('sha256');
        $written = 0;

        try {
            while (! feof($stream)) {
                $chunk = fread($stream, self::CHUNK_BYTES);

                if ($chunk === false) {
                    throw new RuntimeException('The archive entry could not be read.');
                }

                if ($chunk === '') {
                    continue;
                }

                $written += strlen($chunk);

                if ($written > $maxBytes || $written > $entry['uncompressed']) {
                    throw new RuntimeException('The archive entry is larger than its manifest allows.');
                }

                hash_update($crc, $chunk);
                hash_update($sha, $chunk);

                $this->writeAll($out, $chunk);
            }
        } finally {
            fclose($stream);
            fclose($out);
        }

        $crcValue = unpack('N', hash_final($crc, true))[1];

        if ($written !== $entry['uncompressed'] || $crcValue !== $entry['crc']) {
            @unlink($destination);

            throw new RuntimeException('The archive entry failed its integrity check.');
        }

        return [
            'bytes'  => $written,
            'sha256' => hash_final($sha),
        ];
    }

    /**
     * @param array{method:int, flags:int, crc:int, compressed:int, uncompressed:int, offset:int, local_name:string} $entry
     *
     * @return resource
     */
    private function openEntry(string $zipPath, string $entryName, array $entry)
    {
        $handle = fopen($zipPath, 'rb');

        if ($handle === false) {
            throw new RuntimeException('The archive could not be opened.');
        }

        fseek($handle, $entry['offset']);
        $local = $this->readExactly($handle, 30);
        $head  = unpack('Vsig/vneeded/vflags/vmethod/vtime/vdate/Vcrc/Vcompressed/Vuncompressed/vnameLength/vextraLength', $local);

        if ($head === false || ($head['sig'] ?? 0) !== 0x04034b50) {
            fclose($handle);

            throw new RuntimeException('The archive contains an invalid local header.');
        }

        if ($head['nameLength'] !== strlen($entry['local_name'])) {
            fclose($handle);

            throw new RuntimeException('The archive entry name does not match its directory entry.');
        }

        $localName = $this->readExactly($handle, $head['nameLength']);

        if ($localName !== $entry['local_name']) {
            fclose($handle);

            throw new RuntimeException('The archive entry name does not match its directory entry.');
        }

        if ($head['extraLength'] > 0) {
            fseek($handle, $head['extraLength'], SEEK_CUR);
        }

        $dataStart = $entry['offset'] + 30 + $head['nameLength'] + $head['extraLength'];

        if ($dataStart + $entry['compressed'] > filesize($zipPath)) {
            fclose($handle);

            throw new RuntimeException('The archive entry runs past the end of the file.');
        }

        fseek($handle, $dataStart);

        $plain = fopen('php://temp', 'w+b');

        if ($plain === false) {
            fclose($handle);

            throw new RuntimeException('The archive entry could not be buffered.');
        }

        try {
            if ($entry['method'] === 0) {
                $remaining = $entry['compressed'];

                while ($remaining > 0) {
                    $chunk = fread($handle, min(self::CHUNK_BYTES, $remaining));

                    if ($chunk === false || $chunk === '') {
                        throw new RuntimeException('The archive entry is truncated.');
                    }

                    $remaining -= strlen($chunk);
                    $this->writeAll($plain, $chunk);
                }
            } else {
                $inflate   = inflate_init(ZLIB_ENCODING_RAW);
                $remaining = $entry['compressed'];

                while ($remaining > 0) {
                    $chunk = fread($handle, min(self::CHUNK_BYTES, $remaining));

                    if ($chunk === false || $chunk === '') {
                        throw new RuntimeException('The archive entry is truncated.');
                    }

                    $remaining -= strlen($chunk);
                    $decoded   = inflate_add($inflate, $chunk, $remaining > 0 ? ZLIB_SYNC_FLUSH : ZLIB_FINISH);

                    if ($decoded === false) {
                        throw new RuntimeException('The archive entry could not be decompressed.');
                    }

                    if ($decoded !== '') {
                        $this->writeAll($plain, $decoded);
                    }
                }
            }

            rewind($plain);

            return $plain;
        } catch (\Throwable $e) {
            fclose($plain);

            throw $e;
        } finally {
            fclose($handle);
        }
    }

    /**
     * @return array{0:int, 1:int, 2:string}
     */
    private function compressFile(string $sourcePath, string $tempDir): array
    {
        $source = fopen($sourcePath, 'rb');

        if ($source === false) {
            throw new RuntimeException('A backup source file could not be opened.');
        }

        $compressedPath = tempnam($tempDir, 'traffic-zip-');

        if ($compressedPath === false) {
            fclose($source);

            throw new RuntimeException('A temporary compression file could not be created.');
        }

        $target = fopen($compressedPath, 'wb');

        if ($target === false) {
            fclose($source);
            @unlink($compressedPath);

            throw new RuntimeException('A temporary compression file could not be opened.');
        }

        $deflate = deflate_init(ZLIB_ENCODING_RAW, ['level' => 6]);
        $crc     = hash_init('crc32b');
        $bytes   = 0;

        try {
            while (! feof($source)) {
                $chunk = fread($source, self::CHUNK_BYTES);

                if ($chunk === false) {
                    throw new RuntimeException('A backup source file could not be read.');
                }

                if ($chunk === '') {
                    continue;
                }

                hash_update($crc, $chunk);
                $encoded = deflate_add($deflate, $chunk, ZLIB_SYNC_FLUSH);

                if ($encoded === false) {
                    throw new RuntimeException('A backup file could not be compressed.');
                }

                if ($encoded !== '') {
                    $this->writeAll($target, $encoded);
                    $bytes += strlen($encoded);
                }
            }

            $tail = deflate_add($deflate, '', ZLIB_FINISH);

            if ($tail === false) {
                throw new RuntimeException('A backup file could not be compressed.');
            }

            if ($tail !== '') {
                $this->writeAll($target, $tail);
                $bytes += strlen($tail);
            }
        } catch (\Throwable $e) {
            fclose($source);
            fclose($target);
            @unlink($compressedPath);

            throw $e;
        } finally {
            if (is_resource($source)) {
                fclose($source);
            }

            if (is_resource($target)) {
                fclose($target);
            }
        }

        $crcValue = unpack('N', hash_final($crc, true))[1];

        return [$crcValue, $bytes, $compressedPath];
    }

    /**
     * @return array{0:int, 1:int}
     */
    private function dosTimestamp(int $timestamp): array
    {
        $parts = getdate($timestamp);
        $year  = max(1980, min(2107, (int) $parts['year']));

        $time = ((int) $parts['hours'] << 11) | ((int) $parts['minutes'] << 5) | ((int) $parts['seconds'] >> 1);
        $date = (($year - 1980) << 9) | ((int) $parts['mon'] << 5) | (int) $parts['mday'];

        return [$time, $date];
    }

    private function normaliseEntryName(string $name): string
    {
        $name = trim(str_replace('\\', '/', $name));

        $this->assertSafeEntryName($name);

        return $name;
    }

    /**
     * Normalise the name read from an archive. Returns null for a directory.
     */
    private function normaliseReadName(string $name, int $uncompressed): ?string
    {
        $name = str_replace('\\', '/', $name);

        while (str_starts_with($name, './')) {
            $name = substr($name, 2);
        }

        if ($name === '') {
            return null;
        }

        if (str_ends_with($name, '/')) {
            if ($uncompressed !== 0) {
                throw new RuntimeException('The ZIP archive contains an invalid directory entry.');
            }

            return null;
        }

        $this->assertSafeEntryName($name);

        return $name;
    }

    private function assertSafeEntryName(string $name): void
    {
        if ($name === ''
            || strlen($name) > 255
            || str_contains($name, "\0")
            || str_starts_with($name, '/')
            || preg_match('#(^|/)\.\.(/|$)#', $name) === 1
            || preg_match('#^[A-Za-z]:#', $name) === 1
        ) {
            throw new RuntimeException('The ZIP archive contains an unsafe file name.');
        }

        if (preg_match('/^[A-Za-z0-9._-]+$/', $name) !== 1) {
            throw new RuntimeException('The ZIP archive contains an unsupported file name.');
        }
    }

    /**
     * @param resource $handle
     */
    private function readExactly($handle, int $bytes): string
    {
        $contents = '';

        while (strlen($contents) < $bytes) {
            $chunk = fread($handle, $bytes - strlen($contents));

            if ($chunk === false || $chunk === '') {
                throw new RuntimeException('The ZIP archive ended unexpectedly.');
            }

            $contents .= $chunk;
        }

        return $contents;
    }

    /**
     * @param resource $handle
     */
    private function writeAll($handle, string $contents): void
    {
        $length  = strlen($contents);
        $written = 0;

        while ($written < $length) {
            $result = fwrite($handle, substr($contents, $written));

            if ($result === false || $result === 0) {
                throw new RuntimeException('The ZIP archive could not be written.');
            }

            $written += $result;
        }
    }
}
