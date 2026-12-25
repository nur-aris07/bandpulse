<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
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
            )
        SQL);

        DB::statement(<<<'SQL'
            CREATE UNIQUE INDEX IF NOT EXISTS idx_single_active_cycle
            ON assessment_cycles(profile_id) WHERE status = 'in_progress'
        SQL);

        DB::statement(<<<'SQL'
            CREATE INDEX IF NOT EXISTS idx_cycles_status
            ON assessment_cycles(status, cycle_number DESC)
        SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('assessment_cycles');
    }
};
