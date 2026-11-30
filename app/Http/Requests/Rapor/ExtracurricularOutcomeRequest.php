<?php

namespace App\Http\Requests\Rapor;

use App\Http\Controllers\Academics\Outcomes\ExtracurricularOutcomeController;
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

        $staffId = trim((string) $this->input('staff_id'));
        $rawTemplates = (array) $this->input('templates', []);
        $normalizedTemplates = [];

        foreach (ExtracurricularOutcome::PREDICATES as $predicate) {
            $row = (array) ($rawTemplates[$predicate] ?? []);
            $normalizedTemplates[$predicate] = [
                'description' => trim((string) ($row['description'] ?? '')),
            ];
        }

        $this->merge([
            'semester_id'        => $existing?->semester_id ?? app(AcademicPeriod::class)->currentId(),
            'extracurricular_id' => $existing ? (string) $existing->extracurricular_id : trim((string) $this->input('extracurricular_id')),
            'staff_id'           => $staffId !== '' ? $staffId : null,
            'templates'          => $normalizedTemplates,
        ]);
    }

    public function rules(): array
    {
        $bound = $this->route('extracurricularOutcome');
        $isEdit = $bound instanceof ExtracurricularOutcome && $bound->exists;
        $semesterId = $this->input('semester_id');

        $rules = [
            'semester_id' => ['required', 'uuid', Rule::exists('core_semesters', 'id')],
            'extracurricular_id' => [
                'required',
                'string',
                Rule::exists('rapor_extracurriculars', 'id')->where('status', Extracurricular::STATUS_ACTIVE),
            ],
            'staff_id'  => ['nullable', 'string', Rule::exists('staff_data', 'id')],
            'templates' => ['required', 'array'],
        ];

        if (! $isEdit) {
            $rules['extracurricular_id'][] = Rule::unique('rapor_extracurricular_description_templates', 'extracurricular_id')
                ->where(fn($q) => $q->where('semester_id', $semesterId));
        }

        foreach (ExtracurricularOutcome::PREDICATES as $p) {
            $rules["templates.{$p}.description"] = ['required', 'string', 'max:2000'];
        }

        return $rules;
    }

    public function attributes(): array
    {
        $attrs = [
            'semester_id'        => 'semester',
            'extracurricular_id' => 'ekstrakurikuler',
            'staff_id'           => 'pembina',
        ];

        foreach (ExtracurricularOutcome::PREDICATES as $p) {
            $attrs["templates.{$p}.description"] = "deskripsi predikat {$p}";
        }

        return $attrs;
    }

    public function messages(): array
    {
        $messages = [
            'semester_id.required'        => 'Semester aktif belum ditentukan.',
            'extracurricular_id.required' => 'Ekstrakurikuler wajib dipilih.',
            'extracurricular_id.exists'   => 'Ekstrakurikuler tidak valid atau sudah arsip.',
            'extracurricular_id.unique'   => 'Template capaian untuk ekstrakurikuler ini sudah ada pada semester aktif.',
            'staff_id.exists'             => 'Pembina tidak ditemukan pada data pegawai.',
        ];

        foreach (ExtracurricularOutcome::PREDICATES as $p) {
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

        $bound = $this->route('extracurricularOutcome');
        $item = $bound instanceof ExtracurricularOutcome ? $bound : new ExtracurricularOutcome();
        $item->fill($this->only(['semester_id', 'extracurricular_id']));

        $errors = (new ViewErrorBag())->put('default', $validator->errors());

        throw new HttpResponseException(
            response()
                ->view('pages.academics.outcomes.extracurriculars._modal-form', [
                    'extracurricularOutcome' => $item,
                    'extracurricularOptions' => ExtracurricularOutcomeController::activeExtracurricularOptions(),
                    'staffOptions'           => ExtracurricularOutcomeController::staffOptions(),
                    'selectedStaffId'        => $this->input('staff_id'),
                    'templatesPayload'       => $this->input('templates', ExtracurricularOutcome::defaultTemplatesPayload()),
                    'errors'                 => $errors,
                ])
                ->withHeaders(['HX-Retarget' => '#modal-container', 'HX-Reswap' => 'innerHTML'])
        );
    }
}
