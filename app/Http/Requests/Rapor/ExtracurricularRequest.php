<?php

namespace App\Http\Requests\Rapor;

use App\Models\Rapor\Extracurricular;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\ViewErrorBag;
use Illuminate\Validation\Rule;

class ExtracurricularRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $description = trim((string) $this->input('description'));

        $this->merge([
            'name'        => trim((string) $this->input('name')),
            'description' => $description !== '' ? $description : null,
        ]);
    }

    public function rules(): array
    {
        $bound = $this->route('extracurricular');
        $ignoreId = $bound instanceof Extracurricular ? $bound->id : null;

        return [
            'name'        => ['required', 'string', 'max:255', Rule::unique('rapor_extracurriculars', 'name')->ignore($ignoreId)],
            'description' => ['nullable', 'string', 'max:1000'],
            'status'      => ['required', Rule::in([Extracurricular::STATUS_ACTIVE, Extracurricular::STATUS_ARCHIVED])],
        ];
    }

    public function attributes(): array
    {
        return [
            'name'        => 'nama ekstrakurikuler',
            'description' => 'deskripsi',
            'status'      => 'status',
        ];
    }

    public function messages(): array
    {
        return [
            'name.required'   => 'Nama ekstrakurikuler wajib diisi.',
            'name.unique'     => 'Nama ekstrakurikuler sudah digunakan.',
            'status.required' => 'Status wajib dipilih.',
            'status.in'       => 'Status tidak valid.',
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        if (! $this->header('HX-Request')) {
            parent::failedValidation($validator);

            return;
        }

        $bound = $this->route('extracurricular');
        $item = $bound instanceof Extracurricular ? $bound : new Extracurricular();
        $item->fill($this->only(['name', 'description', 'status']));

        $errors = (new ViewErrorBag())->put('default', $validator->errors());

        throw new HttpResponseException(
            response()
                ->view('pages.academics.extracurriculars.partials._modal-form', [
                    'extracurricular' => $item,
                    'statusOptions'   => Extracurricular::statusOptions(),
                    'errors'          => $errors,
                ])
                ->withHeaders(['HX-Retarget' => '#modal-container', 'HX-Reswap' => 'innerHTML'])
        );
    }
}
