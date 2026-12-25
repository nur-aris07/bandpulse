<?php

namespace Tests\Feature;

use App\Actions\Cycles\CreateCycleWithRotationAction;
use App\Models\SpeakingAttempt;
use App\Models\WritingAttempt;
use App\Services\DiagnosticReportService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class BandPulseCoreWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_returns_ok_on_fresh_database(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('BandPulse');
        $response->assertSee('Start New Cycle');
    }

    public function test_cycle_creation_initializes_stage_0_and_enforces_single_active_cycle(): void
    {
        $this->seed(DatabaseSeeder::class);

        $action = app(CreateCycleWithRotationAction::class);
        $cycle = $action->execute('Baseline Test');

        $this->assertSame(0, $cycle->current_stage);
        $this->assertCount(9, $cycle->stage0Checklists);
        $this->assertCount(7, $cycle->stageLogs);
        $this->assertCount(8, $cycle->academicReadinessItems);
        $this->assertCount(10, $cycle->grammarVocabularyMappings);
        $this->assertTrue($cycle->grammarVocabularyMappings->every(fn ($m) => $m->status === 'belum_terukur'));

        $this->expectException(\RuntimeException::class);
        $action->execute('Second Active Cycle');
    }

    public function test_locked_stage_redirects_back_to_current_stage(): void
    {
        $this->seed(DatabaseSeeder::class);
        $cycle = app(CreateCycleWithRotationAction::class)->execute('Lock Test');

        $response = $this->get(route('stages.show', [$cycle, 4]));

        $response->assertRedirect(route('stages.show', [$cycle, 0]));
    }

    public function test_raw_answer_and_raw_transcript_are_preserved_verbatim_without_trim_or_null_conversion(): void
    {
        $this->seed(DatabaseSeeder::class);
        $cycle = app(CreateCycleWithRotationAction::class)->execute('Zero Mutation');
        $cycle->update(['current_stage' => 5]);

        $rawEssay = "  Leading spaces\n\nUmm,  kept as-is  ";
        $rawTranscript = '   uh... wait,  I mean...  ';

        $this->postJson(route('stages.autosave', [$cycle, 4]), [
            'task_type' => 'task_1',
            'raw_answer' => $rawEssay,
        ])->assertOk();

        $savedEssay = WritingAttempt::query()
            ->where('cycle_id', $cycle->id)
            ->where('task_type', 'task_1')
            ->firstOrFail();

        $this->assertSame($rawEssay, $savedEssay->raw_answer);

        $this->postJson(route('stages.autosave', [$cycle, 5]), [
            'part_number' => 1,
            'raw_transcript' => $rawTranscript,
        ])->assertOk();

        $savedTranscript = SpeakingAttempt::query()
            ->where('cycle_id', $cycle->id)
            ->where('part_number', 1)
            ->firstOrFail();

        $this->assertSame($rawTranscript, $savedTranscript->raw_transcript);
        $this->assertSame('partial_transcript_only', $savedTranscript->band_status);

        $this->postJson(route('stages.autosave', [$cycle, 4]), [
            'task_type' => 'task_2',
            'raw_answer' => '',
        ])->assertOk();

        $emptyEssay = WritingAttempt::query()
            ->where('cycle_id', $cycle->id)
            ->where('task_type', 'task_2')
            ->firstOrFail();

        $this->assertSame('', $emptyEssay->raw_answer);
    }

    public function test_override_band_requires_non_empty_reason_in_http_and_sqlite_check(): void
    {
        $this->seed(DatabaseSeeder::class);
        $cycle = app(CreateCycleWithRotationAction::class)->execute('Override Guard');
        $cycle->update(['current_stage' => 2]);

        $this->post(route('stages.complete', [$cycle, 2]), [
            'correct_count' => 26,
            'wrong_count' => 14,
            'unanswered_count' => 0,
            'override_band' => 7.0,
            'override_reason' => '   ',
        ])->assertSessionHasErrors('override_reason');

        $this->expectException(QueryException::class);
        DB::table('listening_reading_results')->insert([
            'cycle_id' => $cycle->id,
            'skill' => 'listening',
            'correct_count' => 26,
            'wrong_count' => 14,
            'unanswered_count' => 0,
            'override_band' => 7.0,
            'override_reason' => '   ',
        ]);
    }

    public function test_speaking_guardrail_check_blocks_verified_without_audio_or_human_review(): void
    {
        $this->seed(DatabaseSeeder::class);
        $cycle = app(CreateCycleWithRotationAction::class)->execute('Speaking Guard');

        $this->expectException(QueryException::class);
        DB::table('speaking_attempts')->insert([
            'cycle_id' => $cycle->id,
            'part_number' => 1,
            'raw_transcript' => 'uh test transcript',
            'has_audio_evidence' => 0,
            'has_human_review' => 0,
            'band_status' => 'verified',
        ]);
    }

    public function test_report_generation_preserves_belum_terukur_and_custom_notes_and_exports(): void
    {
        $this->seed(DatabaseSeeder::class);
        $cycle = app(CreateCycleWithRotationAction::class)->execute('Report Test');
        $cycle->update(['current_stage' => 7]);

        $reportService = app(DiagnosticReportService::class);
        $report = $reportService->generate($cycle, markCycleCompleted: false);

        $this->assertNull($report->estimated_speaking_band);
        $this->assertSame('belum_terukur', $report->grammar_mapping_json[0]['status']);

        $this->put(route('reports.notes.update', $cycle), [
            'custom_notes' => 'Fokus latihan listening part 3 minggu depan.',
        ])->assertRedirect();

        $regenerated = $reportService->generate($cycle->fresh(), markCycleCompleted: false);
        $this->assertSame('Fokus latihan listening part 3 minggu depan.', $regenerated->custom_notes);

        $this->get(route('reports.export', [$cycle, 'md']))
            ->assertOk()
            ->assertHeader('Content-Type', 'text/markdown; charset=UTF-8');

        $this->get(route('reports.export', [$cycle, 'json']))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/json; charset=UTF-8');
    }

    public function test_rotation_avoids_repeating_previous_cycle_sets(): void
    {
        $this->seed(DatabaseSeeder::class);
        $action = app(CreateCycleWithRotationAction::class);

        $cycle1 = $action->execute('Cycle 1');
        $cycle1SetIds = $cycle1->questionAssignments()->pluck('set_id', 'skill')->all();
        $cycle1->update(['status' => 'completed']);

        $cycle2 = $action->execute('Cycle 2');
        $cycle2SetIds = $cycle2->questionAssignments()->pluck('set_id', 'skill')->all();

        foreach ($cycle1SetIds as $skill => $setId) {
            $this->assertNotSame($setId, $cycle2SetIds[$skill], "Skill {$skill} repeated set in consecutive cycle.");
        }
    }
}
