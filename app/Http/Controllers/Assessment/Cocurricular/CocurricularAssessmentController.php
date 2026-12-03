<?php

namespace App\Http\Controllers\Assessment\Cocurricular;

use App\Http\Controllers\Controller;
use App\Http\Requests\Rapor\GenerateCocurricularOutcomesRequest;
use App\Http\Requests\Rapor\SaveCocurricularsRequest;
use App\Models\ClassGroup;
use App\Models\Rapor\Cocurricular;
use App\Models\Rapor\CocurricularOutcome;
use App\Models\Student;
use App\Services\AcademicPeriod;
use App\Services\Rapor\RaporAccess;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class CocurricularAssessmentController extends Controller
{
    public function __construct(
        protected AcademicPeriod $academicPeriod,
        protected RaporAccess $raporAccess,
    ) {}

    public function index(Request $request)
    {
        $data = $this->buildWorkspaceData($request);

        if ($request->header('HX-Request')) {
            return view('pages.assessment.cocurricular.partials._workspace', $data);
        }

        return view('pages.assessment.cocurricular.index', $data);
    }

    public function save(SaveCocurricularsRequest $request)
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
            abort(403, 'Anda tidak memiliki akses untuk mengisi penilaian kokurikuler pada rombel ini.');
        }

        $validStudentIds = $this->eligibleStudents($classGroup)->pluck('id')->flip();
        $rawPredicates = $validated['predicates'] ?? [];
        $savedCount = 0;
        $staffId = $classGroup->homeroom_teacher_id ?: $request->user()?->staff_id;
        $today = now()->toDateString();

        DB::transaction(function () use ($rawPredicates, $validStudentIds, $classGroup, $staffId, $today, &$savedCount) {
            foreach ($rawPredicates as $studentId => $predicate) {
                if (! $validStudentIds->has($studentId)) {
                    continue;
                }

                $existing = Cocurricular::query()
                    ->where('student_id', $studentId)
                    ->where('class_group_id', $classGroup->id)
                    ->first();

                if ($existing) {
                    $existing->update([
                        'staff_id'     => $staffId,
                        'predicate'    => $predicate,
                        'entered_date' => $today,
                    ]);
                } else {
                    Cocurricular::create([
                        'student_id'     => $studentId,
                        'class_group_id' => $classGroup->id,
                        'staff_id'       => $staffId,
                        'predicate'      => $predicate,
                        'achievement'    => null,
                        'entered_date'   => $today,
                    ]);
                }

                $savedCount++;
            }
        });

        $message = $savedCount > 0
            ? "Berhasil menyimpan predikat kokurikuler untuk {$savedCount} siswa."
            : 'Tidak ada predikat baru yang dipilih untuk disimpan.';

        return $this->respondWithAlert($request, 'success', 'Predikat Tersimpan', $message);
    }

    public function generateOutcomes(GenerateCocurricularOutcomesRequest $request)
    {
        $semester = $this->academicPeriod->current();
        if (! $semester) {
            return $this->respondWithAlert($request, 'error', 'Periode Tidak Ditemukan', 'Silakan pilih semester terlebih dahulu.', true);
        }

        $validated = $request->validated();

        $classGroup = $this->resolveAuthorizedClassGroup(
            $request->user(),
            $semester->id,
            $validated['class_group_id']
        );

        if (! $classGroup) {
            abort(403, 'Anda tidak memiliki akses pada rombongan belajar ini.');
        }

        $templates = $this->getTemplatesForContext(
            $semester->id,
            (string) $classGroup->grade_level
        );

        if ($templates->isEmpty()) {
            return $this->respondWithAlert(
                $request,
                'warning',
                'Template Capaian Belum Tersedia',
                "Belum ada template capaian kokurikuler aktif untuk Kelas {$classGroup->grade_level} pada semester ini.",
                true
            );
        }

        $descriptionsByPredicate = $templates
            ->groupBy('predicate')
            ->map(fn(Collection $items) => $items->pluck('description')->filter()->unique()->implode(' '));

        $studentIds = $this->eligibleStudents($classGroup)->pluck('id');

        $recordsQuery = Cocurricular::query()
            ->where('class_group_id', $classGroup->id)
            ->whereIn('student_id', $studentIds)
            ->whereNotNull('predicate');

        if ($validated['mode'] === 'empty') {
            $recordsQuery->where(function (Builder $q) {
                $q->whereNull('achievement')
                    ->orWhere('achievement', '');
            });
        }

        $records = $recordsQuery->get();
        $updatedCount = 0;
        $unmatchedCount = 0;

        DB::transaction(function () use ($records, $descriptionsByPredicate, &$updatedCount, &$unmatchedCount) {
            foreach ($records as $record) {
                $description = $descriptionsByPredicate->get($record->predicate);

                if (blank($description)) {
                    $unmatchedCount++;
                    continue;
                }

                $record->update([
                    'achievement' => $description,
                ]);

                $updatedCount++;
            }
        });

        if ($updatedCount === 0) {
            $infoMsg = $unmatchedCount > 0
                ? "Ditemukan {$unmatchedCount} data yang predikatnya tidak tersedia pada template aktif."
                : 'Tidak ada deskripsi capaian kokurikuler yang perlu diperbarui.';

            return $this->respondWithAlert($request, 'info', 'Tidak Ada Perubahan', $infoMsg, true);
        }

        $extra = $unmatchedCount > 0 ? " ({$unmatchedCount} data dilewati karena predikat tidak ada di template.)" : '';

        return $this->respondWithAlert(
            $request,
            'success',
            'Capaian Kokurikuler Dibuat',
            "Berhasil memperbarui deskripsi capaian untuk {$updatedCount} siswa.{$extra}",
            true
        );
    }

    public function confirmDelete(Request $request, Cocurricular $cocurricular)
    {
        $semester = $this->academicPeriod->current();
        if (! $semester) {
            abort(403, 'Periode aktif tidak ditemukan.');
        }

        $classGroup = $this->resolveAuthorizedClassGroup(
            $request->user(),
            $semester->id,
            $cocurricular->class_group_id
        );

        if (! $classGroup) {
            abort(403, 'Anda tidak memiliki izin menghapus data kokurikuler ini.');
        }

        $cocurricular->load('student');

        return view('pages.assessment.cocurricular.partials._delete-modal', [
            'cocurricular' => $cocurricular,
            'classGroup'   => $classGroup,
        ]);
    }

    public function destroy(Request $request, Cocurricular $cocurricular)
    {
        $semester = $this->academicPeriod->current();
        if (! $semester) {
            abort(403, 'Periode aktif tidak ditemukan.');
        }

        $classGroup = $this->resolveAuthorizedClassGroup(
            $request->user(),
            $semester->id,
            $cocurricular->class_group_id
        );

        if (! $classGroup) {
            abort(403, 'Anda tidak memiliki izin menghapus data kokurikuler ini.');
        }

        $studentName = $cocurricular->student?->name ?? 'siswa';
        $classGroupId = $cocurricular->class_group_id;

        $cocurricular->delete();

        $request->merge([
            'class_group_id' => $classGroupId,
        ]);

        return $this->respondWithAlert(
            $request,
            'success',
            'Data Dihapus',
            "Data kokurikuler milik {$studentName} berhasil dihapus.",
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
        $stats = [
            'total_students'   => 0,
            'assessed_count'   => 0,
            'empty_desc_count' => 0,
            'template_count'   => 0,
        ];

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

                $allRecords = Cocurricular::query()
                    ->where('class_group_id', $selectedClassGroup->id)
                    ->whereIn('student_id', $allEligibleIds)
                    ->get()
                    ->keyBy('student_id');

                $templates = $this->getTemplatesForContext(
                    $semester->id,
                    (string) $selectedClassGroup->grade_level
                );

                $stats = [
                    'total_students'   => $allEligibleIds->count(),
                    'assessed_count'   => $allRecords->count(),
                    'empty_desc_count' => $allRecords->filter(fn(Cocurricular $c) => blank($c->achievement))->count(),
                    'template_count'   => $templates->count(),
                ];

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

                $students = $filteredStudents->map(function (Student $student) use ($allRecords) {
                    $student->setRelation('currentCocurricular', $allRecords->get($student->id));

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
            'stats'                => $stats,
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

    protected function getTemplatesForContext(string $semesterId, string $gradeLevel): Collection
    {
        return CocurricularOutcome::query()
            ->where('semester_id', $semesterId)
            ->where('grade_level', $gradeLevel)
            ->where('is_active', true)
            ->orderBy('subdimension')
            ->orderByRaw("FIELD(predicate, 'A', 'B', 'C')")
            ->get();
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
                ->view('pages.assessment.cocurricular.partials._workspace', $data)
                ->header('HX-Trigger', json_encode($triggers));
        }

        return back()->with('status', $text);
    }
}
