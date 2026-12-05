<?php

namespace App\Http\Controllers\Classes\Classes;

use App\Enums\Student\Education;
use App\Enums\Student\FamilyRelation;
use App\Enums\Student\Income;
use App\Enums\Student\Profession;
use App\Enums\Student\Religion;
use App\Http\Controllers\Controller;
use App\Models\Guardian;
use App\Models\Student;
use App\Services\Rapor\StudentProfileService;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Illuminate\Validation\Rule;
use RuntimeException;

/**
 * Detail, ubah data pribadi, dan kelola orang tua/wali siswa (modal HTMX).
 *
 * Dipakai di halaman Rombongan Belajar (admin) dan Kelas Binaan (wali kelas). Otorisasi per siswa lewat
 * StudentPolicy: admin semua siswa, wali kelas hanya siswa rombelnya. Penulisan hanya lewat StudentProfileService.
 *
 * Modal orang tua/wali: satu modal dengan tab Ayah/Ibu/Wali dan satu tombol Simpan di footer untuk
 * ketiganya (saveGuardians). Hapus wali memakai konfirmasi di dalam tab Wali (destroyGuardian);
 * setelah hapus atau validasi gagal hanya #guardian-form yang diganti, modal tidak dibuka ulang.
 */
class StudentProfileController extends Controller
{
    private const VIEW = 'pages.classes.classes.show.partials';

    private const GUARDIAN_FIELDS = [
        'name',
        'living_status',
        'birth_year',
        'occupation',
        'education',
        'income_range',
        'nik',
        'phone_number',
        'address',
    ];

    public function __construct(private readonly StudentProfileService $profiles) {}

    /* ============================== DETAIL ============================== */

    public function show(Student $student)
    {
        Gate::authorize('view', $student);

        $student->load('vault');

        return view(self::VIEW . '._modal-detail', [
            'student'   => $student,
            'guardians' => $this->guardiansOf($student),
        ]);
    }

    /* ========================== DATA PRIBADI ============================ */

    public function editPersonal(Student $student)
    {
        Gate::authorize('update', $student);

        return $this->personalModal($student);
    }

    public function updatePersonal(Request $request, Student $student)
    {
        Gate::authorize('update', $student);

        $input = $this->normalize($request->only([
            'religion',
            'child_order',
            'phone_number',
            'address',
            'rt',
            'rw',
            'village',
            'district',
            'regency',
            'province',
            'postal_code',
        ]));

        $validator = Validator::make($input, [
            'religion'     => ['nullable', Rule::enum(Religion::class)],
            'child_order'  => ['nullable', 'integer', 'min:1', 'max:30'],
            'phone_number' => ['nullable', 'regex:/^\+?[0-9]{8,15}$/'],
            'address'      => ['nullable', 'string', 'max:500'],
            'rt'           => ['nullable', 'regex:/^[0-9]{1,3}$/'],
            'rw'           => ['nullable', 'regex:/^[0-9]{1,3}$/'],
            'village'      => ['nullable', 'string', 'max:100'],
            'district'     => ['nullable', 'string', 'max:100'],
            'regency'      => ['nullable', 'string', 'max:100'],
            'province'     => ['nullable', 'string', 'max:100'],
            'postal_code'  => ['nullable', 'digits:5'],
        ], $this->messages(), $this->attributes());

        if ($validator->fails()) {
            return $this->personalModal($student, $input, $validator->errors());
        }

        try {
            $result = $this->profiles->updatePersonal($student, $validator->validated(), $request->user());
        } catch (RuntimeException $e) {
            return $this->errorResponse($e->getMessage());
        }

        return response('', 200)->withHeaders(
            ['HX-Reswap' => 'none'] + $this->notify(
                $result['changed'] ? 'Data pribadi peserta didik berhasil diperbarui.' : 'Tidak ada perubahan data.',
                'success',
                true
            )
        );
    }

    /* ============================ ORANG TUA ============================= */

    /** Modal tab ayah, ibu, wali. */
    public function guardians(Student $student)
    {
        Gate::authorize('update', $student);

        return $this->guardiansModal($student);
    }

