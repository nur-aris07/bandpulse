# Product Requirements Document (PRD)
## BandPulse — English Proficiency Self-Assessment Tracker (Continuous S2 Diagnostic App)

- **Versi Dokumen:** 2.1 (Synchronized & Approved for Implementation)
- **Status:** Acuan `docs/DATABASE.md` (v1.1), `docs/USER_FLOW.md` (v1.1), `docs/TRD.md` (v1.1), dan `docs/DESIGN.md` (v1.1)
- **Model Pelaksanaan:** Continuous 7-Stage Diagnostic Assessment (±390 menit / 6,5 jam waktu aktif, tanpa pembagian hari)
- **Target Orientasi:** Persiapan kuliah S2 (target awal: IELTS Academic 6.5, CEFR B2, & benchmark Academic Readiness 4.0/5.0)
- **Arsitektur Penyimpanan:** Aplikasi web *desktop-first* & *responsive mobile* dengan database SQLite lokal (*offline-first*, single-user)

---

## 1. Product Overview
**BandPulse (English Proficiency Self-Assessment Tracker)** adalah aplikasi web diagnostik mandiri yang dirancang untuk mengubah proses *self-assessment* bahasa Inggris menjadi sistem yang terstruktur, berulang (*multi-cycle*), dan terdokumentasi secara lokal.

Aplikasi ini mengikuti **Final Roadmap (7 Tahap Berkelanjutan)** dengan estimasi waktu aktif ±390 menit (6,5 jam), biaya Rp0 untuk instrumen utama, serta dukungan *pause & resume* lintas waktu tanpa reset progres. Selain mencatat skor, aplikasi memisahkan **kemampuan bahasa** dari **teknik mengerjakan tes**, memetakan **grammar & vocabulary** dari bukti kesalahan, mengevaluasi **Academic English Readiness (8 indikator)** untuk kuliah S2, dan menghasilkan **Personal English Proficiency Diagnostic Report (9 bagian)** beserta *90-day learning roadmap* berbasis aturan (*deterministic rule-based synthesis*, tanpa AI).

---

## 2. Problem Statement
1. **Fragmentasi Dokumentasi:** Pelaksanaan *self-assessment* di *temporary chat* atau folder manual berisiko membuat progres, transkrip, dan *error log* hilang saat berpindah sesi.
2. **Skor Agregat Tidak Diagnostik:** Nilai seperti skor EF SET (0–100) atau jumlah benar `X/40` belum cukup menjelaskan akar kelemahan (kosakata, aksen, manajemen waktu, atau *distractor*).
3. **Kesenjangan IELTS vs S2:** Skor IELTS tidak sepenuhnya mencerminkan kesiapan membaca jurnal, menyimak kuliah tanpa *subtitle*, *paraphrasing*, dan presentasi akademik.
4. **Bias Pengulangan & Minim Riwayat:** Tanpa pelacakan *cycle* dan rotasi bank soal, *re-assessment* berkala berisiko mengalami bias hafalan dan tidak menampilkan *delta* perkembangan secara objektif.

---

## 3. Goals & Objectives
### 3.1 Tujuan Produk
- Menyediakan *tracker* diagnostik berbiaya Rp0 yang dapat dipakai berulang (*Cycle 1, Cycle 2, ...*) secara *offline-first* di SQLite lokal.
- Mendampingi eksekusi berurutan Stage 0 (persiapan) hingga Stage 7 (laporan akhir) tanpa kewajiban jadwal harian.

### 3.2 Lima Dimensi Pengukuran
1. **General English Proficiency:** Pemetaan level CEFR (A1–C2) melalui EF SET 4-Skill (0–100).
2. **Four Core English Skills:** Evaluasi Listening, Reading, Writing, dan Speaking.
3. **Language Foundation:** Pemetaan grammar dan vocabulary berbasis bukti kesalahan pada seluruh tahap (bukan tes terpisah; komponen tanpa sampel berstatus **`belum_terukur`**).
4. **Academic English Readiness:** Evaluasi kesiapan kuliah S2 melalui 6 tugas simulasi (`6.1–6.6`) dan 8 indikator skala 1–5 (benchmark kesiapan S2: rata-rata `>= 4.0/5.0`).
5. **Gap Analysis & Learning Direction:** Jarak kemampuan terhadap target IELTS/CEFR, urutan prioritas, dan kerangka belajar 90 hari.

