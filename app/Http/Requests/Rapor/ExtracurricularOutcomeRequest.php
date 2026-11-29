<?php

namespace App\Http\Requests\Rapor;

use App\Models\Rapor\Extracurricular;
use App\Models\Rapor\ExtracurricularOutcome;
use App\Services\AcademicPeriod;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\ViewErrorBag;
use Illuminate\Validation\Rule;

class ExtracurricularOutcomeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return filled(app(AcademicPeriod::class)->currentId());
    }

    protected function prepareForValidation(): void
    {
        $bound = $this->route('extracurricularOutcome');
        $existing = $bound instanceof ExtracurricularOutcome ? $bound : null;

        $this->merge([
            'semester_id'        => $existing?->semester_id ?? app(AcademicPeriod::class)->currentId(),
            'extracurricular_id' => trim((string) $this->input('extracurricular_id')),
            'predicate'          => $this->filled('predicate') ? trim((string) $this->input('predicate')) : ($existing?->predicate ?? '-'),
            'description'        => trim((string) $this->input('description')),
            'use_placeholder'    => $this->has('use_placeholder') ? $this->boolean('use_placeholder') : ($existing?->use_placeholder ?? false),
            'is_active'          => $this->has('is_active') ? $this->boolean('is_active') : ($existing?->is_active ?? true),
        ]);
    }

    public function rules(): array
    {
        return [
            'semester_id' => ['required', 'uuid', Rule::exists('core_semesters', 'id')],
            'extracurricular_id' => [
                'required',
                'string',
                Rule::exists('rapor_extracurriculars', 'id')->where('status', Extracurricular::STATUS_ACTIVE),
            ],
            'predicate'       => ['required', 'string', 'max:100'],
            'description'     => ['required', 'string', 'max:2000'],
            'use_placeholder' => ['boolean'],
            'is_active'       => ['boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'semester_id'        => 'semester',
            'extracurricular_id' => 'ekstrakurikuler',
            'predicate'          => 'predikat',
            'description'        => 'deskripsi capaian',
        ];
    }

    public function messages(): array
    {
        return [
            'semester_id.required'        => 'Semester aktif belum ditentukan.',
            'extracurricular_id.required' => 'Ekstrakurikuler wajib dipilih.',
            'extracurricular_id.exists'   => 'Ekstrakurikuler tidak valid atau sudah arsip.',
            'description.required'        => 'Deskripsi capaian ekstrakurikuler wajib diisi.',
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        if (! $this->header('HX-Request')) {
            parent::failedValidation($validator);

            return;
        }

        $bound = $this->route('extracurricularOutcome');
        $item = $bound instanceof ExtracurricularOutcome ? $bound : new ExtracurricularOutcome();
        $item->fill($this->only(['semester_id', 'extracurricular_id', 'predicate', 'description', 'use_placeholder', 'is_active']));

        $errors = (new ViewErrorBag())->put('default', $validator->errors());

        $extraOptions = Extracurricular::query()
            ->where('status', Extracurricular::STATUS_ACTIVE)
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn($e) => ['value' => (string) $e->id, 'label' => (string) $e->name])
            ->values()
            ->all();

        throw new HttpResponseException(
            response()
                ->view('pages.academics.outcomes.extracurriculars._modal-form', [
                    'extracurricularOutcome' => $item,
                    'extracurricularOptions' => $extraOptions,
                    'errors'                 => $errors,
                ])
                ->withHeaders(['HX-Retarget' => '#modal-container', 'HX-Reswap' => 'innerHTML'])
        );
    }
}
