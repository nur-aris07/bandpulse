@extends('layouts.app')

@section('title', 'Pratinjau Cycle Baru')
@section('header_title', 'Pratinjau Pembuatan Cycle Baru')

@section('content')
<div class="max-w-3xl mx-auto flex flex-col gap-5">
    @if ($cooldown['in_cooldown'])
        <x-guardrail-banner>
            EF SET masih dalam masa cooldown ({{ $cooldown['days_since_last'] }}/{{ $cooldown['cooldown_days'] }} hari). Anda tetap dapat melanjutkan cycle baru (non-blocking).
        </x-guardrail-banner>
    @endif

    <div class="rounded-xl bg-bg-surface border border-border-subtle p-6">
        <h1 class="text-xl font-semibold text-text-primary">Mulai Cycle #{{ $nextNumber }}</h1>
        <p class="text-xs text-text-secondary mt-1">
            Target snapshot yang akan dibekukan: <strong>IELTS {{ number_format($profile->target_ielts, 1) }}</strong> / <strong>CEFR {{ $profile->target_cefr }}</strong>.
            Rotasi bank soal menargetkan level <strong>{{ $rotation['target_cefr'] }}</strong>.
        </p>

        <h2 class="text-sm font-semibold text-text-primary mt-5 mb-2">Pratinjau Rotasi Set Soal</h2>
        <div class="divide-y divide-border-subtle border border-border-subtle rounded-lg bg-bg-elevated/40 text-sm">
            @foreach ($rotation['assignments'] as $skill => $assignment)
                <div class="px-4 py-3 flex items-center justify-between gap-3">
                    <div>
                        <span class="uppercase font-mono text-xs text-accent-secondary">{{ $skill }}</span>
                        <div class="text-text-primary font-medium">{{ $assignment['set']?->title ?? 'Belum ada set soal aktif' }}</div>
                    </div>
                    <span class="text-xs px-2 py-0.5 rounded-full border {{ $assignment['is_repeat_fallback'] ? 'border-status-warning/40 bg-status-warning/10 text-amber-300' : 'border-status-success/40 bg-status-success/10 text-emerald-300' }}">
                        {{ $assignment['is_repeat_fallback'] ? 'Rotasi Ulang' : 'Set Baru' }}
                    </span>
                </div>
            @endforeach
        </div>

        <form action="{{ route('cycles.store') }}" method="POST" class="mt-5 flex flex-col gap-4">
            @csrf
            <div>
                <label class="block text-xs text-text-secondary mb-1">Judul Cycle (opsional)</label>
                <input type="text" name="title" value="{{ old('title', $nextNumber === 1 ? 'Baseline Diagnostic' : "Re-Assessment Cycle #{$nextNumber}") }}" class="w-full rounded-lg px-3 py-2 text-sm">
            </div>

            @if ($rotation['requires_repeat_confirmation'])
                <label class="flex items-start gap-2.5 rounded-lg border border-status-warning/40 bg-status-warning/10 p-3 text-xs text-amber-200 cursor-pointer">
                    <input type="checkbox" name="confirm_repeat_rotation" value="1" required class="mt-0.5">
                    <span>Saya memahami bahwa seluruh set soal baru untuk satu atau lebih skill telah terpakai dan menyetujui rotasi ulang set soal sebelumnya.</span>
                </label>
            @endif

            <div class="flex justify-end gap-3">
                <a href="{{ route('dashboard') }}" class="rounded-lg bg-bg-elevated border border-border-subtle px-4 py-2 text-sm text-text-secondary">Batal</a>
                <button type="submit" class="rounded-lg bg-accent-primary px-5 py-2 text-sm font-semibold text-white hover:bg-indigo-500 cursor-pointer">
                    Mulai Cycle #{{ $nextNumber }}
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
