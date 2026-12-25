<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GrammarVocabularyMapping extends Model
{
    protected $fillable = [
        'cycle_id',
        'domain',
        'component_key',
        'component_label',
        'status',
        'evidence_count',
        'sample_notes',
    ];

    protected function casts(): array
    {
        return [
            'cycle_id' => 'integer',
            'evidence_count' => 'integer',
        ];
    }

    public function cycle(): BelongsTo
    {
        return $this->belongsTo(AssessmentCycle::class, 'cycle_id');
    }
}