---

## 4. Target Users
- **Calon Mahasiswa / Mahasiswa S2 (Single-User):** Pengguna mandiri yang ingin memetakan *baseline* awal secara jujur, menyusun strategi belajar 90 hari, dan melakukan *re-assessment* berkala sebelum mendaftar kampus atau beasiswa.

---

## 5. User Roles
| Role | Hak Akses |
| :--- | :--- |
| **Single-User Owner** | Mengelola profil & target (default IELTS 6.5 / CEFR B2), menjalankan Stage 0–7 per *cycle*, mengisi *error log* & *self-rating*, menginput/meng-*override* estimasi band (wajib alasan), mengelola bank soal/set rotasi lokal, mengekspor laporan, serta melakukan *backup/restore* SQLite. |

---

## 6. Functional Requirements
| ID | Fitur | Spesifikasi & Aturan Utama | Prioritas |
| :--- | :--- | :--- | :--- |
| **FR-01** | **Profile & Target Management** | Mengatur `target_ielts` (default `6.5`), `target_cefr` (default `B2`), bidang studi S2, catatan direktori arsip lokal, dan aturan *cooldown* EF SET (default 90 hari). Benchmark Academic Readiness tetap pada `4.0/5.0`. | Wajib |
| **FR-02** | **Continuous Multi-Cycle Tracker** | Hanya 1 *cycle* berstatus `in_progress` pada satu waktu. Menampilkan progres `0/7`, sisa waktu aktif (±390 mnt), indikator tahap aktif, *resume* tanpa reset, dan *fatigue/interruption notes*. | Wajib |
| **FR-03** | **Stage 0 Protocol Gate** | *Checklist* 9 item persiapan + tabel aturan boleh/tidak boleh (melarang kamus, Google Translate, Grammarly, AI, pengulangan audio, atau edit setelah waktu habis). | Wajib |
| **FR-04** | **Stage 1 — EF SET Baseline (90 mnt)** | Input Overall Score (`0.0–100.0`), pemetaan otomatis CEFR tanpa celah (`0.0–30.0`: A1, `>30.0–40.0`: A2, `>40.0–50.0`: B1, `>50.0–60.0`: B2, `>60.0–70.0`: C1, `>70.0–100.0`: C2), skor 4 skill, kendala, dan referensi/unggah *screenshot* atau sertifikat. | Wajib |
| **FR-05** | **Stage 2 — Listening Lab (40 mnt)** | *Timer* (30 mnt tes + 10 mnt evaluasi), sumber/nama set, `X/40` benar/salah/kosong (total = 40), kalkulator estimasi band Academic (dengan *override* manual wajib alasan), bagian tersulit, *fatigue* (1–5), dan *error tagging* `L01–L09`. | Wajib |
| **FR-06** | **Stage 3 — Reading Lab (70 mnt)** | *Timer* (60 mnt *3 passages* + 10 mnt evaluasi), `X/40` benar/salah/kosong (total = 40), waktu per *passage*, kalkulator estimasi band Academic (dengan *override* manual wajib alasan), *fatigue* (1–5), dan *error tagging* `R01–R09`. | Wajib |
| **FR-07** | **Stage 4 — Writing Workspace (75 mnt)** | *Prompt* Task 1 (20 mnt, min 150 kata) & Task 2 (40 mnt, min 250 kata) + dokumentasi (15 mnt), *word counter* real-time, simpan draf asli (`raw_answer`) apa adanya tanpa *auto-edit*/*trim*, skor 4 kriteria (`TR`, `CC`, `LR`, `GRA` — 25% tiap kriteria), *override* per task (wajib alasan), dan bobot komposit `Task 2 = 2× Task 1`. | Wajib |
| **FR-08** | **Stage 5 — Speaking Logger (30 mnt)** | *Timer* Part 1 (4–5 mnt), Part 2 (1 mnt *prep* + 2 mnt *speak*), Part 3 (4–5 mnt), transkrip mentah (`raw_transcript`) per part tanpa *auto-edit*/*trim* (mempertahankan *filler words* & jeda), referensi/unggah audio lokal, *self-reflection* per part, dan paksaan status `partial_transcript_only` bila tanpa audio maupun review manusia. | Wajib |
| **FR-09** | **Stage 6 — Academic Readiness (60 mnt)** | Panduan 6 tugas simulasi (`6.1` Membaca Jurnal S2, `6.2` Menyimak Kuliah Tanpa Subtitle & Note-taking, `6.3` Menulis Ringkasan 100–150 Kata, `6.4` Paraphrasing Akademik, `6.5` Opini Kritis, `6.6` Simulasi Presentasi & Tanya Jawab Spontan), *rating* 1–5 untuk 8 indikator, hitung otomatis rata-rata (`/5`) dan jumlah skor `1–3` (`/8`). | Wajib |
| **FR-10** | **Stage 7 — Diagnostic Report (25 mnt)** | Review `grammar_vocabulary_mappings` terlebih dahulu, lalu susun **Personal English Proficiency Diagnostic Report (9 bagian)** berbasis aturan: (1) Executive Summary, (2) Proficiency Profile, (3) IELTS Skill Profile, (4) Grammar Mapping, (5) Vocabulary Mapping, (6) Academic Readiness, (7) Root Cause Analysis, (8) Gap & Priority Analysis, (9) Personal Learning Roadmap (30/60/90 hari), plus *delta* antar-*cycle* dan catatan kustom pengguna yang tidak tertimpa tanpa konfirmasi. | Wajib |
| **FR-11** | **Adaptive / Rotating Question Bank** | Bank soal lokal orisinal bebas pelanggaran hak cipta (Writing *prompts*, Speaking *sets*, tugas S2, serta metadata referensi set eksternal `official_ref`) dengan rotasi terfilter agar tidak mengulang set pada *cycle* berurutan + konfirmasi eksplisit saat stok set habis. | Wajib |
| **FR-12** | **Export & Safe Backup/Restore** | Ekspor laporan ke Markdown (`.md`), JSON, dan *print-to-PDF* browser (`@media print`), serta *backup* konsisten (`VACUUM INTO`) dan *restore* SQLite dengan *safety snapshot* otomatis & proteksi anti *path traversal*. | Wajib |
| **FR-13** | **In-App AI API Grading** | Integrasi API LLM otomatis di dalam aplikasi untuk menilai esai/transkrip secara langsung. | Di luar scope |

