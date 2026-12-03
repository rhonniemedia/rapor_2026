<?php

namespace App\Http\Requests\Rapor;

use App\Http\Controllers\Academics\Subjects\CurriculumSubjectController;
use App\Models\Rapor\CurriculumSubject;
use App\Services\AcademicPeriod;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\ViewErrorBag;
use Illuminate\Validation\Rule;

class CurriculumSubjectRequest extends FormRequest
{
    /** Nilai pilihan "Semua Tingkat" (hanya untuk tambah data; dipecah jadi tingkat 10, 11, 12). */
    public const GRADE_ALL = 'all';

    /** @return int[] */
    public static function allGrades(): array
    {
        return [
            CurriculumSubject::GRADE_10,
            CurriculumSubject::GRADE_11,
            CurriculumSubject::GRADE_12,
        ];
    }

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $ids = collect((array) $this->input('concentration_ids', []))
            ->filter(fn($v) => filled($v))
            ->unique()
            ->values()
            ->all();

        $this->merge([
            'subject_group_id'  => $this->filled('subject_group_id') ? $this->input('subject_group_id') : null,
            'concentration_id'  => $this->filled('concentration_id') ? $this->input('concentration_id') : null,
            'concentration_ids' => $ids,
            'sort_order'        => $this->filled('sort_order') ? (int) $this->input('sort_order') : 1,
        ]);
    }

    public function rules(): array
    {
        $record = $this->route('curriculumSubject');
        $isEdit = $record !== null;
        $ignoreId = $record instanceof CurriculumSubject ? $record->id : $record;

        $curriculumId = $this->input('curriculum_id');

        // "Semua Tingkat" hanya berlaku saat tambah data.
        $isAllGrades = ! $isEdit && $this->input('grade_level') === self::GRADE_ALL;
        $gradeLevels = $isAllGrades ? self::allGrades() : [$this->input('grade_level')];

        // Keunikan berlaku PER SEMESTER (sama seperti unique key rapor_cs_unique di database):
        // edit => semester milik record itu; tambah => semester yang sedang dipilih di atas.
        $semesterId = $record instanceof CurriculumSubject
            ? $record->semester_id
            : app(AcademicPeriod::class)->currentId();

        // Cakupan pengecekan duplikat: semester + kurikulum + tingkat (satu atau ketiganya).
        $scope = function ($query) use ($curriculumId, $gradeLevels, $semesterId) {
            $query->where('curriculum_id', $curriculumId)
                ->whereIn('grade_level', $gradeLevels);

            if (filled($semesterId)) {
                $query->where('semester_id', $semesterId);
            }

            return $query;
        };

        $rules = [
            'curriculum_id' => [
                'required',
                'uuid',
                Rule::exists('rapor_curricula', 'id'),
            ],
            'subject_id' => [
                'required',
                'uuid',
                Rule::exists('rapor_subjects', 'id'),
            ],
            'subject_group_id' => [
                'nullable',
                'uuid',
                Rule::exists('rapor_subject_groups', 'id'),
            ],
            'type' => [
                'required',
                Rule::in([
                    CurriculumSubject::TYPE_REQUIRED,
                    CurriculumSubject::TYPE_ELECTIVE,
                ]),
            ],
            'sort_order' => [
                'required',
                'integer',
                'min:0',
                'max:9999',
            ],
        ];

        if ($isEdit) {
            $concentrationId = $this->input('concentration_id');

            $rules['grade_level'] = [
                'required',
                'integer',
                Rule::in(self::allGrades()),
            ];

            $rules['concentration_id'] = [
                'nullable',
                'uuid',
                Rule::exists('core_concentrations', 'id'),
            ];

            $rules['subject_id'][] = Rule::unique('rapor_curriculum_subjects', 'subject_id')
                ->where(function ($query) use ($scope, $concentrationId) {
                    $scope($query);

                    if (blank($concentrationId)) {
                        $query->whereNull('concentration_id');
                    } else {
                        $query->where('concentration_id', $concentrationId);
                    }
                })
                ->ignore($ignoreId);
        } else {
            $concentrationIds = $this->input('concentration_ids', []);

            $rules['grade_level'] = [
                'required',
                Rule::in([...self::allGrades(), self::GRADE_ALL]),
            ];

            $rules['concentration_ids']   = ['nullable', 'array'];
            $rules['concentration_ids.*'] = ['uuid', Rule::exists('core_concentrations', 'id')];

            if (empty($concentrationIds)) {
                // Jika tidak ada jurusan dipilih => berlaku umum (concentration_id = null)
                $rules['subject_id'][] = Rule::unique('rapor_curriculum_subjects', 'subject_id')
                    ->where(fn($q) => $scope($q)->whereNull('concentration_id'));
            } else {
                // Jika satu atau beberapa jurusan dipilih => pastikan belum ada yang terdaftar
                $rules['concentration_ids.*'][] = Rule::unique('rapor_curriculum_subjects', 'concentration_id')
                    ->where(fn($q) => $scope($q)->where('subject_id', $this->input('subject_id')));
            }
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'curriculum_id.required'     => 'Kurikulum wajib dipilih.',
            'curriculum_id.exists'       => 'Kurikulum yang dipilih tidak valid.',
            'subject_id.required'        => 'Mata pelajaran wajib dipilih.',
            'subject_id.exists'          => 'Mata pelajaran yang dipilih tidak valid.',
            'subject_id.unique'          => 'Mata pelajaran ini sudah terdaftar pada kurikulum, tingkat, dan jurusan tersebut di semester ini.',
            'subject_group_id.exists'    => 'Kelompok mata pelajaran tidak valid.',
            'concentration_id.exists'    => 'Jurusan / konsentrasi keahlian tidak valid.',
            'concentration_ids.*.exists' => 'Salah satu jurusan yang dipilih tidak valid.',
            'concentration_ids.*.unique' => 'Salah satu jurusan yang dipilih sudah terdaftar untuk mapel, kurikulum, dan tingkat ini di semester ini.',
            'grade_level.required'       => 'Tingkat kelas wajib dipilih.',
            'grade_level.in'             => 'Tingkat kelas harus 10, 11, 12, atau Semua Tingkat.',
            'type.required'              => 'Status wajib/pilihan harus dipilih.',
            'type.in'                    => 'Status harus Wajib atau Pilihan.',
            'sort_order.required'        => 'Urutan wajib diisi.',
            'sort_order.integer'         => 'Urutan harus berupa angka.',
            'sort_order.min'             => 'Urutan minimal 0.',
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

        $bound = $this->route('curriculumSubject');
        $item = $bound instanceof CurriculumSubject ? $bound : new CurriculumSubject();
        $item->forceFill($this->only([
            'curriculum_id',
            'subject_id',
            'subject_group_id',
            'concentration_id',
            'type',
            'sort_order',
        ]));

        // grade_level dikirim terpisah: nilai "all" bukan angka, jangan dimasukkan ke model.
        $grade = $this->input('grade_level');
        if ($grade !== self::GRADE_ALL) {
            $item->forceFill(['grade_level' => $grade]);
        }

        $errors = (new ViewErrorBag())->put('default', $validator->errors());

        throw new HttpResponseException(
            response()
                ->view('pages.academics.subjects.curriculum._modal-form', array_merge([
                    'curriculumSubject' => $item,
                    'selectedConcentrationIds' => (array) $this->input('concentration_ids', []),
                    'selectedGradeLevel' => $grade,
                    'errors' => $errors,
                ], CurriculumSubjectController::formOptions()))
                ->withHeaders(['HX-Retarget' => '#modal-container', 'HX-Reswap' => 'innerHTML'])
        );
    }
}
