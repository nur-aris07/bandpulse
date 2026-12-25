# Database Design (`DATABASE.md`)
## English Proficiency Self-Assessment Tracker

- **Versi Dokumen:** 1.0
- **Acuan:** `docs/PRD.md` (v2.0)
- **Engine:** SQLite 3 (lokal, *offline-first*, single-user)
- **Prinsip Utama:** *Foreign keys* aktif (`PRAGMA foreign_keys = ON;`), *multi-cycle versioning*, pemisahan bukti asli dari hasil evaluasi, dan rotasi bank soal tanpa mengulang set pada siklus berurutan.

---

## 1. Gambaran Arsitektur Data

Database dibagi menjadi 5 kelompok tabel:
1. **Konfigurasi & Protokol:** `user_profiles`, `stage0_checklists`
2. **Siklus & Tahapan:** `assessment_cycles`, `stage_logs`
3. **Bukti & Skor per Tahap:** `efset_results`, `listening_reading_results`, `error_items`, `writing_attempts`, `speaking_attempts`, `academic_readiness_items`
4. **Bank Soal & Rotasi:** `question_sets`, `question_items`, `cycle_question_assignments`
5. **Laporan & Pemetaan:** `grammar_vocabulary_mappings`, `diagnostic_reports`

---

## 2. Entity Relationship Diagram (Ringkas)

```text
user_profiles (1) ────< (N) assessment_cycles
                              ├── (1:N) stage0_checklists
                              ├── (1:N) stage_logs
                              ├── (1:1) efset_results
                              ├── (1:N) listening_reading_results ────< (N) error_items
                              ├── (1:N) writing_attempts
                              ├── (1:N) speaking_attempts
                              ├── (1:N) academic_readiness_items
                              ├── (1:N) cycle_question_assignments >──── (1) question_sets
                              ├── (1:N) grammar_vocabulary_mappings
                              └── (1:1) diagnostic_reports
```

---

## 3. DDL SQLite Lengkap

