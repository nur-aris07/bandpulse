<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StageLog extends Model
{
    protected $fillable = [
        'cycle_id',
        'stage_number',
        'stage_name',
        'planned_minutes',
        'active_seconds',
        'timer_remaining_seconds',
        'status',
        'fatigue_score',
        'obstacles_notes',
        'started_at',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'cycle_id' => 'integer',
            'stage_number' => 'integer',
            'planned_minutes' => 'integer',
            'active_seconds' => 'integer',
            'timer_remaining_seconds' => 'integer',
            'fatigue_score' => 'integer',
        ];
    }

    public function cycle(): BelongsTo
    {
        return $this->belongsTo(AssessmentCycle::class, 'cycle_id');
    }
}