---

## 7. Non-Functional Requirements
- **Offline-First & Single-User:** Seluruh data terstruktur, *library* JS (Alpine.js via Vite), dan *font stack* berjalan penuh tanpa koneksi internet (kecuali saat pengguna membuka tautan eksternal EF SET).
- **Desktop-First & Mobile Responsive:** Tata letak *runner* tes, *timer*, dan editor Writing dioptimalkan untuk layar *desktop*; dashboard, *error log*, *self-rating*, dan pembacaan laporan responsif di *mobile*.
- **Integritas Bukti Asli:** Tidak ada *auto-correct*, *trim* middleware, konversi string kosong ke `NULL`, atau *rewrite* tersembunyi pada `writing_attempts.raw_answer` maupun `speaking_attempts.raw_transcript`.
- **Keandalan & Transparansi:** *Autosave* draf (dengan *fallback* memori browser saat gagal jaringan lokal) dan status *timer* tahan *refresh*; seluruh konversi CEFR ↔ IELTS wajib diberi label *estimasi diagnostik*.

---

## 8. User Flow Ringkas
1. **Inisialisasi:** Buka `/` (selalu HTTP 200) → konfigurasi profil default (`id = 1`, default IELTS 6.5 / CEFR B2) → pratinjau pembuatan *cycle* (cek *cooldown* EF SET & stok rotasi soal) → masuk ke Stage 0.
2. **Eksekusi Berurutan:** Stage 0 (Checklist 9 item) → Stage 1 (EF SET) → Stage 2 (Listening + `L01–L09`) → Stage 3 (Reading + `R01–R09`) → Stage 4 (Writing Task 1 & 2) → Stage 5 (Speaking Part 1–3) → Stage 6 (Academic Readiness 6 tugas & 8 indikator).
3. **Interupsi & Lanjut:** Tutup *tab*/perangkat kapan saja; saat dibuka kembali, lanjutkan dari tahap aktif dan sisa waktu *timer* terakhir tanpa reset.
4. **Diagnosis & Siklus Ulang:** Di Stage 7, tinjau pemetaan Grammar & Vocabulary → Generate laporan 9 bagian → ekspor `.md`/JSON & *backup* SQLite → setelah fase belajar, buat *Cycle* baru dengan set soal terotasi lalu bandingkan *delta* skor dan penurunan *error tags*.

