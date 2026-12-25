<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE TABLE IF NOT EXISTS question_sets (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                skill TEXT NOT NULL CHECK (skill IN ('listening','reading','writing','speaking','academic')),
                set_code TEXT NOT NULL UNIQUE,
                title TEXT NOT NULL,
                cefr_level TEXT CHECK (cefr_level IS NULL OR cefr_level IN ('A1','A2','B1','B2','C1','C2')),
                ielts_band_hint REAL CHECK (ielts_band_hint IS NULL OR ielts_band_hint BETWEEN 0.0 AND 9.0),
                source_type TEXT NOT NULL DEFAULT 'custom' CHECK (source_type IN ('official_ref','custom','imported')),
                is_active INTEGER NOT NULL DEFAULT 1 CHECK (is_active IN (0, 1)),
                created_at TEXT NOT NULL DEFAULT (datetime('now')),
                updated_at TEXT NOT NULL DEFAULT (datetime('now'))
            )
        SQL);

        DB::statement(<<<'SQL'
            CREATE TABLE IF NOT EXISTS question_items (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                set_id INTEGER NOT NULL REFERENCES question_sets(id) ON DELETE CASCADE,
                part_or_task TEXT NOT NULL,
                prompt_text TEXT NOT NULL,
                min_words INTEGER CHECK (min_words IS NULL OR min_words >= 0),
                metadata_json TEXT,
                created_at TEXT NOT NULL DEFAULT (datetime('now')),
                updated_at TEXT NOT NULL DEFAULT (datetime('now'))
            )
        SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('question_items');
        Schema::dropIfExists('question_sets');
    }
};
