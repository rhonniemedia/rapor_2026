<?php

namespace App\Http\Requests\Rapor;

use Illuminate\Foundation\Http\FormRequest;

class GenerateCocurricularOutcomesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'class_group_id' => ['required', 'uuid'],
            'mode'           => ['required', 'in:empty,all'],
        ];
    }

    public function messages(): array
    {
        return [
            'class_group_id.required' => 'Rombongan belajar wajib dipilih.',
            'mode.required'           => 'Mode generate capaian wajib dipilih.',
            'mode.in'                 => 'Mode generate capaian tidak valid.',
        ];
    }
}
