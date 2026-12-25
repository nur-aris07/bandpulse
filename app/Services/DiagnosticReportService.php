<?php

namespace App\Services;

use App\Models\AssessmentCycle;
use App\Models\DiagnosticReport;
use App\Models\ErrorItem;
use App\Models\GrammarVocabularyMapping;
use Illuminate\Support\Collection;

class DiagnosticReportService
{
    public function __construct(
        private readonly BandCalculatorService $calculator,
        private readonly MarkdownExportService $markdownExporter,
    ) {}

    public function generate(AssessmentCycle $cycle, bool $markCycleCompleted = true): DiagnosticReport
    {
        $cycle->load([
            'efsetResult',
            'listeningReadingResults',
            'errorItems',
            'writingAttempts',
            'speakingAttempts',
            'academicReadinessItems',
            'grammarVocabularyMappings',
            'stageLogs',
            'diagnosticReport',
        ]);

        $previousCycle = AssessmentCycle::query()
            ->with('diagnosticReport')
            ->where('cycle_number', '<', $cycle->cycle_number)
            ->where('status', 'completed')
            ->orderByDesc('cycle_number')
            ->first();

        $previousReport = $previousCycle?->diagnosticReport;

        $efset = $cycle->efsetResult;
        $listeningResult = $cycle->listeningReadingResults->firstWhere('skill', 'listening');
        $readingResult = $cycle->listeningReadingResults->firstWhere('skill', 'reading');

        $listeningBand = $listeningResult?->effectiveBand();
        $readingBand = $readingResult?->effectiveBand();

        $task1 = $cycle->writingAttempts->firstWhere('task_type', 'task_1');
        $task2 = $cycle->writingAttempts->firstWhere('task_type', 'task_2');
        $writingBand = $this->calculator->calculateWritingComposite($task1, $task2);

        $speakingAttempts = $cycle->speakingAttempts;
        $hasPartialSpeaking = $speakingAttempts->isEmpty()
            || $speakingAttempts->contains(fn ($attempt): bool => in_array($attempt->band_status, ['partial_transcript_only', 'needs_audio_review'], true));
        $speakingBand = $this->calculator->calculateSpeakingComposite($speakingAttempts);

        $overallIelts = $this->calculator->calculateOverallIelts(
            $listeningBand,
            $readingBand,
            $writingBand,
            $speakingBand,
        );

        $readiness = $this->calculator->calculateAcademicReadiness($cycle->academicReadinessItems);
        $benchmark = (float) config('bandpulse.academic_readiness_benchmark', 4.0);

        $proficiencyProfile = [
            'overall_score' => $efset?->overall_score,
            'overall_cefr' => $efset?->overall_cefr,
            'listening_score' => $efset?->listening_score,
            'reading_score' => $efset?->reading_score,
            'writing_score' => $efset?->writing_score,
            'speaking_score' => $efset?->speaking_score,
            'target_cefr' => $cycle->target_cefr_snapshot,
            'taken_at' => $efset?->taken_at,
            'completeness' => $efset && $efset->overall_score !== null ? 'complete' : 'incomplete',
        ];

        $ieltsSkillProfile = [
            'target_ielts' => $cycle->target_ielts_snapshot,
            'overall_estimated' => $overallIelts,
            'disclaimer' => 'Estimasi diagnostik — cut-score resmi dapat berbeda antarset soal.',
            'skills' => [
                'listening' => [
                    'band' => $listeningBand,
                    'raw_correct' => $listeningResult?->correct_count,
                    'is_overridden' => $listeningResult?->override_band !== null,
                    'delta_vs_prev' => $this->delta($listeningBand, data_get($previousReport?->ielts_skill_profile_json, 'skills.listening.band')),
                ],
                'reading' => [
                    'band' => $readingBand,
                    'raw_correct' => $readingResult?->correct_count,
                    'is_overridden' => $readingResult?->override_band !== null,
                    'delta_vs_prev' => $this->delta($readingBand, data_get($previousReport?->ielts_skill_profile_json, 'skills.reading.band')),
                ],
                'writing' => [
                    'band' => $writingBand,
                    'task_1_band' => $task1?->effectiveBand(),
                    'task_2_band' => $task2?->effectiveBand(),
                    'delta_vs_prev' => $this->delta($writingBand, $previousReport?->estimated_writing_band),
                ],
                'speaking' => [
                    'band' => $speakingBand,
                    'status' => $hasPartialSpeaking ? 'partial_transcript_only' : 'complete',
                    'note' => $hasPartialSpeaking
                        ? 'Sebagian/seluruh part belum memiliki bukti audio atau review evaluator manusia.'
                        : 'Seluruh part telah dinilai dengan bukti audio atau evaluator.',
                    'delta_vs_prev' => $this->delta($speakingBand, $previousReport?->estimated_speaking_band),
                ],
            ],
        ];

        $grammarMapping = $this->formatMappings(
            $cycle->grammarVocabularyMappings->where('domain', 'grammar')->values(),
        );
        $vocabularyMapping = $this->formatMappings(
            $cycle->grammarVocabularyMappings->where('domain', 'vocabulary')->values(),
        );

        $academicReadiness = [
            'average' => $readiness['average'],
            'benchmark' => $benchmark,
            'skills_1_to_3_count' => $readiness['skills_1_to_3_count'],
            'scored_count' => $readiness['scored_count'],
            'delta_vs_prev' => $this->delta($readiness['average'], $previousReport?->academic_readiness_avg),
            'items' => $cycle->academicReadinessItems->map(fn ($item): array => [
                'indicator_key' => $item->indicator_key,
                'indicator_label' => $item->indicator_label,
                'score' => $item->score_1_to_5,
                'needs_improvement' => $item->score_1_to_5 !== null && $item->score_1_to_5 <= 3,
                'reflection_notes' => $item->reflection_notes,
            ])->values()->all(),
        ];

        $rootCause = $this->buildRootCauseAnalysis($cycle->errorItems, $previousReport?->root_cause_analysis_json);
        $gapPriority = $this->buildGapPriority($cycle->target_ielts_snapshot, $ieltsSkillProfile['skills'], $academicReadiness);
        $roadmap = $this->build90DayRoadmap($gapPriority, $grammarMapping, $vocabularyMapping);
        $executiveSummary = $this->buildExecutiveSummary(
            $cycle,
            $proficiencyProfile,
            $overallIelts,
            $writingBand,
            $hasPartialSpeaking,
            $readiness,
            $gapPriority,
        );

        $existingCustomNotes = $cycle->diagnosticReport?->custom_notes;

        $report = DiagnosticReport::query()->updateOrCreate(
            ['cycle_id' => $cycle->id],
            [
                'estimated_overall_ielts' => $overallIelts,
                'estimated_writing_band' => $writingBand,
                'estimated_speaking_band' => $speakingBand,
                'academic_readiness_avg' => $readiness['average'],
                'skills_1_to_3_count' => $readiness['skills_1_to_3_count'],
                'executive_summary' => $executiveSummary,
                'custom_notes' => $existingCustomNotes,
                'proficiency_profile_json' => $proficiencyProfile,
                'ielts_skill_profile_json' => $ieltsSkillProfile,
                'grammar_mapping_json' => $grammarMapping,
                'vocabulary_mapping_json' => $vocabularyMapping,
                'academic_readiness_json' => $academicReadiness,
                'root_cause_analysis_json' => $rootCause,
                'gap_priority_json' => $gapPriority,
                'learning_roadmap_90d_json' => $roadmap,
                'generated_at' => now()->toDateTimeString(),
            ],
        );

        $report->markdown_export = $this->markdownExporter->render($cycle, $report);
        $report->save();

        if ($markCycleCompleted) {
            $stage7Log = $cycle->stageLogs->firstWhere('stage_number', 7);
            $allCoreStagesComplete = $cycle->stageLogs
                ->whereBetween('stage_number', [1, 6])
                ->count() === 6
                && $cycle->stageLogs
                    ->whereBetween('stage_number', [1, 6])
                    ->every(fn ($log): bool => $log->status === 'completed');

            if ($allCoreStagesComplete) {
                if ($stage7Log) {
                    $stage7Log->update([
                        'status' => 'completed',
                        'completed_at' => now()->toDateTimeString(),
                    ]);
                }

                $cycle->update([
                    'current_stage' => 7,
                    'status' => 'completed',
                    'completed_at' => now()->toDateTimeString(),
                ]);
            } elseif ($stage7Log && $stage7Log->status === 'not_started') {
                $stage7Log->update([
                    'status' => 'in_progress',
                    'started_at' => $stage7Log->started_at ?? now()->toDateTimeString(),
                ]);
            }
        }

        return $report->fresh();
    }

