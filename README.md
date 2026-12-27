# BandPulse — English Proficiency Self-Assessment Tracker

Aplikasi web diagnostik mandiri berbahasa Inggris (*single-user*, *offline-first*) untuk persiapan kuliah S2 dengan target awal **IELTS Academic 6.5**, **CEFR B2**, dan benchmark **Academic Readiness 4.0/5.0**.

Dibangun di atas **Laravel 13**, **SQLite 3 lokal**, **Blade**, **Tailwind CSS v4**, dan **Alpine.js** (seluruh aset dibundel lokal via Vite tanpa CDN eksternal dan tanpa penilaian AI otomatis).

---

## 1. Ringkasan Proyek & Prinsip Integritas Data

BandPulse mengubah *self-assessment* bahasa Inggris menjadi siklus diagnostik berkelanjutan (**7 tahap aktif ±390 menit**, mendukung *pause & resume* lintas waktu serta *multi-cycle tracking* dengan rotasi bank soal).

Prinsip integritas yang ditegakkan oleh aplikasi dan database:
- **Zero-Mutation Bukti Mentah:** `writing_attempts.raw_answer` dan `speaking_attempts.raw_transcript` disimpan persis apa adanya (dikecualikan dari `TrimStrings` dan konversi string kosong ke `NULL`).
- **Auditabilitas Skor & Override:** Setiap penyesuaian band manual (`override_band`) wajib menyertakan alasan non-kosong (`override_reason`), ditegakkan di validasi HTTP maupun `CHECK` constraint SQLite.
- **Status `belum_terukur`:** Komponen Grammar & Vocabulary tanpa sampel bukti (`evidence_count = 0`) wajib tetap berstatus `belum_terukur`.
- **Speaking Guardrail:** Tanpa bukti audio (`has_audio_evidence`) maupun penilaian evaluator manusia (`has_human_review`), status dipaksa tetap `partial_transcript_only` sehingga sistem tidak mengklaim band Speaking penuh.
- **Identitas URL Aman:** Record yang terikat di URL (`assessment_cycles`, `error_items`, `question_sets`) memakai `public_id` (ULID 26 karakter), bukan ID numerik berurutan.

---

## 2. Prasyarat & Instalasi Lokal

### Prasyarat
- **PHP** `^8.3` (disarankan PHP `8.4`) dengan ekstensi `pdo_sqlite` & `sqlite3`
- **Composer**
- **Node.js & npm** (untuk membangun aset Tailwind CSS v4 + Alpine.js via Vite)

### Langkah Instalasi
1. **Pasang dependensi PHP:**
   ```bash
   composer install
   ```
2. **Siapkan `.env` dan *application key*:**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   Pastikan konfigurasi penting berikut aktif di `.env` (sudah menjadi default di `.env.example`):
   ```env
   APP_NAME=BandPulse
   DB_CONNECTION=sqlite
   DB_FOREIGN_KEYS=true
   DB_SQLITE_JOURNAL_MODE=wal
   DB_SQLITE_BUSY_TIMEOUT=5000
   DB_SQLITE_SYNCHRONOUS=normal
   SESSION_DRIVER=file
   CACHE_STORE=file
   QUEUE_CONNECTION=sync
   ```
3. **Jalankan migrasi & seeder awal (profil default + bank soal):**
   ```bash
   php artisan migrate --seed
   ```
4. **Pasang dependensi frontend & bangun aset Vite:**
   ```bash
   npm install
   npm run build
   ```
5. **Jalankan server lokal:**
   ```bash
   php artisan serve
   ```
   Buka `http://127.0.0.1:8000` di browser.

---

## 3. Alur 7-Stage & Fitur Utama

### Alur Tahapan (`Stage 0` – `Stage 7`)
- **Stage 0 — Protocol Gate:** Checklist 9 item persiapan & aturan integritas tes (tanpa kamus, penerjemah, Grammarly, atau AI).
- **Stage 1 — EF SET 4-Skill Baseline (90 mnt):** Tautan eksternal ke `efset.org` + input skor (0–100) dengan pemetaan CEFR otomatis kontinu (`A1`–`C2`) dan pengingat *cooldown* 90 hari (*non-blocking*).
- **Stage 2 — Listening Lab (40 mnt):** Timer fase, tautan latihan eksternal, kalkulator `X/40` → estimasi band Academic + *override* beralasan, dan *error tagging* `L01–L09`.
- **Stage 3 — Reading Lab (70 mnt):** Timer 3 *passage*, kalkulator `X/40` → estimasi band Academic + *override* beralasan, dan *error tagging* `R01–R09`.
- **Stage 4 — Writing Workspace (75 mnt):** Dikerjakan langsung di aplikasi (Task 1 min. 150 kata, Task 2 min. 250 kata), *autosave* + cadangan `localStorage`, *word counter*, dan komposit otomatis `Task 2 = 2× Task 1`.
- **Stage 5 — Speaking Logger (30 mnt):** Stepper Part 1–3, transkrip mentah, referensi/unggah audio lokal, refleksi per part, serta guardrail `partial_transcript_only`.
- **Stage 6 — Academic Readiness (60 mnt):** 6 tugas simulasi S2 (`6.1–6.6`) dipetakan ke 8 indikator skala `1–5` (rubrik *anchored*, syarat bukti teks/referensi untuk skor `4–5`, dan cek konsistensi terhadap error `A01–A05` serta skor tahap sebelumnya).
- **Stage 7 — Diagnostic Report (25 mnt):** Peninjauan 2 langkah (*1. Simpan Mapping* → *2. Generate Diagnostic Report*), laporan 9 bagian beserta *90-day learning roadmap*, *delta* antar-siklus, catatan kustom, serta ekspor Markdown (`.md`), JSON, dan cetak PDF (`@media print`). Stage 7 hanya ditandai `completed` setelah Stage 1–6 selesai.

