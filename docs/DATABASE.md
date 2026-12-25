# Database Design (`DATABASE.md`)
## BandPulse — English Proficiency Self-Assessment Tracker

- **Versi Dokumen:** 1.1 (Synchronized & Approved for Implementation)
- **Acuan:** `docs/PRD.md` (v2.1) & `docs/TRD.md` (v1.1)
- **Engine:** SQLite 3 (lokal, *offline-first*, single-user)
- **Prinsip Utama:** *Foreign keys* aktif (`PRAGMA foreign_keys = ON;`), `PRAGMA journal_mode = WAL;`, `PRAGMA busy_timeout = 5000;`, *multi-cycle versioning* (maksimal 1 siklus `in_progress`), pemisahan bukti mentah dari hasil evaluasi, *constraint* guardrail di tingkat DB, dan rotasi bank soal tanpa pengulangan langsung.

---

## 1. Gambaran Arsitektur Data

Migrasi bawaan Laravel yang sudah *applied* (`0001_01_01_000000_create_users_table`, `0001_01_01_000001_create_cache_table`, `0001_01_01_000002_create_jobs_table`) **dibiarkan utuh dan tidak dimodifikasi**. Seluruh skema domain BandPulse ditambahkan melalui migrasi baru dalam 5 kelompok tabel (15 tabel domain):

1. **Konfigurasi & Protokol:** `user_profiles`, `stage0_checklists`
2. **Siklus & Tahapan:** `assessment_cycles`, `stage_logs`
3. **Bukti & Skor per Tahap:** `efset_results`, `listening_reading_results`, `error_items`, `writing_attempts`, `speaking_attempts`, `academic_readiness_items`
4. **Bank Soal & Rotasi:** `question_sets`, `question_items`, `cycle_question_assignments`
5. **Laporan & Pemetaan:** `grammar_vocabulary_mappings`, `diagnostic_reports`

---

## 2. Entity Relationship Diagram (Ringkas & Selaras DDL)

```text
user_profiles (1) ────< (N) assessment_cycles
                              ├── (1:N) stage0_checklists
                              ├── (1:N) stage_logs
                              ├── (1:1) efset_results
                              ├── (1:N) listening_reading_results
                              ├── (1:N) error_items (scoped via cycle_id + skill)
                              ├── (1:N) writing_attempts >────── (0..1) question_sets
                              ├── (1:N) speaking_attempts >───── (0..1) question_sets
                              ├── (1:N) academic_readiness_items
                              ├── (1:N) cycle_question_assignments >── (1) question_sets ──< (N) question_items
                              ├── (1:N) grammar_vocabulary_mappings
                              └── (1:1) diagnostic_reports
```

---

## 3. DDL SQLite Lengkap

Catatan implementasi migrasi Laravel: untuk tabel yang membutuhkan `CHECK` lintas kolom atau ekspresi SQLite (`user_profiles`, `assessment_cycles`, `listening_reading_results`, `writing_attempts`, `speaking_attempts`, `academic_readiness_items`, dll.), migrasi Laravel mengeksekusi DDL SQLite eksplisit via `DB::statement(...)` pada `up()` dan `Schema::dropIfExists(...)` pada `down()` agar seluruh guardrail database benar-benar ditegakkan oleh engine SQLite.

