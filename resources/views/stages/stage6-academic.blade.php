@extends('layouts.app')

@section('title', 'Stage 6 — Academic Readiness')
@section('header_title', "Cycle #{$cycle->cycle_number} • Stage 6: Academic Readiness (60 mnt)")

@section('content')
<div class="flex flex-col gap-5" x-data="{ activeTask: '6.1' }">
    <x-stage-action-strip :stage="6" />
    <x-stage-timer :stageLog="$stageLog" :autosaveUrl="route('stages.autosave', [$cycle, 6])" />

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        {{-- Left Pane: 6 Simulation Tasks (6.1 - 6.6) --}}
        <aside class="lg:col-span-5 rounded-xl bg-bg-surface border border-border-subtle p-5 flex flex-col gap-4">
            <h1 class="text-base font-semibold text-text-primary">6 Tugas Simulasi S2</h1>
            <div class="flex flex-wrap gap-1.5">
                @foreach ($tasks as $taskKey => $task)
                    <button type="button" @click="activeTask = '{{ $taskKey }}'" :class="activeTask === '{{ $taskKey }}' ? 'bg-accent-primary text-white' : 'bg-bg-elevated text-text-secondary'" class="rounded-md px-2.5 py-1 text-xs font-mono cursor-pointer">
                        {{ $taskKey }}
                    </button>
                @endforeach
            </div>
            @foreach ($tasks as $taskKey => $task)
                <div x-show="activeTask === '{{ $taskKey }}'" class="rounded-lg bg-bg-elevated/60 border border-border-subtle p-4 text-sm">
                    <div class="flex justify-between items-center mb-1.5">
                        <strong class="text-text-primary">{{ $taskKey }} — {{ $task['title'] }}</strong>
                        <span class="text-xs text-text-muted">{{ $task['duration'] }}</span>
                    </div>
                    <p class="text-xs text-text-secondary leading-relaxed">{{ $task['instructions'] }}</p>
                </div>
            @endforeach
            <div class="rounded-lg bg-bg-elevated border border-border-subtle p-4 text-xs flex justify-between">
                <span>Rata-rata saat ini: <strong class="tabular-nums">{{ $readinessSummary['average'] ?? '-' }}/5.0</strong></span>
                <span>Skor 1–3: <strong class="tabular-nums">{{ $readinessSummary['skills_1_to_3_count'] }}/8</strong></span>
            </div>
        </aside>

        {{-- Right Pane: 8 Readiness Indicators --}}
        <form action="{{ route('stages.complete', [$cycle, 6]) }}" method="POST" class="lg:col-span-7 flex flex-col gap-3">
            @csrf
            @foreach ($items as $item)
                <div class="rounded-xl bg-bg-surface border border-border-subtle p-4 flex flex-col gap-2.5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="text-sm font-medium text-text-primary">{{ $item->indicator_label }}</span>
                        <div class="flex gap-1.5">
                            @for ($score = 1; $score <= 5; $score++)
                                <label class="cursor-pointer">
                                    <input type="radio" name="items[{{ $item->indicator_key }}][score_1_to_5]" value="{{ $score }}" @checked((int) old("items.{$item->indicator_key}.score_1_to_5", $item->score_1_to_5) === $score) class="sr-only peer" required>
                                    <span class="inline-flex h-7 w-7 items-center justify-center rounded-md border border-border-subtle bg-bg-elevated text-xs font-mono peer-checked:bg-accent-primary peer-checked:text-white peer-checked:border-accent-primary">{{ $score }}</span>
                                </label>
                            @endfor
                        </div>
                    </div>
                    <textarea name="items[{{ $item->indicator_key }}][task_artifact_text]" rows="2" placeholder="Artefak teks / ringkasan bukti tugas (opsional)" class="w-full rounded-lg px-3 py-1.5 text-xs">{{ old("items.{$item->indicator_key}.task_artifact_text", $item->task_artifact_text) }}</textarea>
                </div>
            @endforeach

            <div class="flex justify-end pt-2">
                <button type="submit" class="rounded-lg bg-accent-primary px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-500 cursor-pointer">
                    Selesaikan Stage 6 &amp; Tinjau Stage 7
                </button>
            </div>
        </form>
    </div>

    <x-error-tag-matrix :cycle="$cycle" skill="academic" :errorItems="$errorItems" :errorCodes="$errorCodes" :errorCategories="$errorCategories" />
</div>
@endsection
