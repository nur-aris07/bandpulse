# Product Requirements Document (PRD)
## English Proficiency Self-Assessment Tracker (Continuous S2 Diagnostic App)

- **Versi Dokumen:** 2.0 (Finalized)
- **Status:** Acuan `DATABASE.md`, `USER_FLOW.md`, dan `TRD.md`
- **Model Pelaksanaan:** Continuous 7-Stage Diagnostic Assessment (±390 menit / 6,5 jam waktu aktif, tanpa pembagian hari)
- **Target Orientasi:** Persiapan kuliah S2 (target awal: IELTS Academic 6.5 & CEFR B2)
- **Arsitektur Penyimpanan:** Aplikasi web *desktop-first* & *responsive mobile* dengan database SQLite lokal (*offline-first*, single-user)

---

## 1. Product Overview
**English Proficiency Self-Assessment Tracker** adalah aplikasi web diagnostik mandiri yang dirancang untuk mengubah proses *self-assessment* bahasa Inggris menjadi sistem yang terstruktur, berulang (*multi-cycle*), dan terdokumentasi secara lokal.

Aplikasi ini mengikuti **Final Roadmap (7 Tahap Berkelanjutan)** dengan estimasi waktu aktif ±390 menit (6,5 jam), biaya Rp0 untuk instrumen utama, serta dukungan *pause & resume* lintas waktu tanpa reset progres. Selain mencatat skor, aplikasi memisahkan **kemampuan bahasa** dari **teknik mengerjakan tes**, memetakan **grammar & vocabulary** dari bukti kesalahan, mengevaluasi **Academic English Readiness (8 indikator)** untuk kuliah S2, dan menghasilkan **Personal English Proficiency Diagnostic Report (9 bagian)** beserta *90-day learning roadmap*.

---

## 2. Problem Statement
1. **Fragmentasi Dokumentasi:** Pelaksanaan *self-assessment* di *temporary chat* atau folder manual berisiko membuat progres, transkrip, dan *error log* hilang saat berpindah sesi.
2. **Skor Agregat Tidak Diagnostik:** Nilai seperti skor EF SET (0–100) atau jumlah benar X/40 belum cukup menjelaskan akar kelemahan (kosakata, aksen, manajemen waktu, atau *distractor*).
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
3. **Language Foundation:** Pemetaan grammar dan vocabulary berbasis bukti kesalahan pada seluruh tahap (bukan tes terpisah; komponen tanpa sampel berstatus **belum terukur**).
4. **Academic English Readiness:** Evaluasi kesiapan kuliah S2 melalui 6 tugas simulasi dan 8 indikator skala 1–5.
5. **Gap Analysis & Learning Direction:** Jarak kemampuan terhadap target IELTS/CEFR, urutan prioritas, dan kerangka belajar 90 hari.

---

## 4. Target Users
- **Calon Mahasiswa / Mahasiswa S2 (Single-User):** Pengguna mandiri yang ingin memetakan *baseline* awal secara jujur, menyusun strategi belajar 90 hari, dan melakukan *re-assessment* berkala sebelum mendaftar kampus atau beasiswa.

---

## 5. User Roles
| Role | Hak Akses |
| :--- | :--- |
| **Single-User Owner** | Mengelola profil & target (default IELTS 6.5 / CEFR B2), menjalankan Stage 0–7 per *cycle*, mengisi *error log* & *self-rating*, menginput/meng-*override* estimasi band, mengelola bank soal/set rotasi lokal, mengekspor laporan, serta melakukan *backup/restore* SQLite. |

---

