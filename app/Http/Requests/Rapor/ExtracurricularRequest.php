<?php

namespace App\Http\Requests\Rapor;

use App\Http\Controllers\Academics\Extracurriculars\ExtracurricularController;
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
        $staffId = trim((string) $this->input('staff_id'));

        $this->merge([
            'name' => trim((string) $this->input('name')),
            'description' => $description !== '' ? $description : null,
            'staff_id' => $staffId !== '' ? $staffId : null,
        ]);
    }

    public function rules(): array
    {
        $bound = $this->route('extracurricular');
        $ignoreId = $bound instanceof Extracurricular ? $bound->id : null;

        return [
            'name' => ['required', 'string', 'max:255', Rule::unique('rapor_extracurriculars', 'name')->ignore($ignoreId)],
            'description' => ['nullable', 'string', 'max:1000'],
            'staff_id' => ['nullable', 'string', Rule::exists('staff_data', 'id')],
            'status' => ['required', Rule::in([Extracurricular::STATUS_ACTIVE, Extracurricular::STATUS_ARCHIVED])],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nama ekstrakurikuler',
            'description' => 'deskripsi',
            'staff_id' => 'pembina',
            'status' => 'status',
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama ekstrakurikuler wajib diisi.',
            'name.unique' => 'Nama ekstrakurikuler sudah digunakan.',
            'staff_id.exists' => 'Pembina tidak ditemukan pada data pegawai.',
            'status.required' => 'Status wajib dipilih.',
            'status.in' => 'Status tidak valid.',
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
                    'selectedStaffId' => $this->input('staff_id'),
                    'staffOptions' => ExtracurricularController::staffOptions(),
                    'statusOptions' => Extracurricular::statusOptions(),
                    'errors' => $errors,
                ])
                ->withHeaders(['HX-Retarget' => '#modal-container', 'HX-Reswap' => 'innerHTML'])
        );
    }
}
