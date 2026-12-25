<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use PDO;
use RuntimeException;

class SqliteBackupService
{
    public function backupDirectory(): string
    {
        $relative = (string) config('bandpulse.storage.backups_dir', 'bandpulse/backups');
        $path = storage_path('app/private/'.$relative);

        if (! File::isDirectory($path)) {
            File::makeDirectory($path, 0755, true);
        }

        return $path;
    }

    /**
     * @return array<int, array{filename: string, size_bytes: int, modified_at: string, sha256: string|null}>
     */
    public function listBackups(): array
    {
        $dir = $this->backupDirectory();
        $files = File::files($dir);
        $backups = [];

        foreach ($files as $file) {
            if ($file->getExtension() !== 'sqlite') {
                continue;
            }

            $checksumPath = $file->getPathname().'.sha256';
            $checksum = File::exists($checksumPath) ? trim((string) File::get($checksumPath)) : null;

            $backups[] = [
                'filename' => $file->getFilename(),
                'size_bytes' => $file->getSize(),
                'modified_at' => date('Y-m-d H:i:s', $file->getMTime()),
                'sha256' => $checksum,
            ];
        }

        usort($backups, fn (array $a, array $b): int => strcmp($b['modified_at'], $a['modified_at']));

        return $backups;
    }

    /**
     * Creates a WAL-consistent SQLite backup via VACUUM INTO.
     *
     * @return array{filename: string, path: string, sha256: string}
     */
    public function createBackup(string $prefix = 'bandpulse'): array
    {
        $dir = $this->backupDirectory();
        $timestamp = now()->format('Ymd-His');
        $filename = "{$prefix}-{$timestamp}.sqlite";
        $targetPath = $dir.DIRECTORY_SEPARATOR.$filename;

        if (File::exists($targetPath)) {
            $filename = "{$prefix}-{$timestamp}-".substr(uniqid('', true), -4).'.sqlite';
            $targetPath = $dir.DIRECTORY_SEPARATOR.$filename;
        }

        $escaped = str_replace("'", "''", $targetPath);
        DB::connection('sqlite')->statement("VACUUM INTO '{$escaped}'");

        $hash = hash_file('sha256', $targetPath);
        if ($hash === false) {
            throw new RuntimeException('Gagal menghitung checksum SHA-256 backup.');
        }

        File::put($targetPath.'.sha256', $hash);

        return [
            'filename' => $filename,
            'path' => $targetPath,
            'sha256' => $hash,
        ];
    }

    /**
     * Safely restores a SQLite backup after validating path traversal and taking a safety snapshot.
     *
     * @return array{restored_from: string, safety_snapshot: string}
     */
    public function restoreBackup(string $filename): array
    {
        if (! preg_match('/^[A-Za-z0-9._-]+\.sqlite$/', $filename)) {
            throw new RuntimeException('Nama file backup tidak valid.');
        }

        $allowedRoot = realpath($this->backupDirectory());
        $candidate = realpath($this->backupDirectory().DIRECTORY_SEPARATOR.$filename);

        if ($allowedRoot === false || $candidate === false) {
            throw new RuntimeException('File backup tidak ditemukan.');
        }

        $normalizedRoot = rtrim($allowedRoot, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR;
        if (! str_starts_with($candidate, $normalizedRoot)) {
            throw new RuntimeException('Akses path di luar direktori backup ditolak.');
        }

        $this->assertValidSqliteFile($candidate);

        $safety = $this->createBackup('pre-restore');

        $databasePath = (string) config('database.connections.sqlite.database');
        if ($databasePath === ':memory:') {
            throw new RuntimeException('Restore tidak didukung untuk koneksi SQLite in-memory.');
        }

        DB::disconnect('sqlite');

        if (! copy($candidate, $databasePath)) {
            throw new RuntimeException('Gagal menyalin file backup ke database aktif.');
        }

        foreach (['-wal', '-shm'] as $suffix) {
            $sidecar = $databasePath.$suffix;
            if (File::exists($sidecar)) {
                File::delete($sidecar);
            }
        }

        DB::reconnect('sqlite');

        return [
            'restored_from' => $filename,
            'safety_snapshot' => $safety['filename'],
        ];
    }

    private function assertValidSqliteFile(string $path): void
    {
        $pdo = new PDO("sqlite:{$path}");
        $result = $pdo->query('PRAGMA quick_check;')->fetchColumn();
        $pdo = null;

        if ($result !== 'ok') {
            throw new RuntimeException('Integritas file backup SQLite gagal diverifikasi.');
        }
    }
}
