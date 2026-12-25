<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DiagnosticReport extends Model
{
    protected $fillable = [
        'cycle_id',
        'estimated_overall_ielts',
        'estimated_writing_band',
        'estimated_speaking_band',
        'academic_readiness_avg',
        'skills_1_to_3_count',
        'executive_summary',
        'custom_notes',
        'proficiency_profile_json',
        'ielts_skill_profile_json',
        'grammar_mapping_json',
        'vocabulary_mapping_json',
        'academic_readiness_json',
        'root_cause_analysis_json',
        'gap_priority_json',
        'learning_roadmap_90d_json',
        'markdown_export',
        'generated_at',
    ];

    protected function casts(): array
    {
        return [
            'cycle_id' => 'integer',
            'estimated_overall_ielts' => 'float',
            'estimated_writing_band' => 'float',
            'estimated_speaking_band' => 'float',
            'academic_readiness_avg' => 'float',
            'skills_1_to_3_count' => 'integer',
            'proficiency_profile_json' => 'array',
            'ielts_skill_profile_json' => 'array',
            'grammar_mapping_json' => 'array',
            'vocabulary_mapping_json' => 'array',
            'academic_readiness_json' => 'array',
            'root_cause_analysis_json' => 'array',
            'gap_priority_json' => 'array',
            'learning_roadmap_90d_json' => 'array',
        ];
    }

    public function cycle(): BelongsTo
    {
        return $this->belongsTo(AssessmentCycle::class, 'cycle_id');
    }
}
