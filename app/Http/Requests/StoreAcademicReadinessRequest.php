<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreAcademicReadinessRequest extends FormRequest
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
            'items' => ['required', 'array'],
            'items.*.score_1_to_5' => ['required', 'integer', 'between:1,5'],
            'items.*.task_artifact_text' => ['nullable', 'string', 'max:5000'],
            'items.*.artifact_ref' => ['nullable', 'string', 'max:255'],
            'items.*.reflection_notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $labels = config('bandpulse.academic_indicators', []);
                foreach ($labels as $key => $label) {
                    $score = $this->input("items.{$key}.score_1_to_5");
                    if (! is_numeric($score) || (int) $score < 4) {
                        continue;
                    }

                    $artifact = trim((string) $this->input("items.{$key}.task_artifact_text", ''));
                    $ref = trim((string) $this->input("items.{$key}.artifact_ref", ''));

                    if (mb_strlen($artifact) < 20 && $ref === '') {
                        $validator->errors()->add(
                            "items.{$key}.task_artifact_text",
                            "Skor {$score}/5 untuk {$label} wajib menyertakan bukti teks (min. 20 karakter) atau referensi file lokal.",
                        );
                    }
                }
            },
        ];
    }
}
