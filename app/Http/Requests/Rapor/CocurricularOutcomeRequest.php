<?php

namespace App\Http\Requests\Rapor;

use App\Models\Rapor\CocurricularOutcome;
use App\Services\AcademicPeriod;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\ViewErrorBag;
use Illuminate\Validation\Rule;

class CocurricularOutcomeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return filled(app(AcademicPeriod::class)->currentId());
    }

    protected function prepareForValidation(): void
    {
        $bound = $this->route('cocurricularOutcome');
        $existing = $bound instanceof CocurricularOutcome ? $bound : null;

        $rawTemplates = (array) $this->input('templates', []);
        $normalizedTemplates = [];

        foreach (CocurricularOutcome::PREDICATES as $predicate) {
            $row = (array) ($rawTemplates[$predicate] ?? []);
            $normalizedTemplates[$predicate] = [
                'description' => trim((string) ($row['description'] ?? '')),
            ];
        }

        $this->merge([
            'semester_id'  => $existing?->semester_id ?? app(AcademicPeriod::class)->currentId(),
            'subdimension' => $existing ? (string) $existing->subdimension : trim((string) $this->input('subdimension')),
            'grade_level'  => $existing ? (string) $existing->grade_level : trim((string) $this->input('grade_level')),
            'templates'    => $normalizedTemplates,
        ]);
    }

    public function rules(): array
    {
        $bound = $this->route('cocurricularOutcome');
        $isEdit = $bound instanceof CocurricularOutcome && $bound->exists;
        $semesterId = $this->input('semester_id');
        $gradeLevel = $this->input('grade_level');

        $rules = [
            'semester_id'  => ['required', 'uuid', Rule::exists('core_semesters', 'id')],
            'subdimension' => ['required', 'string', 'max:255'],
            'grade_level'  => ['required', Rule::in(['10', '11', '12'])],
            'templates'    => ['required', 'array'],
        ];

        if (! $isEdit) {
            $rules['subdimension'][] = Rule::unique('rapor_cocurricular_achievement_templates', 'subdimension')
                ->where(fn($q) => $q
                    ->where('semester_id', $semesterId)
                    ->where('grade_level', $gradeLevel));
        }

        foreach (CocurricularOutcome::PREDICATES as $p) {
            $rules["templates.{$p}.description"] = ['required', 'string', 'max:2000'];
        }

        return $rules;
    }

    public function attributes(): array
    {
        $attrs = [
            'semester_id'  => 'semester',
            'subdimension' => 'subdimensi',
            'grade_level'  => 'tingkat kelas',
        ];

        foreach (CocurricularOutcome::PREDICATES as $p) {
            $attrs["templates.{$p}.description"] = "deskripsi predikat {$p}";
        }

        return $attrs;
    }

    public function messages(): array
    {
        $messages = [
            'semester_id.required'  => 'Semester aktif belum ditentukan.',
            'subdimension.required' => 'Subdimensi wajib diisi.',
            'subdimension.unique'   => 'Template kokurikuler untuk subdimensi dan tingkat kelas ini sudah ada pada semester aktif.',
            'grade_level.required'  => 'Tingkat kelas wajib dipilih.',
            'grade_level.in'        => 'Tingkat kelas tidak valid.',
        ];

        foreach (CocurricularOutcome::PREDICATES as $p) {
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

        $bound = $this->route('cocurricularOutcome');
        $item = $bound instanceof CocurricularOutcome ? $bound : new CocurricularOutcome();
        $item->fill($this->only(['semester_id', 'subdimension', 'grade_level']));

        $errors = (new ViewErrorBag())->put('default', $validator->errors());

        throw new HttpResponseException(
            response()
                ->view('pages.academics.outcomes.cocurriculars._modal-form', [
                    'cocurricularOutcome' => $item,
                    'gradeLevels'         => CocurricularOutcome::GRADE_LEVELS,
                    'templatesPayload'    => $this->input('templates', CocurricularOutcome::defaultTemplatesPayload()),
                    'errors'              => $errors,
                ])
                ->withHeaders(['HX-Retarget' => '#modal-container', 'HX-Reswap' => 'innerHTML'])
        );
    }
}
