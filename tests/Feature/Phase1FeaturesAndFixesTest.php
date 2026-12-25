<?php

namespace Tests\Feature;

use App\Actions\Cycles\CreateCycleWithRotationAction;
use App\Services\DiagnosticReportService;
use App\Services\SqliteBackupService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class Phase1FeaturesAndFixesTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_stages_render_200_without_errors_variable_shadowing(): void
    {
        $this->seed(DatabaseSeeder::class);
        $cycle = app(CreateCycleWithRotationAction::class)->execute('Stage Render Test');
        $cycle->update(['current_stage' => 6]);

        foreach (range(0, 6) as $stage) {
            $this->get(route('stages.show', [$cycle, $stage]))
                ->assertOk();
        }
    }

    public function test_maintenance_gate_returns_503_when_restore_lock_is_active(): void
    {
        $backupService = app(SqliteBackupService::class);
        $lockPath = $backupService->lockFilePath();
        File::put($lockPath, json_encode(['job_id' => 'test-lock', 'started_at' => now()->toIso8601String()]));

        try {
            $this->get('/')
                ->assertStatus(503)
                ->assertHeader('Retry-After', '3');

            DB::enableQueryLog();
            $this->get(route('backups.restore.status'))
                ->assertOk()
                ->assertJsonStructure(['state', 'step', 'job_id']);
            $this->assertCount(0, DB::getQueryLog());
        } finally {
            @unlink($lockPath);
        }
    }

    public function test_restore_rejects_database_session_driver(): void
    {
        config(['session.driver' => 'database']);

        $this->postJson(route('backups.restore'), [
            'filename' => 'bandpulse-test.sqlite',
        ])->assertStatus(422);
    }

    public function test_stage1_dual_mode_components_and_overall_only(): void
    {
        $this->seed(DatabaseSeeder::class);
        $cycle = app(CreateCycleWithRotationAction::class)->execute('Dual Mode EF SET');
        $cycle->update(['current_stage' => 1]);

        $this->post(route('stages.complete', [$cycle, 1]), [
            'input_mode' => 'components',
            'listening_score' => 60,
            'reading_score' => 64,
            'writing_score' => 56,
            'speaking_score' => 60,
            'overall_score' => 10,
        ])->assertRedirect();

        $efset = $cycle->fresh()->efsetResult;
        $this->assertSame(60.0, $efset->overall_score);
        $this->assertSame('B2', $efset->overall_cefr);

        $this->post(route('stages.complete', [$cycle, 1]), [
            'input_mode' => 'overall_only',
            'overall_score' => 68,
            'listening_score' => 20,
        ])->assertRedirect();

        $efset2 = $cycle->fresh()->efsetResult;
        $this->assertSame(68.0, $efset2->overall_score);
        $this->assertSame('C1', $efset2->overall_cefr);
        $this->assertNull($efset2->listening_score);
    }

    public function test_stage7_cannot_be_completed_when_core_stages_are_incomplete(): void
    {
        $this->seed(DatabaseSeeder::class);
        $cycle = app(CreateCycleWithRotationAction::class)->execute('Stage 7 Guard');
        $cycle->stage0Checklists()->update(['is_checked' => true]);
        $cycle->stageLogs()->where('stage_number', 1)->update(['status' => 'completed']);
        $cycle->update(['current_stage' => 2]);

        app(DiagnosticReportService::class)->generate($cycle, markCycleCompleted: true);

        $cycle = $cycle->fresh(['stageLogs', 'stage0Checklists']);
        $stage7 = $cycle->stageLogs->firstWhere('stage_number', 7);

        $this->assertNotSame('completed', $stage7->status);
        $this->assertSame(2, $cycle->current_stage);
        $this->assertSame(1, $cycle->completedStagesCount());
        $this->assertSame(2, $cycle->nextActionableStage());
        $this->assertSame('in_progress', $cycle->status);
    }

    public function test_brand_assets_decimals_external_actions_and_docs_render_cleanly(): void
    {
        $this->seed(DatabaseSeeder::class);
        $cycle = app(CreateCycleWithRotationAction::class)->execute('UI Polish Test');
        $cycle->update(['current_stage' => 3]);

        $this->get('/')
            ->assertOk()
            ->assertSee('images/brand/bandpulse-app-icon-squircle.png', false)
            ->assertSee('images/brand/bandpulse-primary-brandmark-dark.webp', false)
            ->assertDontSee('images/brand/bandpulse-logo-mark-only.svg', false)
            ->assertSee('value="6.5"', false)
            ->assertSee(route('docs.index'), false);

        $this->get(route('stages.show', [$cycle, 1]))
            ->assertOk()
            ->assertSee('efset.org', false);

        $this->get(route('stages.show', [$cycle, 2]))
            ->assertOk()
            ->assertDontSee('Terugaskan');

        $this->get(route('docs.index'))
            ->assertOk()
            ->assertSee('Panduan Pengguna Baru')
            ->assertSee('Refresher Cepat')
            ->assertSee('Catatan Teknis &amp; Operator', false)
            ->assertSee('L01')
            ->assertSee('R01');
    }
}
