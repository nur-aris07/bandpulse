# Design System & UI/UX Specification (`DESIGN.md`)
## English Proficiency Self-Assessment Tracker (Continuous S2 Diagnostic App)

- **Versi Dokumen:** 1.0
- **Acuan:** `docs/PRD.md` (v2.0), `docs/DATABASE.md` (v1.0), `docs/USER_FLOW.md` (v1.0), dan *visual prototypes* (Dashboard, Stage 4 Writing, Stage 6 Academic Readiness, Stage 7 Diagnostic Report)
- **Pendekatan:** *Desktop-first* & *responsive mobile*, *offline-first* (SQLite lokal), *single-user*
- **Bahasa Antarmuka:** Bahasa Indonesia (dengan istilah resmi IELTS/CEFR & kode diagnostik seperti `L01–L09`, `R01–R09`, `TR`, `CC`, `LR`, `GRA`, `FC`, `P`)

---

## 1. Design Philosophy & Principles
1. **Diagnostic Clarity Over Clutter:** Setiap layar memisahkan *status progres*, *workspace aktif*, dan *aturan integritas* agar pengguna fokus pada diagnosis, bukan dekorasi.
2. **Evidence Integrity:** Teks asli pada Writing Task 1/2 dan transkrip Speaking tampil di editor/panel netral tanpa *auto-rewrite* tersembunyi; *guardrail* anti-kecurangan (tanpa kamus, Translate, Grammarly, AI) selalu terlihat saat sesi aktif.
3. **Fatigue-Aware Ergonomics:** Tema *dark slate* mengurangi kelelahan mata selama sesi panjang (±390 menit total aktif), dengan *timer* yang bisa di-*pause/resume* dan indikator kelelahan (1–5).
4. **Desktop-First, Mobile-Capable:** *Split-pane workspace* (soal di kiri, editor/matriks di kanan) untuk layar lebar; *stacked cards* + *bottom navigation* untuk *mobile*.

---

## 2. Color System (Dark Slate Palette)

| Token | Hex | Kegunaan |
| :--- | :--- | :--- |
| `--bg-canvas` | `#0B1020` | Latar belakang utama aplikasi |
| `--bg-surface` | `#111827` | Kartu utama, panel *workspace*, *sidebar* |
| `--bg-elevated` | `#1E293B` | *Header*, *input box*, *pill/tag*, *hover state* |
| `--border-subtle` | `#273249` | Garis pemisah kartu dan tabel |
| `--text-primary` | `#F8FAFC` | Judul, angka metrik utama, teks editor |
| `--text-secondary` | `#94A3B8` | Deskripsi, label sekunder, *metadata* |
| `--text-muted` | `#64748B` | *Placeholder*, catatan kaki, *disclaimer* |
| `--accent-primary` | `#4F46E5` | CTA utama (*Start Test*, *Submit*, *Generate Report*) |
| `--accent-secondary` | `#3B82F6` | Indikator *active stage*, *progress bar*, *link* |
| `--status-success` | `#10B981` | *Minimum word count met*, *Completed*, *Menguasai* |
| `--status-warning` | `#F59E0B` | *Gap warning*, *Belum konsisten*, *Cooldown* |
| `--status-danger` | `#EF4444` | *Below target*, *Error/Guardrail alert*, *Belum mampu* |

---

## 3. Typography & Hierarchy
- **Font UI & Editor:** `Inter` / `system-ui` (sans-serif) untuk *chrome* aplikasi; `JetBrains Mono` / `ui-monospace` untuk *timer*, skor `X/40`, kode `L01–L09` / `R01–R09`, dan *word counter*.
- **Skala Tipografi:**
  - *Page Title:* `24px–28px`, `font-weight: 600`, `tracking: -0.02em`
  - *Metric Hero (CEFR / Band / Score):* `32px–36px`, `font-weight: 700`, `tabular-nums`
  - *Section Heading:* `16px–18px`, `font-weight: 600`
  - *Body / Prompt:* `14px–15px`, `line-height: 1.6`
  - *Micro / Badge:* `12px`, `font-weight: 500`
- **Aturan Angka:** Selalu gunakan `tabular-nums` pada *countdown timer*, estimasi band, *readiness score*, dan persentase progres.

---

## 4. Layout & Navigation Architecture