```sql
PRAGMA foreign_keys = ON;
PRAGMA journal_mode = WAL;

-- 1. Profil & Target S2 (Single-User)
CREATE TABLE IF NOT EXISTS user_profiles (
  id INTEGER PRIMARY KEY CHECK (id = 1),
  display_name TEXT NOT NULL DEFAULT 'Learner',
  target_ielts REAL NOT NULL DEFAULT 6.5 CHECK (target_ielts BETWEEN 0.0 AND 9.0),
  target_cefr TEXT NOT NULL DEFAULT 'B2' CHECK (target_cefr IN ('A1','A2','B1','B2','C1','C2')),
  target_field TEXT,
  archive_root_path TEXT,
  efset_cooldown_days INTEGER NOT NULL DEFAULT 90 CHECK (efset_cooldown_days >= 0),
  created_at TEXT NOT NULL DEFAULT (datetime('now')),
  updated_at TEXT NOT NULL DEFAULT (datetime('now'))
);

-- 2. Siklus Assessment (Multi-Cycle Versioning)
CREATE TABLE IF NOT EXISTS assessment_cycles (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  profile_id INTEGER NOT NULL DEFAULT 1 REFERENCES user_profiles(id) ON DELETE CASCADE,
  cycle_number INTEGER NOT NULL UNIQUE CHECK (cycle_number >= 1),
  title TEXT,
  status TEXT NOT NULL DEFAULT 'in_progress' CHECK (status IN ('draft','in_progress','completed','archived')),
  current_stage INTEGER NOT NULL DEFAULT 1 CHECK (current_stage BETWEEN 0 AND 7),
  target_ielts_snapshot REAL NOT NULL DEFAULT 6.5,
  target_cefr_snapshot TEXT NOT NULL DEFAULT 'B2',
  started_at TEXT NOT NULL DEFAULT (datetime('now')),
  completed_at TEXT,
  general_notes TEXT
);

-- 3. Checklist Persiapan Stage 0
CREATE TABLE IF NOT EXISTS stage0_checklists (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  cycle_id INTEGER NOT NULL REFERENCES assessment_cycles(id) ON DELETE CASCADE,
  item_key TEXT NOT NULL,
  item_label TEXT NOT NULL,
  is_checked INTEGER NOT NULL DEFAULT 0 CHECK (is_checked IN (0, 1)),
  checked_at TEXT,
  UNIQUE (cycle_id, item_key)
);

-- 4. Log Progres & Timer 7 Tahap Utama
CREATE TABLE IF NOT EXISTS stage_logs (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  cycle_id INTEGER NOT NULL REFERENCES assessment_cycles(id) ON DELETE CASCADE,
  stage_number INTEGER NOT NULL CHECK (stage_number BETWEEN 1 AND 7),
  stage_name TEXT NOT NULL,
  planned_minutes INTEGER NOT NULL CHECK (planned_minutes > 0),
  active_seconds INTEGER NOT NULL DEFAULT 0 CHECK (active_seconds >= 0),
  timer_remaining_seconds INTEGER,
  status TEXT NOT NULL DEFAULT 'not_started' CHECK (status IN ('not_started','in_progress','paused','completed','skipped')),
  fatigue_score INTEGER CHECK (fatigue_score BETWEEN 1 AND 5),
  obstacles_notes TEXT,
  started_at TEXT,
  completed_at TEXT,
  updated_at TEXT NOT NULL DEFAULT (datetime('now')),
  UNIQUE (cycle_id, stage_number)
);

-- 5. Stage 1: Hasil EF SET 4-Skill
CREATE TABLE IF NOT EXISTS efset_results (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  cycle_id INTEGER NOT NULL UNIQUE REFERENCES assessment_cycles(id) ON DELETE CASCADE,
  overall_score REAL CHECK (overall_score BETWEEN 0 AND 100),
  overall_cefr TEXT CHECK (overall_cefr IN ('A1','A2','B1','B2','C1','C2')),
  listening_score REAL CHECK (listening_score BETWEEN 0 AND 100),
  reading_score REAL CHECK (reading_score BETWEEN 0 AND 100),
  writing_score REAL CHECK (writing_score BETWEEN 0 AND 100),
  speaking_score REAL CHECK (speaking_score BETWEEN 0 AND 100),
  screenshot_ref TEXT,
  certificate_ref TEXT,
  taken_at TEXT,
  notes TEXT
);

-- 6. Stage 2 & 3: Listening & Reading Results
CREATE TABLE IF NOT EXISTS listening_reading_results (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  cycle_id INTEGER NOT NULL REFERENCES assessment_cycles(id) ON DELETE CASCADE,
  skill TEXT NOT NULL CHECK (skill IN ('listening','reading')),
  source_name TEXT,
  set_code TEXT,
  correct_count INTEGER NOT NULL CHECK (correct_count BETWEEN 0 AND 40),
  wrong_count INTEGER CHECK (wrong_count BETWEEN 0 AND 40),
  unanswered_count INTEGER DEFAULT 0 CHECK (unanswered_count BETWEEN 0 AND 40),
  estimated_band REAL CHECK (estimated_band BETWEEN 0.0 AND 9.0),
  override_band REAL CHECK (override_band BETWEEN 0.0 AND 9.0),
  override_reason TEXT,
  passage1_seconds INTEGER,
  passage2_seconds INTEGER,
  passage3_seconds INTEGER,
  hardest_section TEXT,
  difficult_question_types TEXT,
  perceived_causes TEXT,
  fatigue_score INTEGER CHECK (fatigue_score BETWEEN 1 AND 5),
  created_at TEXT NOT NULL DEFAULT (datetime('now')),
  UNIQUE (cycle_id, skill)
);

-- 7. Error Items (L01-L09 & R01-R09 + Diagnostik Tambahan)
CREATE TABLE IF NOT EXISTS error_items (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  cycle_id INTEGER NOT NULL REFERENCES assessment_cycles(id) ON DELETE CASCADE,
  skill TEXT NOT NULL CHECK (skill IN ('listening','reading','writing','speaking','academic')),
  question_ref TEXT,
  error_code TEXT NOT NULL,
  category TEXT NOT NULL CHECK (category IN ('language_ability','test_technique','fatigue','unknown')),
  notes TEXT,
  created_at TEXT NOT NULL DEFAULT (datetime('now'))
);

-- 8. Stage 4: Writing Attempts (Task 1 & Task 2, Tanpa Auto-Edit)
CREATE TABLE IF NOT EXISTS writing_attempts (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  cycle_id INTEGER NOT NULL REFERENCES assessment_cycles(id) ON DELETE CASCADE,
  task_type TEXT NOT NULL CHECK (task_type IN ('task_1','task_2')),
  question_set_id INTEGER REFERENCES question_sets(id) ON DELETE SET NULL,
  prompt_text TEXT NOT NULL,
  min_words INTEGER NOT NULL,
  elapsed_seconds INTEGER NOT NULL DEFAULT 0 CHECK (elapsed_seconds >= 0),
  word_count INTEGER NOT NULL DEFAULT 0 CHECK (word_count >= 0),
  raw_answer TEXT NOT NULL,
  score_tr REAL CHECK (score_tr BETWEEN 0.0 AND 9.0),
  score_cc REAL CHECK (score_cc BETWEEN 0.0 AND 9.0),
  score_lr REAL CHECK (score_lr BETWEEN 0.0 AND 9.0),
  score_gra REAL CHECK (score_gra BETWEEN 0.0 AND 9.0),
  estimated_band REAL CHECK (estimated_band BETWEEN 0.0 AND 9.0),
  override_band REAL CHECK (override_band BETWEEN 0.0 AND 9.0),
  override_reason TEXT,
  idea_difficulty TEXT,
  vocab_difficulty TEXT,
  grammar_difficulty TEXT,
  time_sufficient INTEGER CHECK (time_sufficient IN (0, 1)),
  fatigue_score INTEGER CHECK (fatigue_score BETWEEN 1 AND 5),
  created_at TEXT NOT NULL DEFAULT (datetime('now')),
  updated_at TEXT NOT NULL DEFAULT (datetime('now')),
  UNIQUE (cycle_id, task_type)
);

-- 9. Stage 5: Speaking Attempts (Part 1, 2, 3)
CREATE TABLE IF NOT EXISTS speaking_attempts (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  cycle_id INTEGER NOT NULL REFERENCES assessment_cycles(id) ON DELETE CASCADE,
  part_number INTEGER NOT NULL CHECK (part_number IN (1, 2, 3)),
  question_set_id INTEGER REFERENCES question_sets(id) ON DELETE SET NULL,
  topic_summary TEXT,
  prep_seconds INTEGER DEFAULT 0 CHECK (prep_seconds >= 0),
  speak_seconds INTEGER DEFAULT 0 CHECK (speak_seconds >= 0),
  raw_transcript TEXT NOT NULL,
  audio_file_ref TEXT,
  has_audio_evidence INTEGER NOT NULL DEFAULT 0 CHECK (has_audio_evidence IN (0, 1)),
  has_human_review INTEGER NOT NULL DEFAULT 0 CHECK (has_human_review IN (0, 1)),
  score_fc REAL CHECK (score_fc BETWEEN 0.0 AND 9.0),
  score_lr REAL CHECK (score_lr BETWEEN 0.0 AND 9.0),
  score_gra REAL CHECK (score_gra BETWEEN 0.0 AND 9.0),
  score_p REAL CHECK (score_p BETWEEN 0.0 AND 9.0),
  band_status TEXT NOT NULL DEFAULT 'partial_transcript_only' CHECK (band_status IN ('estimated','partial_transcript_only','needs_audio_review','verified')),
  word_finding_issue TEXT,
  sentence_issue TEXT,
  pronunciation_issue TEXT,
  comprehension_issue TEXT,
  pause_frequency TEXT,
  confidence_score INTEGER CHECK (confidence_score BETWEEN 1 AND 5),
  fatigue_score INTEGER CHECK (fatigue_score BETWEEN 1 AND 5),
  created_at TEXT NOT NULL DEFAULT (datetime('now')),
  UNIQUE (cycle_id, part_number)
);

-- 10. Stage 6: Academic Readiness (8 Indikator Skala 1-5 + Bukti Tugas)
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
  score_1_to_5 INTEGER NOT NULL CHECK (score_1_to_5 BETWEEN 1 AND 5),
  task_artifact_text TEXT,
  artifact_ref TEXT,
  reflection_notes TEXT,
  UNIQUE (cycle_id, indicator_key)
);

-- 11. Bank Soal & Rotasi
CREATE TABLE IF NOT EXISTS question_sets (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  skill TEXT NOT NULL CHECK (skill IN ('listening','reading','writing','speaking','academic')),
  set_code TEXT NOT NULL UNIQUE,
  title TEXT NOT NULL,
  cefr_level TEXT CHECK (cefr_level IN ('A1','A2','B1','B2','C1','C2')),
  ielts_band_hint REAL,
  source_type TEXT NOT NULL DEFAULT 'custom' CHECK (source_type IN ('official_ref','custom','imported')),
  is_active INTEGER NOT NULL DEFAULT 1 CHECK (is_active IN (0, 1)),
  created_at TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE IF NOT EXISTS question_items (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  set_id INTEGER NOT NULL REFERENCES question_sets(id) ON DELETE CASCADE,
  part_or_task TEXT NOT NULL,
  prompt_text TEXT NOT NULL,
  min_words INTEGER,
  metadata_json TEXT
);

CREATE TABLE IF NOT EXISTS cycle_question_assignments (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  cycle_id INTEGER NOT NULL REFERENCES assessment_cycles(id) ON DELETE CASCADE,
  skill TEXT NOT NULL CHECK (skill IN ('listening','reading','writing','speaking','academic')),
  set_id INTEGER NOT NULL REFERENCES question_sets(id) ON DELETE RESTRICT,
  selection_mode TEXT NOT NULL DEFAULT 'rotated' CHECK (selection_mode IN ('rotated','random','level_matched','manual')),
  assigned_at TEXT NOT NULL DEFAULT (datetime('now')),
  UNIQUE (cycle_id, skill)
);

-- 12. Grammar & Vocabulary Mapping (Berbasis Bukti, Default: belum_terukur)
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
  UNIQUE (cycle_id, domain, component_key)
);

-- 13. Stage 7: Personal English Proficiency Diagnostic Report (9 Bagian)
CREATE TABLE IF NOT EXISTS diagnostic_reports (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  cycle_id INTEGER NOT NULL UNIQUE REFERENCES assessment_cycles(id) ON DELETE CASCADE,
  estimated_overall_ielts REAL,
  estimated_writing_band REAL,
  estimated_speaking_band REAL,
  academic_readiness_avg REAL,
  skills_1_to_3_count INTEGER CHECK (skills_1_to_3_count BETWEEN 0 AND 8),
  executive_summary TEXT,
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
  updated_at TEXT NOT NULL DEFAULT (datetime('now'))
);
```

