<?php

namespace App\Http\Requests\Rapor;

use App\Models\Rapor\SubjectGroup;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\ViewErrorBag;
use Illuminate\Validation\Rule;

class SubjectGroupRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => trim((string) $this->input('name')),
            'code' => strtoupper(trim((string) $this->input('code'))),
        ]);
    }

    public function rules(): array
    {
        $bound = $this->route('group');
        $ignoreId = $bound instanceof SubjectGroup ? $bound->id : null;

        return [
            'name' => ['required', 'string', 'max:255', Rule::unique('rapor_subject_groups', 'name')->ignore($ignoreId)],
            'code' => ['required', 'string', 'max:50', Rule::unique('rapor_subject_groups', 'code')->ignore($ignoreId)],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nama kelompok',
            'code' => 'kode kelompok',
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama kelompok mata pelajaran wajib diisi.',
            'name.unique' => 'Nama kelompok mata pelajaran sudah digunakan.',
            'code.required' => 'Kode kelompok mata pelajaran wajib diisi.',
            'code.unique' => 'Kode kelompok mata pelajaran sudah digunakan.',
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        if (! $this->header('HX-Request')) {
            parent::failedValidation($validator);

            return;
        }

        $bound = $this->route('group');
        $group = $bound instanceof SubjectGroup ? $bound : new SubjectGroup();
        $group->fill($this->only(['name', 'code']));

        $errors = (new ViewErrorBag())->put('default', $validator->errors());

        throw new HttpResponseException(
            response()
                ->view('pages.academics.subjects.group._modal-form', [
                    'group' => $group,
                    'errors' => $errors,
                ])
                ->withHeaders(['HX-Retarget' => '#modal-container', 'HX-Reswap' => 'innerHTML'])
        );
    }
}