```sql
PRAGMA foreign_keys = ON;
PRAGMA journal_mode = WAL;
PRAGMA busy_timeout = 5000;

-- 1. Profil & Target S2 (Single-User, baris tunggal id = 1)
CREATE TABLE IF NOT EXISTS user_profiles (
  id INTEGER PRIMARY KEY CHECK (id = 1),
  display_name TEXT NOT NULL DEFAULT 'Learner',
  target_ielts REAL NOT NULL DEFAULT 6.5 CHECK (target_ielts BETWEEN 0.0 AND 9.0),
  target_cefr TEXT NOT NULL DEFAULT 'B2' CHECK (target_cefr IN ('A1','A2','B1','B2','C1','C2')),
  target_field TEXT,
  archive_root_path TEXT,
  is_onboarded INTEGER NOT NULL DEFAULT 0 CHECK (is_onboarded IN (0, 1)),
  efset_cooldown_days INTEGER NOT NULL DEFAULT 90 CHECK (efset_cooldown_days >= 0),
  created_at TEXT NOT NULL DEFAULT (datetime('now')),
  updated_at TEXT NOT NULL DEFAULT (datetime('now'))
);

-- 2. Bank Soal & Item (Dibuat sebelum attempts karena FK question_set_id)
CREATE TABLE IF NOT EXISTS question_sets (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  skill TEXT NOT NULL CHECK (skill IN ('listening','reading','writing','speaking','academic')),
  set_code TEXT NOT NULL UNIQUE,
  title TEXT NOT NULL,
  cefr_level TEXT CHECK (cefr_level IN ('A1','A2','B1','B2','C1','C2')),
  ielts_band_hint REAL CHECK (ielts_band_hint IS NULL OR ielts_band_hint BETWEEN 0.0 AND 9.0),
  source_type TEXT NOT NULL DEFAULT 'custom' CHECK (source_type IN ('official_ref','custom','imported')),
  is_active INTEGER NOT NULL DEFAULT 1 CHECK (is_active IN (0, 1)),
  created_at TEXT NOT NULL DEFAULT (datetime('now')),
  updated_at TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE IF NOT EXISTS question_items (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  set_id INTEGER NOT NULL REFERENCES question_sets(id) ON DELETE CASCADE,
  part_or_task TEXT NOT NULL,
  prompt_text TEXT NOT NULL,
  min_words INTEGER CHECK (min_words IS NULL OR min_words >= 0),
  metadata_json TEXT,
  created_at TEXT NOT NULL DEFAULT (datetime('now')),
  updated_at TEXT NOT NULL DEFAULT (datetime('now'))
);

-- 3. Siklus Assessment (Multi-Cycle Versioning, mulai dari current_stage = 0)
CREATE TABLE IF NOT EXISTS assessment_cycles (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  profile_id INTEGER NOT NULL DEFAULT 1 REFERENCES user_profiles(id) ON DELETE CASCADE,
  cycle_number INTEGER NOT NULL UNIQUE CHECK (cycle_number >= 1),
  title TEXT,
  status TEXT NOT NULL DEFAULT 'in_progress' CHECK (status IN ('draft','in_progress','completed','archived')),
  current_stage INTEGER NOT NULL DEFAULT 0 CHECK (current_stage BETWEEN 0 AND 7),
  target_ielts_snapshot REAL NOT NULL DEFAULT 6.5 CHECK (target_ielts_snapshot BETWEEN 0.0 AND 9.0),
  target_cefr_snapshot TEXT NOT NULL DEFAULT 'B2' CHECK (target_cefr_snapshot IN ('A1','A2','B1','B2','C1','C2')),
  started_at TEXT NOT NULL DEFAULT (datetime('now')),
  completed_at TEXT,
  general_notes TEXT,
  created_at TEXT NOT NULL DEFAULT (datetime('now')),
  updated_at TEXT NOT NULL DEFAULT (datetime('now'))
);

-- 4. Checklist Persiapan Stage 0
CREATE TABLE IF NOT EXISTS stage0_checklists (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  cycle_id INTEGER NOT NULL REFERENCES assessment_cycles(id) ON DELETE CASCADE,
  item_key TEXT NOT NULL,
  item_label TEXT NOT NULL,
  is_checked INTEGER NOT NULL DEFAULT 0 CHECK (is_checked IN (0, 1)),
  checked_at TEXT,
  created_at TEXT NOT NULL DEFAULT (datetime('now')),
  updated_at TEXT NOT NULL DEFAULT (datetime('now')),
  UNIQUE (cycle_id, item_key)
);

-- 5. Log Progres & Timer 7 Tahap Utama (Stage 1..7)
CREATE TABLE IF NOT EXISTS stage_logs (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  cycle_id INTEGER NOT NULL REFERENCES assessment_cycles(id) ON DELETE CASCADE,
  stage_number INTEGER NOT NULL CHECK (stage_number BETWEEN 1 AND 7),
  stage_name TEXT NOT NULL,
  planned_minutes INTEGER NOT NULL CHECK (planned_minutes > 0),
  active_seconds INTEGER NOT NULL DEFAULT 0 CHECK (active_seconds >= 0),
  timer_remaining_seconds INTEGER CHECK (timer_remaining_seconds IS NULL OR timer_remaining_seconds >= 0),
  status TEXT NOT NULL DEFAULT 'not_started' CHECK (status IN ('not_started','in_progress','paused','completed')),
  fatigue_score INTEGER CHECK (fatigue_score IS NULL OR fatigue_score BETWEEN 1 AND 5),
  obstacles_notes TEXT,
  started_at TEXT,
  completed_at TEXT,
  created_at TEXT NOT NULL DEFAULT (datetime('now')),
  updated_at TEXT NOT NULL DEFAULT (datetime('now')),
  UNIQUE (cycle_id, stage_number)
);

-- 6. Stage 1: Hasil EF SET 4-Skill
CREATE TABLE IF NOT EXISTS efset_results (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  cycle_id INTEGER NOT NULL UNIQUE REFERENCES assessment_cycles(id) ON DELETE CASCADE,
  overall_score REAL CHECK (overall_score IS NULL OR overall_score BETWEEN 0.0 AND 100.0),
  overall_cefr TEXT CHECK (overall_cefr IS NULL OR overall_cefr IN ('A1','A2','B1','B2','C1','C2')),
  listening_score REAL CHECK (listening_score IS NULL OR listening_score BETWEEN 0.0 AND 100.0),
  reading_score REAL CHECK (reading_score IS NULL OR reading_score BETWEEN 0.0 AND 100.0),
  writing_score REAL CHECK (writing_score IS NULL OR writing_score BETWEEN 0.0 AND 100.0),
  speaking_score REAL CHECK (speaking_score IS NULL OR speaking_score BETWEEN 0.0 AND 100.0),
  screenshot_ref TEXT,
  certificate_ref TEXT,
  taken_at TEXT,
  notes TEXT,
  created_at TEXT NOT NULL DEFAULT (datetime('now')),
  updated_at TEXT NOT NULL DEFAULT (datetime('now'))
);

-- 7. Stage 2 & 3: Listening & Reading Results
CREATE TABLE IF NOT EXISTS listening_reading_results (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  cycle_id INTEGER NOT NULL REFERENCES assessment_cycles(id) ON DELETE CASCADE,
  skill TEXT NOT NULL CHECK (skill IN ('listening','reading')),
  source_name TEXT,
  set_code TEXT,
  correct_count INTEGER NOT NULL DEFAULT 0 CHECK (correct_count BETWEEN 0 AND 40),
  wrong_count INTEGER NOT NULL DEFAULT 0 CHECK (wrong_count BETWEEN 0 AND 40),
  unanswered_count INTEGER NOT NULL DEFAULT 40 CHECK (unanswered_count BETWEEN 0 AND 40),
  estimated_band REAL CHECK (estimated_band IS NULL OR estimated_band BETWEEN 0.0 AND 9.0),
  override_band REAL CHECK (override_band IS NULL OR override_band BETWEEN 0.0 AND 9.0),
  override_reason TEXT,
  passage1_seconds INTEGER CHECK (passage1_seconds IS NULL OR passage1_seconds >= 0),
  passage2_seconds INTEGER CHECK (passage2_seconds IS NULL OR passage2_seconds >= 0),
  passage3_seconds INTEGER CHECK (passage3_seconds IS NULL OR passage3_seconds >= 0),
  hardest_section TEXT,
  difficult_question_types TEXT,
  perceived_causes TEXT,
  fatigue_score INTEGER CHECK (fatigue_score IS NULL OR fatigue_score BETWEEN 1 AND 5),
  created_at TEXT NOT NULL DEFAULT (datetime('now')),
  updated_at TEXT NOT NULL DEFAULT (datetime('now')),
  UNIQUE (cycle_id, skill),
  CHECK (correct_count + wrong_count + unanswered_count = 40),
  CHECK (override_band IS NULL OR length(trim(COALESCE(override_reason, ''))) > 0)
);

-- 8. Error Items (L01-L09, R01-R09, W01-W05, S01-S05, A01-A05)
CREATE TABLE IF NOT EXISTS error_items (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  cycle_id INTEGER NOT NULL REFERENCES assessment_cycles(id) ON DELETE CASCADE,
  skill TEXT NOT NULL CHECK (skill IN ('listening','reading','writing','speaking','academic')),
  question_ref TEXT,
  error_code TEXT NOT NULL,
  category TEXT NOT NULL CHECK (category IN ('language_ability','test_technique','fatigue','unknown')),
  notes TEXT,
  created_at TEXT NOT NULL DEFAULT (datetime('now')),
  updated_at TEXT NOT NULL DEFAULT (datetime('now'))
);

-- 9. Stage 4: Writing Attempts (Task 1 & Task 2, Zero-Mutation pada raw_answer)
CREATE TABLE IF NOT EXISTS writing_attempts (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  cycle_id INTEGER NOT NULL REFERENCES assessment_cycles(id) ON DELETE CASCADE,
  task_type TEXT NOT NULL CHECK (task_type IN ('task_1','task_2')),
  question_set_id INTEGER REFERENCES question_sets(id) ON DELETE SET NULL,
  prompt_text TEXT NOT NULL DEFAULT '',
  min_words INTEGER NOT NULL DEFAULT 150 CHECK (min_words > 0),
  elapsed_seconds INTEGER NOT NULL DEFAULT 0 CHECK (elapsed_seconds >= 0),
  word_count INTEGER NOT NULL DEFAULT 0 CHECK (word_count >= 0),
  raw_answer TEXT NOT NULL DEFAULT '',
  score_tr REAL CHECK (score_tr IS NULL OR score_tr BETWEEN 0.0 AND 9.0),
  score_cc REAL CHECK (score_cc IS NULL OR score_cc BETWEEN 0.0 AND 9.0),
  score_lr REAL CHECK (score_lr IS NULL OR score_lr BETWEEN 0.0 AND 9.0),
  score_gra REAL CHECK (score_gra IS NULL OR score_gra BETWEEN 0.0 AND 9.0),
  estimated_band REAL CHECK (estimated_band IS NULL OR estimated_band BETWEEN 0.0 AND 9.0),
  override_band REAL CHECK (override_band IS NULL OR override_band BETWEEN 0.0 AND 9.0),
  override_reason TEXT,
  idea_difficulty TEXT,
  vocab_difficulty TEXT,
  grammar_difficulty TEXT,
  time_sufficient INTEGER CHECK (time_sufficient IS NULL OR time_sufficient IN (0, 1)),
  fatigue_score INTEGER CHECK (fatigue_score IS NULL OR fatigue_score BETWEEN 1 AND 5),
  created_at TEXT NOT NULL DEFAULT (datetime('now')),
  updated_at TEXT NOT NULL DEFAULT (datetime('now')),
  UNIQUE (cycle_id, task_type),
  CHECK (override_band IS NULL OR length(trim(COALESCE(override_reason, ''))) > 0)
);

-- 10. Stage 5: Speaking Attempts (Part 1, 2, 3, Zero-Mutation pada raw_transcript)
CREATE TABLE IF NOT EXISTS speaking_attempts (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  cycle_id INTEGER NOT NULL REFERENCES assessment_cycles(id) ON DELETE CASCADE,
  part_number INTEGER NOT NULL CHECK (part_number IN (1, 2, 3)),
  question_set_id INTEGER REFERENCES question_sets(id) ON DELETE SET NULL,
  topic_summary TEXT,
  prep_seconds INTEGER NOT NULL DEFAULT 0 CHECK (prep_seconds >= 0),
  speak_seconds INTEGER NOT NULL DEFAULT 0 CHECK (speak_seconds >= 0),
  raw_transcript TEXT NOT NULL DEFAULT '',
  audio_file_ref TEXT,
  has_audio_evidence INTEGER NOT NULL DEFAULT 0 CHECK (has_audio_evidence IN (0, 1)),
  has_human_review INTEGER NOT NULL DEFAULT 0 CHECK (has_human_review IN (0, 1)),
  score_fc REAL CHECK (score_fc IS NULL OR score_fc BETWEEN 0.0 AND 9.0),
  score_lr REAL CHECK (score_lr IS NULL OR score_lr BETWEEN 0.0 AND 9.0),
  score_gra REAL CHECK (score_gra IS NULL OR score_gra BETWEEN 0.0 AND 9.0),
  score_p REAL CHECK (score_p IS NULL OR score_p BETWEEN 0.0 AND 9.0),
  band_status TEXT NOT NULL DEFAULT 'partial_transcript_only' CHECK (band_status IN ('estimated','partial_transcript_only','needs_audio_review','verified')),
  word_finding_issue TEXT,
  sentence_issue TEXT,
  pronunciation_issue TEXT,
  comprehension_issue TEXT,
  pause_frequency TEXT,
  confidence_score INTEGER CHECK (confidence_score IS NULL OR confidence_score BETWEEN 1 AND 5),
  fatigue_score INTEGER CHECK (fatigue_score IS NULL OR fatigue_score BETWEEN 1 AND 5),
  created_at TEXT NOT NULL DEFAULT (datetime('now')),
  updated_at TEXT NOT NULL DEFAULT (datetime('now')),
  UNIQUE (cycle_id, part_number),
  CHECK ((has_audio_evidence = 1 OR has_human_review = 1) OR band_status = 'partial_transcript_only')
);

-- 11. Stage 6: Academic Readiness (8 Indikator Skala 1-5 + Bukti Tugas; score_1_to_5 nullable saat autosave draf)
CREATE TABLE IF NOT EXISTS academic_readiness_items (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  cycle_id INTEGER NOT NULL REFERENCES assessment_cycles(id) ON DELETE CASCADE,
  indicator_key TEXT NOT NULL CHECK (indicator_key IN (
    'reading_comprehension',
    'listening_comprehension',
    'note_taking',
    'summarising',
    'paraphrasing',
    'critical_thinking',
    'academic_presentation',
    'spontaneous_qa'
  )),
  indicator_label TEXT NOT NULL,
  score_1_to_5 INTEGER CHECK (score_1_to_5 IS NULL OR score_1_to_5 BETWEEN 1 AND 5),
  task_artifact_text TEXT,
  artifact_ref TEXT,
  reflection_notes TEXT,
  created_at TEXT NOT NULL DEFAULT (datetime('now')),
  updated_at TEXT NOT NULL DEFAULT (datetime('now')),
  UNIQUE (cycle_id, indicator_key)
);

-- 12. Penugasan Rotasi Bank Soal per Cycle
CREATE TABLE IF NOT EXISTS cycle_question_assignments (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  cycle_id INTEGER NOT NULL REFERENCES assessment_cycles(id) ON DELETE CASCADE,
  skill TEXT NOT NULL CHECK (skill IN ('listening','reading','writing','speaking','academic')),
  set_id INTEGER NOT NULL REFERENCES question_sets(id) ON DELETE RESTRICT,
  selection_mode TEXT NOT NULL DEFAULT 'rotated' CHECK (selection_mode IN ('rotated','random','level_matched','manual')),
  is_repeat_fallback INTEGER NOT NULL DEFAULT 0 CHECK (is_repeat_fallback IN (0, 1)),
  assigned_at TEXT NOT NULL DEFAULT (datetime('now')),
  created_at TEXT NOT NULL DEFAULT (datetime('now')),
  updated_at TEXT NOT NULL DEFAULT (datetime('now')),
  UNIQUE (cycle_id, skill)
);

-- 13. Grammar & Vocabulary Mapping (Sumber Kebenaran per Cycle, Default: belum_terukur)
CREATE TABLE IF NOT EXISTS grammar_vocabulary_mappings (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  cycle_id INTEGER NOT NULL REFERENCES assessment_cycles(id) ON DELETE CASCADE,
  domain TEXT NOT NULL CHECK (domain IN ('grammar','vocabulary')),
  component_key TEXT NOT NULL,
  component_label TEXT NOT NULL,
  status TEXT NOT NULL DEFAULT 'belum_terukur' CHECK (status IN (
    'menguasai',
    'belum_konsisten',
    'perlu_pengembangan',
    'belum_terukur'
  )),
  evidence_count INTEGER NOT NULL DEFAULT 0 CHECK (evidence_count >= 0),
  sample_notes TEXT,
  created_at TEXT NOT NULL DEFAULT (datetime('now')),
  updated_at TEXT NOT NULL DEFAULT (datetime('now')),
  UNIQUE (cycle_id, domain, component_key)
);

-- 14. Stage 7: Personal English Proficiency Diagnostic Report (Snapshot 9 Bagian + Custom Notes)
CREATE TABLE IF NOT EXISTS diagnostic_reports (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  cycle_id INTEGER NOT NULL UNIQUE REFERENCES assessment_cycles(id) ON DELETE CASCADE,
  estimated_overall_ielts REAL,
  estimated_writing_band REAL,
  estimated_speaking_band REAL,
  academic_readiness_avg REAL,
  skills_1_to_3_count INTEGER CHECK (skills_1_to_3_count IS NULL OR skills_1_to_3_count BETWEEN 0 AND 8),
  executive_summary TEXT,
  custom_notes TEXT,
  proficiency_profile_json TEXT,
  ielts_skill_profile_json TEXT,
  grammar_mapping_json TEXT,
  vocabulary_mapping_json TEXT,
  academic_readiness_json TEXT,
  root_cause_analysis_json TEXT,
  gap_priority_json TEXT,
  learning_roadmap_90d_json TEXT,
  markdown_export TEXT,
  generated_at TEXT NOT NULL DEFAULT (datetime('now')),
  created_at TEXT NOT NULL DEFAULT (datetime('now')),
  updated_at TEXT NOT NULL DEFAULT (datetime('now'))
);
```

