<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreQuestionSetRequest extends FormRequest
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
        $questionSet = $this->route('questionSet');
        $uniqueRule = Rule::unique('question_sets', 'set_code');
        if ($questionSet !== null) {
            $uniqueRule = $uniqueRule->ignore($questionSet->id);
        }

        return [
            'skill' => ['required', Rule::in(['listening', 'reading', 'writing', 'speaking', 'academic'])],
            'set_code' => ['required', 'string', 'max:40', $uniqueRule],
            'title' => ['required', 'string', 'max:160'],
            'cefr_level' => ['nullable', Rule::in(['A1', 'A2', 'B1', 'B2', 'C1', 'C2'])],
            'ielts_band_hint' => ['nullable', 'numeric', 'between:0,9'],
            'source_type' => ['required', Rule::in(['official_ref', 'custom', 'imported'])],
            'items' => ['nullable', 'array'],
            'items.*.part_or_task' => ['required_with:items.*.prompt_text', 'string', 'max:40'],
            'items.*.prompt_text' => ['required_with:items.*.part_or_task', 'string', 'max:5000'],
            'items.*.min_words' => ['nullable', 'integer', 'min:0', 'max:5000'],
        ];
    }
}
