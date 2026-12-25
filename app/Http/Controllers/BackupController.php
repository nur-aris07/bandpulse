<?php

namespace App\Http\Controllers;

use App\Http\Requests\RestoreBackupRequest;
use App\Services\SqliteBackupService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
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

    public function restore(RestoreBackupRequest $request, SqliteBackupService $backupService): JsonResponse|RedirectResponse
    {
        if (config('session.driver') === 'database' || config('cache.default') === 'database') {
            $message = 'Restore memerlukan SESSION_DRIVER dan CACHE_STORE non-database (gunakan file atau cookie).';
            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 422);
            }

            return back()->withErrors(['backup' => $message]);
        }

        if ($backupService->isRestoreLocked()) {
            $message = 'Proses restore SQLite lain sedang berlangsung.';
            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 409);
            }

            return back()->withErrors(['backup' => $message]);
        }

        $filename = (string) $request->validated('filename');

        try {
            $backupService->resolveAndValidateBackupPath($filename);
        } catch (RuntimeException $exception) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $exception->getMessage()], 422);
            }

            return back()->withErrors(['backup' => $exception->getMessage()]);
        }

        $jobId = (string) Str::ulid();
        $backupService->writeRestoreStatus([
            'state' => 'queued',
            'step' => 'spawning_worker',
            'job_id' => $jobId,
            'restored_from' => $filename,
        ]);

        $this->spawnRestoreWorker($filename, $jobId);

        if ($request->expectsJson()) {
            return response()->json([
                'job_id' => $jobId,
                'status' => 'queued',
                'status_url' => route('backups.restore.status'),
            ], 202);
        }

        return back()->with('status', "Restore dijadwalkan dari {$filename}. Pantau status pemulihan sebelum memuat ulang halaman.");
    }

    public function status(SqliteBackupService $backupService): JsonResponse
    {
        return response()->json($backupService->readRestoreStatus(), 200, [
            'Cache-Control' => 'no-store',
        ]);
    }

    private function spawnRestoreWorker(string $filename, string $jobId): void
    {
        $artisan = base_path('artisan');
        $php = PHP_BINARY;

        if (PHP_OS_FAMILY === 'Windows') {
            $command = sprintf(
                'start /B "" %s %s bandpulse:restore-sqlite %s --job=%s > NUL 2>&1',
                escapeshellarg($php),
                escapeshellarg($artisan),
                escapeshellarg($filename),
                escapeshellarg($jobId),
            );
            $handle = popen($command, 'r');
            if (is_resource($handle)) {
                pclose($handle);
            }

            return;
        }

        $command = sprintf(
            '%s %s bandpulse:restore-sqlite %s --job=%s > /dev/null 2>&1 &',
            escapeshellarg($php),
            escapeshellarg($artisan),
            escapeshellarg($filename),
            escapeshellarg($jobId),
        );
        exec($command);
    }
}
