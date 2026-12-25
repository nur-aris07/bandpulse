<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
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
            )
        SQL);

        DB::statement(<<<'SQL'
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
            )
        SQL);

        DB::statement(<<<'SQL'
            CREATE INDEX IF NOT EXISTS idx_stage_logs_cycle
            ON stage_logs(cycle_id, stage_number)
        SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('stage_logs');
        Schema::dropIfExists('stage0_checklists');
    }
};
