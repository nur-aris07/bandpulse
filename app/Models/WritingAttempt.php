<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WritingAttempt extends Model
{
    protected $fillable = [
        'cycle_id',
        'task_type',
        'question_set_id',
        'prompt_text',
        'min_words',
        'elapsed_seconds',
        'word_count',
        'raw_answer',
        'score_tr',
        'score_cc',
        'score_lr',
        'score_gra',
        'estimated_band',
        'override_band',
        'override_reason',
        'idea_difficulty',
        'vocab_difficulty',
        'grammar_difficulty',
        'time_sufficient',
        'fatigue_score',
    ];

    protected function casts(): array
    {
        return [
            'cycle_id' => 'integer',
            'question_set_id' => 'integer',
            'min_words' => 'integer',
            'elapsed_seconds' => 'integer',
            'word_count' => 'integer',
            'score_tr' => 'float',
            'score_cc' => 'float',
            'score_lr' => 'float',
            'score_gra' => 'float',
            'estimated_band' => 'float',
            'override_band' => 'float',
            'time_sufficient' => 'boolean',
            'fatigue_score' => 'integer',
        ];
    }

    public function cycle(): BelongsTo
    {
        return $this->belongsTo(AssessmentCycle::class, 'cycle_id');
    }

    public function questionSet(): BelongsTo
    {
        return $this->belongsTo(QuestionSet::class, 'question_set_id');
    }

    public function effectiveBand(): ?float
    {
        return $this->override_band ?? $this->estimated_band;
    }
}
