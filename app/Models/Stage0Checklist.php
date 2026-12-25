<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Stage0Checklist extends Model
{
    protected $fillable = [
        'cycle_id',
        'item_key',
        'item_label',
        'is_checked',
        'checked_at',
    ];

    protected function casts(): array
    {
        return [
            'cycle_id' => 'integer',
            'is_checked' => 'boolean',
        ];
    }

    public function cycle(): BelongsTo
    {
        return $this->belongsTo(AssessmentCycle::class, 'cycle_id');
    }
}
