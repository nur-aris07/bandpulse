<?php

namespace Tests\Feature;

use App\Actions\Cycles\CreateCycleWithRotationAction;
use App\Models\ErrorItem;
use App\Services\AcademicReadinessConsistencyService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase2RefinementsTest extends TestCase
{
    use RefreshDatabase;

    public function test_routes_use_public_ulid_and_reject_numeric_cycle_id(): void
    {
        $this->seed(DatabaseSeeder::class);
        $cycle = app(CreateCycleWithRotationAction::class)->execute('ULID Test');

        $this->assertNotEmpty($cycle->public_id);
        $url = route('stages.show', [$cycle, 0]);
        $this->assertStringContainsString($cycle->public_id, $url);

        $this->get("/cycles/{$cycle->id}/stages/0")->assertNotFound();
        $this->get($url)->assertOk();
    }

    public function test_stage6_requires_evidence_for_score_4_or_5_and_flags_consistency_warning(): void
    {
        $this->seed(DatabaseSeeder::class);
        $cycle = app(CreateCycleWithRotationAction::class)->execute('Stage 6 Test');
        $cycle->update(['current_stage' => 6]);

        $items = [];
        foreach (array_keys(config('bandpulse.academic_indicators', [])) as $key) {
            $items[$key] = ['score_1_to_5' => 4, 'task_artifact_text' => '', 'artifact_ref' => ''];
        }

        $this->post(route('stages.complete', [$cycle, 6]), ['items' => $items])
            ->assertSessionHasErrors('items.reading_comprehension.task_artifact_text');

        ErrorItem::query()->create([
            'cycle_id' => $cycle->id,
            'skill' => 'academic',
            'error_code' => 'A03',
            'category' => 'language_ability',
        ]);

        $cycle->academicReadinessItems()->where('indicator_key', 'paraphrasing')->update(['score_1_to_5' => 5]);
        $warnings = app(AcademicReadinessConsistencyService::class)->inspect($cycle->fresh());
        $this->assertArrayHasKey('paraphrasing', $warnings);
    }

    public function test_stage7_mapping_rejects_measured_count_with_belum_terukur_status(): void
    {
        $this->seed(DatabaseSeeder::class);
        $cycle = app(CreateCycleWithRotationAction::class)->execute('Stage 7 Mapping');

        $this->put(route('reports.mappings.update', $cycle), [
            'mappings' => [
                [
                    'domain' => 'grammar',
                    'component_key' => 'tenses_aspect',
                    'status' => 'belum_terukur',
                    'evidence_count' => 2,
                    'sample_notes' => 'Sample note',
                ],
            ],
        ])->assertSessionHasErrors('mappings.0.status');
    }

    public function test_toast_stack_and_confirm_modal_render_without_native_confirm(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('role="dialog"', false)
            ->assertSee('aria-modal="true"', false)
            ->assertSee('aria-live="polite"', false);

        $jsFiles = glob(resource_path('js/components/*.js')) ?: [];
        foreach ($jsFiles as $file) {
            $content = (string) file_get_contents($file);
            $this->assertStringNotContainsString('window.confirm(', $content);
            $this->assertStringNotContainsString('window.alert(', $content);
        }
    }
}
