<?php

namespace App\Http\Controllers\Assessment\Activities;

use App\Http\Controllers\Controller;
use App\Http\Requests\Rapor\GenerateExtracurricularDescriptionsRequest;
use App\Http\Requests\Rapor\SaveExtracurricularMembersRequest;
use App\Models\ClassGroup;
use App\Models\Rapor\Extracurricular;
use App\Models\Rapor\ExtracurricularMember;
use App\Models\Rapor\ExtracurricularOutcome;
use App\Models\Student;
use App\Services\AcademicPeriod;
use App\Services\Rapor\RaporAccess;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ExtracurricularAssessmentController extends Controller
{
    public function __construct(
        protected AcademicPeriod $academicPeriod,
        protected RaporAccess $raporAccess,
    ) {}

    public function index(Request $request)
    {
        $data = $this->buildWorkspaceData($request);

        if ($request->header('HX-Request')) {
            return view('pages.assessment.activities.partials._workspace', $data);
        }

        return view('pages.assessment.activities.index', $data);
    }

    public function save(SaveExtracurricularMembersRequest $request)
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
            abort(403, 'Anda tidak memiliki akses untuk mengisi ekstrakurikuler pada rombel ini.');
        }

        $extracurricular = $this->resolveExtracurricular($semester->id, $validated['extracurricular_id']);
        if (! $extracurricular) {
            return $this->respondWithAlert($request, 'error', 'Ekstrakurikuler Tidak Valid', 'Ekstrakurikuler yang dipilih tidak ditemukan atau tidak aktif.');
        }

        $validStudentIds = $this->eligibleStudents($classGroup)->pluck('id')->flip();
        $scores = $validated['scores'] ?? [];
        $userId = $request->user()?->id;
        $savedCount = 0;

        DB::transaction(function () use ($scores, $validStudentIds, $semester, $extracurricular, $userId, &$savedCount) {
            foreach ($scores as $studentId => $score) {
                if (! $validStudentIds->has($studentId)) {
                    continue;
                }

                $existing = ExtracurricularMember::query()
                    ->where('semester_id', $semester->id)
                    ->where('extracurricular_id', $extracurricular->id)
                    ->where('student_id', $studentId)
                    ->first();

                if ($existing) {
                    $existing->update([
                        'score'      => $score,
                        'updated_by' => $userId,
                    ]);
                } else {
                    ExtracurricularMember::create([
                        'semester_id'       => $semester->id,
                        'extracurricular_id' => $extracurricular->id,
                        'student_id'        => $studentId,
                        'score'             => $score,
                        'description'       => null,
                        'created_by'        => $userId,
                        'updated_by'        => $userId,
                    ]);
                }

                $savedCount++;
            }
        });

        $request->merge([
            'class_group_id'     => $classGroup->id,
            'extracurricular_id' => $extracurricular->id,
        ]);

        $message = $savedCount > 0
            ? "Berhasil menyimpan nilai ekstrakurikuler {$extracurricular->name} untuk {$savedCount} peserta didik."
            : 'Tidak ada nilai baru yang dipilih untuk disimpan.';

        return $this->respondWithAlert($request, 'success', 'Nilai Tersimpan', $message);
    }

    public function generateDescriptions(GenerateExtracurricularDescriptionsRequest $request)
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

        $extracurricular = $this->resolveExtracurricular($semester->id, $validated['extracurricular_id']);
        if (! $extracurricular) {
            return $this->respondWithAlert($request, 'error', 'Ekstrakurikuler Tidak Valid', 'Ekstrakurikuler yang dipilih tidak ditemukan.', true);
        }

        $templates = $this->getTemplatesForContext($semester->id, $extracurricular->id);

        if ($templates->isEmpty()) {
            return $this->respondWithAlert(
                $request,
                'warning',
                'Template Deskripsi Belum Tersedia',
                "Belum ada template deskripsi aktif untuk {$extracurricular->name} pada semester ini.",
                true
            );
        }

        $descriptionsByPredicate = $templates
            ->mapWithKeys(function (ExtracurricularOutcome $tpl) use ($extracurricular) {
                $desc = (string) $tpl->description;
                if ($tpl->use_placeholder) {
                    $desc = str_replace(
                        ['{ekskul}', '{extracurricular}', ':ekskul'],
                        $extracurricular->name,
                        $desc
                    );
                }

                return [$tpl->predicate => trim($desc)];
            });

        $studentIds = $this->eligibleStudents($classGroup)->pluck('id');
        $userId = $request->user()?->id;

        $query = ExtracurricularMember::query()
            ->where('semester_id', $semester->id)
            ->where('extracurricular_id', $extracurricular->id)
            ->whereIn('student_id', $studentIds)
            ->whereNotNull('score');

        if ($validated['mode'] === 'empty') {
            $query->where(function (Builder $q) {
                $q->whereNull('description')
                    ->orWhere('description', '');
            });
        }

        $records = $query->get();
        $updatedCount = 0;
        $unmatchedCount = 0;

        DB::transaction(function () use ($records, $descriptionsByPredicate, $userId, &$updatedCount, &$unmatchedCount) {
            foreach ($records as $record) {
                $description = $descriptionsByPredicate->get($record->score);

                if (blank($description)) {
                    $unmatchedCount++;
                    continue;
                }

                $record->update([
                    'description' => $description,
                    'updated_by'  => $userId,
                ]);

                $updatedCount++;
            }
        });

        $request->merge([
            'class_group_id'     => $classGroup->id,
            'extracurricular_id' => $extracurricular->id,
        ]);

        if ($updatedCount === 0) {
            $infoMsg = $unmatchedCount > 0
                ? "Ditemukan {$unmatchedCount} data yang predikatnya tidak tersedia pada template aktif."
                : 'Tidak ada deskripsi ekstrakurikuler yang perlu diperbarui.';

            return $this->respondWithAlert($request, 'info', 'Tidak Ada Perubahan', $infoMsg, true);
        }

        $extra = $unmatchedCount > 0 ? " ({$unmatchedCount} data dilewati karena predikat tidak ada di template.)" : '';

        return $this->respondWithAlert(
            $request,
            'success',
            'Deskripsi Dibuat',
            "Berhasil memperbarui deskripsi ekstrakurikuler untuk {$updatedCount} peserta didik.{$extra}",
            true
        );
    }

    public function confirmDelete(Request $request, ExtracurricularMember $member)
    {
        $semester = $this->academicPeriod->current();
        if (! $semester) {
            abort(403, 'Periode aktif tidak ditemukan.');
        }

        $classGroupId = trim((string) $request->input('class_group_id', ''));
        $classGroup = $this->resolveClassGroupForMember($request->user(), $semester->id, $member->student_id, $classGroupId);

        if (! $classGroup) {
            abort(403, 'Anda tidak memiliki izin menghapus data ekstrakurikuler ini.');
        }

        $member->load(['student', 'extracurricular']);

        return view('pages.assessment.activities.partials._delete-modal', [
            'member'     => $member,
            'classGroup' => $classGroup,
        ]);
    }

    public function destroy(Request $request, ExtracurricularMember $member)
    {
        $semester = $this->academicPeriod->current();
        if (! $semester) {
            abort(403, 'Periode aktif tidak ditemukan.');
        }

        $classGroupId = trim((string) $request->input('class_group_id', ''));
        $classGroup = $this->resolveClassGroupForMember($request->user(), $semester->id, $member->student_id, $classGroupId);

        if (! $classGroup) {
            abort(403, 'Anda tidak memiliki izin menghapus data ekstrakurikuler ini.');
        }

        $studentName = $member->student?->name ?? 'siswa';
        $extracurricularId = $member->extracurricular_id;

        $member->delete();

        $request->merge([
            'class_group_id'     => $classGroup->id,
            'extracurricular_id' => $extracurricularId,
        ]);

        return $this->respondWithAlert(
            $request,
            'success',
            'Data Dihapus',
            "Data ekstrakurikuler milik {$studentName} berhasil dihapus.",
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
        $selectedExtracurricularId = trim((string) $request->input('extracurricular_id', ''));
        $search = trim((string) $request->input('search', ''));

        $classGroups = collect();
        $selectedClassGroup = null;
        $effectiveCurriculum = null;
        $extracurriculars = collect();
        $selectedExtracurricular = null;
        $supervisorName = null;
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

                $extracurriculars = Extracurricular::query()
                    ->with(['supervisors' => fn($q) => $q->where('semester_id', $semester->id)->with('staff')])
                    ->where('status', Extracurricular::STATUS_ACTIVE)
                    ->orderBy('name')
                    ->get();

                if ($selectedExtracurricularId !== '') {
                    $selectedExtracurricular = $extracurriculars->firstWhere('id', $selectedExtracurricularId);
                }

                if ($selectedExtracurricular) {
                    $supervisor = $selectedExtracurricular->supervisors->first();
                    $supervisorName = $supervisor?->staff?->name_with_title
                        ?: ($supervisor?->staff?->name ?? 'Belum Ditentukan');

                    $eligibleStudents = $this->eligibleStudents($selectedClassGroup);
                    $allEligibleIds = $eligibleStudents->pluck('id');

                    $allMembers = ExtracurricularMember::query()
                        ->where('semester_id', $semester->id)
                        ->where('extracurricular_id', $selectedExtracurricular->id)
                        ->whereIn('student_id', $allEligibleIds)
                        ->get()
                        ->keyBy('student_id');

                    $templates = $this->getTemplatesForContext($semester->id, $selectedExtracurricular->id);

                    $stats = [
                        'total_students'   => $allEligibleIds->count(),
                        'assessed_count'   => $allMembers->whereNotNull('score')->count(),
                        'empty_desc_count' => $allMembers->whereNotNull('score')
                            ->filter(fn(ExtracurricularMember $m) => blank($m->description))
                            ->count(),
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

                    $students = $filteredStudents->map(function (Student $student) use ($allMembers) {
                        $student->setRelation('currentMember', $allMembers->get($student->id));

                        return $student;
                    });
                }
            }
        }

        return [
            'semester'                   => $semester,
            'classGroups'                => $classGroups,
            'selectedClassGroupId'       => $selectedClassGroupId,
            'selectedClassGroup'         => $selectedClassGroup,
            'effectiveCurriculum'        => $effectiveCurriculum,
            'extracurriculars'            => $extracurriculars,
            'selectedExtracurricularId' => $selectedExtracurricularId,
            'selectedExtracurricular'   => $selectedExtracurricular,
            'supervisorName'             => $supervisorName,
            'students'                   => $students,
            'search'                     => $search,
            'stats'                      => $stats,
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

    protected function resolveClassGroupForMember($user, string $semesterId, string $studentId, string $preferredClassGroupId = ''): ?ClassGroup
    {
        if (! $user) {
            return null;
        }

        $candidateClassGroups = ClassGroup::query()
            ->where('semester_id', $semesterId)
            ->whereHas('activeClassGroupStudents', fn(Builder $q) => $q->where('student_id', $studentId))
            ->get();

        if ($preferredClassGroupId !== '' && $candidateClassGroups->contains('id', $preferredClassGroupId)) {
            return $this->resolveAuthorizedClassGroup($user, $semesterId, $preferredClassGroupId);
        }

        foreach ($candidateClassGroups as $candidate) {
            $resolved = $this->resolveAuthorizedClassGroup($user, $semesterId, $candidate->id);
            if ($resolved) {
                return $resolved;
            }
        }

        return null;
    }

    protected function resolveExtracurricular(string $semesterId, string $extracurricularId): ?Extracurricular
    {
        if (blank($extracurricularId)) {
            return null;
        }

        return Extracurricular::query()
            ->with(['supervisors' => fn($q) => $q->where('semester_id', $semesterId)->with('staff')])
            ->where('id', $extracurricularId)
            ->where('status', Extracurricular::STATUS_ACTIVE)
            ->first();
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

    protected function getTemplatesForContext(string $semesterId, string $extracurricularId): Collection
    {
        return ExtracurricularOutcome::query()
            ->where('semester_id', $semesterId)
            ->where('is_active', true)
            ->where(function (Builder $q) use ($extracurricularId) {
                $q->where('extracurricular_id', $extracurricularId)
                    ->orWhereNull('extracurricular_id');
            })
            ->orderByRaw('CASE WHEN extracurricular_id IS NULL THEN 1 ELSE 0 END')
            ->orderByRaw("FIELD(predicate, 'A', 'B', 'C', 'D')")
            ->get()
            ->unique('predicate');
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
                ->view('pages.assessment.activities.partials._workspace', $data)
                ->header('HX-Trigger', json_encode($triggers));
        }

        return back()->with('status', $text);
    }
}
