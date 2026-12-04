<?php

namespace App\Http\Requests\Rapor;

use App\Models\CoreSemester;
use App\Models\Rapor\ReportSetting;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\ViewErrorBag;
use Illuminate\Validation\Rule;

class ReportSettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    private function boundSetting(): ?ReportSetting
    {
        $bound = $this->route('setting');

        return $bound instanceof ReportSetting ? $bound : null;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'semester_id'         => trim((string) $this->input('semester_id')),
            'headmaster_staff_id' => trim((string) $this->input('headmaster_staff_id')),
            'report_date'         => trim((string) $this->input('report_date')),
        ]);
    }

    public function rules(): array
    {
        $rules = [
            'headmaster_staff_id' => ['required', 'string', Rule::exists('staff_data', 'id')],
            'report_date'         => ['required', 'date_format:Y-m-d'],
        ];

        // Semester hanya ditentukan saat membuat. Saat edit, semester dikunci.
        if (! $this->boundSetting()) {
            $rules['semester_id'] = [
                'required',
                'string',
                Rule::exists('core_semesters', 'id'),
                Rule::unique('rapor_settings', 'semester_id'),
            ];
        }

        return $rules;
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($validator->errors()->has('report_date') || $validator->errors()->has('semester_id')) {
                return;
            }

            $semesterId = $this->boundSetting()?->semester_id ?? $this->input('semester_id');
            $semester = CoreSemester::find($semesterId);

            if (! $semester || ! $semester->start_date || ! $semester->end_date) {
                return;
            }

            $date = \Illuminate\Support\Carbon::parse($this->input('report_date'))->startOfDay();

            if ($date->lt($semester->start_date->copy()->startOfDay()) || $date->gt($semester->end_date->copy()->startOfDay())) {
                $validator->errors()->add(
                    'report_date',
                    'Tanggal rapor harus berada dalam rentang semester ('
                        . $semester->start_date->format('d-m-Y') . ' s.d. ' . $semester->end_date->format('d-m-Y') . ').'
                );
            }
        });
    }

    public function attributes(): array
    {
        return [
            'semester_id'         => 'semester',
            'headmaster_staff_id' => 'kepala sekolah',
            'report_date'         => 'tanggal rapor',
        ];
    }

    public function messages(): array
    {
        return [
            'semester_id.required'         => 'Semester wajib dipilih.',
            'semester_id.exists'           => 'Semester tidak valid.',
            'semester_id.unique'           => 'Semester ini sudah memiliki pengaturan rapor.',
            'headmaster_staff_id.required' => 'Kepala sekolah wajib dipilih.',
            'headmaster_staff_id.exists'   => 'Kepala sekolah tidak valid.',
            'report_date.required'         => 'Tanggal rapor wajib diisi.',
            'report_date.date_format'      => 'Format tanggal rapor tidak valid.',
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        if (! $this->header('HX-Request')) {
            parent::failedValidation($validator);

            return;
        }

        $bound = $this->boundSetting();
        $item = $bound ?? new ReportSetting();
        $item->fill($this->only(['semester_id', 'headmaster_staff_id', 'report_date']));

        $errors = (new ViewErrorBag())->put('default', $validator->errors());

        throw new HttpResponseException(
            response()
                ->view('pages.reports.settings.partials._modal-form', [
                    'setting'           => $item,
                    'semesterOptions'   => ReportSetting::semesterOptions($bound?->semester_id),
                    'headmasterOptions' => ReportSetting::headmasterOptions($item->headmaster_staff_id ?: null),
                    'errors'            => $errors,
                ])
                ->withHeaders(['HX-Retarget' => '#modal-container', 'HX-Reswap' => 'innerHTML'])
        );
    }
}