    /**
     * Simpan ayah, ibu, dan wali sekaligus (satu tombol Simpan).
     * Relasi diproses bila sudah tersimpan sebelumnya atau ada isian (selain Status); relasi kosong dilewati,
     * jadi wali boleh dibiarkan kosong. Semua disimpan dalam satu transaksi.
     */
    public function saveGuardians(Request $request, Student $student)
    {
        Gate::authorize('update', $student);

        $existing = $this->guardiansOf($student);

        $input = [];    // semua relasi, untuk mengisi ulang form bila validasi gagal
        $present = [];  // relasi yang divalidasi dan disimpan

        foreach (FamilyRelation::cases() as $rel) {
            $raw = Arr::only((array) $request->input("guardians.{$rel->value}", []), self::GUARDIAN_FIELDS);
            $data = $this->normalize(array_merge(array_fill_keys(self::GUARDIAN_FIELDS, null), $raw));
            $input[$rel->value] = $data;

            $hasData = collect($data)->except('living_status')->contains(fn($v) => filled($v));

            if ($existing->has($rel->value) || $hasData) {
                $present[] = $rel;
            }
        }

        $rules = [];
        $attributes = [];
        $labels = $this->attributes();

        foreach ($present as $rel) {
            foreach ($this->guardianRules() as $field => $rule) {
                $key = "guardians.{$rel->value}.{$field}";
                $rules[$key] = $rule;
                $attributes[$key] = $labels[$field] . ' ' . $rel->label();
            }
        }

        $validator = Validator::make(['guardians' => $input], $rules, $this->messages(), $attributes);

        if ($validator->fails()) {
            // Buka tab pertama yang bermasalah; semua input tetap terisi.
            return $this->guardiansModal($student, $this->firstErrorRelation($validator->errors()), $input, $validator->errors());
        }

        $data = $validator->validated()['guardians'] ?? [];

        try {
            $changed = DB::transaction(function () use ($present, $data, $student, $request) {
                $changed = false;

                foreach ($present as $rel) {
                    $result = $this->profiles->saveGuardian($student, $rel->value, $data[$rel->value], $request->user());
                    $changed = $changed || $result['created'] || $result['changed'];
                }

                return $changed;
            });
        } catch (RuntimeException $e) {
            return $this->errorResponse($e->getMessage());
        }

        return response('', 200)->withHeaders(
            ['HX-Reswap' => 'none'] + $this->notify(
                $changed ? 'Data orang tua/wali berhasil disimpan.' : 'Tidak ada perubahan data.',
                'success',
                true
            )
        );
    }

    public function destroyGuardian(Request $request, Student $student, Guardian $guardian)
    {
        Gate::authorize('update', $student);
        $this->assertDeletableGuardian($student, $guardian);

        $name = $guardian->name;

        try {
            $this->profiles->deleteGuardian($student, $guardian, $request->user());
        } catch (RuntimeException $e) {
            return $this->errorResponse($e->getMessage());
        }

        // Notifikasi sukses ditampilkan sebagai alert di tab Wali (bukan toast).
        return $this->guardiansModal($student, FamilyRelation::WALI->value, null, null, $name);
    }

    /* ============================ HELPERS ============================== */

    private function assertDeletableGuardian(Student $student, Guardian $guardian): void
    {
        abort_unless((string) $guardian->student_id === (string) $student->id, 404);
        abort_unless($guardian->relationship === Guardian::GUARDIAN, 404); // ayah dan ibu tidak dapat dihapus
    }

    /** @return array<string, array<int, mixed>> */
    private function guardianRules(): array
    {
        return [
            'name'          => ['required', 'string', 'max:255'],
            'living_status' => ['required', Rule::in(['alive', 'deceased'])],
            'birth_year'    => ['nullable', 'digits:4', 'integer', 'between:1900,' . date('Y')],
            'occupation'    => ['nullable', Rule::enum(Profession::class)],
            'education'     => ['nullable', Rule::enum(Education::class)],
            'income_range'  => ['nullable', Rule::enum(Income::class)],
            'nik'           => ['nullable', 'digits:16'],
            'phone_number'  => ['nullable', 'regex:/^\+?[0-9]{8,15}$/'],
            'address'       => ['nullable', 'string', 'max:500'],
        ];
    }

    private function firstErrorRelation(MessageBag $errors): ?string
    {
        foreach (FamilyRelation::cases() as $rel) {
            foreach ($errors->keys() as $key) {
                if (str_starts_with($key, "guardians.{$rel->value}.")) {
                    return $rel->value;
                }
            }
        }

        return null;
    }

    private function guardiansOf(Student $student): Collection
    {
        return Guardian::query()->with('vault')->where('student_id', $student->id)->get()->keyBy('relationship');
    }

    private function personalModal(Student $student, ?array $input = null, ?MessageBag $errors = null)
    {
        $student->load('vault');

        return response()->view(self::VIEW . '._modal-personal', [
            'student'         => $student,
            'input'           => $input,
            'errors'          => (new ViewErrorBag())->put('default', $errors ?? new MessageBag()),
            'religionOptions' => $this->options(Religion::cases(), '-- Pilih Agama --'),
        ]);
    }

