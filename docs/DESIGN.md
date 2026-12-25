# Design System & UI/UX Specification (`DESIGN.md`)
## BandPulse — English Proficiency Self-Assessment Tracker (Continuous S2 Diagnostic App)

- **Versi Dokumen:** 1.1 (Synchronized & Approved for Implementation)
- **Acuan:** `docs/PRD.md` (v2.1), `docs/DATABASE.md` (v1.1), `docs/TRD.md` (v1.1), dan `docs/USER_FLOW.md` (v1.1)
- **Pendekatan:** *Desktop-first* & *responsive mobile*, *offline-first* (SQLite lokal, aset CSS/JS & font bebas CDN), *single-user*
- **Bahasa Antarmuka:** Bahasa Indonesia (dengan istilah resmi IELTS/CEFR & kode diagnostik seperti `L01–L09`, `R01–R09`, `TR`, `CC`, `LR`, `GRA`, `FC`, `P`)

---

## 1. Design Philosophy & Principles
1. **Diagnostic Clarity Over Clutter:** Setiap layar memisahkan *status progres*, *workspace aktif*, dan *aturan integritas* agar pengguna fokus pada diagnosis, bukan dekorasi.
2. **Evidence Integrity:** Teks asli pada Writing Task 1/2 (`raw_answer`) dan transkrip Speaking (`raw_transcript`) tampil di `<textarea>` netral (`spellcheck="false"`, `autocorrect="off"`, `autocapitalize="off"`) tanpa *auto-rewrite* tersembunyi; *guardrail* anti-kecurangan selalu terlihat saat sesi aktif.
3. **Fatigue-Aware Ergonomics:** Tema *dark slate* mengurangi kelelahan mata selama sesi panjang (±390 menit total aktif), dilengkapi *timer* yang bisa di-*pause/resume*, indikator kelelahan (1–5), dan tema terang khusus `@media print`.
4. **Desktop-First, Mobile-Capable:** *Split-pane workspace* (soal di kiri, editor/matriks di kanan) untuk layar lebar (`>= 1024px`); *tabbed cards* + *bottom navigation* 5 menu untuk *mobile*.

---

## 2. Color System (Dark Slate Palette — Tailwind v4 `@theme`)

| Token | Hex | Kegunaan & Pemetaan Status Enum |
| :--- | :--- | :--- |
| `--color-bg-canvas` | `#0B1020` | Latar belakang utama aplikasi |
| `--color-bg-surface` | `#111827` | Kartu utama, panel *workspace*, *sidebar* |
| `--color-bg-elevated` | `#1E293B` | *Header*, *input box*, *pill/tag* netral, badge `belum_terukur`, *hover state* |
| `--color-border-subtle` | `#273249` | Garis pemisah kartu dan tabel |
| `--color-text-primary` | `#F8FAFC` | Judul, angka metrik utama, teks editor |
| `--color-text-secondary` | `#94A3B8` | Deskripsi, label sekunder, *metadata* |
| `--color-text-muted` | `#64748B` | *Placeholder*, teks badge `belum_terukur`, catatan kaki, *disclaimer* |
| `--color-accent-primary` | `#4F46E5` | CTA utama (*Mulai Cycle*, *Simpan & Lanjut*, *Generate Report*) |
| `--color-accent-secondary` | `#3B82F6` | Indikator *active stage*, *progress bar*, *link* |
| `--color-status-success` | `#10B981` | *Minimum word count met*, *Completed*, status `menguasai`, `verified` |
| `--color-status-warning` | `#F59E0B` | *Gap warning*, status `belum_konsisten`, `partial_transcript_only`, `needs_audio_review`, *Cooldown* |
| `--color-status-danger` | `#EF4444` | *Below target*, *Guardrail/Overtime alert*, status `perlu_pengembangan` |

### Pemetaan Eksplisit Badge `grammar_vocabulary_mappings.status`
- `menguasai` → Latar transparan `--color-status-success` (`#10B981`) + teks hijau terang
- `belum_konsisten` → Latar transparan `--color-status-warning` (`#F59E0B`) + teks kuning amber
- `perlu_pengembangan` → Latar transparan `--color-status-danger` (`#EF4444`) + teks merah koral
- `belum_terukur` → Latar `--color-bg-elevated` (`#1E293B`) + border `--color-border-subtle` + teks `--color-text-muted` (`#64748B`)

---

## 3. Typography & Offline Font Stack
- **Offline System Font Stack (Tanpa CDN Eksternal):**
  - `--font-sans`: `'Inter', ui-sans-serif, system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif` untuk antarmuka & teks esai.
  - `--font-mono`: `'JetBrains Mono', ui-monospace, SFMono-Regular, Menlo, Consolas, monospace` untuk *timer*, skor `X/40`, kode `L01–L09` / `R01–R09`, dan *word counter*.
