# Technical Requirements Document (TRD)

## BandPulse — Continuous S2 English Self-Assessment Tracker

* **Versi Dokumen:** 1.0
* **Acuan:** `docs/PRD.md` (v2.0), `docs/DATABASE.md` (v1.0), `docs/USER_FLOW.md` (v1.0), `docs/DESIGN.md` (v1.0)
* **Framework Utama:** Laravel 13 (PHP 8.3+/8.4+)
* **Frontend Stack:** Blade + Tailwind CSS + Alpine.js (tanpa integrasi AI API di tahap ini)
* **Database & Runtime:** SQLite 3 lokal (`database/database.sqlite`), dijalankan via `php artisan serve`
* **Mode Pengguna:** Single-user, *offline-first*, *desktop-first* & *responsive mobile*

---

## 1. Ringkasan Arsitektur Sistem

**BandPulse** menggunakan arsitektur **Monolith Server-Rendered (Laravel 13)** yang dioptimalkan untuk eksekusi lokal di mesin pengguna:

* **Presentation Layer:** Blade templates + Tailwind CSS + komponen interaktif ringan Alpine.js (timer presisi, *autosave* draf, *word counter* real-time, kalkulator band, *error tagger* `L01–L09` & `R01–R09`, *drawer/modal* *override*).
* **Application Layer:** Controllers, Form Requests, Action/Service classes (mis. `CycleRotationService`, `BandCalculatorService`, `DiagnosticReportService`, `MarkdownExportService`), serta Eloquent Models.
* **Data Layer:** SQLite 3 dalam mode `WAL` dengan `foreign_keys = ON`.
* **Storage Layer:** Penyimpanan lokal di `storage/app/private` untuk *backup* SQLite dan metadata/arsip referensi bukti (screenshot EF SET, rekaman audio Speaking, catatan akademik).

---

## 2. Best Practice untuk Kebutuhan BandPulse

### 2.1 Penyimpanan Bukti (Screenshot EF SET & Audio Speaking)
Untuk aplikasi *single-user* berbasis `php artisan serve` dengan SQLite:
1. **Jangan simpan file binary (MP3/PNG/PDF) di dalam tabel SQLite.** Simpan metadata & referensi di SQLite (`screenshot_ref`, `certificate_ref`, `audio_file_ref`) agar ukuran DB tetap ringan, cepat di-*query*, dan mudah di-*backup*.
2. **Simpan file di `storage/app/private/bandpulse/cycle-{n}/` (atau folder arsip lokal yang dikonfigurasi di `user_profiles.archive_root_path`).** Ini menjaga privasi dan mencegah file mentah terakses publik secara langsung.
3. **Sediakan dua opsi di UI:**
   * *Local Reference / Path Note* (paling ringan: mencatat lokasi folder/file di laptop agar tidak menduplikasi audio besar).
   * *Optional Local Upload* (menyalin file ke `storage/app/private` dengan validasi ekstensi & batas ukuran wajar, misalnya `.png/.jpg/.webp` untuk *screenshot* dan `.m4a/.mp3/.wav/.ogg` untuk audio).

### Patch Konsistensi TRD (v1.1)
- **Batas Controller Stage vs Report:** `StageRunnerController` menangani alur eksekusi `Stage 0–6`; `DiagnosticReportController` menangani tampilan, generate, dan ekspor `Stage 7`.
- **Fallback `archive_root_path`:** Jika `user_profiles.archive_root_path` kosong, gunakan `storage/app/private/bandpulse/evidence/`. Jika terisi, validasi path agar tidak keluar dari batas direktori lokal yang diizinkan (anti path traversal).
- **Perintah Verifikasi Repo:** Sesuaikan perintah lint/test dengan dependensi terpasang di `composer.json` dan `package.json` (contoh: `php artisan test`, Pint jika tersedia, `npm run build`).

### 2.2 Integritas Data & Offline-First di Laravel 13 + SQLite
* **WAL Mode & Busy Timeout:** Aktifkan `PRAGMA journal_mode = WAL;` dan `PRAGMA foreign_keys = ON;` pada koneksi SQLite untuk meminimalkan *database locked* saat *autosave* + *timer* berjalan.
* **Zero-Mutation Raw Text:** Pada `writing_attempts.raw_answer` dan `speaking_attempts.raw_transcript`, dilarang menerapkan *auto-correct*, *trim* agresif yang mengubah isi, atau *sanitization* yang merusak *filler words* / tanda baca asli.
* **Snapshot Target per Cycle:** Simpan `target_ielts_snapshot` dan `target_cefr_snapshot` di `assessment_cycles` agar perubahan target di masa depan tidak mengubah sejarah laporan *cycle* lama.
* **Manual Override Auditability:** Setiap perubahan estimasi band manual wajib mengisi `override_band` dan `override_reason`.

