<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreWritingAttemptRequest extends FormRequest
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
            'tasks' => ['nullable', 'array'],
            'tasks.*.input_mode' => ['nullable', Rule::in(['components', 'overall_only'])],
            'tasks.*.prompt_text' => ['nullable', 'string', 'max:5000'],
            'tasks.*.raw_answer' => ['nullable', 'string'],
            'tasks.*.elapsed_seconds' => ['nullable', 'integer', 'min:0'],
            'tasks.*.score_tr' => ['nullable', 'numeric', 'between:0,9'],
            'tasks.*.score_cc' => ['nullable', 'numeric', 'between:0,9'],
            'tasks.*.score_lr' => ['nullable', 'numeric', 'between:0,9'],
            'tasks.*.score_gra' => ['nullable', 'numeric', 'between:0,9'],
            'tasks.*.estimated_band' => ['nullable', 'numeric', 'between:0,9'],
            'tasks.*.override_band' => ['nullable', 'numeric', 'between:0,9'],
            'tasks.*.override_reason' => ['nullable', 'string', 'max:1000'],
            'tasks.*.idea_difficulty' => ['nullable', 'string', 'max:500'],
            'tasks.*.vocab_difficulty' => ['nullable', 'string', 'max:500'],
            'tasks.*.grammar_difficulty' => ['nullable', 'string', 'max:500'],
            'tasks.*.time_sufficient' => ['nullable'],
            'tasks.*.fatigue_score' => ['nullable', 'integer', 'between:1,5'],
            'fatigue_score' => ['nullable', 'integer', 'between:1,5'],
            'obstacles_notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