Seluruh 15 tabel domain memiliki `created_at` dan `updated_at` sehingga seluruh Eloquent Model menggunakan konvensi `$timestamps = true` secara konsisten.

---

## 4. Index & Constraint Unik Parsial

```sql
-- Menjamin maksimal 1 cycle berstatus in_progress pada satu waktu
CREATE UNIQUE INDEX IF NOT EXISTS idx_single_active_cycle
  ON assessment_cycles(profile_id) WHERE status = 'in_progress';

CREATE INDEX IF NOT EXISTS idx_cycles_status ON assessment_cycles(status, cycle_number DESC);
CREATE INDEX IF NOT EXISTS idx_stage_logs_cycle ON stage_logs(cycle_id, stage_number);
CREATE INDEX IF NOT EXISTS idx_error_items_cycle_skill ON error_items(cycle_id, skill, error_code);
CREATE INDEX IF NOT EXISTS idx_assignments_set ON cycle_question_assignments(set_id, assigned_at DESC);
CREATE INDEX IF NOT EXISTS idx_grammar_vocab_cycle ON grammar_vocabulary_mappings(cycle_id, domain, status);
```

---

## 5. Aturan Integritas, Snapshot, & Query Rotasi Bank Soal

1. **Rotasi Tanpa Pengulangan Langsung:** Saat membuat `cycle_number = N`, prioritaskan `question_sets` aktif (`is_active = 1`) untuk `skill` terkait yang:
   - belum pernah dipakai di siklus mana pun (`NOT IN (SELECT set_id FROM cycle_question_assignments)`), lalu
   - belum dipakai di `cycle_number = N - 1`.
   Jika seluruh set aktif untuk suatu `skill` sudah pernah dipakai dan terpaksa diulang, tandai `is_repeat_fallback = 1` setelah pengguna menyetujui konfirmasi rotasi ulang.