---

## 9. Business Rules & Tabel Konversi Diagnostik

### 9.1 Urutan, Retake, & Pembulatan Skor
- **Satu Cycle Aktif:** Hanya boleh ada maksimal 1 *cycle* berstatus `in_progress`. Stage 0–6 dibuka berurutan (`current_stage`); tahap yang belum terbuka mengarahkan pengguna kembali ke tahap aktif, sedangkan tahap yang sudah selesai pada *cycle* aktif masih dapat ditinjau/diperbarui sebelum *cycle* ditandai `completed`.
- **Aturan Retake per Cycle:** 1 *cycle* = 1 percobaan per `skill` (`listening`, `reading`), per `task_type` (`task_1`, `task_2`), dan per `part_number` (`1`, `2`, `3`). Jika ingin mengulang tes, selesaikan/arsipkan *cycle* lalu buat *cycle* baru.
- **Pembulatan Estimasi Band:** Seluruh rata-rata/komposit band IELTS dibulatkan ke kelipatan `0.5` terdekat (desimal `.25` naik ke `.5`; desimal `.75` naik ke `.0` berikutnya).
- **Timer & Batas Waktu:** Saat *countdown* habis, UI menampilkan peringatan waktu habis dan mencatat waktu aktual (`elapsed_seconds`) tanpa menghapus teks mentah pengguna, disertai pengingat aturan protokol Stage 0.

### 9.2 Pemetaan Skor EF SET (0–100) ke CEFR
| Rentang `overall_score` | Level CEFR |
| :--- | :--- |
| `0.0 <= skor <= 30.0` | `A1` |
| `30.0 < skor <= 40.0` | `A2` |
| `40.0 < skor <= 50.0` | `B1` |
| `50.0 < skor <= 60.0` | `B2` |
| `60.0 < skor <= 70.0` | `C1` |
| `70.0 < skor <= 100.0` | `C2` |

### 9.3 Tabel Konversi Estimasi Band IELTS Academic (`X/40`)
Seluruh hasil konversi wajib menampilkan *disclaimer*: *"Estimasi diagnostik — cut-score resmi dapat sedikit berbeda tergantung tingkat kesulitan set soal."* Total `correct_count + wrong_count + unanswered_count` wajib sama dengan `40`.

| Estimasi Band | Listening (`correct_count` / 40) | Academic Reading (`correct_count` / 40) |
| :--- | :--- | :--- |
| **9.0** | 39–40 | 39–40 |
| **8.5** | 37–38 | 37–38 |
| **8.0** | 35–36 | 35–36 |
| **7.5** | 32–34 | 33–34 |
| **7.0** | 30–31 | 30–32 |
| **6.5** | 26–29 | 27–29 |
| **6.0** | 23–25 | 23–26 |
| **5.5** | 18–22 | 19–22 |
| **5.0** | 16–17 | 15–18 |
| **4.5** | 13–15 | 13–14 |
| **4.0** | 10–12 | 10–12 |
| **3.5** | 6–9 | 8–9 |
| **3.0** | 4–5 | 6–7 |
| **2.5** | 2–3 | 4–5 |
| **2.0** | 1 | 2–3 |
| **1.0** | — | 1 |
| **0.0** | 0 | 0 |

### 9.4 Aturan Writing, Speaking, & Language Foundation
- **Bobot Writing:** Tiap task dinilai dari rata-rata 4 kriteria `(TR + CC + LR + GRA) / 4` (dibulatkan ke `0.5`), atau menggunakan `override_band` task tersebut (wajib mengisi `override_reason` non-kosong). Skor komposit Writing dihitung deterministik: `round_to_half((effective_task1 + 2 * effective_task2) / 3)`.
- **Status & Guardrail Speaking (`band_status`):**
  - `partial_transcript_only`: dipaksakan oleh sistem & DB bila `has_audio_evidence = 0` **dan** `has_human_review = 0`. Dalam kondisi ini, laporan Stage 7 tidak mengklaim band Speaking penuh (`estimated_speaking_band = NULL`, ditampilkan dengan badge `Partial — Transcript Only`).
  - `needs_audio_review`: `has_audio_evidence = 1` dan `has_human_review = 0`, tetapi 4 kriteria (`FC`, `LR`, `GRA`, `P`) belum dinilai lengkap.
  - `estimated`: `has_audio_evidence = 1`, `has_human_review = 0`, dan keempat kriteria telah diisi melalui evaluasi mandiri berbasis rekaman audio.
  - `verified`: `has_human_review = 1` dan keempat kriteria telah dinilai oleh evaluator manusia.
  - Jika seluruh part memiliki status `estimated` atau `verified`, `estimated_speaking_band` dihitung dari rata-rata band ketiga part (dibulatkan ke `0.5`).
