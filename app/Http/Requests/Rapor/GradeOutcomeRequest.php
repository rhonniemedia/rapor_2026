<?php

namespace App\Http\Requests\Rapor;

use App\Models\Rapor\GradeOutcome;
use App\Models\Rapor\Subject;
use App\Services\AcademicPeriod;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\ViewErrorBag;
use Illuminate\Validation\Rule;

class GradeOutcomeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return filled(app(AcademicPeriod::class)->currentId());
    }

    protected function prepareForValidation(): void
    {
        $bound = $this->route('gradeOutcome');
        $existing = $bound instanceof GradeOutcome ? $bound : null;

        $rawTemplates = (array) $this->input('templates', []);
        $normalizedTemplates = [];

        foreach (GradeOutcome::PREDICATES as $predicate) {
            $row = (array) ($rawTemplates[$predicate] ?? []);
            $normalizedTemplates[$predicate] = [
                'min_range'   => $row['min_range'] !== null && $row['min_range'] !== '' ? (int) $row['min_range'] : null,
                'max_range'   => $row['max_range'] !== null && $row['max_range'] !== '' ? (int) $row['max_range'] : null,
                'description' => trim((string) ($row['description'] ?? '')),
            ];
        }

        $this->merge([
            'semester_id' => $existing?->semester_id ?? app(AcademicPeriod::class)->currentId(),
            'subject_id'  => $existing ? (string) $existing->subject_id : trim((string) $this->input('subject_id')),
            'grade_level' => $existing ? (string) $existing->grade_level : trim((string) $this->input('grade_level')),
            'templates'   => $normalizedTemplates,
        ]);
    }

    public function rules(): array
    {
        $bound = $this->route('gradeOutcome');
        $isEdit = $bound instanceof GradeOutcome && $bound->exists;
        $semesterId = $this->input('semester_id');
        $gradeLevel = $this->input('grade_level');

        $rules = [
            'semester_id' => ['required', 'uuid', Rule::exists('core_semesters', 'id')],
            'subject_id'  => [
                'required',
                'string',
                Rule::exists('rapor_subjects', 'id')->where('status', Subject::STATUS_ACTIVE),
            ],
            'grade_level' => ['required', Rule::in(['10', '11', '12'])],
            'templates'   => ['required', 'array'],
        ];

        if (! $isEdit) {
            $rules['subject_id'][] = Rule::unique('rapor_score_achievement_templates', 'subject_id')
                ->where(fn($q) => $q
                    ->where('semester_id', $semesterId)
                    ->where('grade_level', $gradeLevel));
        }

        foreach (GradeOutcome::PREDICATES as $p) {
            $rules["templates.{$p}.min_range"]   = ['required', 'integer', 'min:0', 'max:100'];
            $rules["templates.{$p}.max_range"]   = ['required', 'integer', 'min:0', 'max:100', "gte:templates.{$p}.min_range"];
            $rules["templates.{$p}.description"] = ['required', 'string', 'max:2000'];
        }

        return $rules;
    }

    public function attributes(): array
    {
        $attrs = [
            'semester_id' => 'semester',
            'subject_id'  => 'mata pelajaran',
            'grade_level' => 'tingkat kelas',
        ];

        foreach (GradeOutcome::PREDICATES as $p) {
            $attrs["templates.{$p}.min_range"]   = "rentang min predikat {$p}";
            $attrs["templates.{$p}.max_range"]   = "rentang max predikat {$p}";
            $attrs["templates.{$p}.description"] = "deskripsi predikat {$p}";
        }

        return $attrs;
    }

    public function messages(): array
    {
        $messages = [
            'semester_id.required' => 'Semester aktif belum ditentukan.',
            'subject_id.required'  => 'Mata pelajaran wajib dipilih.',
            'subject_id.exists'    => 'Mata pelajaran tidak valid atau sudah nonaktif.',
            'subject_id.unique'    => 'Template capaian untuk mata pelajaran dan tingkat kelas ini sudah ada pada semester aktif.',
            'grade_level.required' => 'Tingkat kelas wajib dipilih.',
            'grade_level.in'       => 'Tingkat kelas tidak valid.',
        ];

        foreach (GradeOutcome::PREDICATES as $p) {
            $messages["templates.{$p}.min_range.required"]   = "Rentang min predikat {$p} wajib diisi.";
            $messages["templates.{$p}.max_range.required"]   = "Rentang max predikat {$p} wajib diisi.";
            $messages["templates.{$p}.max_range.gte"]        = "Rentang max predikat {$p} harus >= rentang min.";
            $messages["templates.{$p}.description.required"] = "Deskripsi predikat {$p} wajib diisi.";
        }

        return $messages;
    }

    protected function failedValidation(Validator $validator): void
    {
        if (! $this->header('HX-Request')) {
            parent::failedValidation($validator);

            return;
        }

        $bound = $this->route('gradeOutcome');
        $item = $bound instanceof GradeOutcome ? $bound : new GradeOutcome();
        $item->fill($this->only(['semester_id', 'subject_id', 'grade_level']));

        $errors = (new ViewErrorBag())->put('default', $validator->errors());

        $subjectOptions = Subject::query()
            ->where('status', Subject::STATUS_ACTIVE)
            ->orderBy('name')
            ->get(['id', 'name', 'code'])
            ->map(fn($s) => ['value' => (string) $s->id, 'label' => "{$s->name} ({$s->code})"])
            ->values()
            ->all();

        throw new HttpResponseException(
            response()
                ->view('pages.academics.outcomes.grades._modal-form', [
                    'gradeOutcome'     => $item,
                    'subjectOptions'   => $subjectOptions,
                    'gradeLevels'      => GradeOutcome::GRADE_LEVELS,
                    'templatesPayload' => $this->input('templates', GradeOutcome::defaultTemplatesPayload()),
                    'errors'           => $errors,
                ])
                ->withHeaders(['HX-Retarget' => '#modal-container', 'HX-Reswap' => 'innerHTML'])
        );
    }
}
