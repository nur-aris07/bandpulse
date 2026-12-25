<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AcademicReadinessItem extends Model
{
    protected $fillable = [
        'cycle_id',
        'indicator_key',
        'indicator_label',
        'score_1_to_5',
        'task_artifact_text',
        'artifact_ref',
        'reflection_notes',
    ];

    protected function casts(): array
    {
        return [
            'cycle_id' => 'integer',
            'score_1_to_5' => 'integer',
        ];
    }

    public function cycle(): BelongsTo
    {
        return $this->belongsTo(AssessmentCycle::class, 'cycle_id');
    }
}
