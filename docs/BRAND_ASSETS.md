# Brand Assets & Icon Specification (`BRAND_ASSETS.md`)
## BandPulse — English Proficiency Self-Assessment Tracker

- **Versi Dokumen:** 1.0 (Synchronized with `PRD.md` v2.1, `DATABASE.md` v1.1, `TRD.md` v1.1, `DESIGN.md` v1.1, & `USER_FLOW.md` v1.1)
- **Konteks Aplikasi:** Laravel 13 monolith, *offline-first* (SQLite lokal, tanpa CDN eksternal), *single-user*, *desktop-first* & *responsive mobile*
- **Tema Visual:** *Dark slate* (`#0B1020` canvas, `#111827` surface, `#1E293B` elevated, `#4F46E5` primary accent, `#3B82F6` secondary accent, `#10B981` success) dengan dukungan `@media print` (latar terang/hemat tinta)

---

## 1. Prinsip Tata Letak & Pengelolaan Aset

1. **Pemisahan Berdasarkan Peran:**
   - **Aset UI Aktif (`public/images/brand/`):** File yang langsung diakses oleh browser melalui Blade (`asset('images/brand/...')`), *favicon*, *topbar*, *onboarding*, dan *print header*.
   - **Arsip Master / Cadangan (`storage/app/private/bandpulse/brand/`):** File sumber/duplikat di luar *web root* agar tidak ter-ekspos langsung ke publik dan tidak mengotori aset runtime.
   - **Dokumentasi & Referensi (`docs/assets/brand/`):** *Brand guide board* dan variasi *isolated* untuk presentasi/arsip desain.
2. **Offline-First & Zero CDN:** Seluruh aset direferensikan secara lokal tanpa *hotlink* atau *request* eksternal.
3. **Konsistensi Slot:** Meskipun tersedia duplikasi format di `public/images/brand/`, setiap slot UI wajib memilih **satu format utama** agar perilaku *render* dan *print* konsisten.

---

## 2. Katalog Tata Letak File Aktual

### 2.1 Aset Aktif Web — `public/images/brand/` (11 File)

| Nama File | Peran Utama | Status Penggunaan |
| :--- | :--- | :--- |
| `bandpulse-logo-mark-only.svg` | Emblem tunggal (mark) | **Utama** (ikon ringkas / *fallback* mark) |
| `bandpulse-horizontal-lockup-light.svg` | *Lockup* horizontal untuk latar terang | **Utama** (`@media print` / *header* cetak) |
| `bandpulse-wordmark-dark-transparent.svg` | Tipografi saja (teks putih, transparan) | **Utama** (*topbar* / *sidebar* tema gelap) |
| `bandpulse-wordmark-light.svg` | Tipografi saja (teks gelap, transparan) | **Utama** (*export*/cetak latar terang) |
| `bandpulse-primary-brandmark-dark.webp` | Kombinasi kotak 1:1 *full-bleed* gelap | **Utama** (*card* *onboarding* / *preview* gelap) |
| `bandpulse-app-icon-squircle.png` | *App icon* *squircle* *full-bleed* gelap | **Utama** (*favicon* / *apple-touch-icon* / *shortcut*) |
| `bandpulse-app-icon-squircle.webp` | Versi WebP *squircle* gelap | Cadangan / *manifest* WebP |
| `bandpulse-horizontal-lockup-light.webp` | Versi WebP *lockup* horizontal terang | Cadangan raster |
| `bandpulse-logo-mark-only.webp` | Versi WebP emblem tunggal | Cadangan raster |
| `bandpulse-wordmark-dark-transparent.webp` | Versi WebP *wordmark* putih transparan | Cadangan raster |
| `bandpulse-wordmark-light.webp` | Versi WebP *wordmark* gelap transparan | Cadangan raster |

### 2.2 Arsip Master & Cadangan — `storage/app/private/bandpulse/brand/` (5 File)

| Nama File | Keterangan |
| :--- | :--- |
| `bandpulse-horizontal-lockup-light.jpeg` | Sumber/cadangan *lockup* horizontal terang |
| `bandpulse-logo-mark-only.jpeg` | Sumber/cadangan emblem tunggal |
| `bandpulse-primary-brandmark-dark.jpeg` | Sumber/cadangan *brandmark* kotak gelap |
| `bandpulse-wordmark-dark-transparent.png` | Master/cadangan *wordmark* putih transparan |
| `bandpulse-wordmark-light.jpeg` | Sumber/cadangan *wordmark* gelap |

### 2.3 Referensi & Presentasi — `docs/assets/brand/` (3 File)

| Nama File | Keterangan |
| :--- | :--- |
| `bandpulse-identity-guide-board.jpeg` | Papan spesifikasi identitas merek (referensi) |
| `bandpulse-app-icon-isolated.jpeg` | *App icon squircle* ber-*shadow* (JPEG) |
| `bandpulse-app-icon-isolated.webp` | *App icon squircle* ber-*shadow* (WebP) |

---

## 3. Pemetaan ke Komponen UI (`DESIGN.md` & `USER_FLOW.md`)

- **Browser Tab / Favicon / Touch Icon:** `bandpulse-app-icon-squircle.png` (dan/atau `bandpulse-logo-mark-only.svg` bila didukung penuh).
- **Desktop Topbar (56px) & Sidebar (240px):** `bandpulse-wordmark-dark-transparent.svg` (atau kombinasi `bandpulse-logo-mark-only.svg` + teks).
- **Dashboard Onboarding / Kartu Gelap:** `bandpulse-primary-brandmark-dark.webp`.
- **Stage 7 Diagnostic Report (`@media print` / Cetak PDF):** `bandpulse-horizontal-lockup-light.svg` (atau `bandpulse-wordmark-light.svg` untuk *header* minimal).

---

## 4. Audit Ukuran & Kualitas Aset

Sebelum rilis final, periksa hal berikut pada file di `public/images/brand/`:
1. **Ukuran SVG:** Pastikan file `.svg` benar-benar vektor murni (bukan *embedded raster* berukuran ratusan KB) agar *load* tetap ringan.
2. **Rasio Kompresi WebP:** Pastikan file `.webp` lebih kecil dari `.jpeg`/`.png` padanannya (misalnya `bandpulse-primary-brandmark-dark.webp` dan `bandpulse-logo-mark-only.webp` perlu dicek ulang jika masih melebihi 1 MB / 700 KB).
3. **Konsistensi Backup SQLite:** Direktori `storage/app/private/bandpulse/brand/` terpisah dari `backups/` dan `evidence/`, sehingga tidak mengganggu proses `VACUUM INTO` maupun *restore* SQLite.

---

## 5. Checklist Verifikasi Integrasi

- [ ] Jalur `asset('images/brand/...')` mengarah ke file yang ada di `public/images/brand/`.
- [ ] Tidak ada *hotlink* eksternal pada `<link rel="icon">` maupun `<img>`.
- [ ] Tampilan gelap (`Dashboard`, `Stage Runner`) dan cetak (`@media print` pada `/cycles/{cycle}/report`) kontrasnya terbaca jelas.
- [ ] `php artisan test --compact` dan pengecekan visual di `php artisan serve` lolos.