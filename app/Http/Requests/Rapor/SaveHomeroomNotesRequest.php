<?php

namespace App\Http\Requests\Rapor;

use Illuminate\Foundation\Http\FormRequest;

class SaveHomeroomNotesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $normalized = collect($this->input('notes', []))
            ->map(function ($value) {
                if (! is_string($value)) {
                    return null;
                }

                $trimmed = trim($value);

                return $trimmed === '' ? null : $trimmed;
            })
            ->filter(fn($value) => $value !== null)
            ->all();

        $this->merge([
            'notes' => $normalized,
        ]);
    }

    public function rules(): array
    {
        return [
            'class_group_id' => ['required', 'uuid'],
            'notes'          => ['nullable', 'array'],
            'notes.*'        => ['required', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'class_group_id.required' => 'Rombongan belajar wajib dipilih.',
            'notes.*.max'             => 'Catatan wali kelas maksimal 1000 karakter.',
        ];
    }
}
