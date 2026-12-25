<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEfsetResultRequest extends FormRequest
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
            'input_mode' => ['nullable', Rule::in(['components', 'overall_only'])],
            'overall_score' => ['required_if:input_mode,overall_only', 'nullable', 'numeric', 'between:0,100'],
            'listening_score' => ['required_if:input_mode,components', 'nullable', 'numeric', 'between:0,100'],
            'reading_score' => ['required_if:input_mode,components', 'nullable', 'numeric', 'between:0,100'],
            'writing_score' => ['required_if:input_mode,components', 'nullable', 'numeric', 'between:0,100'],
            'speaking_score' => ['required_if:input_mode,components', 'nullable', 'numeric', 'between:0,100'],
            'screenshot_ref' => ['nullable', 'string', 'max:255'],
            'certificate_ref' => ['nullable', 'string', 'max:255'],
            'screenshot_upload' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp,pdf', 'max:10240'],
            'taken_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function resolvedInputMode(): string
    {
        $explicit = $this->input('input_mode');
        if (in_array($explicit, ['components', 'overall_only'], true)) {
            return $explicit;
        }

        if ($this->filled('listening_score') || $this->filled('reading_score') || $this->filled('writing_score') || $this->filled('speaking_score')) {
            return 'components';
        }

        return 'overall_only';
    }
}
