<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSpeakingAttemptRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'parts' => ['nullable', 'array'],
            'parts.*.input_mode' => ['nullable', Rule::in(['components', 'overall_only'])],
            'parts.*.topic_summary' => ['nullable', 'string', 'max:500'],
            'parts.*.prep_seconds' => ['nullable', 'integer', 'min:0'],
            'parts.*.speak_seconds' => ['nullable', 'integer', 'min:0'],
            'parts.*.raw_transcript' => ['nullable', 'string'],
            'parts.*.audio_file_ref' => ['nullable', 'string', 'max:255'],
            'parts.*.audio_upload' => ['nullable', 'file', 'mimes:mp3,m4a,wav,ogg', 'max:51200'],
            'parts.*.has_audio_evidence' => ['nullable'],
            'parts.*.has_human_review' => ['nullable'],
            'parts.*.score_fc' => ['nullable', 'numeric', 'between:0,9'],
            'parts.*.score_lr' => ['nullable', 'numeric', 'between:0,9'],
            'parts.*.score_gra' => ['nullable', 'numeric', 'between:0,9'],
            'parts.*.score_p' => ['nullable', 'numeric', 'between:0,9'],
            'parts.*.estimated_band' => ['nullable', 'numeric', 'between:0,9'],
            'parts.*.confidence_score' => ['nullable', 'integer', 'between:1,5'],
            'parts.*.fatigue_score' => ['nullable', 'integer', 'between:1,5'],
            'fatigue_score' => ['nullable', 'integer', 'between:1,5'],
            'obstacles_notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