2. **Penyesuaian Level:** Filter `cefr_level` berdasarkan `efset_results.overall_cefr` dari siklus selesai terakhir; jika belum ada atau stok di level tersebut kosong, *fallback* ke level terdekat (`B1`/`B2`).
3. **Sumber Kebenaran Mapping vs Snapshot JSON:** `grammar_vocabulary_mappings` adalah sumber kebenaran aktif yang diedit pengguna sebelum men-generate laporan. Kolom `grammar_mapping_json` dan `vocabulary_mapping_json` pada `diagnostic_reports` menyimpan *point-in-time snapshot* saat laporan di-generate; `custom_notes` dipertahankan saat laporan di-generate ulang kecuali pengguna memilih meresetnya.
4. **Bobot Writing `2× Task 1`:** Dihitung dari band efektif masing-masing task (`COALESCE(override_band, estimated_band)`):
   `composite_writing = round_to_half((task1_effective * 1 + task2_effective * 2) / 3)`.
5. **Cooldown EF SET:** Bandingkan `MAX(efset_results.taken_at)` dengan tanggal mulai siklus baru; jika selisih `< efset_cooldown_days`, tampilkan peringatan *non-blocking*.

---

## 6. Catatan Implementasi Migrasi Laravel & Runtime SQLite

- **Urutan Migrasi Wajib:**
  1. `user_profiles`
  2. `question_sets` & `question_items`
  3. `assessment_cycles` (beserta `idx_single_active_cycle`)
  4. `stage0_checklists` & `stage_logs`
  5. `efset_results`, `listening_reading_results`, `error_items`, `writing_attempts`, `speaking_attempts`, `academic_readiness_items`
  6. `cycle_question_assignments`, `grammar_vocabulary_mappings`, `diagnostic_reports`
