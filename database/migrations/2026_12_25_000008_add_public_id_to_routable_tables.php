<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * @var array<int, string>
     */
    private array $tables = [
        'assessment_cycles',
        'error_items',
        'question_sets',
    ];

    public function up(): void
    {
        foreach ($this->tables as $table) {
            DB::statement("ALTER TABLE {$table} ADD COLUMN public_id TEXT");

            $rows = DB::table($table)->whereNull('public_id')->get(['id']);
            foreach ($rows as $row) {
                DB::table($table)
                    ->where('id', $row->id)
                    ->update(['public_id' => strtolower((string) Str::ulid())]);
            }

            DB::statement("CREATE UNIQUE INDEX IF NOT EXISTS idx_{$table}_public_id ON {$table}(public_id)");
        }
    }

    public function down(): void
    {
        foreach ($this->tables as $table) {
            DB::statement("DROP INDEX IF EXISTS idx_{$table}_public_id");
            DB::statement("ALTER TABLE {$table} DROP COLUMN public_id");
        }
    }
};
