@extends('layouts.app')

@section('title', 'Stage 3 — Reading Lab')
@section('header_title', "Cycle #{$cycle->cycle_number} • Stage 3: Reading Lab (70 mnt)")

@section('content')
<div class="flex flex-col gap-5">
    <x-stage-action-strip :stage="3" />
    <x-stage-timer :stageLog="$stageLog" :autosaveUrl="route('stages.autosave', [$cycle, 3])" />

    @if ($assignedSet)
        <div class="rounded-xl bg-bg-surface border border-border-subtle p-4 text-xs text-text-secondary">
            <strong class="text-text-primary">Set Ditugaskan:</strong> {{ $assignedSet->set_code }} — {{ $assignedSet->title }}.
            {{ $assignedSet->items->first()?->prompt_text }}
        </div>
    @endif

    <form
        action="{{ route('stages.complete', [$cycle, 3]) }}"
        method="POST"
        x-data="bandCalculator({
            skill: 'reading',
            initialCorrect: {{ (int) old('correct_count', $result?->correct_count ?? 0) }},
            initialWrong: {{ (int) old('wrong_count', $result?->wrong_count ?? 0) }},
            initialUnanswered: {{ (int) old('unanswered_count', $result?->unanswered_count ?? 40) }},
            initialOverrideEnabled: {{ old('override_band', $result?->override_band) !== null ? 'true' : 'false' }},
            initialOverrideBand: @js(old('override_band', $result?->override_band ?? '')),
            initialOverrideReason: @js(old('override_reason', $result?->override_reason ?? '')),
            conversionTable: @js(config('bandpulse.ielts_conversion.reading', []))
        })"
        class="rounded-xl bg-bg-surface border border-border-subtle p-6 flex flex-col gap-4"
    >
        @csrf
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h1 class="text-lg font-semibold text-text-primary">Kalkulator Estimasi Band Academic Reading</h1>
                <p class="text-xs text-text-muted">Estimasi diagnostik — cut-score resmi dapat berbeda antarset soal. Total Benar + Salah + Kosong = 40.</p>
            </div>
            <div class="rounded-lg bg-bg-elevated border border-border-subtle px-4 py-2 text-right">
                <div class="text-[11px] text-text-muted">Estimasi Band</div>
                <div class="text-2xl font-bold font-mono tabular-nums text-accent-secondary" x-text="estimatedBand">{{ $result?->estimated_band !== null ? number_format($result->estimated_band, 1) : '0.0' }}</div>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="block text-xs text-text-secondary mb-1">Benar (0–40)</label>
                <input type="number" min="0" max="40" name="correct_count" x-model.number="correct" @input="rebalanceFromCorrect()" required class="w-full rounded-lg px-3 py-2 text-sm tabular-nums">
            </div>
            <div>
                <label class="block text-xs text-text-secondary mb-1">Salah (0–40)</label>
                <input type="number" min="0" max="40" name="wrong_count" x-model.number="wrong" @input="rebalanceFromWrong()" required class="w-full rounded-lg px-3 py-2 text-sm tabular-nums">
            </div>
            <div>
                <label class="block text-xs text-text-secondary mb-1">Tidak Terjawab (0–40)</label>
                <input type="number" min="0" max="40" name="unanswered_count" x-model.number="unanswered" required class="w-full rounded-lg px-3 py-2 text-sm tabular-nums">
            </div>
            <div>
                <label class="block text-xs text-text-secondary mb-1">Durasi Passage 1 (detik)</label>
                <input type="number" min="0" name="passage1_seconds" value="{{ old('passage1_seconds', $result?->passage1_seconds) }}" class="w-full rounded-lg px-3 py-2 text-sm tabular-nums">
            </div>
            <div>
                <label class="block text-xs text-text-secondary mb-1">Durasi Passage 2 (detik)</label>
                <input type="number" min="0" name="passage2_seconds" value="{{ old('passage2_seconds', $result?->passage2_seconds) }}" class="w-full rounded-lg px-3 py-2 text-sm tabular-nums">
            </div>
            <div>
                <label class="block text-xs text-text-secondary mb-1">Durasi Passage 3 (detik)</label>
                <input type="number" min="0" name="passage3_seconds" value="{{ old('passage3_seconds', $result?->passage3_seconds) }}" class="w-full rounded-lg px-3 py-2 text-sm tabular-nums">
            </div>
            <div class="md:col-span-2">
                <label class="block text-xs text-text-secondary mb-1">Sumber Set</label>
                <input type="text" name="source_name" value="{{ old('source_name', $result?->source_name) }}" class="w-full rounded-lg px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs text-text-secondary mb-1">Fatigue Score (1–5)</label>
                <input type="number" min="1" max="5" name="fatigue_score" value="{{ old('fatigue_score', $result?->fatigue_score ?? $stageLog->fatigue_score) }}" class="w-full rounded-lg px-3 py-2 text-sm tabular-nums">
            </div>
        </div>

        <div class="rounded-lg bg-bg-elevated/60 border border-border-subtle p-4 flex flex-col gap-3">
            <label class="flex items-center gap-2 text-xs font-medium text-text-primary cursor-pointer">
                <input type="checkbox" x-model="overrideEnabled">
                <span>Aktifkan Manual Override Band (wajib isi alasan)</span>
            </label>
            <div x-show="overrideEnabled" class="grid grid-cols-1 md:grid-cols-3 gap-3">
                <div>
                    <label class="block text-xs text-text-secondary mb-1">Override Band (0–9)</label>
                    <input type="number" step="0.5" min="0" max="9" name="override_band" x-model="overrideBand" class="w-full rounded-lg px-3 py-2 text-sm tabular-nums">
                </div>
                <div class="md:col-span-2">
                    <label class="block text-xs text-text-secondary mb-1">Alasan Override (Wajib)</label>
                    <input type="text" name="override_reason" x-model="overrideReason" class="w-full rounded-lg px-3 py-2 text-sm">
                </div>
            </div>
        </div>

        <div class="flex justify-end">
            <button type="submit" :disabled="!canSubmit" class="rounded-lg bg-accent-primary px-5 py-2 text-sm font-semibold text-white hover:bg-indigo-500 disabled:opacity-40 cursor-pointer">
                Selesaikan Stage 3 &amp; Lanjut
            </button>
        </div>
    </form>

    <x-error-tag-matrix :cycle="$cycle" skill="reading" :errorItems="$errorItems" :errorCodes="$errorCodes" :errorCategories="$errorCategories" />
</div>
@endsection