## 6. Functional Requirements
| ID | Fitur | Spesifikasi & Aturan Utama | Prioritas |
| :--- | :--- | :--- | :--- |
| **FR-01** | **Profile & Target Management** | Mengatur `target_ielts` (default `6.5`), `target_cefr` (default `B2`), bidang studi S2, direktori/referensi arsip lokal, dan aturan *cooldown* EF SET (90 hari). | Wajib |
| **FR-02** | **Continuous Multi-Cycle Tracker** | Membuat *cycle* baru, menampilkan progres `0/7`, sisa waktu aktif (±390 mnt), indikator tahap aktif, *resume* tanpa reset, dan *fatigue/interruption notes*. | Wajib |
| **FR-03** | **Stage 0 Protocol Gate** | *Checklist* 9 item persiapan + tabel aturan boleh/tidak boleh (melarang kamus, Google Translate, Grammarly, AI, pengulangan audio, atau edit setelah waktu habis). | Wajib |
| **FR-04** | **Stage 1 — EF SET Baseline (90 mnt)** | Input Overall Score (0–100), pemetaan otomatis CEFR (A1: 1–30, A2: 31–40, B1: 41–50, B2: 51–60, C1: 61–70, C2: 71–100), skor 4 skill, kendala, dan referensi *screenshot*/sertifikat. | Wajib |
| **FR-05** | **Stage 2 — Listening Lab (40 mnt)** | *Timer* (30 mnt tes + 10 mnt evaluasi), sumber/nama set, `X/40` benar/salah, kalkulator estimasi band (dengan *override* manual), bagian tersulit, *fatigue* (1–5), dan *error tagging* `L01–L09`. | Wajib |
| **FR-06** | **Stage 3 — Reading Lab (70 mnt)** | *Timer* (60 mnt *3 passages* + 10 mnt evaluasi), `X/40`, soal tidak terjawab, waktu per *passage*, kalkulator estimasi band (dengan *override* manual), *fatigue* (1–5), dan *error tagging* `R01–R09`. | Wajib |
| **FR-07** | **Stage 4 — Writing Workspace (75 mnt)** | *Prompt* Task 1 (20 mnt, min 150 kata) & Task 2 (40 mnt, min 250 kata) + dokumentasi (15 mnt), *word counter* real-time, simpan draf asli tanpa *auto-edit*, skor 4 kriteria (TR, CC, LR, GRA — 25% tiap kriteria), bobot komposit Task 2 = 2× Task 1, dan pemetaan grammar/vocabulary. | Wajib |
| **FR-08** | **Stage 5 — Speaking Logger (30 mnt)** | *Timer* Part 1 (4–5 mnt), Part 2 (1 mnt *prep* + 2 mnt *speak*), Part 3 (4–5 mnt), transkrip mentah (mempertahankan *filler words* & jeda), referensi audio lokal, *self-reflection* (1–5), dan *flag* batasan penilaian bila tanpa audio/evaluator. | Wajib |
| **FR-09** | **Stage 6 — Academic Readiness (60 mnt)** | Panduan tugas 6.1–6.6, *rating* 1–5 untuk 8 indikator (reading comprehension, listening comprehension, note-taking, summarising, paraphrasing, critical thinking, presentation, spontaneous Q&A), hitung otomatis rata-rata (`/5`) dan jumlah skor `1–3` (`/8`). | Wajib |
| **FR-10** | **Stage 7 — Diagnostic Report (25 mnt)** | Menyusun **Personal English Proficiency Diagnostic Report (9 bagian)**: (1) Executive Summary, (2) Proficiency Profile, (3) IELTS Skill Profile, (4) Grammar Mapping, (5) Vocabulary Mapping, (6) Academic Readiness, (7) Root Cause Analysis, (8) Gap & Priority Analysis, (9) Personal Learning Roadmap (90 hari: 30/60/90 hari), plus *delta* antar-*cycle*. | Wajib |
| **FR-11** | **Adaptive / Rotating Question Bank** | Bank soal lokal bertingkat/multi-set (Writing *prompts*, Speaking *sets*, referensi Reading/Listening & topik S2) dengan rotasi acak/terfilter agar tidak mengulang set pada *cycle* berurutan. | Wajib |
| **FR-12** | **Export & Backup** | Ekspor laporan ke Markdown (`.md`) dan JSON (serta *print-to-PDF* dari browser), plus *backup/restore* file SQLite lokal. | Menengah |
| **FR-13** | **In-App AI API Grading** | Integrasi API LLM otomatis di dalam aplikasi untuk menilai esai/transkrip secara langsung. | Di luar scope saat ini |

---

## 7. Non-Functional Requirements
- **Offline-First & Single-User:** Seluruh data terstruktur disimpan di SQLite lokal; aplikasi tetap berfungsi penuh tanpa koneksi internet (kecuali tautan eksternal EF SET / British Council).
- **Desktop-First & Mobile Responsive:** Tata letak *runner* tes, *timer*, dan editor Writing dioptimalkan untuk layar *desktop*; dashboard, *error log*, *self-rating*, dan pembacaan laporan responsif di *mobile*.
- **Integritas Bukti Asli:** Tidak ada fitur *auto-correct* atau *rewrite* tersembunyi pada draf Writing maupun transkrip Speaking.
- **Keandalan & Transparansi:** *Autosave* draf dan status *timer* tahan *refresh*; seluruh konversi CEFR ↔ IELTS wajib diberi label estimasi diagnostik.

---

## 8. User Flow
1. **Inisialisasi:** Buka aplikasi → atur target S2 (default 6.5 / B2) → selesaikan *checklist* Stage 0.
2. **Eksekusi Berurutan:** Mulai Cycle → Stage 1 (EF SET) → Stage 2 (Listening + `L01–L09`) → Stage 3 (Reading + `R01–R09`) → Stage 4 (Writing Task 1 & 2) → Stage 5 (Speaking Part 1–3) → Stage 6 (Academic Readiness 8 indikator).
3. **Interupsi & Lanjut:** Tutup *tab*/perangkat kapan saja; saat dibuka kembali, lanjutkan dari tahap dan catatan terakhir tanpa reset.
4. **Diagnosis & Siklus Ulang:** Generate laporan 9 bagian di Stage 7 → ekspor `.md`/JSON & *backup* SQLite → setelah fase belajar, buka *Cycle* baru dengan set soal terotasi/disesuaikan level lalu bandingkan *delta* skor dan penurunan *error tags*.

