<?php

namespace App\Http\Controllers\Assessment\Grades;

use App\Http\Controllers\Controller;
use App\Http\Requests\Rapor\GenerateGradeOutcomesRequest;
use App\Http\Requests\Rapor\SaveGradesRequest;
use App\Models\ClassGroup;
use App\Models\Rapor\GradeOutcome;
use App\Models\Rapor\Score;
use App\Models\Rapor\Subject;
use App\Models\Rapor\TeachingAssignment;
use App\Models\Student;
use App\Services\AcademicPeriod;
use App\Services\Rapor\RaporAccess;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class GradeAssessmentController extends Controller
{
    public function __construct(
        protected AcademicPeriod $academicPeriod,
        protected RaporAccess $raporAccess,
    ) {}

    public function index(Request $request)
    {
        $data = $this->buildWorkspaceData($request);

        if ($request->header('HX-Request')) {
            return view('pages.assessment.grades.partials._workspace', $data);
        }

        return view('pages.assessment.grades.index', $data);
    }

    public function save(SaveGradesRequest $request)
    {
        $semester = $this->academicPeriod->current();
        if (! $semester) {
            return $this->respondWithAlert($request, 'error', 'Periode Aktif Tidak Ditemukan', 'Silakan pilih tahun ajaran dan semester terlebih dahulu.');
        }

        $validated = $request->validated();

        $assignment = $this->resolveAuthorizedAssignment(
            $request->user(),
            $semester->id,
            $validated['class_group_id'],
            $validated['teaching_assignment_id']
        );

        if (! $assignment) {
            abort(403, 'Anda tidak memiliki akses untuk mengisi nilai pada rombel/mata pelajaran ini.');
        }

        $classGroup = $assignment->classGroup;
        $subject = $assignment->subject;
        $validStudentIds = $this->eligibleStudents($classGroup, $subject)->pluck('id')->flip();
        $templates = $this->getTemplatesForContext($semester->id, $subject->id, (string) $classGroup->grade_level);

        $rawScores = $validated['scores'] ?? [];
        $savedCount = 0;
        $userId = $request->user()?->id;
        $staffId = $assignment->staff_id ?: $request->user()?->staff_id;

        DB::transaction(function () use ($rawScores, $validStudentIds, $semester, $subject, $assignment, $staffId, $userId, $templates, &$savedCount) {
            foreach ($rawScores as $studentId => $rawValue) {
                if (! $validStudentIds->has($studentId)) {
                    continue;
                }

                $numericScore = round((float) $rawValue, 2);
                $matchedTemplate = $this->matchTemplateForScore($numericScore, $templates);
                $predicate = $matchedTemplate?->predicate ?? $this->fallbackPredicate($numericScore);

                $existing = Score::withTrashed()
                    ->where('student_id', $studentId)
                    ->where('subject_id', $subject->id)
                    ->where('semester_id', $semester->id)
                    ->first();

                if ($existing) {
                    if ($existing->trashed()) {
                        $existing->restore();
                    }

                    // Simpan nilai & predikat saja; competency_description tidak diubah/di-generate di sini
                    $existing->fill([
                        'teaching_assignment_id' => $assignment->id,
                        'staff_id'               => $staffId,
                        'score'                  => $numericScore,
                        'predicate'              => $predicate,
                        'updated_by'             => $userId,
                    ]);

                    $existing->save();
                } else {
                    Score::create([
                        'student_id'             => $studentId,
                        'subject_id'             => $subject->id,
                        'teaching_assignment_id' => $assignment->id,
                        'semester_id'            => $semester->id,
                        'staff_id'               => $staffId,
                        'score'                  => $numericScore,
                        'predicate'              => $predicate,
                        'competency_description' => null,
                        'created_by'             => $userId,
                        'updated_by'             => $userId,
                    ]);
                }

                $savedCount++;
            }
        });

        $message = $savedCount > 0
            ? "Berhasil menyimpan {$savedCount} data nilai akhir dan predikat siswa."
            : 'Tidak ada nilai baru yang diinput untuk disimpan.';

        return $this->respondWithAlert($request, 'success', 'Nilai Tersimpan', $message);
    }

    public function generateOutcomes(GenerateGradeOutcomesRequest $request)
    {
        $semester = $this->academicPeriod->current();
        if (! $semester) {
            return $this->respondWithAlert($request, 'error', 'Periode Tidak Ditemukan', 'Silakan pilih semester terlebih dahulu.', true);
        }

        $validated = $request->validated();

        $assignment = $this->resolveAuthorizedAssignment(
            $request->user(),
            $semester->id,
            $validated['class_group_id'],
            $validated['teaching_assignment_id']
        );

        if (! $assignment) {
            abort(403, 'Anda tidak memiliki akses pada penugasan mengajar ini.');
        }

        $classGroup = $assignment->classGroup;
        $subject = $assignment->subject;
        $templates = $this->getTemplatesForContext($semester->id, $subject->id, (string) $classGroup->grade_level);

        if ($templates->isEmpty()) {
            return $this->respondWithAlert(
                $request,
                'warning',
                'Template Capaian Belum Tersedia',
                "Belum ada template capaian kompetensi aktif untuk mata pelajaran {$subject->name} (Kelas {$classGroup->grade_level}) pada semester ini.",
                true
            );
        }

        $studentIds = $this->eligibleStudents($classGroup, $subject)->pluck('id');

        $scoresQuery = Score::query()
            ->where('semester_id', $semester->id)
            ->where('subject_id', $subject->id)
            ->whereIn('student_id', $studentIds);

        if ($validated['mode'] === 'empty') {
            $scoresQuery->where(function (Builder $q) {
                $q->whereNull('competency_description')
                    ->orWhere('competency_description', '');
            });
        }

        $scores = $scoresQuery->get();
        $updatedCount = 0;
        $unmatchedCount = 0;
        $userId = $request->user()?->id;

        DB::transaction(function () use ($scores, $templates, $userId, &$updatedCount, &$unmatchedCount) {
            foreach ($scores as $scoreRecord) {
                $matched = $this->matchTemplateForScore((float) $scoreRecord->score, $templates);

                if (! $matched) {
                    $unmatchedCount++;
                    continue;
                }

                $scoreRecord->update([
                    'predicate'              => $matched->predicate,
                    'competency_description' => $matched->description,
                    'updated_by'             => $userId,
                ]);

                $updatedCount++;
            }
        });

        if ($updatedCount === 0) {
            $infoMsg = $unmatchedCount > 0
                ? "Ditemukan {$unmatchedCount} nilai yang tidak masuk dalam rentang template capaian."
                : 'Tidak ada data capaian yang perlu diperbarui.';

            return $this->respondWithAlert($request, 'info', 'Tidak Ada Perubahan', $infoMsg, true);
        }

        $extra = $unmatchedCount > 0 ? " ({$unmatchedCount} nilai di luar rentang template dilewati.)" : '';

        return $this->respondWithAlert(
            $request,
            'success',
            'Capaian Kompetensi Dibuat',
            "Berhasil memperbarui deskripsi capaian untuk {$updatedCount} siswa.{$extra}",
            true
        );
    }

    public function confirmDelete(Request $request, Score $score)
    {
        $semester = $this->academicPeriod->current();
        if (! $semester || $score->semester_id !== $semester->id) {
            abort(403, 'Data nilai tidak sesuai dengan semester aktif.');
        }

        $classGroupId = (string) $request->query('class_group_id', '');
        $assignmentId = (string) $request->query('teaching_assignment_id', '');

        $assignment = $this->resolveAuthorizedAssignment(
            $request->user(),
            $semester->id,
            $classGroupId,
            $assignmentId
        );

        if (! $assignment || $assignment->subject_id !== $score->subject_id) {
            abort(403, 'Anda tidak memiliki izin menghapus nilai ini.');
        }

        $score->load('student');

        return view('pages.assessment.grades.partials._delete-modal', [
            'score'                => $score,
            'assignment'           => $assignment,
            'classGroupId'         => $classGroupId,
            'teachingAssignmentId' => $assignmentId,
        ]);
    }

    public function destroy(Request $request, Score $score)
    {
        $semester = $this->academicPeriod->current();
        if (! $semester || $score->semester_id !== $semester->id) {
            abort(403, 'Data nilai tidak sesuai dengan semester aktif.');
        }

        $classGroupId = (string) $request->input('class_group_id');
        $assignmentId = (string) $request->input('teaching_assignment_id');

        $assignment = $this->resolveAuthorizedAssignment(
            $request->user(),
            $semester->id,
            $classGroupId,
            $assignmentId
        );

        if (! $assignment || $assignment->subject_id !== $score->subject_id) {
            abort(403, 'Anda tidak memiliki izin menghapus nilai ini.');
        }

        $studentName = $score->student?->name ?? 'siswa';
        $score->update(['updated_by' => $request->user()?->id]);
        $score->delete();

        return $this->respondWithAlert($request, 'success', 'Nilai Dihapus', "Data nilai akhir milik {$studentName} berhasil dihapus.", true);
    }

    /* =========================================================================
     | INTERNAL HELPERS
     | ========================================================================= */

    protected function buildWorkspaceData(Request $request): array
    {
        $user = $request->user();
        $semester = $this->academicPeriod->current();
        $role = $user ? $this->raporAccess->role($user) : null;
        $isAdmin = in_array($role, ['superadmin', 'admin'], true);
        $staffId = $user?->staff_id;

        $selectedClassGroupId = trim((string) $request->input('class_group_id', ''));
        $selectedAssignmentId = trim((string) $request->input('teaching_assignment_id', ''));
        $search = trim((string) $request->input('search', ''));

        $classGroups = collect();
        $assignments = collect();
        $selectedClassGroup = null;
        $selectedAssignment = null;
        $students = collect();
        $stats = [
            'total_students'   => 0,
            'scored_count'     => 0,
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
                $assignments = $this->authorizedAssignmentsForClassGroup(
                    $selectedClassGroup,
                    $isAdmin,
                    $staffId
                );

                if ($selectedAssignmentId !== '') {
                    $selectedAssignment = $assignments->firstWhere('id', $selectedAssignmentId);
                }

                if (! $selectedAssignment && $assignments->count() === 1 && $selectedAssignmentId === '') {
                    $selectedAssignment = $assignments->first();
                    $selectedAssignmentId = $selectedAssignment->id;
                }
            }

            if ($selectedClassGroup && $selectedAssignment) {
                $subject = $selectedAssignment->subject;
                $eligibleStudents = $this->eligibleStudents($selectedClassGroup, $subject);
                $allEligibleIds = $eligibleStudents->pluck('id');

                $allScores = Score::query()
                    ->where('semester_id', $semester->id)
                    ->where('subject_id', $subject->id)
                    ->whereIn('student_id', $allEligibleIds)
                    ->get()
                    ->keyBy('student_id');

                $templates = $this->getTemplatesForContext(
                    $semester->id,
                    $subject->id,
                    (string) $selectedClassGroup->grade_level
                );

                $stats = [
                    'total_students'   => $allEligibleIds->count(),
                    'scored_count'     => $allScores->count(),
                    'empty_desc_count' => $allScores->filter(fn(Score $s) => blank($s->competency_description))->count(),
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

                $students = $filteredStudents->map(function (Student $student) use ($allScores) {
                    $student->setRelation('currentScore', $allScores->get($student->id));

                    return $student;
                });
            }
        }

        return [
            'semester'             => $semester,
            'classGroups'          => $classGroups,
            'assignments'          => $assignments,
            'selectedClassGroupId' => $selectedClassGroupId,
            'selectedAssignmentId' => $selectedAssignmentId,
            'selectedClassGroup'   => $selectedClassGroup,
            'selectedAssignment'   => $selectedAssignment,
            'students'             => $students,
            'search'               => $search,
            'stats'                => $stats,
        ];
    }

    protected function authorizedClassGroups(string $semesterId, bool $isAdmin, ?string $staffId): Collection
    {
        $query = ClassGroup::query()
            ->with(['concentration', 'homeroomTeacher', 'classGroupCurriculum.academicYearCurriculum.curriculum'])
            ->where('semester_id', $semesterId);

        if (! $isAdmin) {
            if (blank($staffId)) {
                return collect();
            }

            $query->where(function (Builder $q) use ($staffId) {
                $q->whereHas('teachingAssignments', fn(Builder $ta) => $ta->where('staff_id', $staffId))
                    ->orWhere(function (Builder $hr) use ($staffId) {
                        $hr->where('homeroom_teacher_id', $staffId)
                            ->whereHas('teachingAssignments', function (Builder $ta) {
                                $ta->whereNull('staff_id')
                                    ->whereHas('subject', fn(Builder $s) => $s->where('is_religion_subject', true));
                            });
                    });
            });
        }

        return $query
            ->orderByRaw('CAST(grade_level AS UNSIGNED) ASC')
            ->orderBy('name')
            ->orderBy('group_number')
            ->get();
    }

    protected function authorizedAssignmentsForClassGroup(ClassGroup $classGroup, bool $isAdmin, ?string $staffId): Collection
    {
        $query = TeachingAssignment::query()
            ->with(['subject', 'staff'])
            ->where('class_group_id', $classGroup->id)
            ->whereHas('subject', fn(Builder $s) => $s->where('status', 'active'));

        if (! $isAdmin) {
            if (blank($staffId)) {
                return collect();
            }

            $isHomeroom = $classGroup->homeroom_teacher_id === $staffId;

            $query->where(function (Builder $q) use ($staffId, $isHomeroom) {
                $q->where('staff_id', $staffId);

                if ($isHomeroom) {
                    $q->orWhere(function (Builder $fallback) {
                        $fallback->whereNull('staff_id')
                            ->whereHas('subject', fn(Builder $s) => $s->where('is_religion_subject', true));
                    });
                }
            });
        }

        return $query->get()
            ->sortBy(fn(TeachingAssignment $ta) => $ta->subject?->name ?? '')
            ->values();
    }

    protected function resolveAuthorizedAssignment($user, string $semesterId, string $classGroupId, string $assignmentId): ?TeachingAssignment
    {
        if (! $user || blank($classGroupId) || blank($assignmentId)) {
            return null;
        }

        $role = $this->raporAccess->role($user);
        $isAdmin = in_array($role, ['superadmin', 'admin'], true);
        $staffId = $user->staff_id;

        $assignment = TeachingAssignment::query()
            ->with(['classGroup', 'subject'])
            ->where('id', $assignmentId)
            ->where('class_group_id', $classGroupId)
            ->whereHas('classGroup', fn(Builder $cg) => $cg->where('semester_id', $semesterId))
            ->first();

        if (! $assignment || ! $assignment->classGroup || ! $assignment->subject) {
            return null;
        }

        if ($isAdmin) {
            return $assignment;
        }

        if (blank($staffId)) {
            return null;
        }

        if ($assignment->staff_id === $staffId) {
            return $assignment;
        }

        $isHomeroomFallback = $assignment->classGroup->homeroom_teacher_id === $staffId
            && $assignment->staff_id === null
            && (bool) $assignment->subject->is_religion_subject;

        return $isHomeroomFallback ? $assignment : null;
    }

    protected function eligibleStudents(ClassGroup $classGroup, Subject $subject): Collection
    {
        // Anggota rombel mengikuti aturan tunggal di ClassGroup::activeClassGroupStudents() (sama dengan modul
        // Rombel): semester aktif -> exit_date kosong; semester lampau -> siswa berstatus active/graduated.
        $students = $classGroup->activeClassGroupStudents()
            ->with('student.vault')
            ->get()
            ->pluck('student')
            ->filter()
            ->sortBy(fn(Student $s) => mb_strtolower((string) $s->name))
            ->values();

        if ($subject->is_religion_subject && filled($subject->religion)) {
            $targetReligion = mb_strtolower(trim((string) $subject->religion));

            $students = $students->filter(function (Student $student) use ($targetReligion) {
                $vaultReligion = mb_strtolower(trim((string) ($student->vault?->religion_encrypted ?? '')));

                return $vaultReligion !== '' && $vaultReligion === $targetReligion;
            })->values();
        }

        return $students;
    }

    protected function getTemplatesForContext(string $semesterId, string $subjectId, string $gradeLevel): Collection
    {
        return GradeOutcome::query()
            ->where('semester_id', $semesterId)
            ->where('subject_id', $subjectId)
            ->where('grade_level', $gradeLevel)
            ->where('is_active', true)
            ->orderByRaw("FIELD(predicate, 'A', 'B', 'C', 'D')")
            ->get();
    }

    protected function matchTemplateForScore(float $score, Collection $templates): ?GradeOutcome
    {
        $rounded = (int) round($score);

        return $templates->first(
            fn(GradeOutcome $t) => $rounded >= $t->min_range && $rounded <= $t->max_range
        ) ?? $templates->first(
            fn(GradeOutcome $t) => $score >= $t->min_range && $score <= $t->max_range
        );
    }

    protected function fallbackPredicate(float $score): string
    {
        return match (true) {
            $score >= 92 => 'A',
            $score >= 84 => 'B',
            $score >= 75 => 'C',
            default      => 'D',
        };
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
                ->view('pages.assessment.grades.partials._workspace', $data)
                ->header('HX-Trigger', json_encode($triggers));
        }

        return back()->with('status', $text);
    }
}
