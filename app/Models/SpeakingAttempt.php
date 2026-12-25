<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SpeakingAttempt extends Model
{
    protected $fillable = [
        'cycle_id',
        'part_number',
        'question_set_id',
        'topic_summary',
        'prep_seconds',
        'speak_seconds',
        'raw_transcript',
        'audio_file_ref',
        'has_audio_evidence',
        'has_human_review',
        'score_fc',
        'score_lr',
        'score_gra',
        'score_p',
        'estimated_band',
        'band_status',
        'word_finding_issue',
        'sentence_issue',
        'pronunciation_issue',
        'comprehension_issue',
        'pause_frequency',
        'confidence_score',
        'fatigue_score',
    ];

    protected function casts(): array
    {
        return [
            'cycle_id' => 'integer',
            'part_number' => 'integer',
            'question_set_id' => 'integer',
            'prep_seconds' => 'integer',
            'speak_seconds' => 'integer',
            'has_audio_evidence' => 'boolean',
            'has_human_review' => 'boolean',
            'score_fc' => 'float',
            'score_lr' => 'float',
            'score_gra' => 'float',
            'score_p' => 'float',
            'estimated_band' => 'float',
            'confidence_score' => 'integer',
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
}
