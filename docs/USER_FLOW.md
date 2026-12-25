# User Flow (`USER_FLOW.md`)
## BandPulse — English Proficiency Self-Assessment Tracker

- **Versi Dokumen:** 1.1 (Synchronized & Approved for Implementation)
- **Acuan:** `docs/PRD.md` (v2.1), `docs/DATABASE.md` (v1.1), `docs/TRD.md` (v1.1), dan `docs/DESIGN.md` (v1.1)
- **Model Pelaksanaan:** Single-user, *offline-first* (SQLite lokal), *desktop-first* & *responsive mobile*, *continuous 7-stage multi-cycle*

---

## 1. Gambaran 5 Area Navigasi Utama

Aplikasi memiliki **5 area navigasi utama** yang konsisten pada *sidebar* (desktop) dan *bottom navigation bar* (mobile):

1. **Dashboard (`/`):** Ringkasan progres `0/7`, sisa waktu aktif (±390 menit), panel onboarding profil `id = 1` (bila belum dikonfigurasi), tombol *Start / Resume Cycle*, dan *delta* antar-siklus.
2. **Stage Runner (`/cycles/{cycle}/stages/{0..6}`):** *Workspace* eksekusi berurutan untuk `Stage 0` (checklist protokol) hingga `Stage 6` (6 sesi bukti & latihan) lengkap dengan *timer*, *autosave*, dan input bukti.
3. **Question Bank (`/question-bank`):** Manajemen set soal lokal per *skill*/level serta riwayat rotasi penugasan per *cycle*.
4. **Diagnostic Report (`/cycles/{cycle}/report` — Stage 7):** Peninjauan pemetaan Grammar & Vocabulary, tampilan 9 bagian laporan berbasis aturan, perbandingan antar-*cycle*, serta ekspor Markdown/JSON/Print.
5. **Settings & Backup (`/settings`):** Target S2 (default IELTS 6.5 / CEFR B2; benchmark Academic Readiness tetap 4.0/5.0), *cooldown* EF SET (90 hari), catatan folder arsip lokal, serta *backup/restore* SQLite.

---

## 2. Diagram Alur End-to-End (Mermaid)

```mermaid
flowchart TD
    A["Buka Aplikasi (GET / -> HTTP 200)"] --> B{"Profil id=1 sudah onboarded?"}
    B -- "Belum (is_onboarded = 0)" --> C["Panel Onboarding: Edit Profil Default id=1"]
    B -- "Sudah" --> D["Dashboard Tracker"]
    C --> D

    D --> E{"Ada Cycle in_progress?"}
    E -- "Tidak" --> F["Pratinjau Cycle Baru (/cycles/create): Cek Cooldown & Stok Rotasi"]
    E -- "Ya" --> G["Resume current_stage Terakhir"]

    F --> H["Stage 0: Protocol Checklist 9 Item"]
    H --> I["Stage 1: EF SET 90m"]
    G --> H

    I --> J["Stage 2: Listening 40m + Error L01-L09"]
    J --> K["Stage 3: Reading 70m + Error R01-R09"]
    K --> L["Stage 4: Writing 75m Task 1 & 2"]
    L --> M["Stage 5: Speaking 30m Part 1-3"]
    M --> N["Stage 6: Academic Readiness 60m (Tugas 6.1-6.6)"]
    N --> O["Stage 7 (/report): Review Grammar/Vocab -> Generate 9 Bagian"]

    O --> P["Export .md / JSON / Print & Backup SQLite (VACUUM INTO)"]
    P --> Q{"Re-Assessment Nanti?"}
    Q -- "Ya" --> F
    Q -- "Selesai" --> D
```

---

## 3. Alur Detail per Tahap

### 3.1 Inisialisasi & Onboarding Profil Default (`id = 1`)
- **Trigger:** Pengguna membuka `/` ketika `user_profiles` (`id = 1`) belum memiliki `is_onboarded = 1` (jika tabel kosong, sistem otomatis menginisialisasi baris default `id = 1` tanpa error sehingga `/` selalu merespons HTTP `200`).
- **Langkah:**
  1. Pengguna memperbarui nama tampilan, target IELTS (default `6.5`), target CEFR (default `B2`), bidang S2, catatan folder arsip, dan *cooldown* EF SET (default `90` hari) melalui `PUT /settings/profile`.
  2. Sistem menandai `is_onboarded = 1` pada baris `id = 1` (tidak pernah membuat baris kedua karena `CHECK (id = 1)`) dan kembali ke **Dashboard**.
