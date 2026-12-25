# Technical Requirements Document (TRD)

## BandPulse — Continuous S2 English Self-Assessment Tracker

* **Versi Dokumen:** 1.1 (Synchronized & Approved for Implementation)
* **Acuan:** `docs/PRD.md` (v2.1), `docs/DATABASE.md` (v1.1), `docs/USER_FLOW.md` (v1.1), `docs/DESIGN.md` (v1.1)
* **Framework Utama:** Laravel 13 (PHP 8.4, kompatibel `composer.json` `^8.3`)
* **Frontend Stack:** Blade + Tailwind CSS v4 (`@tailwindcss/vite`) + Alpine.js v3 (terbundel lokal via Vite, tanpa CDN dan tanpa integrasi AI API)
* **Database & Runtime:** SQLite 3 lokal (`database/database.sqlite`), dijalankan via `php artisan serve`
* **Mode Pengguna:** Single-user, *offline-first*, *desktop-first* & *responsive mobile*

---

## 1. Ringkasan Arsitektur Sistem

**BandPulse** menggunakan arsitektur **Monolith Server-Rendered (Laravel 13)** yang dioptimalkan untuk eksekusi lokal di mesin pengguna:

* **Presentation Layer:** Blade templates + Tailwind CSS v4 (`@theme` tokens di `resources/css/app.css`) + komponen interaktif ringan Alpine.js (timer berbasis *timestamp delta*, *autosave* draf dengan *fallback* `localStorage`, *word counter* real-time, kalkulator band, *error tagger*, dan panel *override*).
* **Application Layer:** Controllers (`StageRunnerController` khusus Stage 0–6; `DiagnosticReportController` khusus Stage 7), Form Requests, Action/Service classes (`BandCalculatorService`, `CycleRotationService`, `DiagnosticReportService`, `MarkdownExportService`, `SqliteBackupService`), serta Eloquent Models.
* **Data Layer:** SQLite 3 dalam mode `WAL` dengan `foreign_keys = ON` dan `busy_timeout = 5000`.
* **Storage Layer:** Penyimpanan privat terkelola di `storage/app/private/bandpulse/` (`backups/` untuk snapshot SQLite dan `evidence/cycle-{n}/` untuk unggahan opsional bukti lokal).

---

## 2. Guardrail Teknis & Best Practice BandPulse

### 2.1 Penyimpanan Bukti & Batas Direktori Lokal
1. **Tanpa Binary di SQLite:** Jangan menyimpan file binary (MP3/PNG/PDF) di dalam tabel SQLite. Simpan hanya referensi/nama file relatif pada kolom `screenshot_ref`, `certificate_ref`, `audio_file_ref`, dan `artifact_ref`.
2. **Dua Mode Referensi Bukti:**
   * *Local Reference Note (Teks Saja):* Pengguna mencatat nama/lokasi file di laptop mereka (mengacu pada catatan `user_profiles.archive_root_path`). Server **tidak pernah** membuka, membaca, atau menulis ke path sistem operasi bebas di luar `storage/app/private/bandpulse/`.
   * *Optional Managed Upload:* Menyalin file unggahan ke `storage/app/private/bandpulse/evidence/cycle-{n}/` dengan nama file tersanitasi (`Str::ulid()` + ekstensi tervalidasi: `.png/.jpg/.webp/.pdf` maks 10 MB untuk dokumen/screenshot; `.m4a/.mp3/.wav/.ogg` maks 50 MB untuk audio).

### 2.2 Integritas Data, Zero-Mutation Middleware, & SQLite Runtime
* **PRAGMA Runtime (`config/database.php`):** Koneksi `sqlite` wajib mengatur `foreign_key_constraints = true`, `journal_mode = 'wal'`, `busy_timeout = 5000`, dan `synchronous = 'normal'` agar penulisan sesi/cache database tidak memicu `database is locked` saat *autosave* berjalan.
* **Zero-Mutation Raw Text (`bootstrap/app.php`):** Daftarkan `TrimStrings::except(['raw_answer', 'raw_transcript'])` dan `ConvertEmptyStringsToNull::except(['raw_answer', 'raw_transcript'])` pada konfigurasi middleware di `bootstrap/app.php`. Dilarang melakukan `trim()`, *auto-correct*, atau sanitasi destruktif pada `writing_attempts.raw_answer` maupun `speaking_attempts.raw_transcript`.
* **Snapshot Target per Cycle:** `target_ielts_snapshot` dan `target_cefr_snapshot` dibekukan pada `assessment_cycles` saat siklus dibuat agar perubahan profil di masa depan tidak mengubah histori laporan lama.
* **Manual Override Auditability:** Setiap pengisian `override_band` wajib disertai `override_reason` non-kosong (divalidasi di Form Request **dan** `CHECK` constraint SQLite).
* **Kompatibilitas Route `/`:** `GET /` (`DashboardController@index`) selalu mengembalikan HTTP `200` meskipun database baru saja dimigrasi tanpa seeder (otomatis menginisialisasi baris default `user_profiles` `id = 1` dengan `is_onboarded = 0` dan menampilkan *banner/panel* onboarding di Dashboard).

