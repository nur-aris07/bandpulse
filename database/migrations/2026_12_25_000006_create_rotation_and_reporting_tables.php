<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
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
            )
        SQL);

        DB::statement(<<<'SQL'
            CREATE INDEX IF NOT EXISTS idx_assignments_set
            ON cycle_question_assignments(set_id, assigned_at DESC)
        SQL);

        DB::statement(<<<'SQL'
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
            )
        SQL);

        DB::statement(<<<'SQL'
            CREATE INDEX IF NOT EXISTS idx_grammar_vocab_cycle
            ON grammar_vocabulary_mappings(cycle_id, domain, status)
        SQL);

        DB::statement(<<<'SQL'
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
            )
        SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('diagnostic_reports');
        Schema::dropIfExists('grammar_vocabulary_mappings');
        Schema::dropIfExists('cycle_question_assignments');
    }
};
