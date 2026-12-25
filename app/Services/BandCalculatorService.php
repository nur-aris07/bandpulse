<?php

namespace App\Services;

use App\Models\AcademicReadinessItem;
use App\Models\SpeakingAttempt;
use App\Models\WritingAttempt;
use Illuminate\Support\Collection;

class BandCalculatorService
{
    public function calculateEfsetOverallFromSkills(
        ?float $listening,
        ?float $reading,
        ?float $writing,
        ?float $speaking,
    ): ?float {
        if ($listening === null || $reading === null || $writing === null || $speaking === null) {
            return null;
        }

        return round(max(0.0, min(100.0, ($listening + $reading + $writing + $speaking) / 4.0)), 1);
    }

    public function mapEfsetToCefr(?float $overallScore): ?string
    {
        if ($overallScore === null) {
            return null;
        }

        $score = max(0.0, min(100.0, $overallScore));

        foreach (config('bandpulse.efset_cefr_ranges', []) as $range) {
            $meetsMin = $range['inclusive_min'] ? $score >= $range['min'] : $score > $range['min'];
            if ($meetsMin && $score <= $range['max']) {
                return (string) $range['cefr'];
            }
        }

        return 'C2';
    }

    public function convertRawScoreToBand(string $skill, int $correctCount): float
    {
        $table = config("bandpulse.ielts_conversion.{$skill}", []);
        $clamped = max(0, min(40, $correctCount));

        foreach ($table as $row) {
            if ($clamped >= $row['min'] && $clamped <= $row['max']) {
                return (float) $row['band'];
            }
        }

        return 0.0;
    }

    /**
     * Rounds to nearest 0.5 IELTS band (.25 -> .5, .75 -> next .0).
     */
    public function roundToHalfBand(float $value): float
    {
        $clamped = max(0.0, min(9.0, $value));

        return floor(($clamped * 2.0) + 0.5 + 1e-9) / 2.0;
    }

    public function calculateWritingTaskBand(?float $tr, ?float $cc, ?float $lr, ?float $gra): ?float
    {
        if ($tr === null || $cc === null || $lr === null || $gra === null) {
            return null;
        }

        return $this->roundToHalfBand(($tr + $cc + $lr + $gra) / 4.0);
    }

    public function calculateWritingComposite(?WritingAttempt $task1, ?WritingAttempt $task2): ?float
    {
        $band1 = $task1?->effectiveBand();
        $band2 = $task2?->effectiveBand();

        if ($band1 === null || $band2 === null) {
            return null;
        }

        return $this->roundToHalfBand(($band1 + ($band2 * 2.0)) / 3.0);
    }

    public function resolveSpeakingBandStatus(
        bool $hasAudioEvidence,
        bool $hasHumanReview,
        ?float $fc,
        ?float $lr,
        ?float $gra,
        ?float $p,
    ): string {
        if (! $hasAudioEvidence && ! $hasHumanReview) {
            return 'partial_transcript_only';
        }

        $allScored = $fc !== null && $lr !== null && $gra !== null && $p !== null;

        if ($hasHumanReview) {
            return $allScored ? 'verified' : 'needs_audio_review';
        }

        return $allScored ? 'estimated' : 'needs_audio_review';
    }

    /**
     * @param  Collection<int, SpeakingAttempt>  $attempts
     */
    public function calculateSpeakingComposite(Collection $attempts): ?float
    {
        if ($attempts->count() < 3) {
            return null;
        }

        $partBands = [];

        foreach ($attempts as $attempt) {
            if (! in_array($attempt->band_status, ['estimated', 'verified'], true)) {
                return null;
            }

            if (
                $attempt->score_fc !== null
                && $attempt->score_lr !== null
                && $attempt->score_gra !== null
                && $attempt->score_p !== null
            ) {
                $partBands[] = $this->roundToHalfBand(
                    ($attempt->score_fc + $attempt->score_lr + $attempt->score_gra + $attempt->score_p) / 4.0,
                );
            } elseif ($attempt->estimated_band !== null) {
                $partBands[] = $this->roundToHalfBand((float) $attempt->estimated_band);
            } else {
                return null;
            }
        }

        return $this->roundToHalfBand(array_sum($partBands) / count($partBands));
    }

    /**
     * @param  Collection<int, AcademicReadinessItem>  $items
     * @return array{average: float|null, skills_1_to_3_count: int, scored_count: int}
     */
    public function calculateAcademicReadiness(Collection $items): array
    {
        $scored = $items->filter(fn (AcademicReadinessItem $item): bool => $item->score_1_to_5 !== null);

        if ($scored->isEmpty()) {
            return [
                'average' => null,
                'skills_1_to_3_count' => 0,
                'scored_count' => 0,
            ];
        }

        $average = round((float) $scored->avg('score_1_to_5'), 2);
        $needsImprovement = $scored->filter(fn (AcademicReadinessItem $item): bool => $item->score_1_to_5 <= 3)->count();

        return [
            'average' => $average,
            'skills_1_to_3_count' => $needsImprovement,
            'scored_count' => $scored->count(),
        ];
    }

    public function calculateOverallIelts(?float $listening, ?float $reading, ?float $writing, ?float $speaking): ?float
    {
        if ($listening === null || $reading === null || $writing === null || $speaking === null) {
            return null;
        }

        return $this->roundToHalfBand(($listening + $reading + $writing + $speaking) / 4.0);
    }

    public function countWords(string $text): int
    {
        $trimmed = trim($text);
        if ($trimmed === '') {
            return 0;
        }

        $parts = preg_split('/\s+/u', $trimmed, -1, PREG_SPLIT_NO_EMPTY);

        return is_array($parts) ? count($parts) : 0;
    }
}
