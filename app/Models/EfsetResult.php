<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EfsetResult extends Model
{
    protected $fillable = [
        'cycle_id',
        'overall_score',
        'overall_cefr',
        'listening_score',
        'reading_score',
        'writing_score',
        'speaking_score',
        'screenshot_ref',
        'certificate_ref',
        'taken_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'cycle_id' => 'integer',
            'overall_score' => 'float',
            'listening_score' => 'float',
            'reading_score' => 'float',
            'writing_score' => 'float',
            'speaking_score' => 'float',
        ];
    }

    public function cycle(): BelongsTo
    {
        return $this->belongsTo(AssessmentCycle::class, 'cycle_id');
    }
}
