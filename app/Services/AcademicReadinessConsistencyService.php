<?php

namespace App\Services;

use App\Models\AssessmentCycle;

class AcademicReadinessConsistencyService
{
    public function __construct(
        private readonly BandCalculatorService $calculator,
    ) {}

    /**
     * Returns non-blocking calibration warnings keyed by indicator_key.
     *
     * @return array<string, array<int, string>>
     */
    public function inspect(AssessmentCycle $cycle): array
    {
        $cycle->loadMissing([
            'academicReadinessItems',
            'errorItems',
            'listeningReadingResults',
            'writingAttempts',
            'speakingAttempts',
        ]);

        $meta = config('bandpulse.academic_indicators_meta', []);
        $academicErrorCounts = $cycle->errorItems
            ->where('skill', 'academic')
            ->groupBy('error_code')
            ->map->count()
            ->all();

        $listeningBand = $cycle->listeningReadingResults->firstWhere('skill', 'listening')?->effectiveBand();
        $readingBand = $cycle->listeningReadingResults->firstWhere('skill', 'reading')?->effectiveBand();
        $writingBand = $this->calculator->calculateWritingComposite(
            $cycle->writingAttempts->firstWhere('task_type', 'task_1'),
            $cycle->writingAttempts->firstWhere('task_type', 'task_2'),
        );
        $hasPartialSpeaking = $cycle->speakingAttempts->isEmpty()
            || $cycle->speakingAttempts->contains(fn ($a): bool => $a->band_status === 'partial_transcript_only');

        $warnings = [];

        foreach ($cycle->academicReadinessItems as $item) {
            if ($item->score_1_to_5 === null || $item->score_1_to_5 < 4) {
                continue;
            }

            $itemMeta = $meta[$item->indicator_key] ?? null;
            if (! $itemMeta) {
                continue;
            }

            $itemWarnings = [];

            foreach ($itemMeta['error_codes'] ?? [] as $code) {
                $count = $academicErrorCounts[$code] ?? 0;
                if ($count > 0) {
                    $itemWarnings[] = "Skor {$item->score_1_to_5}/5 tercatat bersamaan dengan {$count} error akademik ({$code}).";
                }
            }

            $skillCheck = $itemMeta['skill_check'] ?? null;
            if ($skillCheck === 'listening' && $listeningBand !== null && $listeningBand < 5.5) {
                $itemWarnings[] = "Band Listening Stage 2 saat ini ({$listeningBand}) di bawah 5.5.";
            }
            if ($skillCheck === 'reading' && $readingBand !== null && $readingBand < 5.5) {
                $itemWarnings[] = "Band Reading Stage 3 saat ini ({$readingBand}) di bawah 5.5.";
            }
            if ($skillCheck === 'writing' && $writingBand !== null && $writingBand < 5.5) {
                $itemWarnings[] = "Band komposit Writing Stage 4 saat ini ({$writingBand}) di bawah 5.5.";
            }
            if ($skillCheck === 'speaking' && $hasPartialSpeaking) {
                $itemWarnings[] = 'Stage 5 Speaking belum memiliki bukti audio/review evaluator (partial_transcript_only).';
            }

            if ($itemWarnings !== []) {
                $warnings[$item->indicator_key] = $itemWarnings;
            }
        }

        return $warnings;
    }
}
