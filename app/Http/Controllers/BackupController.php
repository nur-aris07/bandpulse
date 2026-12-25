<?php

namespace App\Http\Controllers;

use App\Http\Requests\RestoreBackupRequest;
use App\Services\SqliteBackupService;
use Illuminate\Http\RedirectResponse;
use RuntimeException;

class BackupController extends Controller
{
    public function create(SqliteBackupService $backupService): RedirectResponse
    {
        try {
            $result = $backupService->createBackup('bandpulse');
        } catch (RuntimeException $exception) {
            return back()->withErrors(['backup' => $exception->getMessage()]);
        }

        return back()->with('status', "Backup SQLite berhasil dibuat: {$result['filename']}");
    }

    public function restore(RestoreBackupRequest $request, SqliteBackupService $backupService): RedirectResponse
    {
        try {
            $result = $backupService->restoreBackup($request->validated('filename'));
        } catch (RuntimeException $exception) {
            return back()->withErrors(['backup' => $exception->getMessage()]);
        }

        return back()->with(
            'status',
            "Database berhasil dipulihkan dari {$result['restored_from']}. Safety snapshot tersimpan di {$result['safety_snapshot']}.",
        );
    }
}