- **Skala Tipografi:**
  - *Page Title:* `24px–28px`, `font-weight: 600`, `tracking: -0.02em`
  - *Metric Hero (CEFR / Band / Score):* `32px–36px`, `font-weight: 700`, `tabular-nums`
  - *Section Heading:* `16px–18px`, `font-weight: 600`
  - *Body / Prompt:* `14px–15px`, `line-height: 1.6`
  - *Micro / Badge:* `12px`, `font-weight: 500`
- **Aturan Angka:** Selalu terapkan `tabular-nums` pada *countdown timer*, estimasi band, *readiness score*, dan persentase progres.

---

## 4. Layout & Navigation Architecture (Sinkron 5 Area `USER_FLOW.md`)

### 4.1 Desktop Shell (`>= 1024px`)
- **Top Bar (56px):** Nama aplikasi **BandPulse**, indikator *cycle* aktif (`Cycle #1 — Baseline Diagnostic`), status pill (`In Progress 0/7`), sisa waktu aktif (`6h 30m`), dan tombol cepat *Backup SQLite*.
- **Left Sidebar (240px, *collapsible*):** Tepat **5 menu utama** selaras `USER_FLOW.md`:
  1. `Dashboard` (`/`)
  2. `Stage Runner` (`/cycles/{active}/stages/{current}` — Stage 0–6)
  3. `Question Bank` (`/question-bank`)
  4. `Diagnostic Report` (`/cycles/{latest}/report` — Stage 7)
  5. `Settings & Backup` (`/settings`)
- **Main Content Area:** Maksimal `1280px`–`1440px` dengan *padding* `24px` dan *gap* `16px–20px`.

### 4.2 Mobile Shell (`< 1024px`)
- **Compact Header:** Siklus aktif + *timer* ringkas (jika tahap sedang berjalan).
- **Bottom Navigation Bar:** 5 tab identik (`Dashboard`, `Runner`, `Bank Soal`, `Laporan`, `Pengaturan`).
- **Workspace Adaptation:** *Split-pane* berubah menjadi *tabbed view* (`Prompt / Materi` vs `Editor / Penilaian`) agar nyaman dioperasikan satu tangan.

---

## 5. Screen-by-Screen Specifications

### 5.1 Main Dashboard & Tracker Hub (`/`)
- **Onboarding Banner (jika `is_onboarded = 0`):** Form ringkas di bagian atas Dashboard untuk mengatur nama, target IELTS/CEFR, bidang S2, dan *cooldown* EF SET pada profil `id = 1`.
- **Progress Header:** *Linear progress bar* (`0%`–`100%`, `X/7 stages completed`) dan estimasi sisa waktu aktif.
- **Stage 0 Protocol Strip:** *Collapsible banner* status 9 item *checklist* + penanda larangan alat bantu.
- **Stage Roadmap Cards (`Stage 0` s.d. `Stage 7`):** Menampilkan durasi, instrumen, status (`Active`, `Completed`, `Locked`), dan aksi (`Buka Stage` / `Lanjutkan` / `Lihat Laporan`).
- **Right Rail (Target & Benchmark S2):** Kartu `Target IELTS` (`target_ielts`, default `6.5`), `Target CEFR` (`target_cefr`, default `B2`), dan `Benchmark Academic Readiness S2` (konstanta tetap `4.0 / 5.0`).

### 5.2 Stage Runner — Listening & Reading Lab (`Stage 2` & `Stage 3`)
- **Header Timer:** *Phase timer* (30+10 mnt untuk Listening; 60+10 mnt untuk Reading) + tombol *Pause/Resume* + status *autosave*.
- **Score Calculator Panel:** Input `correct_count` (`0–40`), `wrong_count`, `unanswered_count` (otomatis menyeimbangkan sisa dari 40), estimasi band Academic otomatis (`PRD.md` §9.3), *disclaimer* *cut-score*, dan *toggle* **Override Band** (mengunci tombol simpan bila alasan masih kosong).
- **Error Tagging Matrix:** Pemilih kode `L01–L09` (Listening) atau `R01–R09` (Reading) dari katalog baku dengan kategori (`language_ability`, `test_technique`, `fatigue`, `unknown`), catatan soal, tombol hapus item, dan `fatigue_score` (1–5).

### 5.3 Writing Workspace (`Stage 4`)
- **Split-Pane Layout:**
  - *Panel Kiri:* Tab `Task 1 (20m, min 150 kata)` & `Task 2 (40m, min 250 kata)` berisi *prompt* dari set bank soal yang ditugaskan.
  - *Panel Kanan:* `<textarea>` draf asli (`raw_answer`) dengan atribut anti-*autocorrect*, indikator status *autosave* (`Tersimpan` / `Menyimpan...` / `Cadangan Lokal — Mencoba Ulang`), *live word count* + indikator warna batas minimal, dan *guardrail badge*.
