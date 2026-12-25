<?php

namespace App\Actions\Cycles;

use App\Models\AcademicReadinessItem;
use App\Models\AssessmentCycle;
use App\Models\CycleQuestionAssignment;
use App\Models\GrammarVocabularyMapping;
use App\Models\Stage0Checklist;
use App\Models\StageLog;
use App\Models\UserProfile;
use App\Services\CycleRotationService;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class CreateCycleWithRotationAction
{
    public function __construct(
        private readonly CycleRotationService $rotationService,
    ) {}

    public function execute(?string $title = null, bool $confirmRepeatRotation = false): AssessmentCycle
    {
        $profile = UserProfile::defaultProfile();

        $hasActiveCycle = AssessmentCycle::query()
            ->where('profile_id', $profile->id)
            ->where('status', 'in_progress')
            ->exists();

        if ($hasActiveCycle) {
            throw new RuntimeException('Masih ada cycle aktif (in_progress). Selesaikan atau arsipkan cycle tersebut terlebih dahulu.');
        }

        $rotation = $this->rotationService->previewRotation();

        if ($rotation['requires_repeat_confirmation'] && ! $confirmRepeatRotation) {
            throw new RuntimeException('Seluruh set soal baru untuk satu atau lebih skill telah terpakai. Centang konfirmasi rotasi ulang untuk melanjutkan.');
        }

        return DB::transaction(function () use ($profile, $title, $rotation): AssessmentCycle {
            $nextNumber = ((int) AssessmentCycle::query()->max('cycle_number')) + 1;

            $cycle = AssessmentCycle::query()->create([
                'profile_id' => $profile->id,
                'cycle_number' => $nextNumber,
                'title' => $title ?: ($nextNumber === 1 ? 'Baseline Diagnostic' : "Re-Assessment Cycle #{$nextNumber}"),
                'status' => 'in_progress',
                'current_stage' => 0,
                'target_ielts_snapshot' => $profile->target_ielts,
                'target_cefr_snapshot' => $profile->target_cefr,
                'started_at' => now()->toDateTimeString(),
            ]);

            foreach (config('bandpulse.stage0_checklist', []) as $itemKey => $itemLabel) {
                Stage0Checklist::query()->create([
                    'cycle_id' => $cycle->id,
                    'item_key' => $itemKey,
                    'item_label' => $itemLabel,
                    'is_checked' => false,
                ]);
            }

            foreach (config('bandpulse.stages', []) as $stageNumber => $meta) {
                StageLog::query()->create([
                    'cycle_id' => $cycle->id,
                    'stage_number' => (int) $stageNumber,
                    'stage_name' => $meta['name'],
                    'planned_minutes' => $meta['planned_minutes'],
                    'active_seconds' => 0,
                    'timer_remaining_seconds' => $meta['planned_minutes'] * 60,
                    'status' => 'not_started',
                ]);
            }

            foreach (config('bandpulse.academic_indicators', []) as $key => $label) {
                AcademicReadinessItem::query()->create([
                    'cycle_id' => $cycle->id,
                    'indicator_key' => $key,
                    'indicator_label' => $label,
                    'score_1_to_5' => null,
                ]);
            }

            foreach (config('bandpulse.grammar_components', []) as $key => $label) {
                GrammarVocabularyMapping::query()->create([
                    'cycle_id' => $cycle->id,
                    'domain' => 'grammar',
                    'component_key' => $key,
                    'component_label' => $label,
                    'status' => 'belum_terukur',
                    'evidence_count' => 0,
                ]);
            }

            foreach (config('bandpulse.vocabulary_components', []) as $key => $label) {
                GrammarVocabularyMapping::query()->create([
                    'cycle_id' => $cycle->id,
                    'domain' => 'vocabulary',
                    'component_key' => $key,
                    'component_label' => $label,
                    'status' => 'belum_terukur',
                    'evidence_count' => 0,
                ]);
            }

            foreach ($rotation['assignments'] as $skill => $assignment) {
                if ($assignment['set'] === null) {
                    continue;
                }

                CycleQuestionAssignment::query()->create([
                    'cycle_id' => $cycle->id,
                    'skill' => $skill,
                    'set_id' => $assignment['set']->id,
                    'selection_mode' => $assignment['selection_mode'],
                    'is_repeat_fallback' => $assignment['is_repeat_fallback'],
                    'assigned_at' => now()->toDateTimeString(),
                ]);
            }

            return $cycle;
        });
    }
}
