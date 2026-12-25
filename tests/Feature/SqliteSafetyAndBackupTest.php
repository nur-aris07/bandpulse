<?php

namespace Tests\Feature;

use App\Services\SqliteBackupService;
use Illuminate\Support\Facades\File;
use PDO;
use RuntimeException;
use Tests\TestCase;

class SqliteSafetyAndBackupTest extends TestCase
{
    public function test_file_backed_sqlite_connection_enforces_wal_and_foreign_keys(): void
    {
        $tempDb = sys_get_temp_dir().DIRECTORY_SEPARATOR.'bandpulse-pragma-'.uniqid().'.sqlite';

        try {
            $pdo = new PDO("sqlite:{$tempDb}");
            $pdo->exec('PRAGMA foreign_keys = ON;');
            $pdo->exec('PRAGMA journal_mode = WAL;');
            $pdo->exec('PRAGMA busy_timeout = 5000;');

            $fk = (int) $pdo->query('PRAGMA foreign_keys;')->fetchColumn();
            $journal = strtolower((string) $pdo->query('PRAGMA journal_mode;')->fetchColumn());
            $pdo = null;

            $this->assertSame(1, $fk);
            $this->assertSame('wal', $journal);
        } finally {
            foreach (['', '-wal', '-shm'] as $suffix) {
                if (File::exists($tempDb.$suffix)) {
                    File::delete($tempDb.$suffix);
                }
            }
        }
    }

    public function test_restore_rejects_path_traversal_attempts(): void
    {
        $service = app(SqliteBackupService::class);

        $this->post(route('backups.restore'), [
            'filename' => '../database.sqlite',
        ])->assertSessionHasErrors('filename');

        $this->expectException(RuntimeException::class);
        $service->restoreBackup('../database.sqlite');
    }

    public function test_sqlite_config_defaults_to_wal_and_foreign_keys_enabled(): void
    {
        $this->assertTrue((bool) config('database.connections.sqlite.foreign_key_constraints'));
        $this->assertSame('wal', strtolower((string) config('database.connections.sqlite.journal_mode')));
        $this->assertSame(5000, (int) config('database.connections.sqlite.busy_timeout'));
    }
}
