# User Flow (`USER_FLOW.md`)
## English Proficiency Self-Assessment Tracker

- **Versi Dokumen:** 1.0
- **Acuan:** `docs/PRD.md` (v2.0) & `docs/DATABASE.md` (v1.0)
- **Model Pelaksanaan:** Single-user, *offline-first* (SQLite lokal), *desktop-first* & *responsive mobile*, *continuous 7-stage multi-cycle*

---

## 1. Gambaran Navigasi Utama

Aplikasi memiliki 5 area navigasi utama yang dapat diakses dari *sidebar* (desktop) atau *bottom bar / drawer* (mobile):

1. **Dashboard & Cycle Tracker:** Ringkasan progres `0/7`, sisa waktu aktif (±390 menit), tombol *Start / Resume Cycle*, dan *delta* antar-siklus.
2. **Stage Runner (Stage 0–7):** *Workspace* eksekusi per tahap dengan *timer*, *autosave*, *checklist* anti-kecurangan, dan input bukti.
3. **Question Bank & Rotation:** Manajemen set soal lokal per *skill*/level serta riwayat penugasan per *cycle*.
4. **Diagnostic Report (Stage 7):** Tampilan 9 bagian laporan, perbandingan antar-*cycle*, dan ekspor Markdown/JSON.
5. **Settings & Backup:** Target S2 (default IELTS 6.5 / CEFR B2), *cooldown* EF SET (90 hari), folder arsip lokal, dan *backup/restore* SQLite.

---

## 2. Diagram Alur End-to-End (Mermaid)

```mermaid
flowchart TD
    A[Buka Aplikasi] --> B{Sudah ada user_profiles?}
    B -- Belum --> C[Onboarding: Set Target IELTS/CEFR & Bidang S2]
    B -- Sudah --> D[Dashboard Tracker]
    C --> D

    D --> E{Ada Cycle Aktif?}
    E -- Tidak --> F[Buat Cycle Baru + Rotasi Bank Soal]
    E -- Ya --> G[Resume Stage Terakhir]

    F --> H[Stage 0: Protocol Checklist 9 Item]
    H --> I[Stage 1: EF SET 90m]
    G --> I

    I --> J[Stage 2: Listening 40m + Error L01-L09]
    J --> K[Stage 3: Reading 70m + Error R01-R09]
    K --> L[Stage 4: Writing 75m Task 1 & 2]
    L --> M[Stage 5: Speaking 30m Part 1-3]
    M --> N[Stage 6: Academic Readiness 60m]
    N --> O[Stage 7: Final Diagnosis 9 Bagian]

    O --> P[Export .md / JSON & Backup SQLite]
    P --> Q{Re-Assessment Nanti?}
    Q -- Ya --> F
    Q -- Selesai --> D
```

---

## 3. Alur Detail per Tahap

### 3.1 Onboarding & Konfigurasi Profil (Pertama Kali)
- **Trigger:** Database SQLite belum memiliki baris `user_profiles (id = 1)`.
- **Langkah:**
  1. Pengguna mengisi nama tampilan, target IELTS (default `6.5`), target CEFR (default `B2`), bidang S2, dan *cooldown* EF SET (default `90` hari).
  2. Sistem menyimpan profil dan mengarahkan ke **Dashboard**.
- **Output DB:** `user_profiles`.

### Patch Konsistensi User Flow (v1.1)
- **Onboarding & Profil `id = 1`:** Karena `user_profiles` memakai `CHECK (id = 1)` dan `DefaultProfileSeeder`, alur onboarding mengedit profil default (`id = 1`) bila belum dikonfigurasi, bukan membuat baris baru.
- **Konsistensi Penomoran:** Workspace eksekusi aktif mencakup `Stage 0–6` (checklist & 6 sesi bukti/latihan), sedangkan `Stage 7` masuk ke area **Diagnostic Report**.
- **Autosave & Restore Error State:** Jika request `/autosave` gagal (timeout/offline), pertahankan draf di memori lokal/browser, tampilkan status *unsaved/retry*, dan cegah penimpaan DB saat restore tanpa *safety snapshot*.

### 3.2 Pembuatan Cycle Baru & Rotasi Bank Soal
- **Trigger:** Klik **Start New Cycle** di Dashboard.
- **Langkah:**
  1. Sistem memeriksa `MAX(efset_results.taken_at)` terhadap `efset_cooldown_days`. Jika masih dalam masa *cooldown*, tampilkan peringatan *non-blocking* (pengguna tetap bisa lanjut).
  2. Sistem memilih `question_sets` per *skill* dengan prioritas: belum dipakai di `cycle_number - 1` dan sesuai `cefr_level` siklus terakhir (jika ada). Jika semua set sudah terpakai, tampilkan konfirmasi rotasi ulang.
  3. Sistem membuat `assessment_cycles`, menginisialisasi `stage_logs` (Stage 1–7) dan `stage0_checklists` (9 item), lalu mengarahkan ke **Stage 0**.
- **Output DB:** `assessment_cycles`, `stage0_checklists`, `stage_logs`, `cycle_question_assignments`.

### 3.3 Stage 0 — Protocol Checklist (Persiapan)
- **Langkah:**
  1. Pengguna mencentang 9 item persiapan (laptop, headphone, mikrofon, internet, timer, pencatat, perekam suara, ruangan, folder arsip).
  2. Pengguna meninjau tabel aturan (boleh vs dilarang: tanpa kamus, Translate, Grammarly, AI, ulang audio, atau edit setelah waktu habis).
  3. Klik **Lanjut ke Stage 1**.

