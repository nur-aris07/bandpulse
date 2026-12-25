<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            ALTER TABLE speaking_attempts
            ADD COLUMN estimated_band REAL CHECK (estimated_band IS NULL OR estimated_band BETWEEN 0.0 AND 9.0)
        SQL);
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE speaking_attempts DROP COLUMN estimated_band');
    }
};
