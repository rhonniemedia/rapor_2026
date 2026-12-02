<?php

namespace App\Http\Requests\Rapor;

use Illuminate\Foundation\Http\FormRequest;

class UpdateCocurricularAchievementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'class_group_id' => ['required', 'uuid'],
            'predicate'      => ['required', 'in:A,B,C'],
            'achievement'    => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'predicate.required' => 'Predikat wajib dipilih.',
            'predicate.in'       => 'Predikat harus A, B, atau C.',
            'achievement.max'    => 'Deskripsi capaian maksimal 2000 karakter.',
        ];
    }
}
