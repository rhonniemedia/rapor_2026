<?php

namespace App\Policies;

use App\Models\Student;
use App\Models\User;
use App\Services\AcademicPeriod;
use App\Services\Rapor\ClassContext;
use App\Services\Rapor\RaporAccess;

/**
 * Hak atas satu siswa.
 * - Admin / superadmin: semua siswa.
 * - Wali kelas: siswa yang rombel efektifnya (pada semester yang sedang dipilih) adalah rombel perwaliannya.
 * - Guru mapel: tidak ada.
 */
class StudentPolicy
{
    public function __construct(
        private RaporAccess $access,
        private ClassContext $context,
        private AcademicPeriod $period,
    ) {}

    public function before(User $user): ?bool
    {
        return $this->access->isAdmin($user) ? true : null;
    }

    public function view(User $user, Student $student): bool
    {
        return $this->isHomeroomOfStudent($user, $student);
    }

    public function update(User $user, Student $student): bool
    {
        return $this->isHomeroomOfStudent($user, $student);
    }

    private function isHomeroomOfStudent(User $user, Student $student): bool
    {
        $semesterId = $this->period->currentId();

        if (blank($semesterId)) {
            return false;
        }

        $classGroupId = $this->context->effectiveClassGroupId((string) $student->id, (string) $semesterId);

        return $classGroupId !== null && $this->access->isHomeroomOf($user, $classGroupId);
    }
}