- **Grammar & Vocabulary Mapping:** Komponen tanpa bukti sampel wajib tetap berstatus `belum_terukur` (tidak boleh diturunkan menjadi lemah/0).
- **Rotasi Bank Soal & Cooldown EF SET:** Sistem memprioritaskan set aktif yang belum pernah dipakai (atau minimal tidak dipakai pada `cycle_number - 1`). Jika seluruh set pada suatu *skill* sudah terpakai, sistem wajib meminta konfirmasi pengguna sebelum merotasi ulang. Jika jarak dari `MAX(efset_results.taken_at)` kurang dari `efset_cooldown_days` (90 hari), tampilkan peringatan *non-blocking*.
- **Backup & Restore Guard:** Backup SQLite wajib konsisten terhadap mode `WAL` (`VACUUM INTO`), dan *restore* hanya menerima nama file backup valid di direktori backup internal serta wajib membuat *safety snapshot* dari database aktif sebelum menimpa.

---

## 10. Scope & MVP
### In-Scope (MVP)
- Single-user web app (*desktop-first* + *mobile responsive*) dengan SQLite lokal (`WAL` + `foreign_keys = ON`).
- Multi-cycle tracker 7 tahap *continuous* + Stage 0 *checklist*.
- Kalkulator & *override* band Listening/Reading + *error tagging* `L01–L09` & `R01–R09` (serta kode diagnostik `W01–W05`, `S01–S05`, `A01–A05`).
- Workspace Writing (Task 1 & 2, *word counter*, *zero-mutation* `raw_answer`, bobot 2×) & Speaking logger (Part 1–3, *zero-mutation* `raw_transcript`, *flag* `partial_transcript_only`).
- Academic Readiness 6 tugas & 8 indikator (skala 1–5) + kalkulasi otomatis.
- Bank soal rotasi lokal + *Diagnostic Report* 9 bagian berbasis aturan + ekspor Markdown/JSON/Print & *backup/restore* SQLite aman.

### Out-of-Scope (Fase Berikutnya)
- Multi-user, autentikasi penuh, dan portal evaluator eksternal.
- Integrasi API AI otomatis di dalam aplikasi.
- *Speech-to-text* / pemrosesan audio *server-side* & sinkronisasi *cloud* lintas perangkat.

---

## 11. Acceptance Criteria
- **Persistence & Zero-Mutation:** Menutup aplikasi di tengah Stage 4/5 lalu membukanya kembali mempertahankan `raw_answer` / `raw_transcript` persis karakter-demi-karakter (termasuk spasi tepi, baris baru, dan *filler words*), *word count*, serta status *timer*.
- **Scoring & Guardrail Enforcement:** Menginput `X/40` menghasilkan estimasi band sesuai tabel §9.3; *override* tanpa alasan ditolak oleh aplikasi dan DB; Speaking tanpa audio/human review selalu berstatus `partial_transcript_only`.
- **Question Rotation:** Memulai *cycle* baru memilih set berbeda dari *cycle* sebelumnya bila tersedia, atau meminta konfirmasi eksplisit saat stok set habis.
- **Diagnostic Output & Safe Backup:** Stage 7 menghasilkan 9 bagian laporan lengkap dengan *delta* terhadap *cycle* sebelumnya, dapat diekspor ke `.md`/JSON, serta *backup/restore* berjalan aman tanpa korupsi `WAL` dan menolak *path traversal*.

---

## 12. Success Metrics
- **Cycle Completion Rate:** Persentase *cycle* yang tuntas dari Stage 0 hingga Stage 7 tanpa *data loss*.
- **Diagnostic Actionability:** 100% laporan Stage 7 memuat *root cause* per skill lemah serta rencana 90 hari (30/60/90 hari).
- **Re-Assessment Adoption:** Pengguna menjalankan ≥ 2 *cycle* dengan rotasi soal dan dapat memantau perubahan band, *readiness score*, serta penurunan *error tags*.
