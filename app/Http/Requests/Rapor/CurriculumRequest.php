<?php

namespace App\Http\Requests\Rapor;

use App\Models\CoreAcademicYear;
use App\Models\Rapor\Curriculum;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\ViewErrorBag;
use Illuminate\Validation\Rule;

class CurriculumRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // sesuaikan dengan policy / permission proyekmu
    }

    protected function prepareForValidation(): void
    {
        $description = trim((string) $this->input('description'));

        $this->merge([
            'name' => trim((string) $this->input('name')),
            'code' => strtoupper(trim((string) $this->input('code'))),
            'description' => $description !== '' ? $description : null,
            // Tanpa checkbox tercentang browser tidak mengirim field sama sekali;
            // paksa jadi array agar aturan "required|array|min:1" memberi pesan yang benar.
            'academic_year_ids' => array_values((array) $this->input('academic_year_ids', [])),
        ]);
    }

    public function rules(): array
    {
        $bound = $this->route('curriculum');
        $ignoreId = $bound instanceof Curriculum ? $bound->id : null;

        return [
            'name' => ['required', 'string', 'max:255', Rule::unique(Curriculum::class, 'name')->ignore($ignoreId)],
            'code' => ['required', 'string', 'max:50',  Rule::unique(Curriculum::class, 'code')->ignore($ignoreId)],
            'description' => ['nullable', 'string', 'max:1000'],
            'status' => ['required', Rule::in([Curriculum::STATUS_ACTIVE, Curriculum::STATUS_ARCHIVED])],
            'academic_year_ids' => ['required', 'array', 'min:1'],
            'academic_year_ids.*' => ['string', 'distinct', Rule::exists('core_academic_years', 'id')],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nama kurikulum',
            'code' => 'kode kurikulum',
            'description' => 'deskripsi',
            'status' => 'status',
            'academic_year_ids' => 'tahun ajaran',
            'academic_year_ids.*' => 'tahun ajaran',
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama kurikulum wajib diisi.',
            'name.unique' => 'Nama kurikulum sudah digunakan.',
            'code.required' => 'Kode kurikulum wajib diisi.',
            'code.unique' => 'Kode kurikulum sudah digunakan.',
            'status.required' => 'Status wajib dipilih.',
            'status.in' => 'Status tidak valid.',
            'academic_year_ids.required' => 'Pilih minimal satu tahun ajaran.',
            'academic_year_ids.array' => 'Pilihan tahun ajaran tidak valid.',
            'academic_year_ids.min' => 'Pilih minimal satu tahun ajaran.',
            'academic_year_ids.*.distinct' => 'Tahun ajaran tidak boleh dipilih dua kali.',
            'academic_year_ids.*.exists' => 'Tahun ajaran yang dipilih tidak ditemukan.',
        ];
    }

    /**
     * Untuk request HTMX: render ulang modal form lengkap dengan pesan error
     * (HTMX tidak menukar konten pada respons 4xx), lalu arahkan ke #modal-container.
     */
    protected function failedValidation(Validator $validator): void
    {
        if (! $this->header('HX-Request')) {
            parent::failedValidation($validator);

            return;
        }

        $bound = $this->route('curriculum');
        $curriculum = $bound instanceof Curriculum ? $bound : new Curriculum();
        $curriculum->fill($this->only(['name', 'code', 'description', 'status']));

        $errors = (new ViewErrorBag())->put('default', $validator->errors());

        throw new HttpResponseException(
            response()
                ->view('pages.academics.relations.curriculum._modal-form', [
                    'curriculum' => $curriculum,
                    'statusOptions' => Curriculum::statusOptions(),
                    'academicYearChoices' => CoreAcademicYear::orderByDesc('start_date')->get(['id', 'name', 'status']),
                    // Pertahankan centang yang sudah dipilih user saat validasi gagal
                    'selectedYearIds' => array_values(array_filter((array) $this->input('academic_year_ids', []), 'is_string')),
                    'errors' => $errors,
                ])
                ->withHeaders(['HX-Retarget' => '#modal-container', 'HX-Reswap' => 'innerHTML'])
        );
    }
}
