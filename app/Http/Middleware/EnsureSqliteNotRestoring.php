<?php

namespace App\Http\Middleware;

use App\Services\SqliteBackupService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSqliteNotRestoring
{
    public function __construct(
        private readonly SqliteBackupService $backupService,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is('backups/sqlite/restore-status')) {
            return $next($request);
        }

        if (! $this->backupService->isRestoreLocked()) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Database sedang dalam proses pemulihan. Silakan coba beberapa saat lagi.',
                'status' => $this->backupService->readRestoreStatus(),
            ], 503, [
                'Retry-After' => '3',
                'Cache-Control' => 'no-store',
            ]);
        }

        $html = '<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
            .'<title>Memulihkan Database — BandPulse</title>'
            .'<style>body{margin:0;background:#0B1020;color:#F8FAFC;font-family:ui-sans-serif,system-ui,sans-serif;display:flex;align-items:center;justify-content:center;min-height:100vh;padding:24px;text-align:center}'
            .'.card{max-width:440px;background:#111827;border:1px solid #273249;border-radius:12px;padding:24px}</style>'
            .'</head><body><div class="card"><h1>Pemulihan Database Berlangsung</h1>'
            .'<p style="color:#94A3B8;font-size:14px">BandPulse sedang memulihkan snapshot SQLite secara aman. Halaman ini akan tersedia kembali dalam beberapa detik.</p>'
            .'</div></body></html>';

        return response($html, 503, [
            'Content-Type' => 'text/html; charset=UTF-8',
            'Retry-After' => '3',
            'Cache-Control' => 'no-store',
        ]);
    }
}
