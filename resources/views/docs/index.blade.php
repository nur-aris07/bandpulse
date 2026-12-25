@extends('layouts.app')

@section('title', 'Panduan & Referensi')
@section('header_title', 'Dokumentasi In-App — Panduan & Refresher')

@section('content')
<div class="max-w-5xl mx-auto flex flex-col gap-6" x-data="{ tab: 'quickstart' }">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-text-primary">Panduan BandPulse</h1>
            <p class="text-xs text-text-secondary mt-1">Panduan lengkap untuk pengguna baru dan refresher cepat bagi pengguna lama (seluruh tabel dirender langsung dari konfigurasi aplikasi).</p>
        </div>
        <div class="no-print flex gap-2">
            <button type="button" @click="tab = 'quickstart'" :class="tab === 'quickstart' ? 'bg-accent-primary text-white' : 'bg-bg-elevated text-text-secondary'" class="rounded-lg px-3.5 py-2 text-xs font-semibold cursor-pointer">
                Panduan Pengguna Baru
            </button>
            <button type="button" @click="tab = 'refresher'" :class="tab === 'refresher' ? 'bg-accent-primary text-white' : 'bg-bg-elevated text-text-secondary'" class="rounded-lg px-3.5 py-2 text-xs font-semibold cursor-pointer">
                Refresher Cepat
            </button>
        </div>
    </div>

    {{-- Tab 1: New User Quickstart --}}
    <section x-show="tab === 'quickstart'" class="flex flex-col gap-4">
        <div class="print-surface rounded-xl bg-bg-surface border border-border-subtle p-6 flex flex-col gap-4 text-sm">
            <h2 class="text-base font-semibold text-text-primary">1. Alur 7 Tahap Berkelanjutan (±390 Menit Aktif)</h2>
            <p class="text-text-secondary leading-relaxed">
                BandPulse berjalan secara <strong>offline-first</strong> di SQLite lokal tanpa pembagian hari wajib. Anda dapat menjeda (<em>pause</em>) timer kapan saja dan melanjutkan dari tahap aktif terakhir tanpa kehilangan data.
            </p>
            <ol class="list-decimal list-inside text-text-secondary flex flex-col gap-1.5">
                <li><strong>Onboarding:</strong> Lengkapi nama, target IELTS, target CEFR, dan bidang S2 di Dashboard.</li>
                <li><strong>Stage 0 (Checklist 9 Item):</strong> Pastikan perangkat, audio, mikrofon, dan lingkungan siap. Dilarang membuka kamus, Google Translate, Grammarly, atau AI selama sesi tes.</li>
                <li><strong>Stage 1–6 (Bukti &amp; Sesi):</strong> Jalankan EF SET, Listening, Reading, Writing, Speaking, dan Academic Readiness secara berurutan.</li>
                <li><strong>Stage 7 (Diagnostic Report):</strong> Tinjau pemetaan Grammar &amp; Vocabulary, lalu generate laporan 9 bagian beserta rencana belajar 90 hari.</li>
            </ol>
        </div>

        <div class="print-surface rounded-xl bg-bg-surface border border-border-subtle p-6 flex flex-col gap-3 text-sm">
            <h2 class="text-base font-semibold text-text-primary">2. Dual-Mode Input &amp; Aturan Integritas</h2>
            <ul class="list-disc list-inside text-text-secondary flex flex-col gap-1.5">
                <li><strong>Detail Komponen vs Overall Saja:</strong> Pada EF SET, Writing, dan Speaking Anda dapat mengisi skor per komponen (nilai overall dihitung otomatis &amp; terkunci) atau mengisi overall saja (field komponen dikosongkan &amp; dikunci).</li>
                <li><strong>Manual Override Wajib Alasan:</strong> Setiap penyesuaian band manual wajib disertai alasan non-kosong.</li>
                <li><strong>Zero-Mutation Bukti Mentah:</strong> Teks esai (<code>raw_answer</code>) dan transkrip (<code>raw_transcript</code>) disimpan persis karakter-demi-karakter tanpa auto-correct atau trim.</li>
                <li><strong>Speaking Guardrail:</strong> Tanpa bukti rekaman audio maupun penilaian manusia, status otomatis terkunci ke <code>partial_transcript_only</code>.</li>
            </ul>
        </div>

        <div class="print-surface rounded-xl bg-bg-surface border border-border-subtle p-6 flex flex-col gap-2 text-sm">
            <h2 class="text-base font-semibold text-text-primary">3. Backup &amp; Restore SQLite Aman</h2>
            <p class="text-text-secondary leading-relaxed">
                Gunakan tombol <strong>Backup SQLite</strong> di bagian atas untuk membuat snapshot konsisten (<code>VACUUM INTO</code>) beserta checksum SHA-256. Restore dijalankan terpisah di proses CLI dengan maintenance gate (<code>503</code>), safety snapshot otomatis, dan pembersihan file <code>-wal</code>/<code>-shm</code>. Pastikan <code>SESSION_DRIVER=file</code> dan <code>CACHE_STORE=file</code> tetap aktif.
            </p>
        </div>
    </section>

    {{-- Tab 2: Returning User Refresher --}}
    <section x-show="tab === 'refresher'" class="flex flex-col gap-5">
        <div class="print-surface rounded-xl bg-bg-surface border border-border-subtle p-5">
            <h2 class="text-sm font-semibold text-text-primary mb-3">Ringkasan Tahap &amp; Durasi</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-2 text-xs">
                @foreach ($stages as $num => $meta)
                    <div class="flex justify-between rounded-lg bg-bg-elevated/60 px-3 py-2">
                        <span>Stage {{ $num }} — {{ $meta['name'] }}</span>
                        <span class="font-mono tabular-nums text-accent-secondary">{{ $meta['planned_minutes'] }} mnt</span>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="print-surface rounded-xl bg-bg-surface border border-border-subtle p-5">
                <h2 class="text-sm font-semibold text-text-primary mb-3">Pemetaan EF SET → CEFR</h2>
                <div class="flex flex-col gap-1.5 text-xs">
                    @foreach ($efsetRanges as $r)
                        <div class="flex justify-between rounded bg-bg-elevated/50 px-3 py-1.5 tabular-nums">
                            <span>{{ $r['inclusive_min'] ? '≥' : '>' }} {{ $r['min'] }} – ≤ {{ $r['max'] }}</span>
                            <span class="font-mono font-semibold text-text-primary">{{ $r['cefr'] }}</span>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="print-surface rounded-xl bg-bg-surface border border-border-subtle p-5">
                <h2 class="text-sm font-semibold text-text-primary mb-3">Status Grammar/Vocab &amp; Rumus</h2>
                <ul class="text-xs text-text-secondary flex flex-col gap-1.5">
                    @foreach ($mappingStatuses as $key => $label)
                        <li><code class="font-mono text-text-primary">{{ $key }}</code> — {{ $label }}</li>
                    @endforeach
                </ul>
                <div class="mt-4 pt-3 border-t border-border-subtle text-xs text-text-secondary">
                    <div><strong>Writing Komposit:</strong> <code>round_to_half((Task1 + 2 × Task2) / 3)</code></div>
                    <div class="mt-1"><strong>Benchmark Academic Readiness S2:</strong> <span class="font-mono">{{ number_format($benchmark, 1) }} / 5.0</span></div>
                </div>
            </div>
        </div>

        <div class="print-surface rounded-xl bg-bg-surface border border-border-subtle p-5">
            <h2 class="text-sm font-semibold text-text-primary mb-3">Katalog Kode Error Diagnostik</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
                @foreach ($errorCodes as $skill => $codes)
                    <div>
                        <div class="uppercase font-mono text-accent-secondary font-semibold mb-1.5">{{ $skill }}</div>
                        <ul class="flex flex-col gap-1 text-text-secondary">
                            @foreach ($codes as $code => $desc)
                                <li><span class="font-mono text-amber-300 font-semibold">{{ $code }}</span> — {{ $desc }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
</div>
@endsection
