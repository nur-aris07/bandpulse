<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileSettingsRequest extends FormRequest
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
            'display_name' => ['required', 'string', 'max:100'],
            'target_ielts' => ['required', 'numeric', 'between:0,9'],
            'target_cefr' => ['required', Rule::in(['A1', 'A2', 'B1', 'B2', 'C1', 'C2'])],
            'target_field' => ['nullable', 'string', 'max:160'],
            'archive_root_path' => ['nullable', 'string', 'max:255'],
            'efset_cooldown_days' => ['required', 'integer', 'min:0', 'max:365'],
        ];
    }
}
