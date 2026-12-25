@extends('layouts.app')

@section('title', 'Stage 1 — EF SET Baseline')
@section('header_title', "Cycle #{$cycle->cycle_number} • Stage 1: EF SET 4-Skill Baseline")

@section('content')
<div class="max-w-3xl mx-auto flex flex-col gap-5">
    <x-stage-action-strip :stage="1" />
    <x-stage-timer :stageLog="$stageLog" :autosaveUrl="route('stages.autosave', [$cycle, 1])" />

    <form action="{{ route('stages.complete', [$cycle, 1]) }}" method="POST" enctype="multipart/form-data" class="rounded-xl bg-bg-surface border border-border-subtle p-6 flex flex-col gap-4">
        @csrf
        <h1 class="text-lg font-semibold text-text-primary">Input Skor EF SET 4-Skill (0–100)</h1>
        <p class="text-xs text-text-secondary">Pemetaan CEFR otomatis kontinu: A1 (0–30), A2 (&gt;30–40), B1 (&gt;40–50), B2 (&gt;50–60), C1 (&gt;60–70), C2 (&gt;70–100).</p>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs text-text-secondary mb-1">Overall Score (0–100) *</label>
                <input type="number" step="0.5" min="0" max="100" name="overall_score" value="{{ old('overall_score', $efset?->overall_score) }}" required class="w-full rounded-lg px-3 py-2 text-sm tabular-nums">
            </div>
            <div>
                <label class="block text-xs text-text-secondary mb-1">Tanggal Tes</label>
                <input type="date" name="taken_at" value="{{ old('taken_at', $efset?->taken_at ?? now()->toDateString()) }}" class="w-full rounded-lg px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs text-text-secondary mb-1">Listening (0–100)</label>
                <input type="number" step="0.5" min="0" max="100" name="listening_score" value="{{ old('listening_score', $efset?->listening_score) }}" class="w-full rounded-lg px-3 py-2 text-sm tabular-nums">
            </div>
            <div>
                <label class="block text-xs text-text-secondary mb-1">Reading (0–100)</label>
                <input type="number" step="0.5" min="0" max="100" name="reading_score" value="{{ old('reading_score', $efset?->reading_score) }}" class="w-full rounded-lg px-3 py-2 text-sm tabular-nums">
            </div>
            <div>
                <label class="block text-xs text-text-secondary mb-1">Writing (0–100)</label>
                <input type="number" step="0.5" min="0" max="100" name="writing_score" value="{{ old('writing_score', $efset?->writing_score) }}" class="w-full rounded-lg px-3 py-2 text-sm tabular-nums">
            </div>
            <div>
                <label class="block text-xs text-text-secondary mb-1">Speaking (0–100)</label>
                <input type="number" step="0.5" min="0" max="100" name="speaking_score" value="{{ old('speaking_score', $efset?->speaking_score) }}" class="w-full rounded-lg px-3 py-2 text-sm tabular-nums">
            </div>
            <div>
                <label class="block text-xs text-text-secondary mb-1">Referensi Screenshot / Path Lokal</label>
                <input type="text" name="screenshot_ref" value="{{ old('screenshot_ref', $efset?->screenshot_ref) }}" class="w-full rounded-lg px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs text-text-secondary mb-1">Upload Screenshot Opsional (PNG/JPG/PDF, maks 10MB)</label>
                <input type="file" name="screenshot_upload" accept=".png,.jpg,.jpeg,.webp,.pdf" class="w-full rounded-lg px-3 py-1.5 text-xs">
            </div>
            <div class="md:col-span-2">
                <label class="block text-xs text-text-secondary mb-1">Catatan Kendala</label>
                <textarea name="notes" rows="3" class="w-full rounded-lg px-3 py-2 text-sm">{{ old('notes', $efset?->notes) }}</textarea>
            </div>
            <div>
                <label class="block text-xs text-text-secondary mb-1">Fatigue Score (1–5)</label>
                <input type="number" min="1" max="5" name="fatigue_score" value="{{ old('fatigue_score', $stageLog->fatigue_score) }}" class="w-full rounded-lg px-3 py-2 text-sm tabular-nums">
            </div>
        </div>

        <div class="flex justify-end gap-3 pt-2">
            <button type="submit" class="rounded-lg bg-accent-primary px-5 py-2 text-sm font-semibold text-white hover:bg-indigo-500 cursor-pointer">
                Selesaikan Stage 1 &amp; Lanjut
            </button>
        </div>
    </form>
</div>
@endsection
