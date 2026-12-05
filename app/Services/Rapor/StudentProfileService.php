<?php

namespace App\Services\Rapor;

use App\Models\Guardian;
use App\Models\GuardianVault;
use App\Models\Rapor\StudentChangeLog;
use App\Models\Student;
use App\Models\StudentVault;
use App\Models\User;
use App\Traits\HasBlindIndex;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Satu-satunya pintu untuk MENULIS data siswa dan orang tua dari e-rapor.
 *
 * - Hanya kolom yang diizinkan yang disentuh (lihat method di bawah).
 * - Semua kolom *_hash ditulis lewat blindIndexHash() (HMAC-SHA256 + app.key), sama dengan PINTAR.
 * - Setiap perubahan dicatat di rapor_student_change_logs (nilai lama dan baru, terenkripsi).
 * - Otorisasi (siapa boleh) TIDAK di sini: dilakukan di controller lewat StudentPolicy.
 */
class StudentProfileService
{
    use HasBlindIndex;

    /**
     * Data pribadi: agama, anak ke, telepon, dan alamat.
     *
     * @return array{changed: bool, changes: array<string, array{0: mixed, 1: mixed}>}
     */
    public function updatePersonal(Student $student, array $data, User $actor): array
    {
        return DB::transaction(function () use ($student, $data, $actor) {
            $student = Student::query()->lockForUpdate()->findOrFail($student->id);
            $vault = StudentVault::query()->where('student_id', $student->id)->lockForUpdate()->first();

            if (! $vault) {
                throw new RuntimeException('Data pribadi siswa ini belum tersedia di database akademik, sehingga belum dapat diubah.');
            }

            $changes = [];

            // acd_students
            $childOrder = $this->blank($data['child_order'] ?? null);
            $this->assign($student, 'child_order', $childOrder === null ? null : (int) $childOrder, $changes);

            // acd_students_vault: agama selalu nilai enum Religion, hash dari nilai enum tersimpan.
            $this->assignHashed($vault, 'religion', $this->canonicalReligion($data['religion'] ?? null), $changes);
            $this->assignHashed($vault, 'phone_number', $data['phone_number'] ?? null, $changes);
            $this->assignHashed($vault, 'district', $data['district'] ?? null, $changes);

            foreach (['address', 'rt', 'rw', 'village', 'regency', 'province', 'postal_code'] as $field) {
                $this->assign($vault, "{$field}_encrypted", $data[$field] ?? null, $changes, $field);
            }

            if ($changes === []) {
                return ['changed' => false, 'changes' => []];
            }

            $student->save();
            $vault->save();

            $this->log($student, $actor, 'student', $student->id, 'update', $changes);

            return ['changed' => true, 'changes' => $changes];
        });
    }

    /**
     * Simpan (buat atau ubah) satu orang tua / wali. Satu siswa hanya punya satu data per relasi.
     *
     * @return array{changed: bool, created: bool, guardian: Guardian}
     */
    public function saveGuardian(Student $student, string $relationship, array $data, User $actor): array
    {
        return DB::transaction(function () use ($student, $relationship, $data, $actor) {
            $guardian = Guardian::query()
                ->where('student_id', $student->id)->where('relationship', $relationship)
                ->lockForUpdate()->first();

            $created = $guardian === null;
            $guardian ??= new Guardian(['student_id' => $student->id, 'relationship' => $relationship]);
            $vault = ($created ? null : $guardian->vault) ?? new GuardianVault();

            $changes = [];

            foreach (['name', 'living_status', 'birth_year', 'occupation', 'education', 'income_range'] as $field) {
                $this->assign($guardian, $field, $data[$field] ?? null, $changes);
            }

            $this->assignHashed($vault, 'nik', $data['nik'] ?? null, $changes);
            $this->assignHashed($vault, 'phone_number', $data['phone_number'] ?? null, $changes);
            $this->assign($vault, 'address_encrypted', $data['address'] ?? null, $changes, 'address');

            if (! $created && $changes === []) {
                return ['changed' => false, 'created' => false, 'guardian' => $guardian];
            }

            $guardian->save();

            if ($vault->isDirty()) {
                $vault->guardian_id = $guardian->id;
                $vault->save();
            }

            $this->log($student, $actor, 'guardian', $guardian->id, $created ? 'create' : 'update', $changes);

            return ['changed' => true, 'created' => $created, 'guardian' => $guardian];
        });
    }

    /** Hapus wali. Ayah dan ibu tidak boleh dihapus (hanya relasi 'guardian'). */
    public function deleteGuardian(Student $student, Guardian $guardian, User $actor): void
    {
        if ($guardian->relationship !== Guardian::GUARDIAN || (string) $guardian->student_id !== (string) $student->id) {
            throw new RuntimeException('Hanya data wali yang dapat dihapus.');
        }

        DB::transaction(function () use ($student, $guardian, $actor) {
            $guardian->load('vault');

            $snapshot = [
                'name'          => [$guardian->name, null],
                'living_status' => [$guardian->living_status, null],
                'birth_year'    => [$guardian->birth_year, null],
                'occupation'    => [$guardian->occupation, null],
                'education'     => [$guardian->education, null],
                'income_range'  => [$guardian->income_range, null],
                'nik'           => [$guardian->vault?->nik_encrypted, null],
                'phone_number'  => [$guardian->vault?->phone_number_encrypted, null],
                'address'       => [$guardian->vault?->address_encrypted, null],
            ];

            $id = $guardian->id;
            $guardian->delete(); // acd_guardians_vault ikut terhapus (cascade)

            $this->log($student, $actor, 'guardian', $id, 'delete', $snapshot);
        });
    }

    /* ------------------------------------------------------------------ */

    /** Set atribut bila nilainya berubah; catat (lama, baru). Mengembalikan true bila berubah. */
    private function assign(Model $model, string $attribute, mixed $new, array &$changes, ?string $label = null): bool
    {
        $new = $this->blank($new);
        $old = $this->blank($model->getAttribute($attribute));

        if (($old === null ? null : (string) $old) === ($new === null ? null : (string) $new)) {
            return false;
        }

        $model->setAttribute($attribute, $new);
        $changes[$label ?? $attribute] = [$old, $new];

        return true;
    }

    /** Seperti assign(), dan menulis ulang kolom {field}_hash lewat blindIndexHash() bila nilainya berubah. */
    private function assignHashed(Model $vault, string $field, mixed $new, array &$changes): void
    {
        $new = $this->blank($new);

        if ($this->assign($vault, "{$field}_encrypted", $new, $changes, $field)) {
            $vault->setAttribute("{$field}_hash", $new === null ? null : $this->blindIndexHash((string) $new));
        }
    }

    private function blank(mixed $value): mixed
    {
        if (is_string($value)) {
            $value = trim($value);
        }

        return $value === '' ? null : $value;
    }

    private function log(Student $student, User $actor, string $entity, string $entityId, string $action, array $changes): void
    {
        StudentChangeLog::create([
            'student_id' => $student->id,
            'user_id'    => $actor->id,
            'entity'     => $entity,
            'entity_id'  => $entityId,
            'action'     => $action,
            'changes'    => $changes,
            'ip_address' => request()->ip(),
        ]);
    }
}
