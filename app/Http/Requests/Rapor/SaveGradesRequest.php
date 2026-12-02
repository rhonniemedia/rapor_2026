<?php

namespace App\Http\Requests\Rapor;

use Illuminate\Foundation\Http\FormRequest;

class SaveGradesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $filteredScores = collect($this->input('scores', []))
            ->filter(fn($val) => $val !== null && trim((string) $val) !== '')
            ->all();

        $this->merge([
            'scores' => $filteredScores,
        ]);
    }

    public function rules(): array
    {
        return [
            'class_group_id'         => ['required', 'uuid'],
            'teaching_assignment_id' => ['required', 'uuid'],
            'scores'                 => ['nullable', 'array'],
            'scores.*'               => ['numeric', 'min:0', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'class_group_id.required'         => 'Rombongan belajar wajib dipilih.',
            'teaching_assignment_id.required' => 'Mata pelajaran wajib dipilih.',
            'scores.*.numeric'                => 'Nilai harus berupa angka.',
            'scores.*.min'                    => 'Nilai minimal adalah 0.',
            'scores.*.max'                    => 'Nilai maksimal adalah 100.',
        ];
    }
}