### 4.1 Desktop Shell (`>= 1024px`)
- **Top Bar (56px):** Nama aplikasi, *cycle selector* (`Cycle #1 — Baseline Diagnostic`), status pill (`In Progress 0/7`), sisa waktu aktif (`6h 30m`), dan ikon *Settings/Backup*.
- **Left Sidebar (240px, *collapsible*):** `Dashboard`, `Assessment Cycles`, `Question Bank`, `Error Analysis`, `Diagnostic Reports`, `Settings`, serta ringkasan progres siklus aktif.
- **Main Content Area:** Maksimal `1280px`–`1440px` dengan *padding* `24px` dan *gap* `16px–20px`.

### 4.2 Mobile Shell (`< 1024px`)
- **Compact Header:** Siklus aktif + *timer* ringkas (jika tahap berjalan).
- **Bottom Navigation Bar:** 4–5 tab utama (`Roadmap`, `Runner`, `Errors`, `Report`, `More`).
- **Workspace Adaptation:** *Split-pane* berubah menjadi *tabbed view* (`Prompt` / `Editor` / `Checklist`) agar tidak saling berdesakan.

### Patch Konsistensi Design System (v1.1)
- **Sinkronisasi Navigasi:** Samakan label menu utama dengan 5 area di `USER_FLOW.md` (Dashboard & Cycle Tracker, Stage Runner 0–6, Question Bank, Diagnostic Report Stage 7, Settings & Backup).
- **Override Band & Guardrail Badge:** Toggle *override* wajib mengunci input alasan sebelum simpan; badge `partial_transcript_only` / `needs_audio_review` pada Speaking wajib tampil berdampingan dengan skor parsial.
- **Print / PDF Guardrail:** Sediakan aturan `@media print` agar ekspor cetak Stage 7 memakai latar terang berteks gelap (`#0F172A` / `#FFFFFF`) dan menyembunyikan tombol navigasi/timer.

---

## 5. Screen-by-Screen Prototype Specifications

### 5.1 Main Dashboard & Tracker Hub (Stage 0–1)
- **Progress Header:** *Linear progress bar* (`0%`, `0/7 stages completed`) dan sisa waktu aktif.
- **Stage 0 Protocol Strip:** *Collapsible banner* dengan 9 item *checklist* + penanda larangan (tanpa Google Translate, kamus, Grammarly, AI).
- **7-Stage Vertical List:** Kartu berurutan (`Stage 01` s.d. `Stage 07`) menampilkan durasi, instrumen, status (`Active`, `In Progress`, `Completed`, `Locked/Pending`), dan tombol aksi (`START TEST` / `RESUME`).
- **Right Rail (Target Overview):** Kartu `Target IELTS` (`6.5`), `Target CEFR` (`B2`), `Target Academic Readiness` (`4.0/5.0`), serta tautan cepat panduan/instrumen.

### 5.2 Stage Runner — Listening & Reading Lab (Stage 02 & 03)
- **Header Timer:** *Phase timer* (30+10 mnt untuk Listening; 60+10 mnt untuk Reading) + tombol *Pause/Resume*.
- **Score Calculator Panel:** Input `correct_count` (`0–40`), *wrong*, *unanswered*, estimasi band otomatis, *disclaimer* perbedaan *cut-score*, dan *toggle* **Override Band** (wajib alasan).
- **Error Tagging Matrix:** Chip kode `L01–L09` (Listening) atau `R01–R09` (Reading) dengan *dropdown* kategori (`language_ability`, `test_technique`, `fatigue`, `unknown`) dan *input* `fatigue_score` (1–5).

### 5.3 Writing Workspace (Stage 04)
- **Split-Pane Layout:**
  - *Panel Kiri:* Tab `Task 1 (20m, min 150w)` & `Task 2 (40m, min 250w)`, grafik/data atau *prompt* dari *question bank*, instruksi singkat.
  - *Panel Kanan:* *Plain/rich-minimal editor* dengan *autosave* ke SQLite, *live word count* + status batas minimal, *guardrail badge* (`No Grammarly / AI active`), dan tombol *Submit & Next*.
- **Post-Draft Scoring Drawer:** Input 4 kriteria (`TR`, `CC`, `LR`, `GRA`), tampilan bobot komposit `Task 2 = 2× Task 1`, dan refleksi kesulitan.

### 5.4 Speaking Logger (Stage 05)
- **Part Stepper:** `Part 1 (4–5m)`, `Part 2 (1m prep + 2m speak)`, `Part 3 (4–5m)` dengan *countdown* terpisah.
- **Raw Transcript & Audio Ref:** *Textarea* transkrip mentah (mempertahankan *filler words* & jeda), *input* lokasi file audio lokal, dan *flag* `partial_transcript_only` jika belum ada audio/evaluator.
- **Self-Reflection Grid:** *Confidence* (1–5), *fatigue* (1–5), dan *checklist* kendala (*word recall*, *sentence structure*, *pronunciation*, *comprehension*).

