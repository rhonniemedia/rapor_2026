<?php

namespace App\Http\Requests\Rapor;

use App\Models\Rapor\CocurricularOutcome;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\ViewErrorBag;

class CocurricularOutcomeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => trim((string) $this->input('name')),
            'description' => trim((string) $this->input('description')),
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:2000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'judul/aspek kokurikuler',
            'description' => 'deskripsi capaian',
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Judul/aspek kokurikuler wajib diisi.',
            'description.required' => 'Deskripsi capaian kokurikuler wajib diisi.',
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
        $item->fill($this->only(['name', 'description']));

        $errors = (new ViewErrorBag())->put('default', $validator->errors());

        throw new HttpResponseException(
            response()
                ->view('pages.academics.outcomes.cocurriculars._modal-form', [
                    'cocurricularOutcome' => $item,
                    'errors' => $errors,
                ])
                ->withHeaders(['HX-Retarget' => '#modal-container', 'HX-Reswap' => 'innerHTML'])
        );
    }
}