---

## 4. Index yang Direkomendasikan

```sql
CREATE INDEX IF NOT EXISTS idx_cycles_status ON assessment_cycles(status, cycle_number DESC);
CREATE INDEX IF NOT EXISTS idx_stage_logs_cycle ON stage_logs(cycle_id, stage_number);
CREATE INDEX IF NOT EXISTS idx_error_items_cycle_skill ON error_items(cycle_id, skill, error_code);
CREATE INDEX IF NOT EXISTS idx_assignments_set ON cycle_question_assignments(set_id, assigned_at DESC);
CREATE INDEX IF NOT EXISTS idx_grammar_vocab_cycle ON grammar_vocabulary_mappings(cycle_id, domain, status);
```

---

## 5. Aturan Integritas & Query Rotasi Bank Soal

1. **Rotasi Tanpa Pengulangan Langsung:** Saat membuat `cycle_number = N`, prioritaskan `question_sets` untuk `skill` tertentu yang belum dipakai di `cycle_number = N - 1` (dan idealnya belum pernah dipakai di siklus mana pun).
2. **Penyesuaian Level:** Filter `cefr_level` berdasarkan `efset_results.overall_cefr` dari siklus terakhir; jika belum ada, ambil level menengah (`B1`/`B2`).
3. **Bobot Writing 2× Task 1:** Hitung skor komposit internal di lapisan aplikasi/report:
   `composite_writing = (task1_band * 1 + task2_band * 2) / 3`
   dengan masing-masing tugas dihitung dari rata-rata `score_tr`, `score_cc`, `score_lr`, `score_gra` (atau `override_band` jika diisi).
