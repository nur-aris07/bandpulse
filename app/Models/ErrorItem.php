<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ErrorItem extends Model
{
    protected $fillable = [
        'cycle_id',
        'skill',
        'question_ref',
        'error_code',
        'category',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'cycle_id' => 'integer',
        ];
    }

    public function cycle(): BelongsTo
    {
        return $this->belongsTo(AssessmentCycle::class, 'cycle_id');
    }
}