- **Output DB:** `user_profiles`.

### 3.2 Pratinjau & Pembuatan Cycle Baru (`current_stage = 0`)
- **Trigger:** Klik **Start New Cycle** di Dashboard (hanya aktif jika tidak ada *cycle* berstatus `in_progress`).
- **Langkah:**
  1. Halaman `GET /cycles/create` memeriksa `MAX(efset_results.taken_at)` terhadap `efset_cooldown_days` (menampilkan peringatan *non-blocking* bila masih dalam masa *cooldown* 90 hari).
  2. `CycleRotationService` mempratinjau pilihan `question_sets` aktif per *skill* yang belum pernah dipakai (atau tidak dipakai pada `cycle_number - 1`) dan sesuai `overall_cefr` siklus terakhir. Jika seluruh set pada suatu *skill* sudah pernah terpakai, halaman menampilkan kotak centang konfirmasi rotasi ulang (`confirm_repeat_rotation`).
  3. Saat pengguna menekan **Mulai Cycle** (`POST /cycles`), sistem membuat `assessment_cycles` (`current_stage = 0`, membekukan `target_ielts_snapshot` & `target_cefr_snapshot`), menginisialisasi `stage0_checklists` (9 item), `stage_logs` (Stage 1–7), `academic_readiness_items` (8 indikator dengan `score_1_to_5 = NULL`), serta `grammar_vocabulary_mappings` (10 komponen dengan status `belum_terukur`), lalu mengarahkan ke **Stage 0**.
- **Output DB:** `assessment_cycles`, `stage0_checklists`, `stage_logs`, `cycle_question_assignments`, `academic_readiness_items`, `grammar_vocabulary_mappings`.

### 3.3 Stage 0 — Protocol Checklist (Persiapan)
- **Langkah:**
  1. Pengguna mencentang seluruh 9 item persiapan (perangkat, headphone, mikrofon, browser stabil, timer, alat catat, mematikan kamus/Translate/Grammarly/AI, ruangan tenang, folder arsip).
  2. Pengguna meninjau tabel aturan integritas tes.
  3. Klik **Lanjut ke Stage 1** (`POST /cycles/{cycle}/stages/0/complete`) → `current_stage` naik ke `1`.

### 3.4 Stage 1 — General English Baseline (EF SET, 90 menit)
- **Langkah:**
  1. Pengguna mengerjakan EF SET 4-skill eksternal, lalu menginput `overall_score` (`0.0–100.0`), skor 4 *skill*, catatan kendala, dan referensi/unggah *screenshot* atau sertifikat.
  2. Sistem memetakan `overall_cefr` otomatis sesuai batas kontinu `PRD.md` §9.2 dan menyimpan ke `efset_results`.
  3. Klik **Selesaikan Stage 1** → `stage_logs` Stage 1 berstatus `completed`, `current_stage` naik ke `2`.

### 3.5 Stage 2 & 3 — Listening (40 mnt) & Reading (70 mnt)
- **Langkah:**
  1. *Timer* berjalan sesuai fase (Listening: 30 mnt tes + 10 mnt evaluasi; Reading: 60 mnt 3 *passage* + 10 mnt evaluasi).
  2. Pengguna menginput `correct_count`, `wrong_count`, dan `unanswered_count` (dijaga agar totalnya selalu `40`), serta waktu per *passage* pada Reading.
  3. Kalkulator menampilkan estimasi band Academic (`PRD.md` §9.3) + *disclaimer* + opsi **Override Band** (wajib mengisi `override_reason` non-kosong bila diaktifkan).
  4. Pengguna menambahkan `error_items` berkode `L01–L09` atau `R01–R09` beserta kategori (`language_ability`, `test_technique`, `fatigue`, `unknown`) dan mengisi `fatigue_score` (1–5).

### 3.6 Stage 4 — Writing Workspace (75 menit)
- **Langkah:**
  1. Sistem menampilkan *prompt* Task 1 (20 mnt, min 150 kata) dan Task 2 (40 mnt, min 250 kata) dari set yang ditugaskan.
  2. Editor melakukan *autosave* `raw_answer` **apa adanya** (tanpa *trim*, *auto-correct*, atau konversi kosong ke `NULL`) dan menampilkan *word counter* *real-time*.
  3. Pada fase dokumentasi (15 mnt), pengguna mengisi refleksi kesulitan, `fatigue_score` (1–5), serta skor 4 kriteria (`TR`, `CC`, `LR`, `GRA`) per task. Opsi **Override Band** berlaku **per task** (`task_1` dan/atau `task_2`, wajib alasan); skor komposit Writing dihitung otomatis dari band efektif kedua task dengan bobot `Task 2 = 2× Task 1`.

