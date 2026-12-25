@extends('layouts.app')

@section('title', "Stage 7 — Diagnostic Report Cycle #{$cycle->cycle_number}")
@section('header_title', "Cycle #{$cycle->cycle_number} • Stage 7: Diagnostic Report")

@section('content')
<div class="flex flex-col gap-6">
    {{-- Print-Only Light Brand Header --}}
    <div class="hidden print:flex items-center justify-between border-b border-slate-300 pb-4">
        <img src="{{ asset('images/brand/bandpulse-horizontal-lockup-light.svg') }}" alt="BandPulse" class="h-9 w-auto object-contain">
        <div class="text-right text-xs text-slate-600">
            <div>Cycle #{{ $cycle->cycle_number }} — {{ $cycle->title }}</div>
            <div>Target: IELTS {{ $cycle->target_ielts_snapshot }} / CEFR {{ $cycle->target_cefr_snapshot }}</div>
        </div>
    </div>

    {{-- Action Bar --}}
    <div class="no-print flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-semibold text-text-primary">Diagnostic Report — Cycle #{{ $cycle->cycle_number }}</h1>
            <p class="text-xs text-text-muted">Target Snapshot: IELTS {{ $cycle->target_ielts_snapshot }} / CEFR {{ $cycle->target_cefr_snapshot }}</p>
        </div>
        <div class="flex flex-wrap gap-2">
            @if ($report)
                <a href="{{ route('reports.export', [$cycle, 'md']) }}" class="rounded-lg bg-bg-elevated border border-border-subtle px-3 py-2 text-xs font-medium text-text-primary">Export Markdown (.md)</a>
                <a href="{{ route('reports.export', [$cycle, 'json']) }}" class="rounded-lg bg-bg-elevated border border-border-subtle px-3 py-2 text-xs font-medium text-text-primary">Export JSON</a>
                <button type="button" onclick="window.print()" class="rounded-lg bg-bg-elevated border border-border-subtle px-3 py-2 text-xs font-medium text-text-primary cursor-pointer">Cetak / PDF</button>
            @endif
            <form action="{{ route('reports.generate', $cycle) }}" method="POST">
                @csrf
                <button type="submit" class="rounded-lg bg-accent-primary px-4 py-2 text-xs font-semibold text-white hover:bg-indigo-500 cursor-pointer">
                    {{ $report ? 'Generate Ulang Laporan' : 'Generate Diagnostic Report' }}
                </button>
            </form>
        </div>
    </div>

    {{-- Pre-Generate Grammar & Vocabulary Mapping Review --}}
    <section class="no-print rounded-xl bg-bg-surface border border-border-subtle p-5">
        <h2 class="text-sm font-semibold text-text-primary mb-3">Tinjau Pemetaan Grammar &amp; Vocabulary (Sumber Kebenaran)</h2>
        <form action="{{ route('reports.mappings.update', $cycle) }}" method="POST" class="flex flex-col gap-4">
            @csrf
            @method('PUT')
            @php $idx = 0; @endphp
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                @foreach ($grammarMappings->concat($vocabularyMappings) as $mapping)
                    <div class="rounded-lg bg-bg-elevated/60 border border-border-subtle p-3 flex flex-col gap-2 text-xs">
                        <input type="hidden" name="mappings[{{ $idx }}][domain]" value="{{ $mapping->domain }}">
                        <input type="hidden" name="mappings[{{ $idx }}][component_key]" value="{{ $mapping->component_key }}">
                        <div class="flex items-center justify-between">
                            <span class="font-medium text-text-primary">{{ $mapping->component_label }}</span>
                            <span class="uppercase font-mono text-[10px] text-text-muted">{{ $mapping->domain }}</span>
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <select name="mappings[{{ $idx }}][status]" class="rounded-md px-2 py-1">
                                @foreach ($mappingStatuses as $statusKey => $statusLabel)
                                    <option value="{{ $statusKey }}" @selected($mapping->status === $statusKey)>{{ $statusLabel }}</option>
                                @endforeach
                            </select>
                            <input type="number" min="0" name="mappings[{{ $idx }}][evidence_count]" value="{{ $mapping->evidence_count }}" placeholder="Bukti" class="rounded-md px-2 py-1 tabular-nums">
                        </div>
                    </div>
                    @php $idx++; @endphp
                @endforeach
            </div>
            <div class="flex justify-end">
                <button type="submit" class="rounded-lg bg-accent-secondary px-4 py-2 text-xs font-semibold text-white cursor-pointer">
                    Simpan Mapping
                </button>
            </div>
        </form>
    </section>

    @if ($report)
        {{-- KPI Row --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="print-surface rounded-xl bg-bg-surface border border-border-subtle p-4">
                <div class="text-xs text-text-muted print-muted">Current CEFR</div>
                <div class="text-2xl font-bold mt-1">{{ $report->proficiency_profile_json['overall_cefr'] ?? '-' }}</div>
            </div>
            <div class="print-surface rounded-xl bg-bg-surface border border-border-subtle p-4">
                <div class="text-xs text-text-muted print-muted">Estimated IELTS</div>
                <div class="text-2xl font-bold font-mono tabular-nums mt-1">{{ $report->estimated_overall_ielts !== null ? number_format($report->estimated_overall_ielts, 1) : 'Partial' }}</div>
            </div>
            <div class="print-surface rounded-xl bg-bg-surface border border-border-subtle p-4">
                <div class="text-xs text-text-muted print-muted">Academic Readiness</div>
                <div class="text-2xl font-bold font-mono tabular-nums mt-1">{{ $report->academic_readiness_avg !== null ? number_format($report->academic_readiness_avg, 2) : '-' }}/5</div>
            </div>
            <div class="print-surface rounded-xl bg-bg-surface border border-border-subtle p-4">
                <div class="text-xs text-text-muted print-muted">Indikator Skor 1–3</div>
                <div class="text-2xl font-bold font-mono tabular-nums mt-1">{{ $report->skills_1_to_3_count ?? 0 }}/8</div>
            </div>
        </div>

        {{-- 9-Section Report --}}
        <section class="print-surface rounded-xl bg-bg-surface border border-border-subtle p-6 flex flex-col gap-5 text-sm">
            <div>
                <h2 class="text-base font-semibold">1. Executive Summary</h2>
                <p class="text-text-secondary print-muted mt-1 leading-relaxed">{{ $report->executive_summary }}</p>
            </div>

            <div>
                <h2 class="text-base font-semibold mb-2">3. IELTS Skill Profile</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-3">
                    @foreach ($report->ielts_skill_profile_json['skills'] ?? [] as $skill => $info)
                        <div class="print-surface rounded-lg bg-bg-elevated/60 border border-border-subtle p-3">
                            <div class="flex items-center justify-between text-xs">
                                <span class="uppercase font-mono text-text-muted">{{ $skill }}</span>
                                <x-cycle-delta-pill :delta="$info['delta_vs_prev'] ?? null" />
                            </div>
                            <div class="text-xl font-bold font-mono tabular-nums mt-1">{{ $info['band'] !== null ? number_format((float) $info['band'], 1) : 'Partial' }}</div>
                            @if (!empty($info['status']) && $info['status'] === 'partial_transcript_only')
                                <div class="text-[11px] text-amber-300 mt-1">partial_transcript_only</div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <h2 class="text-base font-semibold mb-2">4. Grammar Mapping</h2>
                    <div class="flex flex-col gap-1.5 text-xs">
                        @foreach ($report->grammar_mapping_json ?? [] as $item)
                            <div class="flex justify-between items-center rounded-md bg-bg-elevated/40 px-3 py-2">
                                <span>{{ $item['component_label'] }}</span>
                                <span class="font-mono px-2 py-0.5 rounded bg-bg-elevated text-text-secondary">{{ $item['status'] }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
                <div>
                    <h2 class="text-base font-semibold mb-2">5. Vocabulary Mapping</h2>
                    <div class="flex flex-col gap-1.5 text-xs">
                        @foreach ($report->vocabulary_mapping_json ?? [] as $item)
                            <div class="flex justify-between items-center rounded-md bg-bg-elevated/40 px-3 py-2">
                                <span>{{ $item['component_label'] }}</span>
                                <span class="font-mono px-2 py-0.5 rounded bg-bg-elevated text-text-secondary">{{ $item['status'] }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <div>
                <h2 class="text-base font-semibold mb-2">7. Root Cause Analysis</h2>
                <div class="text-xs text-text-secondary">
                    Total error items: <strong class="tabular-nums">{{ $report->root_cause_analysis_json['total_errors'] ?? 0 }}</strong>
                    <x-cycle-delta-pill :delta="$report->root_cause_analysis_json['delta_errors_vs_prev'] ?? null" :invertGood="true" suffix=" errors" />
                </div>
            </div>

            <div>
                <h2 class="text-base font-semibold mb-2">9. Personal Learning Roadmap (90 Hari)</h2>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                    @foreach ($report->learning_roadmap_90d_json ?? [] as $phase)
                        <div class="print-surface rounded-lg bg-bg-elevated/50 border border-border-subtle p-4 text-xs">
                            <div class="font-semibold text-accent-secondary">{{ $phase['phase'] }}</div>
                            <div class="mt-1 font-medium">{{ $phase['focus'] }}</div>
                            <ul class="mt-2 list-disc list-inside text-text-secondary flex flex-col gap-1">
                                @foreach ($phase['actions'] ?? [] as $action)
                                    <li>{{ $action }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- Custom Notes (preserved on regenerate) --}}
        <section class="no-print rounded-xl bg-bg-surface border border-border-subtle p-5">
            <h2 class="text-sm font-semibold text-text-primary mb-2">Catatan Kustom Pengguna</h2>
            <form action="{{ route('reports.notes.update', $cycle) }}" method="POST" class="flex flex-col gap-3">
                @csrf
                @method('PUT')
                <textarea name="custom_notes" rows="3" placeholder="Tambahkan refleksi pribadi Anda..." class="w-full rounded-lg p-3 text-sm">{{ old('custom_notes', $report->custom_notes) }}</textarea>
                <div class="flex justify-end">
                    <button type="submit" class="rounded-lg bg-bg-elevated border border-border-subtle px-4 py-2 text-xs font-medium text-text-primary cursor-pointer">
                        Simpan Catatan
                    </button>
                </div>
            </form>
        </section>
    @endif
</div>
@endsection
