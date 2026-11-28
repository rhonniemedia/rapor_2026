<?php

namespace App\Http\Requests\Rapor;

use App\Models\Rapor\Curriculum;
use App\Models\Rapor\CurriculumSubject;
use App\Models\Rapor\Subject;
use App\Models\Rapor\SubjectGroup;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\ViewErrorBag;
use Illuminate\Validation\Rule;

class CurriculumSubjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $groupId = trim((string) $this->input('subject_group_id'));
        $sortOrder = $this->input('sort_order');

        $this->merge([
            'curriculum_id' => trim((string) $this->input('curriculum_id')),
            'subject_id' => trim((string) $this->input('subject_id')),
            'subject_group_id' => $groupId !== '' ? $groupId : null,
            'grade_level' => is_numeric($this->input('grade_level')) ? (int) $this->input('grade_level') : null,
            'sort_order' => ($sortOrder !== null && $sortOrder !== '' && is_numeric($sortOrder)) ? (int) $sortOrder : 0,
        ]);
    }

    public function rules(): array
    {
        $bound = $this->route('curriculumSubject');
        $ignoreId = $bound instanceof CurriculumSubject ? $bound->id : null;

        $curriculumId = $this->input('curriculum_id');
        $gradeLevel = $this->input('grade_level');

        $uniqueCombo = Rule::unique('rapor_curriculum_subjects', 'subject_id')
            ->where(function ($query) use ($curriculumId, $gradeLevel) {
                $query->where('curriculum_id', $curriculumId)
                    ->where('grade_level', $gradeLevel);
            })
            ->ignore($ignoreId);

        return [
            'curriculum_id' => [
                'required',
                'string',
                Rule::exists('rapor_curricula', 'id')->where('status', Curriculum::STATUS_ACTIVE),
            ],
            'subject_id' => [
                'required',
                'string',
                Rule::exists('rapor_subjects', 'id')->where('status', Subject::STATUS_ACTIVE),
                $uniqueCombo,
            ],
            'subject_group_id' => [
                'nullable',
                'string',
                Rule::exists('rapor_subject_groups', 'id'),
            ],
            'grade_level' => [
                'required',
                'integer',
                Rule::in(CurriculumSubject::gradeLevels()),
            ],
            'sort_order' => [
                'required',
                'integer',
                'min:0',
                'max:9999',
            ],
        ];
    }

    public function attributes(): array
    {
        return [
            'curriculum_id' => 'kurikulum',
            'subject_id' => 'mata pelajaran',
            'subject_group_id' => 'kelompok mata pelajaran',
            'grade_level' => 'tingkat kelas',
            'sort_order' => 'urutan',
        ];
    }

    public function messages(): array
    {
        return [
            'curriculum_id.required' => 'Kurikulum wajib dipilih.',
            'curriculum_id.exists' => 'Kurikulum tidak valid atau sudah nonaktif.',
            'subject_id.required' => 'Mata pelajaran wajib dipilih.',
            'subject_id.exists' => 'Mata pelajaran tidak valid atau sudah nonaktif.',
            'subject_id.unique' => 'Mata pelajaran ini sudah terdaftar pada kurikulum dan tingkat tersebut.',
            'subject_group_id.exists' => 'Kelompok mata pelajaran tidak valid.',
            'grade_level.required' => 'Tingkat kelas wajib dipilih.',
            'grade_level.in' => 'Tingkat kelas harus 10, 11, atau 12.',
            'sort_order.required' => 'Urutan wajib diisi.',
            'sort_order.min' => 'Urutan minimal 0.',
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        if (! $this->header('HX-Request')) {
            parent::failedValidation($validator);

            return;
        }

        $bound = $this->route('curriculumSubject');
        $item = $bound instanceof CurriculumSubject ? $bound : new CurriculumSubject();
        $item->fill($this->only([
            'curriculum_id',
            'subject_id',
            'subject_group_id',
            'grade_level',
            'sort_order',
        ]));

        $errors = (new ViewErrorBag())->put('default', $validator->errors());

        throw new HttpResponseException(
            response()
                ->view('pages.academics.subjects.curriculum._modal-form', [
                    'curriculumSubject' => $item,
                    'curriculumOptions' => $this->activeCurriculumOptions(),
                    'subjectOptions' => $this->activeSubjectOptions(),
                    'groupOptions' => $this->groupOptions(),
                    'gradeOptions' => CurriculumSubject::gradeOptions(),
                    'errors' => $errors,
                ])
                ->withHeaders(['HX-Retarget' => '#modal-container', 'HX-Reswap' => 'innerHTML'])
        );
    }

    public function activeCurriculumOptions(): array
    {
        return Curriculum::query()
            ->where('status', Curriculum::STATUS_ACTIVE)
            ->orderBy('name')
            ->get(['id', 'name', 'code'])
            ->map(fn($c) => [
                'value' => (string) $c->id,
                'label' => "{$c->name} ({$c->code})",
            ])
            ->values()
            ->all();
    }

    public function activeSubjectOptions(): array
    {
        return Subject::query()
            ->where('status', Subject::STATUS_ACTIVE)
            ->orderBy('name')
            ->get(['id', 'name', 'code', 'is_religion_subject', 'religion'])
            ->map(function ($s) {
                $suffix = ($s->is_religion_subject && $s->religion) ? " - {$s->religion}" : '';
                return [
                    'value' => (string) $s->id,
                    'label' => "{$s->name} ({$s->code}{$suffix})",
                ];
            })
            ->values()
            ->all();
    }

    public function groupOptions(): array
    {
        return SubjectGroup::query()
            ->orderBy('name')
            ->get(['id', 'name', 'code'])
            ->map(fn($g) => [
                'value' => (string) $g->id,
                'label' => "{$g->name} ({$g->code})",
            ])
            ->values()
            ->all();
    }
}