### 2.3 Kalkulasi Diagnostik & Rotasi Bank Soal
* **Service-Driven Scoring:** Pisahkan rumus konversi Listening/Reading (`X/40`), bobot Writing (`Task 2 = 2× Task 1`), dan rata-rata Academic Readiness (8 indikator skala 1–5) ke *service class* yang *unit-testable*.
* **Deterministic Rotation + Fallback:** `CycleRotationService` memilih `question_sets` yang belum dipakai di `cycle_number - 1` dan selaras dengan `cefr_level` terakhir; bila stok habis, kembalikan flag peringatan eksplisit ke UI.
* **Speaking Guardrail:** Jika `has_audio_evidence = 0` dan `has_human_review = 0`, paksa `band_status = 'partial_transcript_only'` agar sistem tidak mengklaim estimasi *pronunciation/fluency* penuh.

---

## 3. Struktur Direktori Laravel 13 (Rekomendasi)

```text
app/
├── Actions/
│   └── Cycles/
│       └── CreateCycleWithRotationAction.php
├── Http/
│   ├── Controllers/
│   │   ├── DashboardController.php
│   │   ├── CycleController.php
│   │   ├── StageRunnerController.php
│   │   ├── QuestionBankController.php
│   │   ├── DiagnosticReportController.php
│   │   ├── BackupController.php
│   │   └── ProfileSettingsController.php
│   └── Requests/
│       ├── StoreListeningReadingRequest.php
│       ├── StoreWritingAttemptRequest.php
│       ├── StoreSpeakingAttemptRequest.php
│       └── StoreAcademicReadinessRequest.php
├── Models/
│   ├── UserProfile.php
│   ├── AssessmentCycle.php
│   ├── Stage0Checklist.php
│   ├── StageLog.php
│   ├── EfsetResult.php
│   ├── ListeningReadingResult.php
│   ├── ErrorItem.php
│   ├── WritingAttempt.php
│   ├── SpeakingAttempt.php
│   ├── AcademicReadinessItem.php
│   ├── QuestionSet.php
│   ├── QuestionItem.php
│   ├── CycleQuestionAssignment.php
│   ├── GrammarVocabularyMapping.php
│   └── DiagnosticReport.php
└── Services/
    ├── BandCalculatorService.php
    ├── CycleRotationService.php
    ├── DiagnosticReportService.php
    └── MarkdownExportService.php

database/
├── database.sqlite
├── migrations/
└── seeders/
    ├── DefaultProfileSeeder.php
    └── QuestionBankSeeder.php

resources/
├── views/
│   ├── layouts/app.blade.php
│   ├── components/
│   │   ├── stage-timer.blade.php
│   │   ├── guardrail-banner.blade.php
│   │   └── error-tag-matrix.blade.php
│   ├── dashboard/index.blade.php
│   ├── cycles/show.blade.php
│   ├── stages/
│   │   ├── stage0.blade.php
│   │   ├── stage1-efset.blade.php
│   │   ├── stage2-listening.blade.php
│   │   ├── stage3-reading.blade.php
│   │   ├── stage4-writing.blade.php
│   │   ├── stage5-speaking.blade.php
│   │   └── stage6-academic.blade.php
│   ├── reports/show.blade.php
│   ├── question-bank/index.blade.php
│   └── settings/index.blade.php
└── js/
    ├── app.js
    └── components/
        ├── stageTimer.js
        ├── writingAutosave.js
        └── bandCalculator.js

storage/
└── app/
    └── private/
        └── bandpulse/
            ├── backups/
            └── evidence/
```

---

## 4. Konfigurasi Lokal & Alur Eksekusi (`php artisan serve`)

* **`.env` (lokal):**
  * `APP_NAME=BandPulse`
  * `APP_ENV=local`
  * `DB_CONNECTION=sqlite`
  * `DB_DATABASE=database/database.sqlite`
* **Bootstrap & Menjalankan:**
  1. `php artisan migrate --seed`
  2. `npm run build` (atau `npm run dev` saat pengembangan)
  3. `php artisan serve`
* **Tanpa Auth Middleware Wajib:** Karena *single-user* lokal, seluruh *route* dapat berjalan langsung dengan *session* lokal (opsional *PIN/lock screen* ringan di masa depan bila diperlukan).

### Patch Konsistensi TRD (v1.1)
- **Batas Controller Stage vs Report:** `StageRunnerController` menangani alur eksekusi `Stage 0–6`; `DiagnosticReportController` menangani tampilan, generate, dan ekspor `Stage 7`.
- **Fallback `archive_root_path`:** Jika `user_profiles.archive_root_path` kosong, gunakan `storage/app/private/bandpulse/evidence/`. Jika terisi, validasi path agar tidak keluar dari batas direktori lokal yang diizinkan (anti path traversal).
- **Perintah Verifikasi Repo:** Sesuaikan perintah lint/test dengan dependensi terpasang di `composer.json` dan `package.json` (contoh: `php artisan test`, Pint jika tersedia, `npm run build`).

