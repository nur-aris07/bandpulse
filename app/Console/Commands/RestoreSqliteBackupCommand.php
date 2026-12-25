<?php

namespace App\Console\Commands;

use App\Services\SqliteBackupService;
use Illuminate\Console\Command;
use Throwable;

class RestoreSqliteBackupCommand extends Command
{
    protected $signature = 'bandpulse:restore-sqlite {filename : Nama file backup .sqlite di backups/} {--job= : ID job status opsional}';

    protected $description = 'Pulihkan database SQLite BandPulse secara atomik dari file backup tervalidasi';

    public function handle(SqliteBackupService $backupService): int
    {
        $filename = (string) $this->argument('filename');
        $jobId = $this->option('job') ? (string) $this->option('job') : null;

        try {
            $result = $backupService->restoreBackup($filename, $jobId);
            $this->info("Restore berhasil dari {$result['restored_from']}. Safety snapshot: {$result['safety_snapshot']}.");

            return self::SUCCESS;
        } catch (Throwable $exception) {
            $this->error("Restore gagal: {$exception->getMessage()}");

            return self::FAILURE;
        }
    }
}
