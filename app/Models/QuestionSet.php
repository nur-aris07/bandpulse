<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class QuestionSet extends Model
{
    protected $fillable = [
        'skill',
        'set_code',
        'title',
        'cefr_level',
        'ielts_band_hint',
        'source_type',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'ielts_band_hint' => 'float',
            'is_active' => 'boolean',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(QuestionItem::class, 'set_id');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(CycleQuestionAssignment::class, 'set_id');
    }
}
