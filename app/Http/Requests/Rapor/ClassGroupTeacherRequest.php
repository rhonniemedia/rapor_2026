<?php

namespace App\Http\Requests\Rapor;

use App\Http\Controllers\Classes\Classes\ClassGroupTeacherController;
use App\Models\ClassGroup;
use App\Models\Rapor\Subject;
use App\Models\Rapor\TeachingAssignment;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\ViewErrorBag;
use Illuminate\Validation\Rule;

class ClassGroupTeacherRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->route('classGroup') instanceof ClassGroup;
    }

    protected function prepareForValidation(): void
    {
        $bound = $this->route('teachingAssignment');
        $existing = $bound instanceof TeachingAssignment ? $bound : null;

        $staffId = trim((string) $this->input('staff_id'));

        $this->merge([
            'subject_id' => $existing ? (string) $existing->subject_id : trim((string) $this->input('subject_id')),
            'staff_id'   => $staffId !== '' ? $staffId : null,
        ]);
    }

    public function rules(): array
    {
        /** @var ClassGroup $classGroup */
        $classGroup = $this->route('classGroup');
        $bound = $this->route('teachingAssignment');
        $isEdit = $bound instanceof TeachingAssignment && $bound->exists;

        $rules = [
            'subject_id' => [
                'required',
                'string',
                Rule::exists('rapor_subjects', 'id')->where('status', Subject::STATUS_ACTIVE),
            ],
            'staff_id' => ['nullable', 'string', Rule::exists('staff_data', 'id')],
        ];

        if (! $isEdit) {
            $rules['subject_id'][] = Rule::unique('rapor_teaching_assignments', 'subject_id')
                ->where(fn($q) => $q->where('class_group_id', $classGroup->id));
        }

        return $rules;
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $staffId = $this->input('staff_id');
            $subjectId = $this->input('subject_id');

            if (blank($staffId) || blank($subjectId)) {
                return;
            }

            $subject = Subject::find($subjectId);
            $allowedStaffIds = ClassGroupTeacherController::allowedStaffIdsForSubject($subject);

            if ($allowedStaffIds !== null && ! in_array((string) $staffId, $allowedStaffIds, true)) {
                $religionLabel = filled($subject?->religion) ? " ({$subject->religion})" : '';
                $validator->errors()->add(
                    'staff_id',
                    "Mata pelajaran agama{$religionLabel} hanya dapat diampu oleh guru yang memiliki data agama yang sesuai."
                );
            }
        });
    }

    public function attributes(): array
    {
        return [
            'subject_id' => 'mata pelajaran',
            'staff_id'   => 'guru pengampu',
        ];
    }

    public function messages(): array
    {
        return [
            'subject_id.required' => 'Mata pelajaran wajib dipilih.',
            'subject_id.exists'   => 'Mata pelajaran tidak valid atau sudah arsip.',
            'subject_id.unique'   => 'Mata pelajaran ini sudah ditambahkan pada rombel ini.',
            'staff_id.exists'     => 'Guru pengampu tidak ditemukan pada data pegawai.',
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        if (! $this->header('HX-Request')) {
            parent::failedValidation($validator);

            return;
        }

        /** @var ClassGroup $classGroup */
        $classGroup = $this->route('classGroup');
        $bound = $this->route('teachingAssignment');
        $item = $bound instanceof TeachingAssignment ? $bound : new TeachingAssignment();
        $item->fill($this->only(['subject_id', 'staff_id']));

        $selectedSubject = filled($item->subject_id) ? Subject::find($item->subject_id) : null;
        $subjectOptions = ClassGroupTeacherController::subjectOptionsForClassGroup($classGroup);
        $staffData = ClassGroupTeacherController::staffFormData($subjectOptions, $selectedSubject);

        $initialStaffOptions = $selectedSubject?->is_religion_subject
            ? ($staffData['religionStaffBySubject'][(string) $selectedSubject->id] ?? [['value' => '', 'label' => '-- Belum Ditentukan (Opsional) --']])
            : $staffData['allStaffOptions'];

        $errors = (new ViewErrorBag())->put('default', $validator->errors());

        throw new HttpResponseException(
            response()
                ->view('pages.classes.classes.show.partials._teacher-modal-form', [
                    'classGroup'             => $classGroup,
                    'teachingAssignment'     => $item,
                    'subjectOptions'         => $subjectOptions,
                    'staffOptions'           => $initialStaffOptions,
                    'allStaffOptions'        => $staffData['allStaffOptions'],
                    'religionStaffBySubject' => $staffData['religionStaffBySubject'],
                    'errors'                 => $errors,
                ])
                ->withHeaders(['HX-Retarget' => '#modal-container', 'HX-Reswap' => 'innerHTML'])
        );
    }
}