- **Post-Draft Evaluation Panel:** Input 4 kriteria (`TR`, `CC`, `LR`, `GRA`) per task, *toggle* **Override Band** per task (wajib alasan), kalkulasi otomatis komposit `Task 2 = 2× Task 1`, serta refleksi kesulitan & `fatigue_score` (1–5).

### 5.4 Speaking Logger (`Stage 5`)
- **3-Part Stepper Tabs:** `Part 1 (4–5m)`, `Part 2 (1m prep + 2m speak)`, dan `Part 3 (4–5m)` masing-masing memiliki *countdown*, `<textarea>` `raw_transcript` mentah, referensi/unggah file audio lokal, skor 4 kriteria (`FC`, `LR`, `GRA`, `P`), dan *self-reflection* per part (`confidence_score`, `fatigue_score`, kendala kata/kalimat/lafal/pemahaman).
- **Guardrail Badge Speaking:** Bila `has_audio_evidence = 0` dan `has_human_review = 0`, badge kuning `partial_transcript_only` tampil terkunci di samping panel skor dengan keterangan bahwa band Speaking penuh tidak diklaim tanpa rekaman audio atau evaluator.

### 5.5 Academic Readiness Matrix (`Stage 6`)
- **Split-Pane Layout:**
  - *Panel Kiri (6 Tab Tugas Simulasi S2):*
    - `6.1` Membaca Jurnal S2
    - `6.2` Kuliah Tanpa Subtitle & Note-Taking
    - `6.3` Ringkasan Akademik (100–150 Kata)
    - `6.4` Paraphrasing Akademik
    - `6.5` Opini & Argumen Kritis
    - `6.6` Presentasi Singkat & Tanya Jawab Spontan
  - *Panel Kanan:* 8 kartu indikator (skala `1–5` + catatan/artefak teks), ringkasan otomatis `Rata-rata Readiness (/5)` dibanding benchmark `4.0`, `Indikator Perlu Penguatan (skor 1–3 / 8)`, serta tombol **Selesaikan Stage 6 & Lanjut ke Peninjauan Stage 7** (mengarah ke `/cycles/{cycle}/report`, bukan langsung men-generate laporan tanpa review mapping).

### 5.6 Final Diagnostic Report & 90-Day Roadmap (`Stage 7` — `/cycles/{cycle}/report`)
- **Pre-Generate Mapping Panel:** Tabel/kartu interaktif 5 komponen Grammar + 5 komponen Vocabulary (`menguasai`, `belum_konsisten`, `perlu_pengembangan`, `belum_terukur`, jumlah bukti, catatan sampel) + tombol **Simpan Mapping** dan **Generate Diagnostic Report**.
- **Action Bar:** `Export Markdown (.md)`, `Export JSON`, `Cetak / Simpan PDF`, dan `Buat Cycle Baru` (ketika siklus sudah selesai).
- **KPI Row (4 Kartu):** `Current CEFR`, `Estimated IELTS` + *gap* terhadap snapshot target, `Academic Readiness (/5)` + hitungan `skor <= 3`, dan `Primary Focus` (beserta badge `Partial — Transcript Only` bila Speaking belum berbukti audio).
- **9 Bagian Laporan Lengkap + Catatan Kustom:** Menampilkan ke-9 bagian sesuai `PRD.md` FR-10, *delta pill* dibanding siklus selesai sebelumnya, *timeline* 3 fase *90-Day Learning Roadmap* (`Days 1–30`, `Days 31–60`, `Days 61–90`), dan kolom `Catatan Kustom Pengguna` yang tetap aman saat laporan di-*regenerate*.

---

## 6. Reusable Components, Print Rules, & Accessibility
- **Cycle Delta Pill:** Menampilkan selisih terhadap siklus selesai sebelumnya (`+0.5 Band`, `-3 Error Tags`), atau badge netral `Baseline Cycle` pada siklus pertama.
- **EF SET Cooldown Notice:** Banner peringatan *non-blocking* jika jarak tes EF SET terakhir `< efset_cooldown_days`.
- **Print / PDF Stylesheet (`@media print`):** Mengubah latar belakang menjadi putih (`#FFFFFF`) dan teks utama menjadi gelap (`#0F172A`), meratakan *border* menjadi `#CBD5E1`, serta menyembunyikan *sidebar*, *bottom nav*, *timer*, dan tombol aksi agar hasil cetak PDF Stage 7 bersih dan hemat tinta.
- **Aksesibilitas & Keyboard:** Kontras teks memenuhi WCAG AA (`>= 4.5:1`), *focus ring* terlihat jelas pada seluruh kontrol, dan pintasan `Ctrl/Cmd+S` memicu penyimpanan draf pada Stage Runner.
