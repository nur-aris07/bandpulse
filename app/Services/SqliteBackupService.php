<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use PDO;
use RuntimeException;
use Throwable;

class SqliteBackupService
{
    private const LOCK_STALE_SECONDS = 120;

    public function backupDirectory(): string
    {
        $relative = (string) config('bandpulse.storage.backups_dir', 'bandpulse/backups');
        $path = storage_path('app/private/'.$relative);

        if (! File::isDirectory($path)) {
            File::makeDirectory($path, 0755, true);
        }

        return $path;
    }

    public function lockFilePath(): string
    {
        return storage_path('framework/bandpulse-restore.lock');
    }

    public function statusFilePath(): string
    {
        return storage_path('framework/bandpulse-restore-status.json');
    }

    public function isRestoreLocked(): bool
    {
        $lockPath = $this->lockFilePath();
        if (! is_file($lockPath)) {
            return false;
        }

        $age = time() - (int) filemtime($lockPath);
        if ($age > self::LOCK_STALE_SECONDS) {
            @unlink($lockPath);
            $this->writeRestoreStatus([
                'state' => 'failed',
                'step' => 'stale_lock_cleared',
                'error' => 'Proses restore sebelumnya melebihi batas waktu dan lock telah dibersihkan.',
            ]);

            return false;
        }

        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function readRestoreStatus(): array
    {
        $path = $this->statusFilePath();
        if (! is_file($path)) {
            return [
                'state' => 'idle',
                'step' => null,
                'job_id' => null,
                'restored_from' => null,
                'safety_snapshot' => null,
                'error' => null,
                'updated_at' => null,
            ];
        }

        $decoded = json_decode((string) file_get_contents($path), true);

        return is_array($decoded) ? $decoded : ['state' => 'idle'];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function writeRestoreStatus(array $data): void
    {
        $payload = array_merge([
            'state' => 'idle',
            'step' => null,
            'job_id' => null,
            'restored_from' => null,
            'safety_snapshot' => null,
            'error' => null,
        ], $data, [
            'updated_at' => now()->toIso8601String(),
        ]);

        $path = $this->statusFilePath();
        $dir = dirname($path);
        if (! is_dir($dir)) {
            File::makeDirectory($dir, 0755, true);
        }

        $tmp = $path.'.tmp';
        file_put_contents($tmp, json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        @rename($tmp, $path);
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

    public function resolveAndValidateBackupPath(string $filename): string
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

        return $candidate;
    }

    /**
     * Atomically restores a SQLite backup with lock, safety snapshot, WAL checkpoint, quarantine, and rollback.
     *
     * @return array{restored_from: string, safety_snapshot: string}
     */
    public function restoreBackup(string $filename, ?string $jobId = null): array
    {
        $jobId = $jobId ?: (string) Str::ulid();
        $candidate = $this->resolveAndValidateBackupPath($filename);

        $databasePath = (string) config('database.connections.sqlite.database');
        if ($databasePath === ':memory:') {
            throw new RuntimeException('Restore tidak didukung untuk koneksi SQLite in-memory.');
        }

        $lockHandle = $this->acquireLock($jobId);
        $quarantinePath = null;
        $incomingPath = null;

        try {
            $this->writeRestoreStatus([
                'state' => 'running',
                'step' => 'snapshot_and_checkpoint',
                'job_id' => $jobId,
                'restored_from' => $filename,
            ]);

            $safety = $this->createBackup('pre-restore');
            DB::connection('sqlite')->statement('PRAGMA wal_checkpoint(TRUNCATE);');

            $this->writeRestoreStatus([
                'state' => 'running',
                'step' => 'disconnect_and_swap',
                'job_id' => $jobId,
                'restored_from' => $filename,
                'safety_snapshot' => $safety['filename'],
            ]);

            DB::disconnect('sqlite');
            DB::purge('sqlite');
            gc_collect_cycles();

            $quarantinePath = "{$databasePath}.quarantine-{$jobId}";
            $incomingPath = "{$databasePath}.incoming-{$jobId}";

            if (! copy($candidate, $incomingPath)) {
                throw new RuntimeException('Gagal menyalin kandidat backup sementara.');
            }

            if (is_file($databasePath)) {
                $this->renameWithRetry($databasePath, $quarantinePath);
            }

            $this->deleteSidecars($databasePath);
            $this->renameWithRetry($incomingPath, $databasePath);
            $incomingPath = null;

            $this->assertValidSqliteFile($databasePath);
            $this->applyRuntimePragmas($databasePath);

            if ($quarantinePath !== null && is_file($quarantinePath)) {
                @unlink($quarantinePath);
            }

            $this->writeRestoreStatus([
                'state' => 'completed',
                'step' => 'done',
                'job_id' => $jobId,
                'restored_from' => $filename,
                'safety_snapshot' => $safety['filename'],
            ]);

            return [
                'restored_from' => $filename,
                'safety_snapshot' => $safety['filename'],
            ];
        } catch (Throwable $exception) {
            if ($incomingPath !== null && is_file($incomingPath)) {
                @unlink($incomingPath);
            }

            if ($quarantinePath !== null && is_file($quarantinePath)) {
                $this->deleteSidecars($databasePath);
                @rename($quarantinePath, $databasePath);
            }

            $this->writeRestoreStatus([
                'state' => 'failed',
                'step' => 'rolled_back',
                'job_id' => $jobId,
                'restored_from' => $filename,
                'error' => $exception->getMessage(),
            ]);

            throw $exception;
        } finally {
            if (is_resource($lockHandle)) {
                fclose($lockHandle);
            }
            @unlink($this->lockFilePath());
        }
    }

    /**
     * @return resource
     */
    private function acquireLock(string $jobId)
    {
        $lockPath = $this->lockFilePath();
        $dir = dirname($lockPath);
        if (! is_dir($dir)) {
            File::makeDirectory($dir, 0755, true);
        }

        if ($this->isRestoreLocked()) {
            throw new RuntimeException('Proses restore SQLite lain sedang berjalan.');
        }

        $handle = @fopen($lockPath, 'x');
        if ($handle === false) {
            throw new RuntimeException('Tidak dapat membuat lock restore SQLite.');
        }

        fwrite($handle, (string) json_encode([
            'job_id' => $jobId,
            'pid' => getmypid(),
            'started_at' => now()->toIso8601String(),
        ]));
        fflush($handle);

        return $handle;
    }

    private function renameWithRetry(string $from, string $to): void
    {
        $lastError = null;
        for ($attempt = 0; $attempt < 5; $attempt++) {
            if (@rename($from, $to)) {
                return;
            }
            $lastError = "Percobaan rename gagal ({$attempt}) dari {$from} ke {$to}.";
            usleep(200000);
        }

        throw new RuntimeException($lastError ?? 'Gagal memindahkan file database.');
    }

    private function deleteSidecars(string $databasePath): void
    {
        foreach (['-wal', '-shm'] as $suffix) {
            $sidecar = $databasePath.$suffix;
            if (is_file($sidecar)) {
                @unlink($sidecar);
            }
        }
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

    private function applyRuntimePragmas(string $path): void
    {
        $pdo = new PDO("sqlite:{$path}");
        $pdo->exec('PRAGMA foreign_keys = ON;');
        $pdo->exec('PRAGMA journal_mode = WAL;');
        $pdo->exec('PRAGMA busy_timeout = 5000;');
        $pdo = null;
    }
}
