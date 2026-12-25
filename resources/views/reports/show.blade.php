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

    {{-- Pre-Finalize Draft Warning --}}
    @if (! $canFinalizeReport)
        <x-guardrail-banner>
            Mode Draf Pratinjau: Stage 1–6 belum seluruhnya selesai, sehingga Stage 7 belum akan ditandai selesai penuh. Anda tetap dapat menyimpan pemetaan Grammar &amp; Vocabulary dan melihat pratinjau laporan.
        </x-guardrail-banner>
    @endif

    @if ($isReportStale)
        <x-guardrail-banner>
            Pemetaan Grammar &amp; Vocabulary diperbarui setelah laporan terakhir dibuat. Klik <strong>2. Generate Ulang Laporan</strong> agar ringkasan laporan sinkron.
        </x-guardrail-banner>
    @endif

    {{-- Action Bar --}}
    <div class="no-print flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-semibold text-text-primary">Diagnostic Report — Cycle #{{ $cycle->cycle_number }}</h1>
            <p class="text-xs text-text-muted">Target Snapshot: IELTS {{ number_format((float) $cycle->target_ielts_snapshot, 1) }} / CEFR {{ $cycle->target_cefr_snapshot }}</p>
        </div>
        <div class="flex flex-wrap gap-2">
            @if ($report)
                <a href="{{ route('reports.export', [$cycle, 'md']) }}" class="rounded-lg bg-bg-elevated border border-border-subtle px-3 py-2 text-xs font-medium text-text-primary">Export Markdown (.md)</a>
                <a href="{{ route('reports.export', [$cycle, 'json']) }}" class="rounded-lg bg-bg-elevated border border-border-subtle px-3 py-2 text-xs font-medium text-text-primary">Export JSON</a>
                <button type="button" onclick="window.print()" class="rounded-lg bg-bg-elevated border border-border-subtle px-3 py-2 text-xs font-medium text-text-primary cursor-pointer">Cetak / PDF</button>
            @endif
        </div>
    </div>

    {{-- Step 1: Pre-Generate Grammar & Vocabulary Mapping Review --}}
    <section class="no-print surface-card rounded-xl bg-bg-surface p-5" x-data="{ isDirty: false }">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
            <div>
                <h2 class="text-sm font-semibold text-text-primary">Langkah 1 — Tinjau &amp; Simpan Pemetaan Grammar &amp; Vocabulary</h2>
                <p class="text-xs text-text-muted mt-0.5">Satuan jumlah bukti: <strong>sampel</strong> (<strong>0 = Belum Terukur</strong>). Perubahan manual akan tersimpan di snapshot laporan berikutnya.</p>
            </div>
            <span x-show="isDirty" class="rounded-full bg-status-warning/15 border border-status-warning/40 px-2.5 py-0.5 text-[11px] text-amber-300">Belum Disimpan</span>
        </div>

        <div class="mb-4 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-2 text-[11px]">
            @foreach ($mappingRubric as $rKey => $rDesc)
                <div class="rounded-lg bg-bg-elevated/50 border border-border-subtle px-3 py-2">
                    <div class="font-semibold text-text-primary">{{ $mappingStatuses[$rKey] ?? $rKey }}</div>
                    <div class="text-text-muted mt-0.5">{{ $rDesc }}</div>
                </div>
            @endforeach
        </div>

        <form action="{{ route('reports.mappings.update', $cycle) }}" method="POST" @input="isDirty = true" @change="isDirty = true" class="flex flex-col gap-4">
            @csrf
            @method('PUT')
            @php $idx = 0; @endphp
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                @foreach ($grammarMappings->concat($vocabularyMappings) as $mapping)
                    @php
                        $sourceInfo = $evidenceSummaryByKey[$mapping->component_key] ?? null;
                        $isManualAdjusted = !empty($mapping->sample_notes);
                    @endphp
                    <div class="rounded-lg bg-bg-elevated/60 border border-border-subtle p-3 flex flex-col gap-2 text-xs">
                        <input type="hidden" name="mappings[{{ $idx }}][domain]" value="{{ $mapping->domain }}">
                        <input type="hidden" name="mappings[{{ $idx }}][component_key]" value="{{ $mapping->component_key }}">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-medium text-text-primary">{{ $mapping->component_label }}</span>
                            <div class="flex items-center gap-1.5">
                                @if ($isManualAdjusted)
                                    <span class="rounded bg-accent-primary/20 border border-accent-primary/40 px-1.5 py-0.5 text-[10px] text-indigo-200">Manual</span>
                                @endif
                                <span class="uppercase font-mono text-[10px] text-text-muted">{{ $mapping->domain }}</span>
                            </div>
                        </div>
                        @if ($sourceInfo)
                            <div class="text-[11px] text-text-muted">
                                Sumber: {{ $sourceInfo['stages'] }} • Error terkait: <strong class="tabular-nums text-text-secondary">{{ $sourceInfo['matched_errors'] }}</strong>
                            </div>
                        @endif
                        <div class="grid grid-cols-2 gap-2">
                            <select name="mappings[{{ $idx }}][status]" class="rounded-md px-2 py-1">
                                @foreach ($mappingStatuses as $statusKey => $statusLabel)
                                    <option value="{{ $statusKey }}" @selected($mapping->status === $statusKey)>{{ $statusLabel }}</option>
                                @endforeach
                            </select>
                            <input type="number" min="0" name="mappings[{{ $idx }}][evidence_count]" value="{{ $mapping->evidence_count }}" placeholder="Jumlah sampel (0 = Belum Terukur)" class="rounded-md px-2 py-1 tabular-nums">
                        </div>
                        <input type="text" name="mappings[{{ $idx }}][sample_notes]" value="{{ $mapping->sample_notes }}" placeholder="Catatan / kutipan bukti sampel (opsional)" class="rounded-md px-2 py-1 text-[11px]">
                    </div>
                    @php $idx++; @endphp
                @endforeach
            </div>
            <div class="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-border-subtle">
                <button type="submit" class="rounded-lg bg-accent-secondary px-4 py-2 text-xs font-semibold text-white cursor-pointer">
                    1. Simpan Mapping
                </button>
                <button
                    type="button"
                    @click="if (isDirty) { $store.confirmModal.open({ title: 'Mapping Belum Disimpan', message: 'Ada perubahan pemetaan Grammar/Vocabulary yang belum disimpan. Tetap lanjut generate laporan dengan data lama?', confirmText: 'Tetap Generate', variant: 'warning' }).then((ok) => { if (ok) document.getElementById('generate-report-form').submit(); }); } else { document.getElementById('generate-report-form').submit(); }"
                    class="rounded-lg bg-accent-primary px-4 py-2 text-xs font-semibold text-white hover:bg-indigo-500 cursor-pointer"
                >
                    2. {{ $report ? 'Generate Ulang Laporan' : 'Generate Diagnostic Report' }}
                </button>
            </div>
        </form>
        <form id="generate-report-form" action="{{ route('reports.generate', $cycle) }}" method="POST" class="hidden">
            @csrf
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
