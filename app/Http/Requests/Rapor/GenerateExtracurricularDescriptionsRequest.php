<?php

namespace App\Http\Requests\Rapor;

use Illuminate\Foundation\Http\FormRequest;

class GenerateExtracurricularDescriptionsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'class_group_id'     => ['required', 'uuid'],
            'extracurricular_id' => ['required', 'uuid'],
            'mode'               => ['required', 'in:empty,all'],
        ];
    }

    public function messages(): array
    {
        return [
            'class_group_id.required'     => 'Rombongan belajar wajib dipilih.',
            'extracurricular_id.required' => 'Ekstrakurikuler wajib dipilih.',
            'mode.required'               => 'Mode generate wajib dipilih.',
            'mode.in'                     => 'Mode generate tidak valid.',
        ];
    }
}
