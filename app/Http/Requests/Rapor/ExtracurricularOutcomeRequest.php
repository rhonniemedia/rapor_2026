<?php

namespace App\Http\Requests\Rapor;

use App\Models\Rapor\Extracurricular;
use App\Models\Rapor\ExtracurricularOutcome;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\ViewErrorBag;
use Illuminate\Validation\Rule;

class ExtracurricularOutcomeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'extracurricular_id' => trim((string) $this->input('extracurricular_id')),
            'description' => trim((string) $this->input('description')),
        ]);
    }

    public function rules(): array
    {
        return [
            'extracurricular_id' => [
                'required',
                'string',
                Rule::exists('rapor_extracurriculars', 'id')->where('status', Extracurricular::STATUS_ACTIVE),
            ],
            'description' => ['required', 'string', 'max:2000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'extracurricular_id' => 'ekstrakurikuler',
            'description' => 'deskripsi capaian',
        ];
    }

    public function messages(): array
    {
        return [
            'extracurricular_id.required' => 'Ekstrakurikuler wajib dipilih.',
            'extracurricular_id.exists' => 'Ekstrakurikuler tidak valid atau sudah arsip.',
            'description.required' => 'Deskripsi capaian ekstrakurikuler wajib diisi.',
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
        $item->fill($this->only(['extracurricular_id', 'description']));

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
                    'errors' => $errors,
                ])
                ->withHeaders(['HX-Retarget' => '#modal-container', 'HX-Reswap' => 'innerHTML'])
        );
    }
}
