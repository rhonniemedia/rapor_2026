<?php

namespace App\Http\Requests\Rapor;

use App\Http\Controllers\Academics\Subjects\ConcentrationSubjectController;
use App\Models\Rapor\ConcentrationSubject;
use App\Models\Rapor\Curriculum;
use App\Models\Rapor\Subject;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\ViewErrorBag;
use Illuminate\Validation\Rule;

class ConcentrationSubjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $curriculumId = trim((string) $this->input('curriculum_id'));
        $type = strtolower(trim((string) $this->input('type')));

        $this->merge([
            'concentration_id' => trim((string) $this->input('concentration_id')),
            'subject_id' => trim((string) $this->input('subject_id')),
            'curriculum_id' => $curriculumId !== '' ? $curriculumId : null,
            'type' => $type,
        ]);
    }

    public function rules(): array
    {
        $bound = $this->route('concentrationSubject');
        $ignoreId = $bound instanceof ConcentrationSubject ? $bound->id : null;

        $concentrationId = $this->input('concentration_id');
        $curriculumId = $this->input('curriculum_id');

        $uniqueCombo = Rule::unique('rapor_concentration_subjects', 'subject_id')
            ->where(function ($query) use ($concentrationId, $curriculumId) {
                $query->where('concentration_id', $concentrationId);

                if ($curriculumId === null || $curriculumId === '') {
                    $query->whereNull('curriculum_id');
                } else {
                    $query->where('curriculum_id', $curriculumId);
                }
            })
            ->ignore($ignoreId);

        return [
            'concentration_id' => [
                'required',
                'string',
                Rule::exists('core_concentrations', 'id'),
            ],
            'subject_id' => [
                'required',
                'string',
                Rule::exists('rapor_subjects', 'id')->where('status', Subject::STATUS_ACTIVE),
                $uniqueCombo,
            ],
            'curriculum_id' => [
                'nullable',
                'string',
                Rule::exists('rapor_curricula', 'id')->where('status', Curriculum::STATUS_ACTIVE),
            ],
            'type' => [
                'required',
                'string',
                Rule::in(ConcentrationSubject::types()),
            ],
        ];
    }

    public function attributes(): array
    {
        return [
            'concentration_id' => 'jurusan',
            'subject_id' => 'mata pelajaran',
            'curriculum_id' => 'kurikulum',
            'type' => 'status/sifat',
        ];
    }

    public function messages(): array
    {
        return [
            'concentration_id.required' => 'Jurusan wajib dipilih.',
            'concentration_id.exists' => 'Jurusan tidak valid.',
            'subject_id.required' => 'Mata pelajaran wajib dipilih.',
            'subject_id.exists' => 'Mata pelajaran tidak valid atau sudah nonaktif.',
            'subject_id.unique' => 'Mata pelajaran ini sudah terdaftar pada jurusan dan kurikulum tersebut.',
            'curriculum_id.exists' => 'Kurikulum tidak valid atau sudah nonaktif.',
            'type.required' => 'Pilihan Wajib atau Pilihan wajib dipilih.',
            'type.in' => 'Pilihan Wajib atau Pilihan tidak valid.',
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        if (! $this->header('HX-Request')) {
            parent::failedValidation($validator);

            return;
        }

        $bound = $this->route('concentrationSubject');
        $item = $bound instanceof ConcentrationSubject ? $bound : new ConcentrationSubject();
        $item->fill($this->only([
            'concentration_id',
            'subject_id',
            'curriculum_id',
            'type',
        ]));

        $errors = (new ViewErrorBag())->put('default', $validator->errors());

        throw new HttpResponseException(
            response()
                ->view('pages.academics.subjects.major._modal-form', [
                    'concentrationSubject' => $item,
                    'concentrationOptions' => ConcentrationSubjectController::concentrationOptions(),
                    'subjectOptions' => ConcentrationSubjectController::activeSubjectOptions(),
                    'curriculumOptions' => ConcentrationSubjectController::activeCurriculumOptions(),
                    'typeOptions' => ConcentrationSubject::typeOptions(),
                    'errors' => $errors,
                ])
                ->withHeaders(['HX-Retarget' => '#modal-container', 'HX-Reswap' => 'innerHTML'])
        );
    }
}
