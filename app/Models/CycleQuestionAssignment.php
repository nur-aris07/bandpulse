<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CycleQuestionAssignment extends Model
{
    protected $fillable = [
        'cycle_id',
        'skill',
        'set_id',
        'selection_mode',
        'is_repeat_fallback',
        'assigned_at',
    ];

    protected function casts(): array
    {
        return [
            'cycle_id' => 'integer',
            'set_id' => 'integer',
            'is_repeat_fallback' => 'boolean',
        ];
    }

    public function cycle(): BelongsTo
    {
        return $this->belongsTo(AssessmentCycle::class, 'cycle_id');
    }

    public function questionSet(): BelongsTo
    {
        return $this->belongsTo(QuestionSet::class, 'set_id');
    }
}