---

## 5. Kontrak Route & Endpoint Utama

| Method | URI | Controller@Method | Fungsi |
| :--- | :--- | :--- | :--- |
| `GET` | `/` | `DashboardController@index` | Ringkasan progres `0/7`, target, *cooldown* EF SET, *delta* siklus |
| `POST` | `/cycles` | `CycleController@store` | Buat *cycle* baru + jalankan rotasi bank soal |
| `GET` | `/cycles/{cycle}/stages/{stage}` | `StageRunnerController@show` | Render *workspace* Stage 0–6 |
| `POST` | `/cycles/{cycle}/stages/{stage}/autosave` | `StageRunnerController@autosave` | Simpan draf/timer/checklist secara asinkron (JSON) |
| `POST` | `/cycles/{cycle}/stages/{stage}/complete` | `StageRunnerController@complete` | Validasi & tandai tahap selesai |
| `POST` | `/cycles/{cycle}/errors` | `StageRunnerController@storeError` | Tambah *error item* (`L01–L09`, `R01–R09`, dll.) |
| `GET` | `/cycles/{cycle}/report` | `DiagnosticReportController@show` | Tampilan laporan 9 bagian + perbandingan *cycle* |
| `POST` | `/cycles/{cycle}/report/generate` | `DiagnosticReportController@generate` | Susun ulang & simpan laporan Stage 7 |
| `GET` | `/cycles/{cycle}/report/export/{format}` | `DiagnosticReportController@export` | Unduh `.md` atau `.json` |
| `GET` | `/question-bank` | `QuestionBankController@index` | Kelola set soal & riwayat rotasi |
| `GET` | `/settings` | `ProfileSettingsController@index` | Konfigurasi target S2 & *cooldown* |
| `POST` | `/backups/sqlite` | `BackupController@create` | Salin `database.sqlite` ke `storage/app/private/bandpulse/backups/` |

### Patch Konsistensi TRD (v1.1)
- **Batas Controller Stage vs Report:** `StageRunnerController` menangani alur eksekusi `Stage 0–6`; `DiagnosticReportController` menangani tampilan, generate, dan ekspor `Stage 7`.
- **Fallback `archive_root_path`:** Jika `user_profiles.archive_root_path` kosong, gunakan `storage/app/private/bandpulse/evidence/`. Jika terisi, validasi path agar tidak keluar dari batas direktori lokal yang diizinkan (anti path traversal).
- **Perintah Verifikasi Repo:** Sesuaikan perintah lint/test dengan dependensi terpasang di `composer.json` dan `package.json` (contoh: `php artisan test`, Pint jika tersedia, `npm run build`).

---

## 6. Spesifikasi Komponen Frontend (Blade + Tailwind + Alpine.js)

1. **`stageTimer` (Alpine.js):** Menghitung mundur berbasis *timestamp* (`performance.now()` / epoch delta) agar tidak *drift*, mendukung *pause/resume*, dan mengirim *heartbeat autosave* periodik ke `/autosave`.
2. **`writingAutosave` (Alpine.js):** Menghitung kata secara *real-time* (Task 1 ≥ 150, Task 2 ≥ 250), menampilkan status *saved/saving/offline*, dan memicu penyimpanan saat `Ctrl/Cmd+S` atau *blur*.
3. **`bandCalculator` (Alpine.js):** Sinkronisasi instan `correct_count` (0–40) → estimasi band + *toggle override* + alasan wajib.
4. **Layout Responsif:** *Split-pane* pada `lg:` (`>= 1024px`) untuk Stage 4 & Stage 6; *tabbed cards* + *bottom nav* pada layar *mobile*.

---

## 7. Keamanan, Backup & Observabilitas Lokal

* **Backup Otomatis/Manual:** Tombol *Backup SQLite* menyalin file DB dengan *timestamp* (`bandpulse-YYYYMMDD-HHMMSS.sqlite`) ke `storage/app/private/bandpulse/backups/` dan menyimpan *checksum* sederhana.
* **Restore Guard:** Proses *restore* wajib membuat *safety snapshot* dari DB aktif terlebih dahulu sebelum menimpa.
* **Error Handling:** Logging standar Laravel ke `storage/logs/laravel.log`; validasi ketat via Form Requests untuk mencegah data skor/timer di luar rentang.

---

## 8. Rencana Pengujian (Testing Strategy)

* **Feature Tests (Pest/PHPUnit):** Alur pembuatan *cycle*, rotasi bank soal antar-siklus, *autosave* Stage 4 tanpa mengubah `raw_answer`, kalkulasi bobot Writing `2× Task 1`, dan *generate* laporan 9 bagian.
* **Unit Tests:** `BandCalculatorService` (batas `0–40`, *override*), `CycleRotationService` (anti-ulang langsung & *fallback*), dan `DiagnosticReportService` (status `belum_terukur` & *flag* Speaking tanpa audio).