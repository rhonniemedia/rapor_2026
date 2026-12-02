<?php

namespace App\Http\Requests\Rapor;

use Illuminate\Foundation\Http\FormRequest;

class GenerateGradeOutcomesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'class_group_id'         => ['required', 'uuid'],
            'teaching_assignment_id' => ['required', 'uuid'],
            'mode'                   => ['required', 'in:empty,all'],
        ];
    }

    public function messages(): array
    {
        return [
            'class_group_id.required'         => 'Rombongan belajar wajib dipilih.',
            'teaching_assignment_id.required' => 'Mata pelajaran wajib dipilih.',
            'mode.required'                   => 'Mode generate capaian wajib dipilih.',
            'mode.in'                         => 'Mode generate capaian tidak valid.',
        ];
    }
}