### Fitur Pendukung
- **Dual-Mode Input (Komponen vs Overall):** Pada EF SET, Writing, dan Speaking, skor dapat diisi per komponen (overall dihitung otomatis & dikunci) atau langsung overall saja (komponen dikosongkan & dikunci).
- **Question Bank (`/question-bank`):** Pengelolaan set soal lokal per *skill*/level dengan rotasi anti-ulang antar-siklus berurutan dan konfirmasi eksplisit bila stok set baru habis.
- **Panduan In-App (`/docs`):** Panduan pengguna baru, refresher cepat, kamus kode error (`L01–L09`, `R01–R09`, `W01–W05`, `S01–S05`, `A01–A05`), dan blok collapsible catatan teknis operator.
- **Toast & Modal Aksesibel:** Notifikasi toast dengan riwayat sesi dan modal konfirmasi gelap (dukungan keyboard `ESC`/fokus) menggantikan `alert()`/`confirm()` bawaan browser.

---

## 4. Backup & Restore SQLite

- **Lokasi Snapshot:** `storage/app/private/bandpulse/backups/` (terpisah dari `evidence/` dan `brand/`).
- **Backup Konsisten (`POST /backups/sqlite`):** Menggunakan `VACUUM INTO` agar transaksi di `-wal` ikut tersimpan utuh, disertai file checksum `.sha256`.
- **Restore Aman (`POST /backups/sqlite/restore` & CLI):**
  - Mensyaratkan **`SESSION_DRIVER` dan `CACHE_STORE` non-database** (`file`/`cookie`) agar sesi tidak mengunci atau merusak file SQLite saat *swap*.
  - Dijalankan terpisah melalui worker CLI:
    ```bash
    php artisan bandpulse:restore-sqlite <nama-file.sqlite>
    ```
  - **Maintenance Gate:** Selama file lock `storage/framework/bandpulse-restore.lock` aktif, middleware `EnsureSqliteNotRestoring` membalas request lain dengan HTTP **`503 Service Unavailable`** + header **`Retry-After: 3`** tanpa menyentuh DB, sementara endpoint `GET /backups/sqlite/restore-status` tetap merespons JSON status untuk *polling* UI sebelum *reload*.
  - **Urutan Atomik & Rollback:** Validasi nama file & anti *path traversal* (`realpath` dalam `backups/`) + `PRAGMA quick_check` → buat *safety snapshot* `pre-restore-*.sqlite` + `PRAGMA wal_checkpoint(TRUNCATE)` → putus koneksi → karantina DB aktif & bersihkan `-wal`/`-shm` → *swap* & verifikasi ulang → lepas lock (atau *rollback* otomatis dari file karantina jika gagal).

---

## 5. Dokumentasi, Brand Assets & Guardrail

- **Guardrail Pengembangan:** [AGENTS.md](AGENTS.md) (aturan non-negosiabel, urutan resolusi konflik, dan larangan mengubah migrasi yang sudah *applied*).
- **Dokumen Spesifikasi (`docs/`):**
  - [docs/PRD.md](docs/PRD.md) — Ruang lingkup produk, tabel konversi EF SET & IELTS `X/40`, dan aturan bisnis.
  - [docs/TRD.md](docs/TRD.md) — Arsitektur Laravel 13, kontrak route, service, dan keamanan backup/restore.
  - [docs/DATABASE.md](docs/DATABASE.md) — Skema SQLite, DDL, `CHECK` constraint, dan katalog kode baku.
  - [docs/USER_FLOW.md](docs/USER_FLOW.md) — Alur navigasi 5 area utama dan transisi per tahap.
  - [docs/DESIGN.md](docs/DESIGN.md) — Token tema *dark slate* Tailwind v4, tata letak, dan `@media print`.
  - [docs/BRAND_ASSETS.md](docs/BRAND_ASSETS.md) — Pemetaan aset brand aktif di `public/images/brand/` dan arsip master.
- **Brand & Ikon:** Aset brand aktif berada di `public/images/brand/` (favicon squircle, brandmark gelap, dan *horizontal lockup* terang untuk cetak Stage 7). Header sidebar memakai komponen SVG vektor bersih `x-brand-mark`, sedangkan ikon antarmuka memakai komponen inline SVG lokal `x-icon` berbasis **Tabler Icons** (MIT, tanpa CDN).

---

## 6. Testing & Verifikasi

Jalankan gerbang verifikasi berikut setelah melakukan perubahan:

```bash
# 1. Jalankan seluruh suite PHPUnit
php artisan test --compact

# 2. Format kode PHP yang berubah dengan Laravel Pint
php vendor/bin/pint --dirty --format agent

# 3. Bangun aset frontend (Tailwind CSS v4 + Alpine.js)
npm run build
```
