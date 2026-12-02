<?php

namespace App\Http\Requests\Rapor;

use Illuminate\Foundation\Http\FormRequest;

class SaveCocurricularsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $filteredPredicates = collect($this->input('predicates', []))
            ->map(fn($val) => strtoupper(trim((string) $val)))
            ->filter(fn($val) => $val !== '')
            ->all();

        $this->merge([
            'predicates' => $filteredPredicates,
        ]);
    }

    public function rules(): array
    {
        return [
            'class_group_id' => ['required', 'uuid'],
            'predicates'     => ['nullable', 'array'],
            'predicates.*'   => ['in:A,B,C'],
        ];
    }

    public function messages(): array
    {
        return [
            'class_group_id.required' => 'Rombongan belajar wajib dipilih.',
            'predicates.*.in'         => 'Predikat kokurikuler harus A, B, atau C.',
        ];
    }
}
