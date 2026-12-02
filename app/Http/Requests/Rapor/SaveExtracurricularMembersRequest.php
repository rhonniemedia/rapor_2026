<?php

namespace App\Http\Requests\Rapor;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveExtracurricularMembersRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $normalized = collect($this->input('scores', []))
            ->map(function ($value) {
                $val = strtoupper(trim((string) $value));

                return $val === '' ? null : $val;
            })
            ->filter(fn($value) => $value !== null)
            ->all();

        $this->merge([
            'scores' => $normalized,
        ]);
    }

    public function rules(): array
    {
        return [
            'class_group_id'     => ['required', 'uuid'],
            'extracurricular_id' => ['required', 'uuid'],
            'scores'             => ['nullable', 'array'],
            'scores.*'           => ['required', 'string', Rule::in(['A', 'B', 'C', 'D'])],
        ];
    }

    public function messages(): array
    {
        return [
            'class_group_id.required'     => 'Rombongan belajar wajib dipilih.',
            'extracurricular_id.required' => 'Ekstrakurikuler wajib dipilih.',
            'scores.*.in'                 => 'Predikat/nilai ekstrakurikuler harus A, B, C, atau D.',
        ];
    }
}
