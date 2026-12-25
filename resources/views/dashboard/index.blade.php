@extends('layouts.app')

@section('title', 'Dashboard')
@section('header_title', 'Dashboard & Cycle Tracker')

@section('content')
<div class="flex flex-col gap-6">
    {{-- Onboarding Panel (if profile id=1 not yet configured) --}}
    @if (! $profile->is_onboarded)
        <section class="surface-card rounded-xl bg-bg-surface border border-accent-secondary/40 p-5">
            <div class="flex items-center gap-3.5">
                <div class="h-14 w-14 rounded-xl border border-white/10 ring-1 ring-inset ring-white/5 bg-bg-elevated/80 p-1 overflow-hidden shrink-0">
                    <img src="{{ asset('images/brand/bandpulse-primary-brandmark-dark.webp') }}" alt="BandPulse" loading="lazy" width="56" height="56" class="h-full w-full rounded-lg object-cover">
                </div>
                <div>
                    <h2 class="text-base font-semibold text-text-primary">Selamat Datang di BandPulse — Atur Target S2 Anda</h2>
                    <p class="text-xs text-text-secondary mt-1">Seluruh data tersimpan lokal di perangkat Anda (offline-first). Lengkapi profil default sebelum memulai Cycle #1.</p>
                </div>
            </div>
            <form action="{{ route('settings.profile.update') }}" method="POST" class="mt-4 grid grid-cols-1 md:grid-cols-3 gap-3">
                @csrf
                @method('PUT')
                <div>
                    <label class="block text-xs text-text-secondary mb-1">Nama Tampilan</label>
                    <input type="text" name="display_name" value="{{ old('display_name', $profile->display_name) }}" required class="w-full rounded-lg px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs text-text-secondary mb-1">Target IELTS</label>
                    <input type="number" step="0.5" min="0" max="9" name="target_ielts" value="{{ number_format((float) old('target_ielts', $profile->target_ielts), 1, '.', '') }}" required class="w-full rounded-lg px-3 py-2 text-sm tabular-nums">
                </div>
                <div>
                    <label class="block text-xs text-text-secondary mb-1">Target CEFR</label>
                    <select name="target_cefr" required class="w-full rounded-lg px-3 py-2 text-sm">
                        @foreach (['A1','A2','B1','B2','C1','C2'] as $level)
                            <option value="{{ $level }}" @selected(old('target_cefr', $profile->target_cefr) === $level)>{{ $level }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="md:col-span-2">
                    <label class="block text-xs text-text-secondary mb-1">Bidang Studi S2</label>
                    <input type="text" name="target_field" value="{{ old('target_field', $profile->target_field) }}" placeholder="Mis. Computer Science, Public Policy" class="w-full rounded-lg px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs text-text-secondary mb-1">Cooldown EF SET (hari)</label>
                    <input type="number" min="0" max="365" name="efset_cooldown_days" value="{{ old('efset_cooldown_days', $profile->efset_cooldown_days) }}" required class="w-full rounded-lg px-3 py-2 text-sm tabular-nums">
                </div>
                <div class="md:col-span-3 flex justify-end">
                    <button type="submit" class="rounded-lg bg-accent-primary px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500 cursor-pointer">
                        Simpan Profil &amp; Target
                    </button>
                </div>
            </form>
        </section>
    @endif

    {{-- Cooldown Notice --}}
    @if ($cooldown['in_cooldown'])
        <x-guardrail-banner>
            Pengingat EF SET Cooldown: Tes terakhir tercatat {{ $cooldown['last_taken_at'] }} ({{ $cooldown['days_since_last'] }} hari lalu). Tersisa {{ $cooldown['days_remaining'] }} hari dari aturan {{ $cooldown['cooldown_days'] }} hari (peringatan non-blocking).
        </x-guardrail-banner>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-stretch">
        {{-- Main Column --}}
        <div class="lg:col-span-8 flex flex-col gap-5">
            @if ($activeCycle)
                @php
                    $completedCount = $activeCycle->completedStagesCount();
                    $pct = (int) round(($completedCount / 7) * 100);
                    $remainingMinutes = $activeCycle->remainingPlannedMinutes();
                    $stage0Checked = $activeCycle->stage0Checklists->where('is_checked', true)->count();
                    $nextStage = $activeCycle->nextActionableStage();
                    $nextStageUrl = $nextStage >= 7
                        ? route('reports.show', $activeCycle)
                        : route('stages.show', ['cycle' => $activeCycle, 'stage' => $nextStage]);
                @endphp
                <section class="surface-card h-full rounded-xl bg-bg-surface p-5">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <div class="text-xs text-accent-secondary font-medium uppercase tracking-wide">Cycle #{{ $activeCycle->cycle_number }} — In Progress</div>
                            <h1 class="text-xl font-semibold text-text-primary mt-0.5">{{ $activeCycle->title }}</h1>
                        </div>
                        <a href="{{ $nextStageUrl }}" class="rounded-lg bg-accent-primary px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">
                            Lanjutkan Stage {{ $nextStage }}
                        </a>
                    </div>

                    <div class="mt-4">
                        <div class="flex items-center justify-between text-xs text-text-secondary mb-1.5">
                            <span class="tabular-nums">{{ $completedCount }}/7 Tahap Selesai ({{ $pct }}%)</span>
                            <span class="tabular-nums">Sisa waktu aktif: ±{{ $remainingMinutes }} mnt</span>
                        </div>
                        <div class="h-2.5 w-full rounded-full bg-bg-elevated overflow-hidden">
                            <div class="h-full bg-accent-secondary transition-all" style="width: {{ $pct }}%"></div>
                        </div>
                    </div>

                    {{-- Stage 0 Strip --}}
                    <div class="mt-4 flex items-center justify-between rounded-lg bg-bg-elevated border border-border-subtle px-3.5 py-2.5 text-xs">
                        <span>Stage 0 Protocol Checklist: <strong class="tabular-nums">{{ $stage0Checked }}/9 item</strong></span>
                        <a href="{{ route('stages.show', ['cycle' => $activeCycle, 'stage' => 0]) }}" class="text-accent-secondary hover:underline">Buka Stage 0</a>
                    </div>

                    {{-- 7 Stage Vertical Roadmap --}}
                    <div class="mt-4 flex flex-col gap-2.5">
                        @foreach ($activeCycle->stageLogs as $log)
                            @php
                                $isStage7 = $log->stage_number === 7;
                                $coreDone = $activeCycle->areCoreStagesCompleted();
                                $unlocked = $isStage7 ? $coreDone : ($log->stage_number <= max($activeCycle->current_stage, $nextStage));
                                $stageUrl = $isStage7
                                    ? route('reports.show', $activeCycle)
                                    : route('stages.show', [$activeCycle, $log->stage_number]);
                            @endphp
                            <div class="flex items-center justify-between gap-3 rounded-lg border border-border-subtle px-4 py-3 {{ $log->status === 'completed' ? 'bg-status-success/5' : 'bg-bg-elevated/50' }}">
                                <div>
                                    <div class="text-sm font-medium text-text-primary">Stage {{ $log->stage_number }} — {{ $log->stage_name }}</div>
                                    <div class="text-xs text-text-muted tabular-nums">Estimasi {{ $log->planned_minutes }} mnt • Status: {{ $log->status }}</div>
                                </div>
                                @if ($unlocked)
                                    <a href="{{ $stageUrl }}" class="rounded-md px-3 py-1.5 text-xs font-medium {{ $log->status === 'completed' ? 'bg-status-success/15 text-emerald-300 border border-status-success/30' : 'bg-accent-primary text-white hover:bg-indigo-500' }}">
                                        {{ $log->status === 'completed' ? 'Tinjau' : ($isStage7 ? 'Buka Laporan' : 'Mulai / Lanjut') }}
                                    </a>
                                @else
                                    <span class="text-xs text-text-muted">Terkunci</span>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </section>
            @else
                <section class="surface-card h-full rounded-xl bg-bg-surface p-6 text-center flex flex-col items-center justify-center gap-3">
                    <div class="h-14 w-14 rounded-xl border border-white/10 ring-1 ring-inset ring-white/5 bg-bg-elevated/80 p-1 overflow-hidden">
                        <img src="{{ asset('images/brand/bandpulse-primary-brandmark-dark.webp') }}" alt="BandPulse" loading="lazy" width="56" height="56" class="h-full w-full rounded-lg object-cover">
                    </div>
                    <h1 class="text-2xl font-semibold tracking-tight text-text-primary">Continuous 7-Stage Diagnostic</h1>
                    <p class="text-sm text-text-secondary max-w-xl">
                        Mulai siklus evaluasi mandiri bahasa Inggris (±390 menit aktif, dapat dijeda kapan saja) untuk memetakan kemampuan CEFR, skor IELTS 4 skill, Grammar/Vocabulary, dan kesiapan kuliah S2.
                    </p>
                    <a href="{{ route('cycles.create') }}" class="mt-2 rounded-lg bg-accent-primary px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-500">
                        Start New Cycle
                    </a>
                </section>
            @endif

            {{-- Completed Cycles History --}}
            @if ($completedCycles->isNotEmpty())
                <section class="rounded-xl bg-bg-surface border border-border-subtle p-5">
                    <h2 class="text-sm font-semibold text-text-primary mb-3">Riwayat Cycle Selesai</h2>
                    <div class="divide-y divide-border-subtle text-sm">
                        @foreach ($completedCycles as $c)
                            <div class="py-3 flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <div class="font-medium text-text-primary">Cycle #{{ $c->cycle_number }} — {{ $c->title }}</div>
                                    <div class="text-xs text-text-muted tabular-nums">
                                        CEFR: {{ $c->efsetResult?->overall_cefr ?? '-' }} •
                                        IELTS: {{ $c->diagnosticReport?->estimated_overall_ielts ?? 'Partial' }} •
                                        Readiness: {{ $c->diagnosticReport?->academic_readiness_avg ?? '-' }}/5
                                    </div>
                                </div>
                                <a href="{{ route('reports.show', $c) }}" class="text-xs text-accent-secondary hover:underline">Lihat Laporan</a>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif
        </div>

        {{-- Right Rail: Target Overview --}}
        <aside class="lg:col-span-4 flex flex-col gap-4">
            <div class="surface-card h-full rounded-xl bg-bg-surface p-5 flex flex-col justify-between gap-4">
                <div class="flex flex-col gap-4">
                    <h2 class="text-sm font-semibold text-text-primary">Target S2 ({{ $profile->display_name }})</h2>
                    <div class="grid grid-cols-2 gap-3">
                        <div class="rounded-lg bg-bg-elevated p-3 border border-border-subtle/80">
                            <div class="text-[11px] text-text-muted">Target IELTS</div>
                            <div class="text-2xl font-bold tabular-nums text-text-primary">{{ number_format((float) $profile->target_ielts, 1) }}</div>
                        </div>
                        <div class="rounded-lg bg-bg-elevated p-3 border border-border-subtle/80">
                            <div class="text-[11px] text-text-muted">Target CEFR</div>
                            <div class="text-2xl font-bold text-text-primary">{{ $profile->target_cefr }}</div>
                        </div>
                    </div>
                    <div class="rounded-lg bg-bg-elevated p-3 border border-border-subtle/80">
                        <div class="text-[11px] text-text-muted">Benchmark Academic Readiness S2</div>
                        <div class="text-lg font-bold tabular-nums text-status-success">{{ number_format($benchmark, 1) }} / 5.0</div>
                    </div>
                </div>
                @if ($profile->target_field)
                    <div class="text-xs text-text-secondary">Bidang studi: <span class="text-text-primary">{{ $profile->target_field }}</span></div>
                @endif
            </div>
        </aside>
    </div>
</div>
@endsection
