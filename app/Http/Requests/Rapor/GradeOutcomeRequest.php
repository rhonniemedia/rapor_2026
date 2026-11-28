<?php

namespace App\Http\Requests\Rapor;

use App\Models\Rapor\GradeOutcome;
use App\Models\Rapor\Subject;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\ViewErrorBag;
use Illuminate\Validation\Rule;

class GradeOutcomeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'subject_id' => trim((string) $this->input('subject_id')),
            'description' => trim((string) $this->input('description')),
        ]);
    }

    public function rules(): array
    {
        return [
            'subject_id' => [
                'required',
                'string',
                Rule::exists('rapor_subjects', 'id')->where('status', Subject::STATUS_ACTIVE),
            ],
            'description' => ['required', 'string', 'max:2000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'subject_id' => 'mata pelajaran',
            'description' => 'deskripsi capaian',
        ];
    }

    public function messages(): array
    {
        return [
            'subject_id.required' => 'Mata pelajaran wajib dipilih.',
            'subject_id.exists' => 'Mata pelajaran tidak valid atau sudah nonaktif.',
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
        $item->fill($this->only(['subject_id', 'description']));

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
                    'gradeOutcome' => $item,
                    'subjectOptions' => $subjectOptions,
                    'errors' => $errors,
                ])
                ->withHeaders(['HX-Retarget' => '#modal-container', 'HX-Reswap' => 'innerHTML'])
        );
    }
}
