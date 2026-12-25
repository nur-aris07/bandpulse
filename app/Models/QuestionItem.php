<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuestionItem extends Model
{
    protected $fillable = [
        'set_id',
        'part_or_task',
        'prompt_text',
        'min_words',
        'metadata_json',
    ];

    protected function casts(): array
    {
        return [
            'set_id' => 'integer',
            'min_words' => 'integer',
            'metadata_json' => 'array',
        ];
    }

    public function questionSet(): BelongsTo
    {
        return $this->belongsTo(QuestionSet::class, 'set_id');
    }
}
