<?php

namespace App\Services;

use App\Models\AssessmentCycle;
use App\Models\CycleQuestionAssignment;
use App\Models\EfsetResult;
use App\Models\QuestionSet;
use App\Models\UserProfile;
use Carbon\CarbonImmutable;

class CycleRotationService
{
    /**
     * @var array<int, string>
     */
    private array $skills = ['listening', 'reading', 'writing', 'speaking', 'academic'];

    /**
     * @return array{
     *   in_cooldown: bool,
     *   days_since_last: int|null,
     *   days_remaining: int,
     *   last_taken_at: string|null,
     *   cooldown_days: int
     * }
     */
    public function checkEfsetCooldown(UserProfile $profile): array
    {
        $lastTakenAt = EfsetResult::query()
            ->whereNotNull('taken_at')
            ->max('taken_at');

        $cooldownDays = $profile->efset_cooldown_days;

        if (! $lastTakenAt) {
            return [
                'in_cooldown' => false,
                'days_since_last' => null,
                'days_remaining' => 0,
                'last_taken_at' => null,
                'cooldown_days' => $cooldownDays,
            ];
        }

        $takenDate = CarbonImmutable::parse((string) $lastTakenAt)->startOfDay();
        $daysSince = (int) $takenDate->diffInDays(CarbonImmutable::now()->startOfDay(), false);
        $daysSince = max(0, $daysSince);
        $remaining = max(0, $cooldownDays - $daysSince);

        return [
            'in_cooldown' => $remaining > 0,
            'days_since_last' => $daysSince,
            'days_remaining' => $remaining,
            'last_taken_at' => $takenDate->toDateString(),
            'cooldown_days' => $cooldownDays,
        ];
    }

    /**
     * @return array{
     *   target_cefr: string,
     *   requires_repeat_confirmation: bool,
     *   assignments: array<string, array{
     *     set: QuestionSet|null,
     *     selection_mode: string,
     *     is_repeat_fallback: bool
     *   }>
     * }
     */
    public function previewRotation(): array
    {
        $lastCycle = AssessmentCycle::query()
            ->with('efsetResult')
            ->orderByDesc('cycle_number')
            ->first();

        $lastCefr = $lastCycle?->efsetResult?->overall_cefr ?? 'B2';
        $lastAssignedSetIds = $lastCycle
            ? CycleQuestionAssignment::query()
                ->where('cycle_id', $lastCycle->id)
                ->pluck('set_id')
                ->all()
            : [];
        $allUsedSetIds = CycleQuestionAssignment::query()
            ->pluck('set_id')
            ->unique()
            ->all();

        $assignments = [];
        $requiresRepeatConfirmation = false;

        foreach ($this->skills as $skill) {
            $activeSets = QuestionSet::query()
                ->where('skill', $skill)
                ->where('is_active', true)
                ->orderBy('id')
                ->get();

            if ($activeSets->isEmpty()) {
                $assignments[$skill] = [
                    'set' => null,
                    'selection_mode' => 'rotated',
                    'is_repeat_fallback' => false,
                ];

                continue;
            }

            $neverUsed = $activeSets->whereNotIn('id', $allUsedSetIds);
            $notInLastCycle = $activeSets->whereNotIn('id', $lastAssignedSetIds);

            $selected = $neverUsed->firstWhere('cefr_level', $lastCefr);
            $mode = 'level_matched';
            $isRepeatFallback = false;

            if (! $selected && $neverUsed->isNotEmpty()) {
                $selected = $neverUsed->first();
                $mode = 'rotated';
            }

            if (! $selected && $notInLastCycle->isNotEmpty()) {
                $selected = $notInLastCycle->firstWhere('cefr_level', $lastCefr) ?? $notInLastCycle->first();
                $mode = 'rotated';
                $isRepeatFallback = true;
                $requiresRepeatConfirmation = true;
            }

            if (! $selected) {
                $selected = $activeSets->first();
                $mode = 'rotated';
                $isRepeatFallback = true;
                $requiresRepeatConfirmation = true;
            }

            $assignments[$skill] = [
                'set' => $selected,
                'selection_mode' => $mode,
                'is_repeat_fallback' => $isRepeatFallback,
            ];
        }

        return [
            'target_cefr' => $lastCefr,
            'requires_repeat_confirmation' => $requiresRepeatConfirmation,
            'assignments' => $assignments,
        ];
    }
}
