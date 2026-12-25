@extends('layouts.app')

@section('title', 'Stage 5 — Speaking Logger')
@section('header_title', "Cycle #{$cycle->cycle_number} • Stage 5: Speaking Logger (30 mnt)")

@section('content')
<div class="flex flex-col gap-5" x-data="{ activePart: 1 }">
    <x-stage-action-strip :stage="5" />
    <x-stage-timer :stageLog="$stageLog" :autosaveUrl="route('stages.autosave', [$cycle, 5])" />

    <x-guardrail-banner>
        Tanpa bukti rekaman audio maupun penilaian evaluator manusia, status otomatis terkunci ke <strong>partial_transcript_only</strong> dan band Speaking penuh tidak diklaim.
    </x-guardrail-banner>

    <form action="{{ route('stages.complete', [$cycle, 5]) }}" method="POST" enctype="multipart/form-data" class="flex flex-col gap-5">
        @csrf
        <div class="flex gap-2">
            @foreach ([1 => 'Part 1 (4–5m)', 2 => 'Part 2 (1m+2m)', 3 => 'Part 3 (4–5m)'] as $pNum => $pLabel)
                <button type="button" @click="activePart = {{ $pNum }}" :class="activePart === {{ $pNum }} ? 'bg-accent-primary text-white' : 'bg-bg-elevated text-text-secondary'" class="rounded-lg px-4 py-2 text-xs font-semibold cursor-pointer">
                    {{ $pLabel }}
                </button>
            @endforeach
        </div>

        @foreach ([1, 2, 3] as $partNumber)
            @php $att = $attempts->get($partNumber); @endphp
            <div x-show="activePart === {{ $partNumber }}" class="rounded-xl bg-bg-surface border border-border-subtle p-5 flex flex-col gap-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <div class="text-xs uppercase font-mono text-accent-secondary">Speaking Part {{ $partNumber }}</div>
                        <p class="text-sm text-text-primary mt-1">{{ $promptsByPart[$partNumber] }}</p>
                    </div>
                    <span class="rounded-full border border-status-warning/40 bg-status-warning/10 px-2.5 py-1 text-[11px] font-mono text-amber-300">
                        {{ $att?->band_status ?? 'partial_transcript_only' }}
                    </span>
                </div>

                <div>
                    <label class="block text-xs text-text-secondary mb-1">Transkrip Mentah (pertahankan filler words &amp; jeda)</label>
                    <textarea
                        name="parts[{{ $partNumber }}][raw_transcript]"
                        rows="6"
                        spellcheck="false"
                        autocorrect="off"
                        autocapitalize="off"
                        class="w-full rounded-lg p-3 text-sm"
                    >{{ old("parts.{$partNumber}.raw_transcript", $att?->raw_transcript ?? '') }}</textarea>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                    <div>
                        <label class="block text-text-secondary mb-1">Referensi Audio Lokal (path teks)</label>
                        <input type="text" name="parts[{{ $partNumber }}][audio_file_ref]" value="{{ old("parts.{$partNumber}.audio_file_ref", $att?->audio_file_ref) }}" class="w-full rounded-lg px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-text-secondary mb-1">Upload Audio Opsional (MP3/M4A/WAV/OGG)</label>
                        <input type="file" name="parts[{{ $partNumber }}][audio_upload]" accept=".mp3,.m4a,.wav,.ogg" class="w-full rounded-lg px-3 py-1.5">
                    </div>
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="parts[{{ $partNumber }}][has_audio_evidence]" value="1" @checked(old("parts.{$partNumber}.has_audio_evidence", $att?->has_audio_evidence))>
                        <span>Ada bukti rekaman audio</span>
                    </label>
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="parts[{{ $partNumber }}][has_human_review]" value="1" @checked(old("parts.{$partNumber}.has_human_review", $att?->has_human_review))>
                        <span>Sudah dinilai evaluator manusia</span>
                    </label>
                </div>

                <div class="grid grid-cols-2 md:grid-cols-6 gap-3 text-xs">
                    <div>
                        <label class="block text-text-muted mb-1">FC (0–9)</label>
                        <input type="number" step="0.5" min="0" max="9" name="parts[{{ $partNumber }}][score_fc]" value="{{ old("parts.{$partNumber}.score_fc", $att?->score_fc) }}" class="w-full rounded-lg px-2 py-1.5 tabular-nums">
                    </div>
                    <div>
                        <label class="block text-text-muted mb-1">LR (0–9)</label>
                        <input type="number" step="0.5" min="0" max="9" name="parts[{{ $partNumber }}][score_lr]" value="{{ old("parts.{$partNumber}.score_lr", $att?->score_lr) }}" class="w-full rounded-lg px-2 py-1.5 tabular-nums">
                    </div>
                    <div>
                        <label class="block text-text-muted mb-1">GRA (0–9)</label>
                        <input type="number" step="0.5" min="0" max="9" name="parts[{{ $partNumber }}][score_gra]" value="{{ old("parts.{$partNumber}.score_gra", $att?->score_gra) }}" class="w-full rounded-lg px-2 py-1.5 tabular-nums">
                    </div>
                    <div>
                        <label class="block text-text-muted mb-1">P (0–9)</label>
                        <input type="number" step="0.5" min="0" max="9" name="parts[{{ $partNumber }}][score_p]" value="{{ old("parts.{$partNumber}.score_p", $att?->score_p) }}" class="w-full rounded-lg px-2 py-1.5 tabular-nums">
                    </div>
                    <div>
                        <label class="block text-text-muted mb-1">Confidence (1–5)</label>
                        <input type="number" min="1" max="5" name="parts[{{ $partNumber }}][confidence_score]" value="{{ old("parts.{$partNumber}.confidence_score", $att?->confidence_score) }}" class="w-full rounded-lg px-2 py-1.5 tabular-nums">
                    </div>
                    <div>
                        <label class="block text-text-muted mb-1">Fatigue (1–5)</label>
                        <input type="number" min="1" max="5" name="parts[{{ $partNumber }}][fatigue_score]" value="{{ old("parts.{$partNumber}.fatigue_score", $att?->fatigue_score) }}" class="w-full rounded-lg px-2 py-1.5 tabular-nums">
                    </div>
                </div>
            </div>
        @endforeach

        <div class="flex justify-end">
            <button type="submit" class="rounded-lg bg-accent-primary px-5 py-2 text-sm font-semibold text-white hover:bg-indigo-500 cursor-pointer">
                Selesaikan Stage 5 &amp; Lanjut
            </button>
        </div>
    </form>

    <x-error-tag-matrix :cycle="$cycle" skill="speaking" :errorItems="$errorItems" :errorCodes="$errorCodes" :errorCategories="$errorCategories" />
</div>
@endsection