    /**
     * @param  Collection<int, GrammarVocabularyMapping>  $mappings
     * @return array<int, array<string, mixed>>
     */
    private function formatMappings($mappings): array
    {
        return $mappings->map(function (GrammarVocabularyMapping $mapping): array {
            $status = $mapping->evidence_count === 0 ? 'belum_terukur' : $mapping->status;

            return [
                'component_key' => $mapping->component_key,
                'component_label' => $mapping->component_label,
                'status' => $status,
                'evidence_count' => $mapping->evidence_count,
                'sample_notes' => $mapping->sample_notes,
            ];
        })->all();
    }

    /**
     * @param  Collection<int, ErrorItem>  $errors
     * @param  array<string, mixed>|null  $previousRootCause
     * @return array<string, mixed>
     */
    private function buildRootCauseAnalysis($errors, ?array $previousRootCause): array
    {
        $totalErrors = $errors->count();
        $previousTotal = isset($previousRootCause['total_errors']) ? (int) $previousRootCause['total_errors'] : null;

        $byCategory = $errors->groupBy('category')->map->count()->all();
        $bySkill = $errors->groupBy('skill')->map(function ($skillErrors): array {
            return $skillErrors->groupBy('error_code')->map->count()->sortDesc()->all();
        })->all();

        $topCodes = $errors->groupBy('error_code')
            ->map->count()
            ->sortDesc()
            ->take(5)
            ->all();

        return [
            'total_errors' => $totalErrors,
            'delta_errors_vs_prev' => $previousTotal !== null ? $totalErrors - $previousTotal : null,
            'by_category' => $byCategory,
            'by_skill' => $bySkill,
            'top_codes' => $topCodes,
        ];
    }