### 3.4 Stage 1 — General English Baseline (EF SET, 90 menit)
- **Langkah:**
  1. Pengguna membuka situs EF SET eksternal dan mengerjakan tes 4-skill.
  2. Kembali ke aplikasi, menginput `overall_score` (0–100), skor 4 *skill*, catatan kendala, dan referensi *path*/*screenshot*/sertifikat lokal.
  3. Sistem memetakan `overall_cefr` otomatis (A1–C2) dan menyimpan ke `efset_results`.
  4. Klik **Selesaikan Stage 1** → update `stage_logs.status = 'completed'`.

### 3.5 Stage 2 & 3 — Listening (40 mnt) & Reading (70 mnt)
- **Langkah:**
  1. *Timer* berjalan sesuai fase (Listening: 30 mnt tes + 10 mnt evaluasi; Reading: 60 mnt 3 *passage* + 10 mnt evaluasi).
  2. Input jumlah benar (`0–40`), salah, tidak terjawab (Reading), serta durasi per *passage* (Reading).
  3. Kalkulator menampilkan estimasi band diagnostik + *disclaimer* + opsi **Override Band** (wajib isi alasan jika di-*override*).
  4. Pengguna menambahkan `error_items` dengan kode `L01–L09` atau `R01–R09` dan mengklasifikasikan kategori (`language_ability`, `test_technique`, `fatigue`, `unknown`).
  5. Isi `fatigue_score` (1–5) dan simpan.

### 3.6 Stage 4 — Writing Workspace (75 menit)
- **Langkah:**
  1. Sistem menampilkan *prompt* Task 1 (20 mnt, min 150 kata) dan Task 2 (40 mnt, min 250 kata) dari set yang ditugaskan.
  2. Editor melakukan *autosave* draf asli **tanpa** *auto-correct* atau *rewrite*, menampilkan *word counter* dan status batas minimal secara *real-time*.
  3. Setelah selesai (15 mnt dokumentasi/refleksi), pengguna mengisi refleksi kesulitan & *fatigue_score` (1–5).
  4. Pengguna (atau evaluator eksternal) memasukkan skor 4 kriteria (`TR`, `CC`, `LR`, `GRA`). Sistem menghitung skor komposit internal dengan bobot **Task 2 = 2× Task 1** (dapat di-*override*).

### 3.7 Stage 5 — Speaking Logger (30 menit)
- **Langkah:**
  1. *Timer* memandu Part 1 (4–5 mnt), Part 2 (1 mnt persiapan + 2 mnt bicara), dan Part 3 (4–5 mnt).
  2. Pengguna menempelkan transkrip mentah (termasuk *filler words* & jeda) dan mengisi referensi file audio lokal.
  3. Jika `has_audio_evidence = 0` dan `has_human_review = 0`, sistem menandai `band_status = 'partial_transcript_only'` dan menampilkan peringatan bahwa *pronunciation* & *fluency* aktual belum terukur andal.
  4. Isi *self-reflection* & `fatigue_score` (1–5).

### 3.8 Stage 6 — Academic Readiness (60 menit)
- **Langkah:**
  1. Pengguna menyelesaikan panduan tugas 6.1–6.6 (jurnal S2, kuliah tanpa *subtitle*, ringkasan 100–150 kata, opini kritis, presentasi, refleksi).
  2. Mengisi skor `1–5` untuk 8 indikator + artefak teks/catatan.
  3. Sistem menghitung otomatis rata-rata (`/5`) dan jumlah indikator bernilai `1–3` (`/8`).

### 3.9 Stage 7 — Final Diagnosis & Learning Roadmap (25 menit)
- **Langkah:**
  1. Pengguna meninjau/melengkapi `grammar_vocabulary_mappings` (komponen tanpa bukti tetap berstatus `belum_terukur`).
  2. Klik **Generate Diagnostic Report**.
  3. Sistem menyusun 9 bagian laporan, menghitung *delta* terhadap *cycle* sebelumnya (jika ada), dan menyimpan ke `diagnostic_reports`.
  4. Pengguna mengekspor `.md` / JSON dan melakukan *backup* SQLite.

---

## 4. Edge Cases, Interupsi & Responsivitas

- **Terputus di Tengah Timer:** Status *pause* dan `timer_remaining_seconds` tersimpan di `stage_logs`; saat kembali, pengguna memilih **Resume** tanpa kehilangan draf.
- **Data Tidak Lengkap saat Generate Report:** Sistem menampilkan *warning* per bagian yang kosong (misal: Speaking tanpa audio) tetapi tetap mengizinkan pembuatan draf laporan diagnostik dengan label kelengkapan.
- **Akses Mobile:** *Editor* Writing menyarankan orientasi *landscape* atau layar lebar, sementara *error tagging* (`L01–L09`, `R01–R09`), *self-rating* Stage 6, dan pembacaan laporan 9 bagian dioptimalkan untuk *one-hand scroll*.

### Patch Konsistensi User Flow (v1.1)
- **Onboarding & Profil `id = 1`:** Karena `user_profiles` memakai `CHECK (id = 1)` dan `DefaultProfileSeeder`, alur onboarding mengedit profil default (`id = 1`) bila belum dikonfigurasi, bukan membuat baris baru.
- **Konsistensi Penomoran:** Workspace eksekusi aktif mencakup `Stage 0–6` (checklist & 6 sesi bukti/latihan), sedangkan `Stage 7` masuk ke area **Diagnostic Report**.
- **Autosave & Restore Error State:** Jika request `/autosave` gagal (timeout/offline), pertahankan draf di memori lokal/browser, tampilkan status *unsaved/retry*, dan cegah penimpaan DB saat restore tanpa *safety snapshot*.