    /**
     * Modal tab ayah/ibu/wali.
     * $activeRelation = tab yang terbuka; $input dan $errors terisi hanya saat validasi gagal.
     */
    private function guardiansModal(
        Student $student,
        ?string $activeRelation = null,
        ?array $input = null,   // [relasi => [field => nilai]]
        ?MessageBag $errors = null,
        ?string $deletedGuardianName = null  // terisi hanya setelah wali berhasil dihapus
    ) {
        $student->loadMissing('vault');

        return response()->view(self::VIEW . '._modal-guardians', [
            'student'           => $student,
            'guardians'         => $this->guardiansOf($student),
            'activeRelation'    => $activeRelation,
            'deletedGuardianName' => $deletedGuardianName,
            'input'             => $input,
            'errors'            => (new ViewErrorBag())->put('default', $errors ?? new MessageBag()),
            'livingOptions'     => [['value' => 'alive', 'label' => 'Masih Hidup'], ['value' => 'deceased', 'label' => 'Sudah Meninggal']],
            'occupationOptions' => $this->options(Profession::cases(), '-- Pilih Pekerjaan --'),
            'educationOptions'  => $this->options(Education::cases(), '-- Pilih Pendidikan --'),
            'incomeOptions'     => $this->options(Income::cases(), '-- Pilih Penghasilan --'),
        ]);
    }

    /**
     * @param  array<int, Education|Income|Profession|Religion|FamilyRelation>  $cases
     */
    private function options(array $cases, string $placeholder): array
    {
        return collect($cases)
            ->map(fn($c) => ['value' => $c->value, 'label' => $c->label()])
            ->prepend(['value' => '', 'label' => $placeholder])
            ->values()
            ->all();
    }

    /** Rapikan input: telepon hanya angka dan "+", NIK tanpa spasi/titik/strip, string kosong menjadi null. */
    private function normalize(array $input): array
    {
        if (isset($input['phone_number'])) {
            $input['phone_number'] = preg_replace('/[^\d+]/', '', (string) $input['phone_number']);
        }

        if (isset($input['nik'])) {
            $input['nik'] = preg_replace('/[\s.\-]/', '', (string) $input['nik']);
        }

        return array_map(fn($v) => is_string($v) && trim($v) === '' ? null : (is_string($v) ? trim($v) : $v), $input);
    }

    private function messages(): array
    {
        return [
            'required'        => ':attribute wajib diisi.',
            'integer'         => ':attribute harus berupa angka.',
            'digits'          => ':attribute harus :digits digit angka.',
            'regex'           => 'Format :attribute tidak valid.',
            'enum'            => ':attribute tidak valid.',
            'in'              => ':attribute tidak valid.',
            'max.string'      => ':attribute maksimal :max karakter.',
            'max.numeric'     => ':attribute maksimal :max.',
            'min.numeric'     => ':attribute minimal :min.',
            'between.numeric' => ':attribute harus antara :min dan :max.',
        ];
    }

    private function attributes(): array
    {
        return [
            'religion'      => 'Agama',
            'child_order'   => 'Anak ke',
            'phone_number'  => 'Nomor telepon',
            'address'       => 'Alamat',
            'rt'            => 'RT',
            'rw'            => 'RW',
            'village'       => 'Kelurahan/Desa',
            'district'      => 'Kecamatan',
            'regency'       => 'Kabupaten/Kota',
            'province'      => 'Provinsi',
            'postal_code'   => 'Kode pos',
            'name'          => 'Nama',
            'living_status' => 'Status',
            'birth_year'    => 'Tahun lahir',
            'occupation'    => 'Pekerjaan',
            'education'     => 'Pendidikan',
            'income_range'  => 'Penghasilan',
            'nik'           => 'NIK',
        ];
    }

    private function errorResponse(string $message)
    {
        return response('', 200)->withHeaders(['HX-Reswap' => 'none'] + $this->notify($message, 'error', false));
    }

    private function notify(string $message, string $type = 'success', bool $closeModal = true): array
    {
        $events = [
            'showAlert' => [
                'type'    => $type,
                'title'   => $type === 'success' ? 'Berhasil' : 'Gagal',
                'message' => $message,
            ],
        ];

        if ($closeModal) {
            $events['close-modal'] = true;
        }

        return ['HX-Trigger' => json_encode($events)];
    }
}