### 5.5 Academic Readiness Matrix (Stage 06)
- **Split-Pane Layout:**
  - *Panel Kiri:* Tab materi `6.1 Reading Journal`, `6.2 Lecture Note-taking`, `6.3 Summary Draft`, `6.4 Discussion Prompt` + *audio player* referensi.
  - *Panel Kanan:* 8 kartu indikator (skala `1–5` dengan deskripsi singkat per level), ringkasan otomatis `Readiness Score (/5)` dan `Skills Needing Improvement (score <= 3 / 8)`, serta tombol *Generate Final Diagnostic Report*.

### 5.6 Final Diagnostic Report & 90-Day Roadmap (Stage 07)
- **Action Bar:** `Export Report (Markdown)`, `Export JSON`, `Print/PDF`, dan `Start New Cycle (Re-assessment)`.
- **KPI Row (4 Kartu):** `Current CEFR`, `Estimated IELTS` + *gap*, `Academic Readiness` + *count <= 3*, dan `Primary Focus`.
- **Diagnostic Grid (3 Kolom):**
  1. *IELTS Skill Gap Analysis* (*horizontal bar chart* Current vs Target + *delta* antar-*cycle*).
  2. *Root Cause & Error Tags* (kelompok `L01–L09`, `R01–R09`, Writing, Speaking).
  3. *Grammar & Vocabulary Mapping* (badge `Menguasai`, `Belum Konsisten`, `Perlu Pengembangan`, `Belum Terukur`).
- **90-Day Learning Roadmap Timeline:** 3 fase horizontal (`Days 1–30 Foundation`, `Days 31–60 Development`, `Days 61–90 Application`) dengan fokus per fase.

---

## 6. Reusable Components & States
- **Cycle Delta Pill:** Menampilkan perubahan dibanding siklus sebelumnya (contoh: `+0.5 Band`, `-3 Errors`), netral jika belum ada *cycle* sebelumnya.
- **Cooldown Notice:** Banner peringatan non-blocking untuk aturan re-sertifikasi EF SET 90 hari.
- **Empty / Incomplete State:** Menjelaskan bagian mana yang belum terisi tanpa memblokir ekspor draf diagnostik (disertai label kelengkapan).

### Patch Konsistensi Design System (v1.1)
- **Sinkronisasi Navigasi:** Samakan label menu utama dengan 5 area di `USER_FLOW.md` (Dashboard & Cycle Tracker, Stage Runner 0–6, Question Bank, Diagnostic Report Stage 7, Settings & Backup).
- **Override Band & Guardrail Badge:** Toggle *override* wajib mengunci input alasan sebelum simpan; badge `partial_transcript_only` / `needs_audio_review` pada Speaking wajib tampil berdampingan dengan skor parsial.
- **Print / PDF Guardrail:** Sediakan aturan `@media print` agar ekspor cetak Stage 7 memakai latar terang berteks gelap (`#0F172A` / `#FFFFFF`) dan menyembunyikan tombol navigasi/timer.

---

## 7. Accessibility & Quality Guardrails
- **Kontras:** Memenuhi standar WCAG AA (`>= 4.5:1` untuk teks normal).
- **Keyboard Support:** Fokus *keyboard* terlihat jelas pada seluruh tombol, *radio scale* 1–5, dan editor; shortcut `Ctrl/Cmd+S` memicu penyimpanan manual selain *autosave*.
- **Anti-Distortion:** Tidak ada *auto-capitalization/rewrite* pada *raw answer* Writing dan *raw transcript* Speaking.

### Patch Konsistensi Design System (v1.1)
- **Sinkronisasi Navigasi:** Samakan label menu utama dengan 5 area di `USER_FLOW.md` (Dashboard & Cycle Tracker, Stage Runner 0–6, Question Bank, Diagnostic Report Stage 7, Settings & Backup).
- **Override Band & Guardrail Badge:** Toggle *override* wajib mengunci input alasan sebelum simpan; badge `partial_transcript_only` / `needs_audio_review` pada Speaking wajib tampil berdampingan dengan skor parsial.
- **Print / PDF Guardrail:** Sediakan aturan `@media print` agar ekspor cetak Stage 7 memakai latar terang berteks gelap (`#0F172A` / `#FFFFFF`) dan menyembunyikan tombol navigasi/timer.