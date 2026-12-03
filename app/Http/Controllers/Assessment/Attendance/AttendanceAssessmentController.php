<?php

namespace App\Http\Controllers\Assessment\Attendance;

use App\Http\Controllers\Controller;
use App\Http\Requests\Rapor\SaveAttendancesRequest;
use App\Models\ClassGroup;
use App\Models\Rapor\Attendance;
use App\Models\Student;
use App\Services\AcademicPeriod;
use App\Services\Rapor\RaporAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AttendanceAssessmentController extends Controller
{
    public function __construct(
        protected AcademicPeriod $academicPeriod,
        protected RaporAccess $raporAccess,
    ) {}

    public function index(Request $request)
    {
        $data = $this->buildWorkspaceData($request);

        if ($request->header('HX-Request')) {
            return view('pages.assessment.attendance.partials._workspace', $data);
        }

        return view('pages.assessment.attendance.index', $data);
    }

    public function save(SaveAttendancesRequest $request)
    {
        $semester = $this->academicPeriod->current();
        if (! $semester) {
            return $this->respondWithAlert($request, 'error', 'Periode Aktif Tidak Ditemukan', 'Silakan pilih tahun ajaran dan semester terlebih dahulu.');
        }

        $validated = $request->validated();

        $classGroup = $this->resolveAuthorizedClassGroup(
            $request->user(),
            $semester->id,
            $validated['class_group_id']
        );

        if (! $classGroup) {
            abort(403, 'Anda tidak memiliki akses untuk mengisi data kehadiran pada rombel ini.');
        }

        $validStudentIds = $this->eligibleStudents($classGroup)->pluck('id')->flip();
        $rows = $validated['attendances'] ?? [];
        $savedCount = 0;

        DB::transaction(function () use ($rows, $validStudentIds, $classGroup, &$savedCount) {
            foreach ($rows as $studentId => $counts) {
                if (! $validStudentIds->has($studentId)) {
                    continue;
                }

                Attendance::updateOrCreate(
                    [
                        'student_id'     => $studentId,
                        'class_group_id' => $classGroup->id,
                    ],
                    [
                        'sick_count'       => (int) $counts['sick_count'],
                        'permission_count' => (int) $counts['permission_count'],
                        'unexcused_count'  => (int) $counts['unexcused_count'],
                    ]
                );

                $savedCount++;
            }
        });

        $request->merge([
            'class_group_id' => $classGroup->id,
        ]);

        $message = $savedCount > 0
            ? "Berhasil menyimpan rekap kehadiran untuk {$savedCount} peserta didik."
            : 'Tidak ada data kehadiran yang diisi untuk disimpan.';

        return $this->respondWithAlert($request, 'success', 'Kehadiran Tersimpan', $message);
    }

    public function confirmDelete(Request $request, Attendance $attendance)
    {
        $semester = $this->academicPeriod->current();
        if (! $semester) {
            abort(403, 'Periode aktif tidak ditemukan.');
        }

        $classGroup = $this->resolveAuthorizedClassGroup(
            $request->user(),
            $semester->id,
            $attendance->class_group_id
        );

        if (! $classGroup) {
            abort(403, 'Anda tidak memiliki izin menghapus data kehadiran ini.');
        }

        $attendance->load('student');

        return view('pages.assessment.attendance.partials._delete-modal', [
            'attendance' => $attendance,
            'classGroup' => $classGroup,
        ]);
    }

    public function destroy(Request $request, Attendance $attendance)
    {
        $semester = $this->academicPeriod->current();
        if (! $semester) {
            abort(403, 'Periode aktif tidak ditemukan.');
        }

        $classGroup = $this->resolveAuthorizedClassGroup(
            $request->user(),
            $semester->id,
            $attendance->class_group_id
        );

        if (! $classGroup) {
            abort(403, 'Anda tidak memiliki izin menghapus data kehadiran ini.');
        }

        $studentName = $attendance->student?->name ?? 'siswa';
        $classGroupId = $attendance->class_group_id;

        $attendance->delete();

        $request->merge([
            'class_group_id' => $classGroupId,
        ]);

        return $this->respondWithAlert(
            $request,
            'success',
            'Data Dihapus',
            "Data kehadiran milik {$studentName} berhasil dihapus.",
            true
        );
    }

    /* =========================================================================
     | INTERNAL HELPERS
     | ========================================================================= */

    protected function buildWorkspaceData(Request $request): array
    {
        $user = $request->user();
        $semester = $this->academicPeriod->current();
        $isAdmin = $user ? $this->raporAccess->isAdmin($user) : false;
        $staffId = $user?->staff_id;

        $selectedClassGroupId = trim((string) $request->input('class_group_id', ''));
        $search = trim((string) $request->input('search', ''));

        $classGroups = collect();
        $selectedClassGroup = null;
        $effectiveCurriculum = null;
        $students = collect();

        if ($semester) {
            $classGroups = $this->authorizedClassGroups($semester->id, $isAdmin, $staffId);

            if ($selectedClassGroupId !== '') {
                $selectedClassGroup = $classGroups->firstWhere('id', $selectedClassGroupId);
            }

            if (! $selectedClassGroup && $classGroups->count() === 1 && $selectedClassGroupId === '') {
                $selectedClassGroup = $classGroups->first();
                $selectedClassGroupId = $selectedClassGroup->id;
            }

            if ($selectedClassGroup) {
                $effectiveCurriculum = $selectedClassGroup->effectiveAcademicYearCurriculum()?->curriculum;

                $eligibleStudents = $this->eligibleStudents($selectedClassGroup);
                $allEligibleIds = $eligibleStudents->pluck('id');

                $allAttendances = Attendance::query()
                    ->where('class_group_id', $selectedClassGroup->id)
                    ->whereIn('student_id', $allEligibleIds)
                    ->get()
                    ->keyBy('student_id');

                $filteredStudents = $eligibleStudents;

                if ($search !== '') {
                    $needle = mb_strtolower($search);
                    $filteredStudents = $filteredStudents->filter(function (Student $student) use ($needle) {
                        $name = mb_strtolower((string) $student->name);
                        $nis = mb_strtolower((string) ($student->nis ?? ''));
                        $nisn = mb_strtolower((string) ($student->vault?->nisn_encrypted ?? ''));

                        return str_contains($name, $needle)
                            || str_contains($nis, $needle)
                            || str_contains($nisn, $needle);
                    })->values();
                }

                $students = $filteredStudents->map(function (Student $student) use ($allAttendances) {
                    $student->setRelation('currentAttendance', $allAttendances->get($student->id));

                    return $student;
                });
            }
        }

        return [
            'semester'             => $semester,
            'classGroups'          => $classGroups,
            'selectedClassGroupId' => $selectedClassGroupId,
            'selectedClassGroup'   => $selectedClassGroup,
            'effectiveCurriculum'  => $effectiveCurriculum,
            'students'             => $students,
            'search'               => $search,
        ];
    }

    protected function authorizedClassGroups(string $semesterId, bool $isAdmin, ?string $staffId): Collection
    {
        $query = ClassGroup::query()
            ->with([
                'semester.academicYear',
                'concentration',
                'homeroomTeacher',
                'classGroupCurriculum.academicYearCurriculum.curriculum',
            ])
            ->where('semester_id', $semesterId);

        if (! $isAdmin) {
            if (blank($staffId)) {
                return collect();
            }

            $query->where('homeroom_teacher_id', $staffId);
        }

        return $query
            ->orderByRaw('CAST(grade_level AS UNSIGNED) ASC')
            ->orderBy('name')
            ->orderBy('group_number')
            ->get();
    }

    protected function resolveAuthorizedClassGroup($user, string $semesterId, string $classGroupId): ?ClassGroup
    {
        if (! $user || blank($classGroupId)) {
            return null;
        }

        $classGroup = ClassGroup::query()
            ->with(['concentration', 'homeroomTeacher'])
            ->where('id', $classGroupId)
            ->where('semester_id', $semesterId)
            ->first();

        if (! $classGroup) {
            return null;
        }

        if ($this->raporAccess->isAdmin($user)) {
            return $classGroup;
        }

        return $this->raporAccess->isHomeroomOf($user, $classGroup->id) ? $classGroup : null;
    }

    protected function eligibleStudents(ClassGroup $classGroup): Collection
    {
        // Anggota rombel mengikuti aturan tunggal di ClassGroup::activeClassGroupStudents() (sama dengan modul
        // Rombel): semester aktif -> exit_date kosong; semester lampau -> siswa berstatus active/graduated.
        return $classGroup->activeClassGroupStudents()
            ->with('student.vault')
            ->get()
            ->pluck('student')
            ->filter()
            ->sortBy(fn(Student $s) => mb_strtolower((string) $s->name))
            ->values();
    }

    protected function respondWithAlert(Request $request, string $icon, string $title, string $text, bool $closeModal = false)
    {
        if ($request->header('HX-Request')) {
            $data = $this->buildWorkspaceData($request);

            $triggers = [
                'showAlert' => [
                    'type'    => $icon,
                    'title'   => $title,
                    'message' => $text,
                ],
            ];

            if ($closeModal) {
                $triggers['close-modal'] = true;
            }

            return response()
                ->view('pages.assessment.attendance.partials._workspace', $data)
                ->header('HX-Trigger', json_encode($triggers));
        }

        return back()->with('status', $text);
    }
}