- **PRAGMA di Runtime Laravel:** Konfigurasikan langsung di `config/database.php` koneksi `sqlite`:
  - `'foreign_key_constraints' => env('DB_FOREIGN_KEYS', true)`
  - `'journal_mode' => env('DB_SQLITE_JOURNAL_MODE', 'wal')`
  - `'busy_timeout' => env('DB_SQLITE_BUSY_TIMEOUT', 5000)`
  - `'synchronous' => env('DB_SQLITE_SYNCHRONOUS', 'normal')`
- **Pelacakan Stage 0:** `assessment_cycles.current_stage` dimulai dari `0` (`0..7`), sedangkan `stage_logs.stage_number` mencatat waktu aktif 7 tahap inti (`1..7`). Checklist persiapan dicatat di `stage0_checklists` (9 item).

---

## 7. Katalog Kode Baku (Single Source of Truth di `config/bandpulse.php`)

Katalog kode diagnostik disimpan terpusat di `config/bandpulse.php` (tanpa tabel lookup tambahan) dan divalidasi ketat via `Rule::in(...)` di Form Requests serta di-seed otomatis pada inisialisasi *cycle* untuk `stage0_checklists`, `academic_readiness_items`, dan `grammar_vocabulary_mappings`.

### 7.1 Listening Error Codes (`L01–L09`)
| Kode | Label & Makna Diagnostik |
| :--- | :--- |
| `L01` | *Distractor / Self-Correction Trap* — Terjebak ralat informasi pembicara |
| `L02` | *Accent / Connected Speech Speed* — Gagal menangkap aksen atau kecepatan bicara |
| `L03` | *Spelling / Number / Plural Dictation* — Salah ejaan, angka, tanggal, atau akhiran `-s` |
| `L04` | *Unfamiliar Vocabulary / Idiom* — Kosakata atau parafrasa audio tidak dikenali |
| `L05` | *Signposting / Topic Transition Missed* — Kehilangan penanda perpindahan soal |
| `L06` | *Working Memory / Context Drift* — Lupa konteks percakapan panjang (Part 3/4) |
| `L07` | *Instruction / Word Limit Violation* — Melanggar batas jumlah kata/angka instruksi |
| `L08` | *Attention Drop / Listening Fatigue* — Hilang konsentrasi di tengah audio |
| `L09` | *Unanswered / Blank Guess* — Tidak terjawab atau menebak tanpa petunjuk |