### 3.7 Stage 5 — Speaking Logger (30 menit)
- **Langkah:**
  1. *Stepper* memandu Part 1 (4–5 mnt), Part 2 (1 mnt persiapan + 2 mnt bicara), dan Part 3 (4–5 mnt) dengan *countdown* masing-masing.
  2. Untuk setiap part, pengguna menyimpan `raw_transcript` mentah (termasuk *filler words* & jeda), referensi/unggah audio lokal, serta *self-reflection* per part.
  3. Jika `has_audio_evidence = 0` **dan** `has_human_review = 0`, sistem & DB memaksa `band_status = 'partial_transcript_only'` dan menampilkan *banner* bahwa *pronunciation* & *fluency* aktual belum dapat diklaim sebagai band penuh.

### 3.8 Stage 6 — Academic Readiness (60 menit)
- **Langkah:**
  1. Pengguna menyelesaikan panduan 6 tugas simulasi (`6.1`–`6.6`: jurnal S2, kuliah tanpa *subtitle* & *note-taking*, ringkasan 100–150 kata, *paraphrasing*, opini kritis, serta presentasi & tanya jawab spontan).
  2. Selama pengerjaan, *autosave* boleh menyimpan draf catatan ketika sebagian `score_1_to_5` masih `NULL`; saat menekan **Selesaikan Stage 6**, ke-8 indikator wajib telah terisi skor `1–5`.
  3. Sistem menghitung rata-rata (`/5`), membandingkannya dengan benchmark S2 (`4.0/5.0`), menghitung jumlah skor `1–3` (`/8`), memajukan `current_stage` ke `7`, dan mengarahkan pengguna ke halaman **Diagnostic Report (Stage 7)** untuk meninjau pemetaan Grammar & Vocabulary terlebih dahulu.

### 3.9 Stage 7 — Final Diagnosis & Learning Roadmap (`/cycles/{cycle}/report`, 25 menit)
- **Langkah:**
  1. Pengguna meninjau dan memperbarui `grammar_vocabulary_mappings` (`PUT /cycles/{cycle}/mappings`); komponen tanpa sampel bukti tetap berstatus `belum_terukur`.
  2. Pengguna menekan **Generate Diagnostic Report** (`POST /cycles/{cycle}/report/generate`).
  3. `DiagnosticReportService` membekukan snapshot 9 bagian laporan, menghitung *delta* terhadap *cycle* selesai sebelumnya (jika ada), mempertahankan `custom_notes` pengguna, dan menandai `assessment_cycles.status = 'completed'` bila seluruh tahap `0..6` telah tuntas.
  4. Pengguna mengekspor `.md` / JSON / Print-to-PDF dan membuat *backup* SQLite (`VACUUM INTO`).

---

## 4. Edge Cases, Interupsi, & Pemulihan Error

- **Mencoba Lompat ke Tahap Terkunci:** Jika pengguna mengakses URL Stage `k > current_stage`, sistem mengarahkan kembali ke `current_stage` dengan pesan panduan berurutan. Tahap `0..current_stage` tetap bisa dibuka kembali selama *cycle* masih `in_progress`.
- **Terputus atau Gagal Autosave:** Status *pause* dan `timer_remaining_seconds` tersimpan di `stage_logs`. Jika request `/autosave` gagal karena gangguan proses lokal, Alpine.js menahan draf di `localStorage`, menampilkan indikator `Unsaved — Retrying`, dan menawarkan pemulihan draf lokal saat halaman dimuat ulang.
- **Waktu Timer Habis:** *Timer* berhenti di `00:00`, menampilkan peringatan aturan protokol Stage 0 (dilarang mengedit jawaban setelah waktu habis), dan terus mencatat `elapsed_seconds` aktual tanpa memotong atau merusak teks mentah yang sudah diketik.
- **Restore SQLite Aman:** Pengguna hanya dapat memilih dari daftar snapshot valid di direktori `backups/`. Sebelum menimpa DB aktif, sistem otomatis membuat *safety snapshot* `pre-restore-*.sqlite` dan membersihkan file `-wal`/`-shm` lama.
