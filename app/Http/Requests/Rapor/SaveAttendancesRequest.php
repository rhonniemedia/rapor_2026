<?php

namespace App\Http\Requests\Rapor;

use Illuminate\Foundation\Http\FormRequest;

class SaveAttendancesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $normalized = collect($this->input('attendances', []))
            ->map(function ($row) {
                if (! is_array($row)) {
                    return null;
                }

                $sick = trim((string) ($row['sick_count'] ?? ''));
                $permission = trim((string) ($row['permission_count'] ?? ''));
                $unexcused = trim((string) ($row['unexcused_count'] ?? ''));

                if ($sick === '' && $permission === '' && $unexcused === '') {
                    return null;
                }

                return [
                    'sick_count'       => $sick === '' ? 0 : $sick,
                    'permission_count' => $permission === '' ? 0 : $permission,
                    'unexcused_count'  => $unexcused === '' ? 0 : $unexcused,
                ];
            })
            ->filter()
            ->all();

        $this->merge([
            'attendances' => $normalized,
        ]);
    }

    public function rules(): array
    {
        return [
            'class_group_id'                 => ['required', 'uuid'],
            'attendances'                    => ['nullable', 'array'],
            'attendances.*.sick_count'       => ['required', 'integer', 'min:0', 'max:366'],
            'attendances.*.permission_count' => ['required', 'integer', 'min:0', 'max:366'],
            'attendances.*.unexcused_count'  => ['required', 'integer', 'min:0', 'max:366'],
        ];
    }

    public function messages(): array
    {
        return [
            'class_group_id.required'                 => 'Rombongan belajar wajib dipilih.',
            'attendances.*.sick_count.integer'        => 'Jumlah sakit harus berupa angka bulat.',
            'attendances.*.sick_count.min'            => 'Jumlah sakit minimal 0 hari.',
            'attendances.*.sick_count.max'            => 'Jumlah sakit maksimal 366 hari.',
            'attendances.*.permission_count.integer'  => 'Jumlah izin harus berupa angka bulat.',
            'attendances.*.permission_count.min'      => 'Jumlah izin minimal 0 hari.',
            'attendances.*.permission_count.max'      => 'Jumlah izin maksimal 366 hari.',
            'attendances.*.unexcused_count.integer'   => 'Jumlah tanpa keterangan harus berupa angka bulat.',
            'attendances.*.unexcused_count.min'       => 'Jumlah tanpa keterangan minimal 0 hari.',
            'attendances.*.unexcused_count.max'       => 'Jumlah tanpa keterangan maksimal 366 hari.',
        ];
    }
}
