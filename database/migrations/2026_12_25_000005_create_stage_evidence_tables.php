<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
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
            )
        SQL);

        DB::statement(<<<'SQL'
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
            )
        SQL);

        DB::statement(<<<'SQL'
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
            )
        SQL);

        DB::statement(<<<'SQL'
            CREATE INDEX IF NOT EXISTS idx_error_items_cycle_skill
            ON error_items(cycle_id, skill, error_code)
        SQL);

        DB::statement(<<<'SQL'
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
            )
        SQL);

        DB::statement(<<<'SQL'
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
            )
        SQL);

        DB::statement(<<<'SQL'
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
            )
        SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('academic_readiness_items');
        Schema::dropIfExists('speaking_attempts');
        Schema::dropIfExists('writing_attempts');
        Schema::dropIfExists('error_items');
        Schema::dropIfExists('listening_reading_results');
        Schema::dropIfExists('efset_results');
    }
};