### 7.2 Reading Error Codes (`R01–R09`)
| Kode | Label & Makna Diagnostik |
| :--- | :--- |
| `R01` | *TFNG / YNNG Logic Trap* — Tertukar antara *False/No* dan *Not Given* |
| `R02` | *Synonym / Paraphrase Mismatch* — Gagal mengenali padanan kata antara soal & teks |
| `R03` | *Passage Time Misallocation* — Kehabisan waktu di Passage 2/3 |
| `R04` | *Skimming / Scanning Misread* — Membaca paragraf yang salah atau terlewat detail kunci |
| `R05` | *Reference / Cohesion Tracking* — Salah menafsirkan rujukan *pronoun* atau konjungsi |
| `R06` | *Matching Headings / Information Distractor* — Terjebak detail minor dibanding ide utama |
| `R07` | *Academic Lexicon / Dense Syntax* — Terhambat istilah akademik atau kalimat majemuk panjang |
| `R08` | *Reading Stamina / Fatigue* — Penurunan fokus pada teks panjang |
| `R09` | *Unanswered / Rushed Guess* — Soal kosong atau ditebak terburu-buru saat waktu habis |

### 7.3 Writing, Speaking, & Academic Supplemental Error Codes
- **Writing (`W01–W05`):** `W01` (*Task Response / Overview Kurang Tajam*), `W02` (*Cohesion / Paragraphing Lemah*), `W03` (*Lexical Repetition / Register Kurang Akademik*), `W04` (*Complex Grammar / Clause Error*), `W05` (*Under Word Count / Time Pressure*).
- **Speaking (`S01–S05`):** `S01` (*Frequent Hesitation / Filler Overload*), `S02` (*Word Recall / Lexical Gap*), `S03` (*Tense / Agreement Slip Spontan*), `S04` (*Pronunciation / Intonation Clarity*), `S05` (*Underdeveloped Part 2/3 Argument*).
- **Academic (`A01–A05`):** `A01` (*Journal Structure / Abstract Misread*), `A02` (*Lecture Note-Taking Lag*), `A03` (*Patchwriting / Weak Paraphrase*), `A04` (*Unclear Critical Stance*), `A05` (*Spontaneous Q&A Freeze*).

### 7.4 Grammar, Vocabulary, Stage 0, & Academic Indicator Keys
- **Grammar Keys (`domain = 'grammar'`):** `tenses_aspect`, `agreement_articles`, `clauses_conditionals`, `passive_voice`, `punctuation_syntax`.
- **Vocabulary Keys (`domain = 'vocabulary'`):** `academic_lexicon`, `collocations`, `register_tone`, `word_formation`, `paraphrase_range`.
- **Stage 0 Checklist Keys (9 item):** `device_ready`, `headphone_audio`, `mic_recorder`, `stable_browser`, `timer_ready`, `notes_stationery`, `no_assistive_tools`, `quiet_room`, `archive_folder`.
- **Academic Readiness Keys (8 indikator):** `reading_comprehension`, `listening_comprehension`, `note_taking`, `summarising`, `paraphrasing`, `critical_thinking`, `academic_presentation`, `spontaneous_qa`.