    /**
     * @param  array<string, array<string, mixed>>  $skills
     * @param  array<string, mixed>  $academicReadiness
     * @return array<int, array<string, mixed>>
     */
    private function buildGapPriority(float $targetIelts, array $skills, array $academicReadiness): array
    {
        $priorities = [];

        foreach ($skills as $skillName => $data) {
            $band = $data['band'] ?? null;
            if ($band === null) {
                $priorities[] = [
                    'area' => ucfirst($skillName),
                    'current' => 'Belum Lengkap',
                    'target' => $targetIelts,
                    'gap' => null,
                    'priority' => $skillName === 'speaking' ? 'Needs Audio Review' : 'Incomplete Data',
                ];

                continue;
            }

            $gap = round($targetIelts - (float) $band, 2);
            $priorities[] = [
                'area' => ucfirst($skillName),
                'current' => (float) $band,
                'target' => $targetIelts,
                'gap' => $gap,
                'priority' => $gap >= 1.0 ? 'Tinggi' : ($gap >= 0.5 ? 'Menengah' : 'Tercapai'),
            ];
        }

        $readinessAvg = $academicReadiness['average'] ?? null;
        $benchmark = (float) ($academicReadiness['benchmark'] ?? 4.0);
        if ($readinessAvg !== null) {
            $readinessGap = round($benchmark - (float) $readinessAvg, 2);
            $priorities[] = [
                'area' => 'Academic Readiness',
                'current' => $readinessAvg,
                'target' => $benchmark,
                'gap' => $readinessGap,
                'priority' => $readinessGap >= 1.0 ? 'Tinggi' : ($readinessGap > 0 ? 'Menengah' : 'Tercapai'),
            ];
        }

        usort($priorities, fn (array $a, array $b): int => ($b['gap'] ?? -99) <=> ($a['gap'] ?? -99));

        return $priorities;
    }