---

## 9. Business Rules
- **Urutan & Fleksibilitas:** Stage 1–6 bersifat berurutan per *cycle*; *override* manual didukung untuk skor/estimasi band dengan pencatatan alasan.
- **Bobot Writing:** Task 2 berbobot **2× Task 1** dalam skor komposit internal; empat kriteria (TR, CC, LR, GRA) berbobot sama (25% masing-masing).
- **Konversi Listening & Reading:** Rumus estimasi band X/40 bersifat perkiraan diagnostik; wajib menampilkan *disclaimer* perbedaan *cut-score* antarset soal.
- **Batasan Speaking:** Tanpa bukti audio atau penilaian penguji, sistem tidak memaksakan band Speaking lengkap dan menandai *pronunciation/fluency* sebagai *needs audio/human review*.
- **Grammar & Vocabulary Mapping:** Komponen yang tidak muncul pada sampel wajib berstatus **belum terukur** (bukan dianggap lemah/0).
- **Rotasi Bank Soal:** Sistem memprioritaskan set/soal yang belum dipakai pada *cycle* sebelumnya; jika seluruh set sudah terpakai, tampilkan peringatan eksplisit sebelum rotasi ulang.
- **Pengingat EF SET:** Tampilkan notifikasi *cooldown* 90 hari saat memulai *cycle* baru untuk Stage 1.

### Tambahan Standarisasi (v2.1 Patch)
- **Aturan Retake per Cycle:** 1 cycle = 1 percobaan per `skill` (`listening`, `reading`) dan per `task_type` (`task_1`, `task_2`), selaras dengan constraint `UNIQUE` di `DATABASE.md`. Jika perlu mengulang, buat cycle baru.
- **Pembulatan Estimasi Band:** Bulatkan estimasi band ke kelipatan `0.5` terdekat (`.25` naik ke `.5`, `.75` naik ke `.0` berikutnya). Seluruh hasil konversi `X/40` wajib menampilkan label *estimasi diagnostik* dan catatan perbedaan *cut-score*.
- **Backup & Restore Guard:** Restore file SQLite wajib membuat *safety snapshot* dari database aktif sebelum menimpa, serta menolak path di luar direktori backup/arsip yang diizinkan.

---

## 10. Scope & MVP
### In-Scope (MVP)
- Single-user web app (*desktop-first* + *mobile responsive*) dengan SQLite lokal.
- Multi-cycle tracker 7 tahap *continuous* + Stage 0 *checklist*.
- Kalkulator & *override* band Listening/Reading + *error tagging* `L01–L09` & `R01–R09`.
- Workspace Writing (Task 1 & 2, *word counter*, bobot 2×) & Speaking logger (Part 1–3, transkrip mentah, *flag* audio).
- Academic Readiness 8 indikator (skala 1–5) + kalkulasi otomatis.
- Bank soal rotasi/level dasar + *Diagnostic Report* 9 bagian + ekspor Markdown/JSON & *backup* SQLite.

### Out-of-Scope (Fase Berikutnya)
- Multi-user, autentikasi, dan peran evaluator eksternal.
- Integrasi API AI otomatis di dalam aplikasi.
- *Speech-to-text* / pemrosesan audio *server-side* & sinkronisasi *cloud* lintas perangkat.

---

## 11. Acceptance Criteria
- **Persistence & Resume:** Menutup aplikasi di tengah Stage 4 lalu membukanya kembali mempertahankan draf Task 1/2, *word count*, dan status tahap tanpa kehilangan data.
- **Scoring & Error Aggregation:** Menginput `X/40` pada Listening/Reading dan menandai `L01–L09` / `R01–R09` menghasilkan estimasi band (bisa di-*override*) serta rekap frekuensi kesalahan.
- **Writing Guardrail:** Indikator batas minimal (150/250 kata) tampil *real-time* dan teks asli tersimpan apa adanya.
- **Question Rotation:** Memulai *cycle* baru memilih set/soal berbeda dari *cycle* sebelumnya bila tersedia di bank soal lokal.
- **Diagnostic Output & Diff:** Stage 7 menghasilkan seluruh 9 bagian laporan, dapat diekspor ke `.md`/JSON, dan menampilkan *delta* terhadap *cycle* sebelumnya (bila ada).

---

## 12. Success Metrics
- **Cycle Completion Rate:** Persentase *cycle* yang tuntas dari Stage 1 hingga Stage 7 tanpa *data loss*.
- **Diagnostic Actionability:** 100% laporan Stage 7 memuat *root cause* per skill lemah serta rencana 90 hari (30/60/90 hari).
- **Re-Assessment Adoption:** Pengguna menjalankan ≥ 2 *cycle* dengan rotasi soal dan dapat memantau perubahan band, *readiness score*, serta penurunan *error tags*.