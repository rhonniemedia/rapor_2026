<?php

namespace App\Http\Controllers\Assessment\Remarks;

use App\Http\Controllers\Controller;
use App\Http\Requests\Rapor\SaveHomeroomNotesRequest;
use App\Models\ClassGroup;
use App\Models\Rapor\HomeroomNote;
use App\Models\Student;
use App\Services\AcademicPeriod;
use App\Services\Rapor\RaporAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class HomeroomNoteAssessmentController extends Controller
{
    public function __construct(
        protected AcademicPeriod $academicPeriod,
        protected RaporAccess $raporAccess,
    ) {}

    public function index(Request $request)
    {
        $data = $this->buildWorkspaceData($request);

        if ($request->header('HX-Request')) {
            return view('pages.assessment.remarks.partials._workspace', $data);
        }

        return view('pages.assessment.remarks.index', $data);
    }

    public function save(SaveHomeroomNotesRequest $request)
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
            abort(403, 'Anda tidak memiliki akses untuk mengisi catatan wali kelas pada rombel ini.');
        }

        $validStudentIds = $this->eligibleStudents($classGroup)->pluck('id')->flip();
        $notesMap = $validated['notes'] ?? [];
        $staffId = $classGroup->homeroom_teacher_id ?: $request->user()?->staff_id;
        $now = now();
        $savedCount = 0;

        DB::transaction(function () use ($notesMap, $validStudentIds, $classGroup, $staffId, $now, &$savedCount) {
            foreach ($notesMap as $studentId => $noteText) {
                if (! $validStudentIds->has($studentId)) {
                    continue;
                }

                $existing = HomeroomNote::query()
                    ->where('student_id', $studentId)
                    ->where('class_group_id', $classGroup->id)
                    ->latest('entered_at')
                    ->latest('created_at')
                    ->first();

                if ($existing) {
                    $existing->update([
                        'staff_id'   => $staffId,
                        'note'       => $noteText,
                        'entered_at' => $now,
                    ]);
                } else {
                    HomeroomNote::create([
                        'student_id'     => $studentId,
                        'class_group_id' => $classGroup->id,
                        'staff_id'       => $staffId,
                        'note'           => $noteText,
                        'entered_at'     => $now,
                    ]);
                }

                $savedCount++;
            }
        });

        $request->merge([
            'class_group_id' => $classGroup->id,
        ]);

        $message = $savedCount > 0
            ? "Berhasil menyimpan catatan wali kelas untuk {$savedCount} peserta didik."
            : 'Tidak ada catatan wali kelas yang ditulis untuk disimpan.';

        return $this->respondWithAlert($request, 'success', 'Catatan Tersimpan', $message);
    }

    public function confirmDelete(Request $request, HomeroomNote $homeroomNote)
    {
        $semester = $this->academicPeriod->current();
        if (! $semester) {
            abort(403, 'Periode aktif tidak ditemukan.');
        }

        $classGroup = $this->resolveAuthorizedClassGroup(
            $request->user(),
            $semester->id,
            $homeroomNote->class_group_id
        );

        if (! $classGroup) {
            abort(403, 'Anda tidak memiliki izin menghapus catatan wali kelas ini.');
        }

        $homeroomNote->load('student');

        return view('pages.assessment.remarks.partials._delete-modal', [
            'homeroomNote' => $homeroomNote,
            'classGroup'   => $classGroup,
        ]);
    }

    public function destroy(Request $request, HomeroomNote $homeroomNote)
    {
        $semester = $this->academicPeriod->current();
        if (! $semester) {
            abort(403, 'Periode aktif tidak ditemukan.');
        }

        $classGroup = $this->resolveAuthorizedClassGroup(
            $request->user(),
            $semester->id,
            $homeroomNote->class_group_id
        );

        if (! $classGroup) {
            abort(403, 'Anda tidak memiliki izin menghapus catatan wali kelas ini.');
        }

        $studentName = $homeroomNote->student?->name ?? 'siswa';
        $classGroupId = $homeroomNote->class_group_id;

        $homeroomNote->delete();

        $request->merge([
            'class_group_id' => $classGroupId,
        ]);

        return $this->respondWithAlert(
            $request,
            'success',
            'Catatan Dihapus',
            "Catatan wali kelas milik {$studentName} berhasil dihapus.",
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

                $allNotes = HomeroomNote::query()
                    ->where('class_group_id', $selectedClassGroup->id)
                    ->whereIn('student_id', $allEligibleIds)
                    ->orderByDesc('entered_at')
                    ->orderByDesc('created_at')
                    ->get()
                    ->groupBy('student_id')
                    ->map(fn(Collection $items) => $items->first());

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

                $students = $filteredStudents->map(function (Student $student) use ($allNotes) {
                    $student->setRelation('currentHomeroomNote', $allNotes->get($student->id));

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
                ->view('pages.assessment.remarks.partials._workspace', $data)
                ->header('HX-Trigger', json_encode($triggers));
        }

        return back()->with('status', $text);
    }
}
