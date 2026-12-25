<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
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
            )
        SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('user_profiles');
    }
};