### 2.3 Kalkulasi Diagnostik, Rotasi Bank Soal, & Sintesis Laporan
* **`BandCalculatorService`:** Mengimplementasikan pemetaan kontinu EF SET `0.0–100.0` → CEFR (`PRD.md` §9.2), tabel konversi IELTS Academic `X/40` Listening & Reading (`PRD.md` §9.3), pembulatan ke `0.5` terdekat (`.25` → `.5`, `.75` → `.0` berikutnya), komposit Writing `round_to_half((task1 + 2 * task2) / 3)`, agregasi Speaking dengan paksaan `partial_transcript_only` bila tanpa audio & human review, serta rata-rata Academic Readiness (`/5`) dan hitungan skor `1–3` (`/8`).
* **`CycleRotationService`:** Memilih `question_sets` aktif per `skill` yang belum pernah dipakai (prioritas utama) atau minimal tidak dipakai pada `cycle_number - 1`, selaras dengan `overall_cefr` siklus selesai terakhir (*fallback* `B1`/`B2`). Bila stok set habis, kembalikan status `requires_repeat_confirmation = true` ke halaman pratinjau siklus.
* **`DiagnosticReportService` (Rule-Based, Tanpa AI):** Menyusun seluruh 9 bagian laporan secara deterministik dari skor Stage 1–6, distribusi kategori `error_items` (`language_ability` vs `test_technique` vs `fatigue`), snapshot `grammar_vocabulary_mappings` (mempertahankan `belum_terukur` untuk komponen `evidence_count = 0`), *delta* terhadap siklus selesai sebelumnya, dan template terstruktur *90-day roadmap* (Days 1–30, 31–60, 61–90) berdasarkan gap terbesar. Kolom `custom_notes` milik pengguna tidak ditimpa saat *regenerate* kecuali diminta.

---

## 3. Struktur Direktori Laravel 13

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
│       ├── UpdateProfileSettingsRequest.php
│       ├── StoreCycleRequest.php
│       ├── StoreEfsetResultRequest.php
│       ├── StoreListeningReadingRequest.php
│       ├── StoreErrorItemRequest.php
│       ├── StoreWritingAttemptRequest.php
│       ├── StoreSpeakingAttemptRequest.php
│       ├── StoreAcademicReadinessRequest.php
│       ├── UpdateGrammarVocabMappingRequest.php
│       ├── StoreQuestionSetRequest.php
│       └── RestoreBackupRequest.php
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
    ├── MarkdownExportService.php
    └── SqliteBackupService.php

config/
└── bandpulse.php

database/
├── database.sqlite
├── factories/
├── migrations/
└── seeders/
    ├── DatabaseSeeder.php
    ├── DefaultProfileSeeder.php
    └── QuestionBankSeeder.php

resources/
├── css/
│   └── app.css
├── views/
│   ├── layouts/app.blade.php
│   ├── components/
│   │   ├── stage-timer.blade.php
│   │   ├── guardrail-banner.blade.php
│   │   ├── cycle-delta-pill.blade.php
│   │   └── error-tag-matrix.blade.php
│   ├── dashboard/index.blade.php
│   ├── cycles/
│   │   ├── create.blade.php
│   │   └── show.blade.php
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

* **`.env` / `.env.example` (lokal):**
  * `APP_NAME=BandPulse`
  * `APP_ENV=local`
  * `DB_CONNECTION=sqlite`
  * `DB_FOREIGN_KEYS=true`
  * `DB_SQLITE_JOURNAL_MODE=wal`
  * `DB_SQLITE_BUSY_TIMEOUT=5000`
* **Dependensi Frontend:** `alpinejs` (`^3.14`) dipasang di `package.json` dan diimpor di `resources/js/app.js` agar berjalan 100% *offline* bersama Tailwind CSS v4. Font menggunakan *offline system font stack* tanpa request CDN eksternal.
* **Bootstrap & Verifikasi Repo:**
  1. `php artisan migrate --seed`
  2. `npm run build` (atau `npm run dev` saat pengembangan)
  3. `php artisan test --compact` & `vendor/bin/pint --dirty --format agent`
  4. `php artisan serve`

