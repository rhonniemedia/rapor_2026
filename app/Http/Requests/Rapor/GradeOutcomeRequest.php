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

        $this->merge([
            'semester_id' => $existing?->semester_id ?? app(AcademicPeriod::class)->currentId(),
            'subject_id'  => trim((string) $this->input('subject_id')),
            'grade_level' => $this->filled('grade_level') ? trim((string) $this->input('grade_level')) : ($existing?->grade_level ?? null),
            'min_range'   => $this->filled('min_range') ? (int) $this->input('min_range') : ($existing?->min_range ?? 0),
            'max_range'   => $this->filled('max_range') ? (int) $this->input('max_range') : ($existing?->max_range ?? 100),
            'predicate'   => $this->filled('predicate') ? trim((string) $this->input('predicate')) : ($existing?->predicate ?? '-'),
            'description' => trim((string) $this->input('description')),
            'is_active'   => $this->has('is_active') ? $this->boolean('is_active') : ($existing?->is_active ?? true),
        ]);
    }

    public function rules(): array
    {
        return [
            'semester_id' => [
                'required',
                'uuid',
                Rule::exists('core_semesters', 'id'),
            ],
            'subject_id' => [
                'required',
                'string',
                Rule::exists('rapor_subjects', 'id')->where('status', Subject::STATUS_ACTIVE),
            ],
            'grade_level' => ['nullable', 'string', 'max:10'],
            'min_range'   => ['required', 'integer', 'min:0', 'max:100'],
            'max_range'   => ['required', 'integer', 'min:0', 'max:100', 'gte:min_range'],
            'predicate'   => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:2000'],
            'is_active'   => ['boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'semester_id' => 'semester',
            'subject_id'  => 'mata pelajaran',
            'grade_level' => 'tingkat kelas',
            'min_range'   => 'nilai minimum',
            'max_range'   => 'nilai maksimum',
            'predicate'   => 'predikat',
            'description' => 'deskripsi capaian',
        ];
    }

    public function messages(): array
    {
        return [
            'semester_id.required' => 'Semester aktif belum ditentukan.',
            'subject_id.required'  => 'Mata pelajaran wajib dipilih.',
            'subject_id.exists'    => 'Mata pelajaran tidak valid atau sudah nonaktif.',
            'max_range.gte'        => 'Nilai maksimum harus lebih besar atau sama dengan nilai minimum.',
            'description.required' => 'Deskripsi capaian nilai wajib diisi.',
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        if (! $this->header('HX-Request')) {
            parent::failedValidation($validator);

            return;
        }

        $bound = $this->route('gradeOutcome');
        $item = $bound instanceof GradeOutcome ? $bound : new GradeOutcome();
        $item->fill($this->only(['semester_id', 'subject_id', 'grade_level', 'min_range', 'max_range', 'predicate', 'description', 'is_active']));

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
                    'gradeOutcome'   => $item,
                    'subjectOptions' => $subjectOptions,
                    'errors'         => $errors,
                ])
                ->withHeaders(['HX-Retarget' => '#modal-container', 'HX-Reswap' => 'innerHTML'])
        );
    }
}
