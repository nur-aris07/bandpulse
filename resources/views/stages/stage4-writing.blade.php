@extends('layouts.app')

@section('title', 'Stage 4 — Writing Workspace')
@section('header_title', "Cycle #{$cycle->cycle_number} • Stage 4: Writing Workspace (75 mnt)")

@section('content')
<div class="flex flex-col gap-5" x-data="{ activeTask: 'task_1' }">
    <x-stage-action-strip :stage="4" />
    <x-stage-timer :stageLog="$stageLog" :autosaveUrl="route('stages.autosave', [$cycle, 4])" />

    <x-guardrail-banner>
        Zero-Mutation Evidence: Teks asli disimpan persis apa adanya tanpa auto-correct, trim, atau AI rewrite. Bobot komposit internal: <strong>Task 2 = 2× Task 1</strong>.
    </x-guardrail-banner>

    <form action="{{ route('stages.complete', [$cycle, 4]) }}" method="POST" class="flex flex-col gap-5">
        @csrf
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex gap-2">
                <button type="button" @click="activeTask = 'task_1'" :class="activeTask === 'task_1' ? 'bg-accent-primary text-white' : 'bg-bg-elevated text-text-secondary'" class="rounded-lg px-4 py-2 text-xs font-semibold cursor-pointer">
                    Task 1 (20m, min 150 kata)
                </button>
                <button type="button" @click="activeTask = 'task_2'" :class="activeTask === 'task_2' ? 'bg-accent-primary text-white' : 'bg-bg-elevated text-text-secondary'" class="rounded-lg px-4 py-2 text-xs font-semibold cursor-pointer">
                    Task 2 (40m, min 250 kata)
                </button>
            </div>
            @if ($compositeBand !== null)
                <div class="rounded-lg bg-bg-surface border border-border-subtle px-3.5 py-1.5 text-xs">
                    Komposit Writing (Task 2 = 2×): <strong class="font-mono text-accent-secondary">{{ number_format($compositeBand, 1) }}</strong>
                </div>
            @endif
        </div>

        @foreach ([
            ['key' => 'task_1', 'label' => 'Task 1 (Min 150 kata)', 'min' => 150, 'prompt' => $task1Prompt, 'model' => $task1],
            ['key' => 'task_2', 'label' => 'Task 2 (Min 250 kata)', 'min' => 250, 'prompt' => $task2Prompt, 'model' => $task2],
        ] as $t)
            <div
                x-show="activeTask === '{{ $t['key'] }}'"
                x-data="writingAutosave({
                    taskType: '{{ $t['key'] }}',
                    initialText: @js(old("tasks.{$t['key']}.raw_answer", $t['model']?->raw_answer ?? '')),
                    minWords: {{ $t['min'] }},
                    autosaveUrl: '{{ route('stages.autosave', [$cycle, 4]) }}',
                    csrfToken: '{{ csrf_token() }}',
                    storageKey: 'bandpulse-c{{ $cycle->public_id }}-{{ $t['key'] }}'
                })"
                class="grid grid-cols-1 lg:grid-cols-12 gap-5"
            >
                {{-- Left Pane: Prompt --}}
                <div class="lg:col-span-5 rounded-xl bg-bg-surface border border-border-subtle p-5 flex flex-col gap-3">
                    <div class="text-xs uppercase font-mono text-accent-secondary">{{ $t['label'] }}</div>
                    <p class="text-sm leading-relaxed text-text-primary">{{ $t['prompt'] }}</p>
                    <input type="hidden" name="tasks[{{ $t['key'] }}][prompt_text]" value="{{ $t['prompt'] }}">
                </div>

                {{-- Right Pane: Raw Editor + Scoring --}}
                <div class="lg:col-span-7 flex flex-col gap-4">
                    <div class="rounded-xl bg-bg-surface border border-border-subtle p-5 flex flex-col gap-3">
                        <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                            <span class="font-mono tabular-nums px-2 py-0.5 rounded-full border" :class="meetsMinimum ? 'border-status-success/40 bg-status-success/10 text-emerald-300' : 'border-status-warning/40 bg-status-warning/10 text-amber-300'">
                                <span x-text="wordCount">0</span> / {{ $t['min'] }} kata
                            </span>
                            <div class="flex items-center gap-2">
                                <button type="button" x-show="hasLocalBackup" @click="restoreLocalBackup()" class="text-amber-300 underline cursor-pointer">Pulihkan draf lokal</button>
                                <span class="text-text-muted" x-text="saveState">Tersimpan</span>
                            </div>
                        </div>

                        <textarea
                            name="tasks[{{ $t['key'] }}][raw_answer]"
                            rows="12"
                            spellcheck="false"
                            autocorrect="off"
                            autocapitalize="off"
                            x-model="text"
                            @input="onInput()"
                            @blur="save()"
                            @keydown.ctrl.s.prevent="save()"
                            @keydown.meta.s.prevent="save()"
                            placeholder="Ketik esai asli Anda di sini tanpa alat bantu..."
                            class="w-full rounded-lg p-3.5 text-sm leading-relaxed font-sans"
                        >{{ old("tasks.{$t['key']}.raw_answer", $t['model']?->raw_answer ?? '') }}</textarea>
                    </div>

                    <div class="rounded-xl bg-bg-surface border border-border-subtle p-4 grid grid-cols-2 md:grid-cols-4 gap-3 text-xs">
                        <div>
                            <label class="block text-text-muted mb-1">TR (0–9)</label>
                            <input type="number" step="0.5" min="0" max="9" name="tasks[{{ $t['key'] }}][score_tr]" value="{{ old("tasks.{$t['key']}.score_tr", $t['model']?->score_tr) }}" class="w-full rounded-lg px-2.5 py-1.5 tabular-nums">
                        </div>
                        <div>
                            <label class="block text-text-muted mb-1">CC (0–9)</label>
                            <input type="number" step="0.5" min="0" max="9" name="tasks[{{ $t['key'] }}][score_cc]" value="{{ old("tasks.{$t['key']}.score_cc", $t['model']?->score_cc) }}" class="w-full rounded-lg px-2.5 py-1.5 tabular-nums">
                        </div>
                        <div>
                            <label class="block text-text-muted mb-1">LR (0–9)</label>
                            <input type="number" step="0.5" min="0" max="9" name="tasks[{{ $t['key'] }}][score_lr]" value="{{ old("tasks.{$t['key']}.score_lr", $t['model']?->score_lr) }}" class="w-full rounded-lg px-2.5 py-1.5 tabular-nums">
                        </div>
                        <div>
                            <label class="block text-text-muted mb-1">GRA (0–9)</label>
                            <input type="number" step="0.5" min="0" max="9" name="tasks[{{ $t['key'] }}][score_gra]" value="{{ old("tasks.{$t['key']}.score_gra", $t['model']?->score_gra) }}" class="w-full rounded-lg px-2.5 py-1.5 tabular-nums">
                        </div>
                        <div>
                            <label class="block text-text-muted mb-1">Override Band</label>
                            <input type="number" step="0.5" min="0" max="9" name="tasks[{{ $t['key'] }}][override_band]" value="{{ old("tasks.{$t['key']}.override_band", $t['model']?->override_band) }}" class="w-full rounded-lg px-2.5 py-1.5 tabular-nums">
                        </div>
                        <div class="col-span-2 md:col-span-3">
                            <label class="block text-text-muted mb-1">Alasan Override (wajib jika override diisi)</label>
                            <input type="text" name="tasks[{{ $t['key'] }}][override_reason]" value="{{ old("tasks.{$t['key']}.override_reason", $t['model']?->override_reason) }}" class="w-full rounded-lg px-2.5 py-1.5">
                        </div>
                    </div>
                </div>
            </div>
        @endforeach

        <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl bg-bg-surface border border-border-subtle p-4">
            <div class="flex items-center gap-3 text-xs">
                <label class="text-text-secondary">Fatigue Score (1–5):</label>
                <input type="number" min="1" max="5" name="fatigue_score" value="{{ old('fatigue_score', $stageLog->fatigue_score) }}" class="w-16 rounded-lg px-2 py-1 tabular-nums">
            </div>
            <button type="submit" class="rounded-lg bg-accent-primary px-5 py-2 text-sm font-semibold text-white hover:bg-indigo-500 cursor-pointer">
                Selesaikan Stage 4 &amp; Lanjut
            </button>
        </div>
    </form>

    <x-error-tag-matrix :cycle="$cycle" skill="writing" :errorItems="$errorItems" :errorCodes="$errorCodes" :errorCategories="$errorCategories" />
</div>
@endsection