---

## 5. Kontrak Route & Endpoint Lengkap

| Method | URI | Named Route | Controller@Method | Fungsi |
| :--- | :--- | :--- | :--- | :--- |
| `GET` | `/` | `dashboard` | `DashboardController@index` | Dashboard utama (HTTP 200), panel onboarding `id = 1`, progres `0/7`, *delta* siklus |
| `GET` | `/cycles/create` | `cycles.create` | `CycleController@create` | Pratinjau pembuatan *cycle*, cek *cooldown* EF SET, & status stok rotasi soal |
| `POST` | `/cycles` | `cycles.store` | `CycleController@store` | Buat *cycle* baru (`current_stage = 0`) + simpan rotasi bank soal |
| `GET` | `/cycles/{cycle}` | `cycles.show` | `CycleController@show` | Ringkasan detail tahapan & penugasan set soal dalam satu *cycle* |
| `GET` | `/cycles/{cycle}/stages/{stage}` | `stages.show` | `StageRunnerController@show` | Render *workspace* eksekusi Stage `0..6` (redirect ke `current_stage` jika terkunci) |
| `POST` | `/cycles/{cycle}/stages/{stage}/autosave` | `stages.autosave` | `StageRunnerController@autosave` | Simpan draf/timer/checklist secara asinkron (JSON, *zero-mutation* raw text) |
| `POST` | `/cycles/{cycle}/stages/{stage}/complete` | `stages.complete` | `StageRunnerController@complete` | Validasi kelengkapan tahap `0..6`, majukan `current_stage`, lanjut ke tahap berikutnya |
| `POST` | `/cycles/{cycle}/errors` | `cycles.errors.store` | `StageRunnerController@storeError` | Tambah `error_items` tervalidasi katalog `config/bandpulse.php` |
| `DELETE` | `/cycles/{cycle}/errors/{errorItem}` | `cycles.errors.destroy` | `StageRunnerController@destroyError` | Hapus item kesalahan pada *cycle* terkait |
| `GET` | `/cycles/{cycle}/report` | `reports.show` | `DiagnosticReportController@show` | Workspace Stage 7: editor `grammar_vocabulary_mappings` + tampilan laporan 9 bagian |
| `PUT` | `/cycles/{cycle}/mappings` | `reports.mappings.update` | `DiagnosticReportController@updateMappings` | Simpan pemetaan Grammar & Vocabulary (default `belum_terukur` bila tanpa bukti) |
| `POST` | `/cycles/{cycle}/report/generate` | `reports.generate` | `DiagnosticReportController@generate` | Susun/perbarui snapshot 9 bagian laporan Stage 7 & tandai *cycle* selesai bila lengkap |
| `PUT` | `/cycles/{cycle}/report/notes` | `reports.notes.update` | `DiagnosticReportController@updateNotes` | Simpan `custom_notes` tanpa merusak hasil kalkulasi laporan |
| `GET` | `/cycles/{cycle}/report/export/{format}` | `reports.export` | `DiagnosticReportController@export` | Unduh laporan dalam format `md` atau `json` |
| `GET` | `/question-bank` | `question-bank.index` | `QuestionBankController@index` | Daftar set soal lokal, filter level/skill, & riwayat rotasi |
| `POST` | `/question-bank` | `question-bank.store` | `QuestionBankController@store` | Tambah set soal & item prompt baru |
| `PUT` | `/question-bank/{questionSet}` | `question-bank.update` | `QuestionBankController@update` | Perbarui set soal & item prompt |
| `PATCH` | `/question-bank/{questionSet}/toggle` | `question-bank.toggle` | `QuestionBankController@toggle` | Aktifkan/nonaktifkan set soal dari rotasi |
| `GET` | `/settings` | `settings.index` | `ProfileSettingsController@index` | Konfigurasi profil S2, *cooldown* EF SET, & daftar file backup SQLite |
| `PUT` | `/settings/profile` | `settings.profile.update` | `ProfileSettingsController@update` | Simpan perubahan profil `id = 1` & tandai `is_onboarded = 1` |
| `POST` | `/backups/sqlite` | `backups.create` | `BackupController@create` | Buat snapshot SQLite konsisten (`VACUUM INTO`) + checksum SHA-256 |
| `POST` | `/backups/sqlite/restore` | `backups.restore` | `BackupController@restore` | Buat *safety snapshot* otomatis lalu *restore* dari file backup tervalidasi |

---

## 6. Spesifikasi Komponen Frontend (Blade + Tailwind v4 + Alpine.js)