    /**
     * @param  array<int, array<string, mixed>>  $gapPriority
     * @param  array<int, array<string, mixed>>  $grammarMapping
     * @param  array<int, array<string, mixed>>  $vocabularyMapping
     * @return array<int, array<string, mixed>>
     */
    private function build90DayRoadmap(array $gapPriority, array $grammarMapping, array $vocabularyMapping): array
    {
        $topWeak = collect($gapPriority)
            ->filter(fn (array $item): bool => isset($item['gap']) && $item['gap'] > 0)
            ->pluck('area')
            ->take(2)
            ->all();

        $weakGrammar = collect($grammarMapping)
            ->whereIn('status', ['perlu_pengembangan', 'belum_konsisten'])
            ->pluck('component_label')
            ->take(2)
            ->all();

        $weakVocab = collect($vocabularyMapping)
            ->whereIn('status', ['perlu_pengembangan', 'belum_konsisten'])
            ->pluck('component_label')
            ->take(2)
            ->all();

        $focusText = $topWeak !== [] ? implode(' & ', $topWeak) : 'Konsistensi skor di seluruh 4 skill';
        $foundationText = array_merge($weakGrammar, $weakVocab);

        return [
            [
                'phase' => 'Days 1–30: Foundation',
                'focus' => $foundationText !== [] ? implode(', ', $foundationText) : 'Stabilisasi akurasi grammar & kosakata akademik inti',
                'actions' => [
                    'Bangun log koreksi kesalahan harian dari kode error dominan.',
                    'Latih kosakata akademik & parafrasa 20 menit per hari.',
                    'Audit struktur kalimat dasar pada tulisan bebas tanpa alat bantu.',
                ],
            ],
            [
                'phase' => 'Days 31–60: Development',
                'focus' => "Penguatan intensif pada: {$focusText}",
                'actions' => [
                    'Kerjakan latihan timed-section untuk Listening/Reading sesuai error tag dominan.',
                    'Tulis minimal 2 draf Task 2 per minggu dengan fokus kohesi dan Task Response.',
                    'Rekam latihan Speaking Part 2–3 mingguan agar bukti audio tersedia untuk evaluasi.',
                ],
            ],
            [
                'phase' => 'Days 61–90: Application & Re-Assessment',
                'focus' => 'Simulasi kondisi ujian nyata & tugas akademik S2',
                'actions' => [
                    'Jalankan latihan simulasi penuh tanpa jeda, kamus, maupun AI.',
                    'Latih ringkasan jurnal S2, paraphrasing, dan presentasi singkat 2 menit.',
                    'Mulai Cycle baru di BandPulse dengan rotasi set soal berbeda untuk mengukur delta.',
                ],
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $proficiencyProfile
     * @param  array{average: float|null, skills_1_to_3_count: int, scored_count: int}  $readiness
     * @param  array<int, array<string, mixed>>  $gapPriority
     */
    private function buildExecutiveSummary(
        AssessmentCycle $cycle,
        array $proficiencyProfile,
        ?float $overallIelts,
        ?float $writingBand,
        bool $hasPartialSpeaking,
        array $readiness,
        array $gapPriority,
    ): string {
        $cefr = $proficiencyProfile['overall_cefr'] ?? 'Belum Diukur';
        $overallText = $overallIelts !== null ? number_format($overallIelts, 1) : 'Belum Lengkap (Partial)';
        $writingText = $writingBand !== null ? number_format($writingBand, 1) : 'Belum Lengkap';
        $readinessText = $readiness['average'] !== null ? number_format($readiness['average'], 2).'/5.00' : 'Belum Lengkap';
        $speakingNote = $hasPartialSpeaking
            ? 'Catatan: Speaking masih berstatus partial_transcript_only sehingga band Speaking penuh belum diklaim.'
            : 'Bukti Speaking telah dilengkapi audio atau review evaluator.';
        $topPriority = $gapPriority[0]['area'] ?? 'Seluruh skill';

        return "Cycle #{$cycle->cycle_number} ({$cycle->title}) menargetkan IELTS {$cycle->target_ielts_snapshot} / CEFR {$cycle->target_cefr_snapshot}. "
            ."Baseline EF SET saat ini: {$cefr}. Estimasi IELTS keseluruhan: {$overallText} (Writing komposit: {$writingText}). "
            ."Skor Academic Readiness S2: {$readinessText} dengan {$readiness['skills_1_to_3_count']} indikator bernilai 1–3. "
            ."Prioritas utama berikutnya: {$topPriority}. {$speakingNote}";
    }

    private function delta(?float $current, mixed $previous): ?float
    {
        if ($current === null || $previous === null) {
            return null;
        }

        return round($current - (float) $previous, 2);
    }
}
