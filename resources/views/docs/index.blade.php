@extends('layouts.app')

@section('title', 'Panduan & Referensi')
@section('header_title', 'Panduan Pengguna & Refresher')

@section('content')
<div class="max-w-5xl mx-auto flex flex-col gap-6" x-data="{ tab: 'quickstart' }">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-text-primary">Panduan BandPulse</h1>
            <p class="text-xs text-text-secondary mt-1">Langkah praktis untuk pengguna baru dan ringkasan cepat bagi pengguna yang kembali mengulang siklus evaluasi.</p>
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

    {{-- Tab 1: New User Quickstart (plain, user-friendly language) --}}
    <section x-show="tab === 'quickstart'" class="flex flex-col gap-4">
        <div class="surface-card print-surface rounded-xl bg-bg-surface p-6 flex flex-col gap-4 text-sm">
            <h2 class="text-base font-semibold text-text-primary">1. Alur 7 Tahap Berkelanjutan (±390 Menit Aktif)</h2>
            <p class="text-text-secondary leading-relaxed">
                Seluruh catatan dan skor Anda tersimpan pribadi di perangkat Anda tanpa perlu koneksi internet untuk menulis atau menilai. Anda bebas menjeda timer kapan saja dan melanjutkan lagi dari tahap terakhir tanpa mengulang dari awal.
            </p>
            <ol class="list-decimal list-inside text-text-secondary flex flex-col gap-1.5">
                <li><strong>Atur Target S2:</strong> Lengkapi nama, target skor IELTS, target level CEFR, dan bidang studi di Dashboard.</li>
                <li><strong>Stage 0 (Persiapan 9 Item):</strong> Pastikan perangkat, audio, mikrofon, dan ruang belajar siap. Selama sesi tes, hindari kamus, penerjemah otomatis, pemeriksa tata bahasa, atau AI agar hasil diagnosis benar-benar jujur.</li>
                <li><strong>Stage 1–6 (Sesi Evaluasi):</strong> Ikuti urutan dari EF SET, Listening, Reading, Writing, Speaking, hingga Academic Readiness. Tahap yang perlu dikerjakan di luar aplikasi akan dilengkapi tautan atau panduan khusus.</li>
                <li><strong>Stage 7 (Laporan Akhir):</strong> Setelah Stage 1–6 tuntas, tinjau pemetaan Grammar &amp; Vocabulary lalu buat laporan lengkap 9 bagian beserta rencana belajar 90 hari.</li>
            </ol>
        </div>

        <div class="surface-card print-surface rounded-xl bg-bg-surface p-6 flex flex-col gap-3 text-sm">
            <h2 class="text-base font-semibold text-text-primary">2. Kejujuran Data &amp; Cara Mengisi Skor</h2>
            <ul class="list-disc list-inside text-text-secondary flex flex-col gap-1.5">
                <li><strong>Pilih Cara Input Skor:</strong> Anda dapat mengisi nilai per bagian (nilai total otomatis dihitung) atau langsung mengisi nilai total jika Anda hanya memiliki skor ringkasan.</li>
                <li><strong>Penyesuaian Manual Wajib Beralasan:</strong> Setiap kali Anda mengubah estimasi skor secara manual, tuliskan alasannya agar riwayat evaluasi tetap dapat diaudit.</li>
                <li><strong>Teks Asli Disimpan Apa Adanya:</strong> Jawaban Writing dan transkrip Speaking tidak pernah dikoreksi atau dirapikan otomatis oleh sistem.</li>
                <li><strong>Batasan Penilaian Speaking:</strong> Tanpa rekaman audio atau penilaian penguji manusia, sistem tidak akan memaksakan skor penuh Speaking dan akan memberi tanda penilaian sementara berbasis transkrip.</li>
            </ul>
        </div>

        <div class="surface-card print-surface rounded-xl bg-bg-surface p-6 flex flex-col gap-2 text-sm">
            <h2 class="text-base font-semibold text-text-primary">3. Mencadangkan &amp; Memulihkan Riwayat Anda</h2>
            <p class="text-text-secondary leading-relaxed">
                Gunakan tombol <strong>Backup SQLite</strong> di bilah atas secara berkala (terutama setelah menyelesaikan sebuah siklus). Sebelum memulihkan data dari cadangan lama, sistem selalu membuat salinan pengaman otomatis dari data terbaru Anda.
            </p>
        </div>
    </section>

    {{-- Tab 2: Returning User Refresher (plain language) --}}
    <section x-show="tab === 'refresher'" class="flex flex-col gap-5">
        <div class="surface-card print-surface rounded-xl bg-bg-surface p-5">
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
            <div class="surface-card print-surface rounded-xl bg-bg-surface p-5">
                <h2 class="text-sm font-semibold text-text-primary mb-3">Pemetaan Skor EF SET ke Level CEFR</h2>
                <div class="flex flex-col gap-1.5 text-xs">
                    @foreach ($efsetRanges as $r)
                        <div class="flex justify-between rounded bg-bg-elevated/50 px-3 py-1.5 tabular-nums">
                            <span>{{ $r['inclusive_min'] ? '≥' : '>' }} {{ $r['min'] }} – ≤ {{ $r['max'] }}</span>
                            <span class="font-mono font-semibold text-text-primary">{{ $r['cefr'] }}</span>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="surface-card print-surface rounded-xl bg-bg-surface p-5">
                <h2 class="text-sm font-semibold text-text-primary mb-3">Arti Status Penguasaan &amp; Acuan</h2>
                <ul class="text-xs text-text-secondary flex flex-col gap-1.5">
                    @foreach ($mappingStatuses as $label)
                        <li>• <span class="text-text-primary font-medium">{{ $label }}</span></li>
                    @endforeach
                </ul>
                <div class="mt-4 pt-3 border-t border-border-subtle text-xs text-text-secondary">
                    <div><strong>Bobot Writing:</strong> Task 2 berbobot dua kali Task 1.</div>
                    <div class="mt-1"><strong>Standar Kesiapan Akademik S2:</strong> <span class="font-mono">{{ number_format($benchmark, 1) }} / 5.0</span></div>
                </div>
            </div>
        </div>

        <div class="surface-card print-surface rounded-xl bg-bg-surface p-5">
            <h2 class="text-sm font-semibold text-text-primary mb-3">Kamus Kode Kesalahan</h2>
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

    {{-- Collapsible Technical & Operator Notes --}}
    <details class="no-print surface-card rounded-xl bg-bg-surface p-5 text-xs text-text-secondary">
        <summary class="cursor-pointer font-semibold text-text-primary select-none">
            Catatan Teknis &amp; Operator (Klik untuk membuka)
        </summary>
        <div class="mt-4 flex flex-col gap-2.5 leading-relaxed border-t border-border-subtle pt-3">
            <p><strong>Penyimpanan &amp; Backup:</strong> Database menggunakan SQLite mode <code>WAL</code> dengan <code>foreign_keys = ON</code>. Backup dijalankan lewat <code>VACUUM INTO</code> disertai checksum <code>SHA-256</code>. Restore berjalan di proses CLI terpisah dengan maintenance gate HTTP <code>503</code> (<code>Retry-After</code>), safety snapshot otomatis, pembersihan sidecar <code>-wal</code>/<code>-shm</code>, serta mensyaratkan <code>SESSION_DRIVER=file</code> dan <code>CACHE_STORE=file</code>.</p>
            <p><strong>Integritas Bukti &amp; Enum:</strong> Field <code>raw_answer</code> dan <code>raw_transcript</code> dikecualikan dari trimming &amp; konversi kosong ke <code>NULL</code>. Tanpa audio maupun review manusia, <code>band_status</code> dipaksa ke <code>partial_transcript_only</code>. Komponen tanpa bukti sampel tetap berstatus <code>belum_terukur</code>.</p>
            <p><strong>Rumus Komposit Writing:</strong> <code>round_to_half((Task1 + 2 × Task2) / 3)</code>. Seluruh tabel pada halaman ini disinkronkan dari <code>config/bandpulse.php</code>.</p>
        </div>
    </details>
</div>
@endsection
