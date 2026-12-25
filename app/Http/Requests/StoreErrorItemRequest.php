<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreErrorItemRequest extends FormRequest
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
            'skill' => ['required', Rule::in(['listening', 'reading', 'writing', 'speaking', 'academic'])],
            'question_ref' => ['nullable', 'string', 'max:40'],
            'error_code' => ['required', 'string', 'max:20'],
            'category' => ['required', Rule::in(['language_ability', 'test_technique', 'fatigue', 'unknown'])],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $skill = (string) $this->input('skill');
                $code = (string) $this->input('error_code');
                $allowedCodes = array_keys(config("bandpulse.error_codes.{$skill}", []));

                if ($allowedCodes !== [] && ! in_array($code, $allowedCodes, true)) {
                    $validator->errors()->add('error_code', "Kode error {$code} tidak valid untuk skill {$skill}.");
                }
            },
        ];
    }
}
