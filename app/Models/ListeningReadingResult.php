<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ListeningReadingResult extends Model
{
    protected $fillable = [
        'cycle_id',
        'skill',
        'source_name',
        'set_code',
        'correct_count',
        'wrong_count',
        'unanswered_count',
        'estimated_band',
        'override_band',
        'override_reason',
        'passage1_seconds',
        'passage2_seconds',
        'passage3_seconds',
        'hardest_section',
        'difficult_question_types',
        'perceived_causes',
        'fatigue_score',
    ];

    protected function casts(): array
    {
        return [
            'cycle_id' => 'integer',
            'correct_count' => 'integer',
            'wrong_count' => 'integer',
            'unanswered_count' => 'integer',
            'estimated_band' => 'float',
            'override_band' => 'float',
            'passage1_seconds' => 'integer',
            'passage2_seconds' => 'integer',
            'passage3_seconds' => 'integer',
            'fatigue_score' => 'integer',
        ];
    }

    public function cycle(): BelongsTo
    {
        return $this->belongsTo(AssessmentCycle::class, 'cycle_id');
    }

    public function effectiveBand(): ?float
    {
        return $this->override_band ?? $this->estimated_band;
    }
}
