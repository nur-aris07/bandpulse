<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreErrorItemRequest;
use App\Models\AcademicReadinessItem;
use App\Models\AssessmentCycle;
use App\Models\EfsetResult;
use App\Models\ErrorItem;
use App\Models\ListeningReadingResult;
use App\Models\SpeakingAttempt;
use App\Models\WritingAttempt;
use App\Services\AcademicReadinessConsistencyService;
use App\Services\BandCalculatorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class StageRunnerController extends Controller
{
    public function __construct(
        private readonly BandCalculatorService $calculator,
    ) {}

    public function show(AssessmentCycle $cycle, int $stage): View|RedirectResponse
    {
        if ($stage < 0 || $stage > 6) {
            abort(404);
        }

        if ($cycle->status === 'in_progress' && $stage > $cycle->current_stage) {
            return redirect()
                ->route('stages.show', ['cycle' => $cycle, 'stage' => $cycle->current_stage])
                ->with('warning', "Tahap {$stage} belum terbuka. Selesaikan Stage {$cycle->current_stage} terlebih dahulu.");
        }

        $cycle->load([
            'stage0Checklists',
            'stageLogs',
            'efsetResult',
            'listeningReadingResults',
            'errorItems',
            'writingAttempts',
            'speakingAttempts',
            'academicReadinessItems',
            'questionAssignments.questionSet.items',
        ]);

        $stageLog = $stage >= 1 ? $cycle->stageLogs->firstWhere('stage_number', $stage) : null;

        if ($stage === 0) {
            return view('stages.stage0', [
                'cycle' => $cycle,
                'stage' => 0,
                'checklists' => $cycle->stage0Checklists,
            ]);
        }

        $assignmentsBySkill = $cycle->questionAssignments->keyBy('skill');

        return match ($stage) {
            1 => view('stages.stage1-efset', [
                'cycle' => $cycle,
                'stage' => 1,
                'stageLog' => $stageLog,
                'efset' => $cycle->efsetResult,
            ]),
            2 => view('stages.stage2-listening', [
                'cycle' => $cycle,
                'stage' => 2,
                'stageLog' => $stageLog,
                'result' => $cycle->listeningReadingResults->firstWhere('skill', 'listening'),
                'errorItems' => $cycle->errorItems->where('skill', 'listening')->values(),
                'assignedSet' => $assignmentsBySkill->get('listening')?->questionSet,
                'errorCodes' => config('bandpulse.error_codes.listening', []),
                'errorCategories' => config('bandpulse.error_categories', []),
            ]),
            3 => view('stages.stage3-reading', [
                'cycle' => $cycle,
                'stage' => 3,
                'stageLog' => $stageLog,
                'result' => $cycle->listeningReadingResults->firstWhere('skill', 'reading'),
                'errorItems' => $cycle->errorItems->where('skill', 'reading')->values(),
                'assignedSet' => $assignmentsBySkill->get('reading')?->questionSet,
                'errorCodes' => config('bandpulse.error_codes.reading', []),
                'errorCategories' => config('bandpulse.error_categories', []),
            ]),
            4 => $this->renderWritingStage($cycle, $stageLog, $assignmentsBySkill->get('writing')?->questionSet),
            5 => $this->renderSpeakingStage($cycle, $stageLog, $assignmentsBySkill->get('speaking')?->questionSet),
            6 => view('stages.stage6-academic', [
                'cycle' => $cycle,
                'stage' => 6,
                'stageLog' => $stageLog,
                'items' => $cycle->academicReadinessItems,
                'tasks' => config('bandpulse.academic_tasks', []),
                'academicRubric' => config('bandpulse.academic_rubric', []),
                'indicatorMeta' => config('bandpulse.academic_indicators_meta', []),
                'consistencyWarnings' => app(AcademicReadinessConsistencyService::class)->inspect($cycle),
                'assignedSet' => $assignmentsBySkill->get('academic')?->questionSet,
                'readinessSummary' => $this->calculator->calculateAcademicReadiness($cycle->academicReadinessItems),
                'benchmark' => (float) config('bandpulse.academic_readiness_benchmark', 4.0),
                'errorItems' => $cycle->errorItems->where('skill', 'academic')->values(),
                'errorCodes' => config('bandpulse.error_codes.academic', []),
                'errorCategories' => config('bandpulse.error_categories', []),
            ]),
        };
    }

    public function autosave(Request $request, AssessmentCycle $cycle, int $stage): JsonResponse
    {
        if ($stage < 0 || $stage > 6) {
            return response()->json(['message' => 'Stage tidak valid.'], 404);
        }

        if ($stage === 0) {
            $checkedKeys = (array) $request->input('checked_keys', []);
            foreach ($cycle->stage0Checklists()->get() as $item) {
                $isChecked = in_array($item->item_key, $checkedKeys, true);
                $item->update([
                    'is_checked' => $isChecked,
                    'checked_at' => $isChecked ? ($item->checked_at ?? now()->toDateTimeString()) : null,
                ]);
            }

            return response()->json(['saved' => true, 'stage' => 0]);
        }

        $stageLog = $cycle->stageLogs()->where('stage_number', $stage)->first();
        if ($stageLog) {
            $timerRemaining = $request->input('timer_remaining_seconds');
            $activeSeconds = $request->input('active_seconds');
            $timerStatus = $request->input('timer_status');

            $update = [
                'status' => in_array($timerStatus, ['in_progress', 'paused'], true)
                    ? $timerStatus
                    : ($stageLog->status === 'completed' ? 'completed' : 'in_progress'),
                'started_at' => $stageLog->started_at ?? now()->toDateTimeString(),
            ];

            if (is_numeric($timerRemaining)) {
                $update['timer_remaining_seconds'] = max(0, (int) $timerRemaining);
            }
            if (is_numeric($activeSeconds)) {
                $update['active_seconds'] = max(0, (int) $activeSeconds);
            }
            if ($request->has('obstacles_notes')) {
                $update['obstacles_notes'] = $request->input('obstacles_notes');
            }

            $stageLog->update($update);
        }

        if ($stage === 4 && $request->has('task_type')) {
            $taskType = (string) $request->input('task_type');
            if (in_array($taskType, ['task_1', 'task_2'], true)) {
                $rawAnswer = $request->input('raw_answer');
                $attempt = WritingAttempt::query()->firstOrNew([
                    'cycle_id' => $cycle->id,
                    'task_type' => $taskType,
                ]);
                if (! $attempt->exists) {
                    $attempt->min_words = $taskType === 'task_1' ? 150 : 250;
                    $attempt->prompt_text = (string) $request->input('prompt_text', '');
                    $attempt->raw_answer = '';
                }
                if ($rawAnswer !== null) {
                    $attempt->raw_answer = (string) $rawAnswer;
                    $attempt->word_count = $this->calculator->countWords($attempt->raw_answer);
                }
                if (is_numeric($request->input('elapsed_seconds'))) {
                    $attempt->elapsed_seconds = max(0, (int) $request->input('elapsed_seconds'));
                }
                $attempt->save();

                return response()->json([
                    'saved' => true,
                    'stage' => 4,
                    'task_type' => $taskType,
                    'word_count' => $attempt->word_count,
                ]);
            }
        }

        if ($stage === 5 && $request->has('part_number')) {
            $partNumber = (int) $request->input('part_number');
            if (in_array($partNumber, [1, 2, 3], true)) {
                $attempt = SpeakingAttempt::query()->firstOrNew([
                    'cycle_id' => $cycle->id,
                    'part_number' => $partNumber,
                ]);
                if (! $attempt->exists) {
                    $attempt->raw_transcript = '';
                    $attempt->has_audio_evidence = false;
                    $attempt->has_human_review = false;
                    $attempt->band_status = 'partial_transcript_only';
                }
                if ($request->has('raw_transcript')) {
                    $attempt->raw_transcript = (string) ($request->input('raw_transcript') ?? '');
                }
                if (is_numeric($request->input('prep_seconds'))) {
                    $attempt->prep_seconds = max(0, (int) $request->input('prep_seconds'));
                }
                if (is_numeric($request->input('speak_seconds'))) {
                    $attempt->speak_seconds = max(0, (int) $request->input('speak_seconds'));
                }
                $attempt->band_status = $this->calculator->resolveSpeakingBandStatus(
                    (bool) $attempt->has_audio_evidence,
                    (bool) $attempt->has_human_review,
                    $attempt->score_fc,
                    $attempt->score_lr,
                    $attempt->score_gra,
                    $attempt->score_p,
                );
                $attempt->save();

                return response()->json([
                    'saved' => true,
                    'stage' => 5,
                    'part_number' => $partNumber,
                    'band_status' => $attempt->band_status,
                ]);
            }
        }

        return response()->json(['saved' => true, 'stage' => $stage]);
    }

    public function complete(Request $request, AssessmentCycle $cycle, int $stage): RedirectResponse
    {
        if ($stage < 0 || $stage > 6) {
            abort(404);
        }

        match ($stage) {
            0 => $this->saveStage0($request, $cycle),
            1 => $this->saveStage1($request, $cycle),
            2 => $this->saveListeningReading($request, $cycle, 'listening'),
            3 => $this->saveListeningReading($request, $cycle, 'reading'),
            4 => $this->saveStage4Writing($request, $cycle),
            5 => $this->saveStage5Speaking($request, $cycle),
            6 => $this->saveStage6Academic($request, $cycle),
        };

        if ($stage >= 1) {
            $fatigue = $request->input('fatigue_score');
            $cycle->stageLogs()
                ->where('stage_number', $stage)
                ->update([
                    'status' => 'completed',
                    'fatigue_score' => is_numeric($fatigue) ? (int) $fatigue : null,
                    'obstacles_notes' => $request->input('obstacles_notes'),
                    'completed_at' => now()->toDateTimeString(),
                ]);
        }

        $nextStage = $stage + 1;
        if ($cycle->current_stage < $nextStage) {
            $cycle->update(['current_stage' => $nextStage]);
        }

        if ($nextStage >= 7) {
            return redirect()
                ->route('reports.show', ['cycle' => $cycle])
                ->with('status', 'Stage 6 selesai. Tinjau pemetaan Grammar & Vocabulary lalu generate laporan Stage 7.');
        }

        return redirect()
            ->route('stages.show', ['cycle' => $cycle, 'stage' => $nextStage])
            ->with('status', "Stage {$stage} berhasil disimpan. Melanjutkan ke Stage {$nextStage}.");
    }

    public function storeError(StoreErrorItemRequest $request, AssessmentCycle $cycle): RedirectResponse
    {
        ErrorItem::query()->create([
            'cycle_id' => $cycle->id,
            ...$request->validated(),
        ]);

        return back()->with('status', 'Item error berhasil ditambahkan.');
    }

    public function destroyError(AssessmentCycle $cycle, ErrorItem $errorItem): RedirectResponse
    {
        if ($errorItem->cycle_id !== $cycle->id) {
            abort(404);
        }

        $errorItem->delete();

        return back()->with('status', 'Item error berhasil dihapus.');
    }

    private function renderWritingStage(AssessmentCycle $cycle, mixed $stageLog, mixed $assignedSet): View
    {
        $items = $assignedSet?->items ?? collect();
        $task1Item = $items->firstWhere('part_or_task', 'task_1');
        $task2Item = $items->firstWhere('part_or_task', 'task_2');

        $task1 = $cycle->writingAttempts->firstWhere('task_type', 'task_1');
        $task2 = $cycle->writingAttempts->firstWhere('task_type', 'task_2');

        return view('stages.stage4-writing', [
            'cycle' => $cycle,
            'stage' => 4,
            'stageLog' => $stageLog,
            'assignedSet' => $assignedSet,
            'task1' => $task1,
            'task2' => $task2,
            'task1Prompt' => $task1?->prompt_text ?: ($task1Item?->prompt_text ?? 'Summarise the provided chart/data in at least 150 words.'),
            'task2Prompt' => $task2?->prompt_text ?: ($task2Item?->prompt_text ?? 'Write an academic essay responding to the prompt in at least 250 words.'),
            'compositeBand' => $this->calculator->calculateWritingComposite($task1, $task2),
            'errorItems' => $cycle->errorItems->where('skill', 'writing')->values(),
            'errorCodes' => config('bandpulse.error_codes.writing', []),
            'errorCategories' => config('bandpulse.error_categories', []),
        ]);
    }

    private function renderSpeakingStage(AssessmentCycle $cycle, mixed $stageLog, mixed $assignedSet): View
    {
        $items = $assignedSet?->items ?? collect();
        $promptsByPart = [
            1 => $items->firstWhere('part_or_task', 'part_1')?->prompt_text ?? 'Part 1: Familiar personal & study topics (4–5 min).',
            2 => $items->firstWhere('part_or_task', 'part_2')?->prompt_text ?? 'Part 2: Cue card monologue (1 min prep + 2 min speak).',
            3 => $items->firstWhere('part_or_task', 'part_3')?->prompt_text ?? 'Part 3: Abstract academic discussion (4–5 min).',
        ];

        $attempts = $cycle->speakingAttempts->keyBy('part_number');

        return view('stages.stage5-speaking', [
            'cycle' => $cycle,
            'stage' => 5,
            'stageLog' => $stageLog,
            'assignedSet' => $assignedSet,
            'promptsByPart' => $promptsByPart,
            'attempts' => $attempts,
            'errorItems' => $cycle->errorItems->where('skill', 'speaking')->values(),
            'errorCodes' => config('bandpulse.error_codes.speaking', []),
            'errorCategories' => config('bandpulse.error_categories', []),
        ]);
    }

    private function saveStage0(Request $request, AssessmentCycle $cycle): void
    {
        $checkedKeys = (array) $request->input('checked_keys', []);
        $items = $cycle->stage0Checklists()->get();

        foreach ($items as $item) {
            $isChecked = in_array($item->item_key, $checkedKeys, true);
            $item->update([
                'is_checked' => $isChecked,
                'checked_at' => $isChecked ? ($item->checked_at ?? now()->toDateTimeString()) : null,
            ]);
        }

        if ($items->count() > 0 && count(array_intersect($items->pluck('item_key')->all(), $checkedKeys)) < $items->count()) {
            throw ValidationException::withMessages([
                'checked_keys' => 'Centang seluruh 9 item protokol Stage 0 sebelum melanjutkan ke Stage 1.',
            ]);
        }
    }

    private function saveStage1(Request $request, AssessmentCycle $cycle): void
    {
        $validated = $request->validate([
            'input_mode' => ['nullable', 'in:components,overall_only'],
            'overall_score' => ['nullable', 'numeric', 'between:0,100'],
            'listening_score' => ['nullable', 'numeric', 'between:0,100'],
            'reading_score' => ['nullable', 'numeric', 'between:0,100'],
            'writing_score' => ['nullable', 'numeric', 'between:0,100'],
            'speaking_score' => ['nullable', 'numeric', 'between:0,100'],
            'screenshot_ref' => ['nullable', 'string', 'max:255'],
            'certificate_ref' => ['nullable', 'string', 'max:255'],
            'screenshot_upload' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp,pdf', 'max:10240'],
            'taken_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $inputMode = $validated['input_mode'] ?? (
            ($validated['listening_score'] ?? null) !== null
            || ($validated['reading_score'] ?? null) !== null
            || ($validated['writing_score'] ?? null) !== null
            || ($validated['speaking_score'] ?? null) !== null
                ? 'components'
                : 'overall_only'
        );

        if ($inputMode === 'components') {
            foreach (['listening_score', 'reading_score', 'writing_score', 'speaking_score'] as $skillKey) {
                if (! isset($validated[$skillKey]) || $validated[$skillKey] === '') {
                    throw ValidationException::withMessages([
                        $skillKey => 'Keempat skor skill wajib diisi pada mode Detail Komponen.',
                    ]);
                }
            }

            $listeningScore = (float) $validated['listening_score'];
            $readingScore = (float) $validated['reading_score'];
            $writingScore = (float) $validated['writing_score'];
            $speakingScore = (float) $validated['speaking_score'];
            $overallScore = $this->calculator->calculateEfsetOverallFromSkills(
                $listeningScore,
                $readingScore,
                $writingScore,
                $speakingScore,
            );
        } else {
            if (! isset($validated['overall_score']) || $validated['overall_score'] === '') {
                throw ValidationException::withMessages([
                    'overall_score' => 'Overall Score wajib diisi pada mode Overall Saja.',
                ]);
            }

            $overallScore = (float) $validated['overall_score'];
            $listeningScore = null;
            $readingScore = null;
            $writingScore = null;
            $speakingScore = null;
        }

        $screenshotRef = $validated['screenshot_ref'] ?? null;
        if ($request->hasFile('screenshot_upload')) {
            $screenshotRef = $this->storeEvidenceFile($request, 'screenshot_upload', $cycle);
        }

        EfsetResult::query()->updateOrCreate(
            ['cycle_id' => $cycle->id],
            [
                'overall_score' => $overallScore,
                'overall_cefr' => $this->calculator->mapEfsetToCefr($overallScore),
                'listening_score' => $listeningScore,
                'reading_score' => $readingScore,
                'writing_score' => $writingScore,
                'speaking_score' => $speakingScore,
                'screenshot_ref' => $screenshotRef,
                'certificate_ref' => $validated['certificate_ref'] ?? null,
                'taken_at' => $validated['taken_at'] ?? now()->toDateString(),
                'notes' => $validated['notes'] ?? null,
            ],
        );
    }

    private function saveListeningReading(Request $request, AssessmentCycle $cycle, string $skill): void
    {
        $validated = $request->validate([
            'source_name' => ['nullable', 'string', 'max:160'],
            'set_code' => ['nullable', 'string', 'max:60'],
            'correct_count' => ['required', 'integer', 'between:0,40'],
            'wrong_count' => ['required', 'integer', 'between:0,40'],
            'unanswered_count' => ['required', 'integer', 'between:0,40'],
            'override_band' => ['nullable', 'numeric', 'between:0,9'],
            'override_reason' => ['nullable', 'string', 'max:1000'],
            'passage1_seconds' => ['nullable', 'integer', 'min:0'],
            'passage2_seconds' => ['nullable', 'integer', 'min:0'],
            'passage3_seconds' => ['nullable', 'integer', 'min:0'],
            'hardest_section' => ['nullable', 'string', 'max:120'],
            'difficult_question_types' => ['nullable', 'string', 'max:500'],
            'perceived_causes' => ['nullable', 'string', 'max:1000'],
            'fatigue_score' => ['nullable', 'integer', 'between:1,5'],
        ]);

        $total = (int) $validated['correct_count'] + (int) $validated['wrong_count'] + (int) $validated['unanswered_count'];
        if ($total !== 40) {
            throw ValidationException::withMessages([
                'correct_count' => "Total Benar + Salah + Kosong harus sama dengan 40 (saat ini: {$total}).",
            ]);
        }

        $overrideBand = $validated['override_band'] !== null && $validated['override_band'] !== ''
            ? (float) $validated['override_band']
            : null;
        $overrideReason = (string) ($validated['override_reason'] ?? '');

        if ($overrideBand !== null && trim($overrideReason) === '') {
            throw ValidationException::withMessages([
                'override_reason' => 'Alasan wajib diisi ketika melakukan manual override band.',
            ]);
        }

        $estimatedBand = $this->calculator->convertRawScoreToBand($skill, (int) $validated['correct_count']);

        ListeningReadingResult::query()->updateOrCreate(
            ['cycle_id' => $cycle->id, 'skill' => $skill],
            [
                'source_name' => $validated['source_name'] ?? null,
                'set_code' => $validated['set_code'] ?? null,
                'correct_count' => (int) $validated['correct_count'],
                'wrong_count' => (int) $validated['wrong_count'],
                'unanswered_count' => (int) $validated['unanswered_count'],
                'estimated_band' => $estimatedBand,
                'override_band' => $overrideBand,
                'override_reason' => $overrideBand !== null ? $overrideReason : null,
                'passage1_seconds' => $validated['passage1_seconds'] ?? null,
                'passage2_seconds' => $validated['passage2_seconds'] ?? null,
                'passage3_seconds' => $validated['passage3_seconds'] ?? null,
                'hardest_section' => $validated['hardest_section'] ?? null,
                'difficult_question_types' => $validated['difficult_question_types'] ?? null,
                'perceived_causes' => $validated['perceived_causes'] ?? null,
                'fatigue_score' => $validated['fatigue_score'] ?? null,
            ],
        );
    }

    private function saveStage4Writing(Request $request, AssessmentCycle $cycle): void
    {
        $assignedSetId = $cycle->questionAssignments()->where('skill', 'writing')->value('set_id');
        $tasks = (array) $request->input('tasks', []);

        foreach (['task_1', 'task_2'] as $taskType) {
            $data = (array) ($tasks[$taskType] ?? []);
            $rawAnswer = array_key_exists('raw_answer', $data) ? (string) ($data['raw_answer'] ?? '') : '';

            $inputMode = (string) ($data['input_mode'] ?? 'components');
            $scoreTr = isset($data['score_tr']) && $data['score_tr'] !== '' ? (float) $data['score_tr'] : null;
            $scoreCc = isset($data['score_cc']) && $data['score_cc'] !== '' ? (float) $data['score_cc'] : null;
            $scoreLr = isset($data['score_lr']) && $data['score_lr'] !== '' ? (float) $data['score_lr'] : null;
            $scoreGra = isset($data['score_gra']) && $data['score_gra'] !== '' ? (float) $data['score_gra'] : null;
            $overrideBand = isset($data['override_band']) && $data['override_band'] !== '' ? (float) $data['override_band'] : null;
            $overrideReason = (string) ($data['override_reason'] ?? '');

            if ($overrideBand !== null && trim($overrideReason) === '') {
                throw ValidationException::withMessages([
                    "tasks.{$taskType}.override_reason" => "Alasan wajib diisi ketika meng-override band {$taskType}.",
                ]);
            }

            if ($inputMode === 'overall_only') {
                $scoreTr = null;
                $scoreCc = null;
                $scoreLr = null;
                $scoreGra = null;
                $estimatedBand = isset($data['estimated_band']) && $data['estimated_band'] !== ''
                    ? $this->calculator->roundToHalfBand((float) $data['estimated_band'])
                    : null;
            } else {
                $estimatedBand = $this->calculator->calculateWritingTaskBand($scoreTr, $scoreCc, $scoreLr, $scoreGra);
            }

            WritingAttempt::query()->updateOrCreate(
                ['cycle_id' => $cycle->id, 'task_type' => $taskType],
                [
                    'question_set_id' => $assignedSetId,
                    'prompt_text' => (string) ($data['prompt_text'] ?? ''),
                    'min_words' => $taskType === 'task_1' ? 150 : 250,
                    'elapsed_seconds' => max(0, (int) ($data['elapsed_seconds'] ?? 0)),
                    'word_count' => $this->calculator->countWords($rawAnswer),
                    'raw_answer' => $rawAnswer,
                    'score_tr' => $scoreTr,
                    'score_cc' => $scoreCc,
                    'score_lr' => $scoreLr,
                    'score_gra' => $scoreGra,
                    'estimated_band' => $estimatedBand,
                    'override_band' => $overrideBand,
                    'override_reason' => $overrideBand !== null ? $overrideReason : null,
                    'idea_difficulty' => $data['idea_difficulty'] ?? null,
                    'vocab_difficulty' => $data['vocab_difficulty'] ?? null,
                    'grammar_difficulty' => $data['grammar_difficulty'] ?? null,
                    'time_sufficient' => isset($data['time_sufficient']) && $data['time_sufficient'] !== ''
                        ? (bool) $data['time_sufficient']
                        : null,
                    'fatigue_score' => isset($data['fatigue_score']) && $data['fatigue_score'] !== ''
                        ? (int) $data['fatigue_score']
                        : null,
                ],
            );
        }
    }

    private function saveStage5Speaking(Request $request, AssessmentCycle $cycle): void
    {
        $assignedSetId = $cycle->questionAssignments()->where('skill', 'speaking')->value('set_id');
        $parts = (array) $request->input('parts', []);

        foreach ([1, 2, 3] as $partNumber) {
            $data = (array) ($parts[$partNumber] ?? []);
            $rawTranscript = array_key_exists('raw_transcript', $data) ? (string) ($data['raw_transcript'] ?? '') : '';

            $hasAudio = filter_var($data['has_audio_evidence'] ?? false, FILTER_VALIDATE_BOOLEAN);
            $hasHumanReview = filter_var($data['has_human_review'] ?? false, FILTER_VALIDATE_BOOLEAN);

            $audioRef = $data['audio_file_ref'] ?? null;
            if ($request->hasFile("parts.{$partNumber}.audio_upload")) {
                $audioRef = $this->storeEvidenceFile($request, "parts.{$partNumber}.audio_upload", $cycle);
                $hasAudio = true;
            }

            $inputMode = (string) ($data['input_mode'] ?? 'components');
            $fc = isset($data['score_fc']) && $data['score_fc'] !== '' ? (float) $data['score_fc'] : null;
            $lr = isset($data['score_lr']) && $data['score_lr'] !== '' ? (float) $data['score_lr'] : null;
            $gra = isset($data['score_gra']) && $data['score_gra'] !== '' ? (float) $data['score_gra'] : null;
            $p = isset($data['score_p']) && $data['score_p'] !== '' ? (float) $data['score_p'] : null;

            if ($inputMode === 'overall_only') {
                $fc = null;
                $lr = null;
                $gra = null;
                $p = null;
                $estimatedBand = isset($data['estimated_band']) && $data['estimated_band'] !== ''
                    ? $this->calculator->roundToHalfBand((float) $data['estimated_band'])
                    : null;
            } else {
                $estimatedBand = $this->calculator->calculateWritingTaskBand($fc, $lr, $gra, $p);
            }

            $bandStatus = $this->calculator->resolveSpeakingBandStatus(
                $hasAudio,
                $hasHumanReview,
                $fc,
                $lr,
                $gra,
                $p,
            );

            if ($inputMode === 'overall_only' && $estimatedBand !== null && ($hasAudio || $hasHumanReview)) {
                $bandStatus = $hasHumanReview ? 'verified' : 'estimated';
            }

            SpeakingAttempt::query()->updateOrCreate(
                ['cycle_id' => $cycle->id, 'part_number' => $partNumber],
                [
                    'question_set_id' => $assignedSetId,
                    'topic_summary' => $data['topic_summary'] ?? null,
                    'prep_seconds' => max(0, (int) ($data['prep_seconds'] ?? 0)),
                    'speak_seconds' => max(0, (int) ($data['speak_seconds'] ?? 0)),
                    'raw_transcript' => $rawTranscript,
                    'audio_file_ref' => $audioRef,
                    'has_audio_evidence' => $hasAudio,
                    'has_human_review' => $hasHumanReview,
                    'score_fc' => $fc,
                    'score_lr' => $lr,
                    'score_gra' => $gra,
                    'score_p' => $p,
                    'estimated_band' => $estimatedBand,
                    'band_status' => $bandStatus,
                    'word_finding_issue' => $data['word_finding_issue'] ?? null,
                    'sentence_issue' => $data['sentence_issue'] ?? null,
                    'pronunciation_issue' => $data['pronunciation_issue'] ?? null,
                    'comprehension_issue' => $data['comprehension_issue'] ?? null,
                    'pause_frequency' => $data['pause_frequency'] ?? null,
                    'confidence_score' => isset($data['confidence_score']) && $data['confidence_score'] !== ''
                        ? (int) $data['confidence_score']
                        : null,
                    'fatigue_score' => isset($data['fatigue_score']) && $data['fatigue_score'] !== ''
                        ? (int) $data['fatigue_score']
                        : null,
                ],
            );
        }
    }

    private function saveStage6Academic(Request $request, AssessmentCycle $cycle): void
    {
        $items = (array) $request->input('items', []);
        $indicatorLabels = config('bandpulse.academic_indicators', []);

        foreach ($indicatorLabels as $key => $label) {
            $data = (array) ($items[$key] ?? []);
            $score = isset($data['score_1_to_5']) && $data['score_1_to_5'] !== ''
                ? (int) $data['score_1_to_5']
                : null;

            if ($score === null || $score < 1 || $score > 5) {
                throw ValidationException::withMessages([
                    "items.{$key}.score_1_to_5" => "Skor 1–5 wajib diisi untuk indikator {$label}.",
                ]);
            }

            if ($score >= 4) {
                $artifactText = trim((string) ($data['task_artifact_text'] ?? ''));
                $artifactRef = trim((string) ($data['artifact_ref'] ?? ''));
                if (mb_strlen($artifactText) < 20 && $artifactRef === '') {
                    throw ValidationException::withMessages([
                        "items.{$key}.task_artifact_text" => "Skor {$score}/5 untuk {$label} wajib menyertakan bukti teks (min. 20 karakter) atau referensi file lokal.",
                    ]);
                }
            }

            AcademicReadinessItem::query()->updateOrCreate(
                ['cycle_id' => $cycle->id, 'indicator_key' => $key],
                [
                    'indicator_label' => $label,
                    'score_1_to_5' => $score,
                    'task_artifact_text' => $data['task_artifact_text'] ?? null,
                    'artifact_ref' => $data['artifact_ref'] ?? null,
                    'reflection_notes' => $data['reflection_notes'] ?? null,
                ],
            );
        }
    }

    private function storeEvidenceFile(Request $request, string $field, AssessmentCycle $cycle): string
    {
        $file = $request->file($field);
        $extension = strtolower((string) $file->getClientOriginalExtension());
        $filename = Str::ulid().'.'.$extension;
        $dir = config('bandpulse.storage.evidence_dir', 'bandpulse/evidence')."/cycle-{$cycle->cycle_number}";

        Storage::disk('local')->putFileAs($dir, $file, $filename);

        return "{$dir}/{$filename}";
    }
}
