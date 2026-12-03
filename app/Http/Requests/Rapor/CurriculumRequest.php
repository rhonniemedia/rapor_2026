<?php

namespace App\Http\Requests\Rapor;

use App\Models\CoreAcademicYear;
use App\Models\Rapor\Curriculum;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ViewErrorBag;
use Illuminate\Validation\Rule;

class CurriculumRequest extends FormRequest
{
    /** Tingkat yang bisa dipetakan ke kurikulum. */
    public const GRADES = [10, 11, 12];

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
            'year_grades' => (array) $this->input('year_grades', []),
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
            // year_grades[<id tahun ajaran>][] = tingkat yang memakai kurikulum ini (opsional)
            'year_grades' => ['nullable', 'array'],
            'year_grades.*' => ['nullable', 'array'],
            'year_grades.*.*' => ['integer', Rule::in(self::GRADES)],
        ];
    }

    /** Satu tingkat di satu tahun ajaran hanya boleh dipakai SATU kurikulum. */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            if ($v->errors()->isNotEmpty()) {
                return;
            }

            $bound = $this->route('curriculum');
            $curriculumId = $bound instanceof Curriculum ? $bound->id : null;
            $yearIds = (array) $this->input('academic_year_ids', []);

            foreach ((array) $this->input('year_grades', []) as $yearId => $grades) {
                $grades = array_values(array_unique(array_map('intval', (array) $grades)));

                if (! in_array((string) $yearId, $yearIds, true) || $grades === []) {
                    continue;
                }

                $conflicts = DB::table('rapor_academic_year_curriculum_grades as g')
                    ->join('rapor_academic_year_curricula as ayc', 'ayc.id', '=', 'g.academic_year_curriculum_id')
                    ->join('rapor_curricula as c', 'c.id', '=', 'ayc.curriculum_id')
                    ->where('g.academic_year_id', $yearId)
                    ->whereIn('g.grade_level', $grades)
                    ->when($curriculumId, fn ($q) => $q->where('ayc.curriculum_id', '!=', $curriculumId))
                    ->get(['g.grade_level', 'c.name']);

                if ($conflicts->isEmpty()) {
                    continue;
                }

                $yearName = DB::table('core_academic_years')->where('id', $yearId)->value('name');

                foreach ($conflicts as $c) {
                    $v->errors()->add('year_grades', "Tingkat {$c->grade_level} di {$yearName} sudah dipakai kurikulum {$c->name}.");
                }
            }
        });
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
            'year_grades' => 'tingkat',
            'year_grades.*.*' => 'tingkat',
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
            'year_grades.*.*.in' => 'Tingkat harus 10, 11, atau 12.',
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
                    'selectedGrades' => collect((array) $this->input('year_grades', []))
                        ->map(fn ($g) => array_map('intval', (array) $g))
                        ->all(),
                    'errors' => $errors,
                ])
                ->withHeaders(['HX-Retarget' => '#modal-container', 'HX-Reswap' => 'innerHTML'])
        );
    }
}
