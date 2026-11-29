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

        $subdimension = $this->filled('subdimension')
            ? trim((string) $this->input('subdimension'))
            : trim((string) $this->input('name'));

        $this->merge([
            'semester_id'  => $existing?->semester_id ?? app(AcademicPeriod::class)->currentId(),
            'subdimension' => $subdimension,
            'grade_level'  => $this->filled('grade_level') ? trim((string) $this->input('grade_level')) : ($existing?->grade_level ?? null),
            'predicate'    => $this->filled('predicate') ? trim((string) $this->input('predicate')) : ($existing?->predicate ?? '-'),
            'description'  => trim((string) $this->input('description')),
            'is_active'    => $this->has('is_active') ? $this->boolean('is_active') : ($existing?->is_active ?? true),
        ]);
    }

    public function rules(): array
    {
        return [
            'semester_id'  => ['required', 'uuid', Rule::exists('core_semesters', 'id')],
            'subdimension' => ['required', 'string', 'max:255'],
            'grade_level'  => ['nullable', 'string', 'max:10'],
            'predicate'    => ['required', 'string', 'max:255'],
            'description'  => ['required', 'string', 'max:2000'],
            'is_active'    => ['boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'semester_id'  => 'semester',
            'subdimension' => 'judul/aspek kokurikuler',
            'grade_level'  => 'tingkat kelas',
            'predicate'    => 'predikat',
            'description'  => 'deskripsi capaian',
        ];
    }

    public function messages(): array
    {
        return [
            'semester_id.required'  => 'Semester aktif belum ditentukan.',
            'subdimension.required' => 'Judul/aspek kokurikuler wajib diisi.',
            'description.required'  => 'Deskripsi capaian kokurikuler wajib diisi.',
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        if (! $this->header('HX-Request')) {
            parent::failedValidation($validator);

            return;
        }

        $bound = $this->route('cocurricularOutcome');
        $item = $bound instanceof CocurricularOutcome ? $bound : new CocurricularOutcome();
        $item->fill($this->only(['semester_id', 'subdimension', 'grade_level', 'predicate', 'description', 'is_active']));

        $errors = (new ViewErrorBag())->put('default', $validator->errors());

        throw new HttpResponseException(
            response()
                ->view('pages.academics.outcomes.cocurriculars._modal-form', [
                    'cocurricularOutcome' => $item,
                    'errors'              => $errors,
                ])
                ->withHeaders(['HX-Retarget' => '#modal-container', 'HX-Reswap' => 'innerHTML'])
        );
    }
}