1. **`stageTimer` (Alpine.js):** Menghitung mundur berbasis selisih *timestamp* (`Date.now()`) terhadap `timer_remaining_seconds` agar bebas *drift*, mendukung *pause/resume*, menampilkan peringatan saat waktu habis tanpa menghapus teks mentah, dan mengirim *heartbeat autosave* periodik.
2. **`writingAutosave` (Alpine.js):** Menghitung kata secara *real-time* (Task 1 ≥ 150, Task 2 ≥ 250), menyimpan cadangan lokal di `localStorage` jika request `/autosave` gagal (menampilkan status `Unsaved — Retrying`), dan memicu simpan saat `Ctrl/Cmd+S` atau *blur*. Atribut `spellcheck="false"`, `autocorrect="off"`, dan `autocapitalize="off"` wajib dipasang pada `<textarea>` `raw_answer` dan `raw_transcript`.
3. **`bandCalculator` (Alpine.js):** Sinkronisasi instan `correct_count` (`0–40`) → estimasi band sesuai tabel `PRD.md` §9.3, menjaga `correct + wrong + unanswered = 40`, serta mengunci tombol simpan saat toggle *override* aktif tetapi `override_reason` masih kosong.
4. **Layout Responsif & Cetak:** *Split-pane* pada `lg:` (`>= 1024px`) untuk Stage 4 & Stage 6; *tabbed cards* + *bottom nav* 5 menu pada layar *mobile*; aturan `@media print` khusus untuk ekspor PDF laporan Stage 7.

---

## 7. Mekanisme Backup & Restore SQLite yang Aman terhadap WAL

* **Backup Konsisten (`VACUUM INTO`):** Jangan menyalin `database/database.sqlite` dengan `copy()` mentah saat mode `WAL` aktif karena transaksi di `-wal` bisa terlewat. `SqliteBackupService::createBackup()` mengeksekusi `VACUUM INTO ?` ke `storage/app/private/bandpulse/backups/bandpulse-YYYYMMDD-HHMMSS.sqlite` dan mencatat hash SHA-256 pada file `.sha256` pendamping.
* **Anti Path Traversal & Safety Snapshot saat Restore:**
  1. `RestoreBackupRequest` hanya menerima parameter `filename` (pola regex `^[A-Za-z0-9._-]+\.sqlite$`, tanpa `/` atau `..`).
  2. `SqliteBackupService::restoreBackup()` memverifikasi `realpath($candidate)` benar-benar berada di bawah `realpath(storage_path('app/private/bandpulse/backups'))` dan memverifikasi integritas file kandidat (`PRAGMA quick_check`).
  3. Sebelum menimpa DB aktif, sistem wajib membuat *safety snapshot* `pre-restore-YYYYMMDD-HHMMSS.sqlite` menggunakan `VACUUM INTO`.
  4. Sistem memutus koneksi aktif (`DB::disconnect('sqlite')`), mengganti `database.sqlite`, menghapus file `-wal` dan `-shm` lama agar tidak terjadi korupsi halaman WAL basi, lalu menyambungkan ulang koneksi.

---

## 8. Rencana Pengujian (PHPUnit 12)

* **Unit Tests:**
  * `BandCalculatorServiceTest`: batas kontinu EF SET (`0`, `30`, `30.5`, `100`), tabel `X/40` Listening & Academic Reading, pembulatan `.25`/`.75`, komposit Writing `2× Task 1`, dan agregasi Speaking.
  * `CycleRotationServiceTest`: anti-ulang siklus berurutan, *level matching*, dan *fallback* konfirmasi saat set habis.
  * `DiagnosticReportServiceTest`: pelestarian status `belum_terukur`, paksaan `partial_transcript_only`, kalkulasi *delta* antar-siklus, dan pelestarian `custom_notes`.
* **Feature Tests:**
  * `SqlitePragmaTest` (menggunakan file SQLite sementara karena `:memory:` selalu memakai journal `memory`): verifikasi `foreign_keys = 1` dan `journal_mode = wal`.
  * `RawEvidenceIntegrityTest`: memastikan `raw_answer` dan `raw_transcript` dengan spasi awal/akhir, baris kosong, dan *filler words* tersimpan identik byte-per-byte melalui HTTP POST `/autosave` & `/complete`.
  * `StageGuardrailTest`: penolakan *override* tanpa alasan, penolakan `band_status != 'partial_transcript_only'` tanpa audio/review, penguncian urutan stage, dan larangan dua *cycle* `in_progress`.
  * `SqliteBackupRestoreTest`: pembuatan snapshot `VACUUM INTO`, pembuatan *safety snapshot* sebelum *restore*, dan penolakan *path traversal* (`../`).