4. **Cooldown EF SET:** Bandingkan `MAX(efset_results.taken_at)` dengan tanggal mulai siklus baru; jika selisih `< efset_cooldown_days`, tampilkan peringatan non-blocking.

---

## 6. Catatan Implementasi Migrasi Laravel & Runtime SQLite

- **Urutan Migrasi Wajib:** Buat `question_sets` dan `question_items` terlebih dahulu sebelum `writing_attempts` dan `speaking_attempts` (karena FK `question_set_id`).
- **PRAGMA di Runtime:** Jangan mengandalkan `PRAGMA` di dalam file SQL mentah saja; aktifkan `foreign_keys = ON`, `journal_mode = WAL`, dan `busy_timeout` pada koneksi/boot aplikasi Laravel.
- **Pelacakan Stage 0:** `assessment_cycles.current_stage` mengizinkan `0..7`, sedangkan `stage_logs.stage_number` terbatas `1..7`. Status checklist Stage 0 dicatat di `stage0_checklists`.

## 7. Katalog Kode Baku (Single Source of Truth Seeder)

| Domain | Kode / Key | Makna Singkat |
| :--- | :--- | :--- |
| **Listening Error (`L01–L09`)** | `L01`–`L09` | Distractor, aksen/kecepatan, spelling/angka, kosakata, transisi topik, lupa konteks, salah baca instruksi, kelelahan, tidak terjawab |
| **Reading Error (`R01–R09`)** | `R01`–`R09` | Trap *True/False/Not Given*, sinonim/paraphrase, *time management*, *skimming/scanning* meleset, rujukan pronoun, distractor judul, kelelahan, tidak terjawab |
| **Grammar Keys** | `tenses_aspect`, `agreement_articles`, `clauses_conditionals`, `passive_voice`, `punctuation_syntax` | Dipakai konsisten di `grammar_vocabulary_mappings.component_key` (`domain = 'grammar'`) |
| **Vocabulary Keys** | `academic_lexicon`, `collocations`, `register_tone`, `word_formation`, `paraphrase_range` | Dipakai konsisten di `grammar_vocabulary_mappings.component_key` (`domain = 'vocabulary'`) |