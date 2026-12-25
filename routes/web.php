<?php

use App\Http\Controllers\BackupController;
use App\Http\Controllers\CycleController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DiagnosticReportController;
use App\Http\Controllers\DocumentationController;
use App\Http\Controllers\ProfileSettingsController;
use App\Http\Controllers\QuestionBankController;
use App\Http\Controllers\StageRunnerController;
use Illuminate\Support\Facades\Route;

Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
Route::get('/docs', [DocumentationController::class, 'index'])->name('docs.index');

Route::get('/cycles/create', [CycleController::class, 'create'])->name('cycles.create');
Route::post('/cycles', [CycleController::class, 'store'])->name('cycles.store');
Route::get('/cycles/{cycle}', [CycleController::class, 'show'])->name('cycles.show');

Route::get('/cycles/{cycle}/stages/{stage}', [StageRunnerController::class, 'show'])
    ->whereNumber('stage')
    ->name('stages.show');
Route::post('/cycles/{cycle}/stages/{stage}/autosave', [StageRunnerController::class, 'autosave'])
    ->whereNumber('stage')
    ->name('stages.autosave');
Route::post('/cycles/{cycle}/stages/{stage}/complete', [StageRunnerController::class, 'complete'])
    ->whereNumber('stage')
    ->name('stages.complete');

Route::post('/cycles/{cycle}/errors', [StageRunnerController::class, 'storeError'])->name('cycles.errors.store');
Route::delete('/cycles/{cycle}/errors/{errorItem}', [StageRunnerController::class, 'destroyError'])->name('cycles.errors.destroy');

Route::get('/cycles/{cycle}/report', [DiagnosticReportController::class, 'show'])->name('reports.show');
Route::put('/cycles/{cycle}/mappings', [DiagnosticReportController::class, 'updateMappings'])->name('reports.mappings.update');
Route::post('/cycles/{cycle}/report/generate', [DiagnosticReportController::class, 'generate'])->name('reports.generate');
Route::put('/cycles/{cycle}/report/notes', [DiagnosticReportController::class, 'updateNotes'])->name('reports.notes.update');
Route::get('/cycles/{cycle}/report/export/{format}', [DiagnosticReportController::class, 'export'])
    ->whereIn('format', ['md', 'json'])
    ->name('reports.export');

Route::get('/question-bank', [QuestionBankController::class, 'index'])->name('question-bank.index');
Route::post('/question-bank', [QuestionBankController::class, 'store'])->name('question-bank.store');
Route::put('/question-bank/{questionSet}', [QuestionBankController::class, 'update'])->name('question-bank.update');
Route::patch('/question-bank/{questionSet}/toggle', [QuestionBankController::class, 'toggle'])->name('question-bank.toggle');

Route::get('/settings', [ProfileSettingsController::class, 'index'])->name('settings.index');
Route::put('/settings/profile', [ProfileSettingsController::class, 'update'])->name('settings.profile.update');

Route::post('/backups/sqlite', [BackupController::class, 'create'])->name('backups.create');
Route::post('/backups/sqlite/restore', [BackupController::class, 'restore'])->name('backups.restore');
Route::get('/backups/sqlite/restore-status', [BackupController::class, 'status'])->name('backups.restore.status');
