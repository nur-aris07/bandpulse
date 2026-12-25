<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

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

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $mappings = (array) $this->input('mappings', []);
                foreach ($mappings as $index => $item) {
                    $count = isset($item['evidence_count']) ? (int) $item['evidence_count'] : 0;
                    $status = (string) ($item['status'] ?? '');

                    if ($count > 0 && $status === 'belum_terukur') {
                        $validator->errors()->add(
                            "mappings.{$index}.status",
                            "Komponen {$item['component_key']} memiliki {$count} sampel bukti; pilih status terukur (bukan Belum Terukur).",
                        );
                    }
                }
            },
        ];
    }
}
