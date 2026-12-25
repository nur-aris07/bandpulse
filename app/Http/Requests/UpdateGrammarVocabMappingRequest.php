<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateGrammarVocabMappingRequest extends FormRequest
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
            'mappings' => ['required', 'array'],
            'mappings.*.domain' => ['required', Rule::in(['grammar', 'vocabulary'])],
            'mappings.*.component_key' => ['required', 'string', 'max:60'],
            'mappings.*.status' => ['required', Rule::in(['menguasai', 'belum_konsisten', 'perlu_pengembangan', 'belum_terukur'])],
            'mappings.*.evidence_count' => ['required', 'integer', 'min:0', 'max:999'],
            'mappings.*.sample_notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
