<?php

namespace App\Http\Controllers\Classes\Classes;

use App\Http\Controllers\Controller;
use App\Http\Requests\Rapor\ClassGroupTeacherRequest;
use App\Models\ClassGroup;
use App\Models\Data;
use App\Models\Rapor\CurriculumSubject;
use App\Models\Rapor\Subject;
use App\Models\Rapor\TeachingAssignment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class ClassGroupTeacherController extends Controller
{
    private const VIEW = 'pages.classes.classes.show';
    private const PER_PAGE = 10;

    public function create(ClassGroup $classGroup)
    {
        $subjectOptions = self::subjectOptionsForClassGroup($classGroup);
        $staffData = self::staffFormData($subjectOptions);

        return view(self::VIEW . '.partials._teacher-modal-form', [
            'classGroup'             => $classGroup,
            'teachingAssignment'     => new TeachingAssignment(),
            'subjectOptions'         => $subjectOptions,
            'staffOptions'           => $staffData['allStaffOptions'],
            'allStaffOptions'        => $staffData['allStaffOptions'],
            'religionStaffBySubject' => $staffData['religionStaffBySubject'],
        ]);
    }

    public function edit(ClassGroup $classGroup, TeachingAssignment $teachingAssignment)
    {
        abort_unless((string) $teachingAssignment->class_group_id === (string) $classGroup->id, 404);

        $teachingAssignment->load('subject');
        $subjectOptions = self::subjectOptionsForClassGroup($classGroup);
        $staffData = self::staffFormData($subjectOptions, $teachingAssignment->subject);

        $initialStaffOptions = $teachingAssignment->subject?->is_religion_subject
            ? ($staffData['religionStaffBySubject'][(string) $teachingAssignment->subject_id] ?? [['value' => '', 'label' => '-- Belum Ditentukan (Opsional) --']])
            : $staffData['allStaffOptions'];

        return view(self::VIEW . '.partials._teacher-modal-form', [
            'classGroup'             => $classGroup,
            'teachingAssignment'     => $teachingAssignment,
            'subjectOptions'         => $subjectOptions,
            'staffOptions'           => $initialStaffOptions,
            'allStaffOptions'        => $staffData['allStaffOptions'],
            'religionStaffBySubject' => $staffData['religionStaffBySubject'],
        ]);
    }

    public function confirmDelete(ClassGroup $classGroup, TeachingAssignment $teachingAssignment)
    {
        abort_unless((string) $teachingAssignment->class_group_id === (string) $classGroup->id, 404);

        $teachingAssignment->load(['subject', 'staff']);

        return view(self::VIEW . '.partials._teacher-modal-delete', compact('classGroup', 'teachingAssignment'));
    }

    public function store(ClassGroupTeacherRequest $request, ClassGroup $classGroup)
    {
        $validated = $request->validated();

        // Mapel harus ada di struktur kurikulum rombel ini dan belum ditugaskan (jangan hanya andalkan dropdown).
        $allowedSubjectIds = collect(self::subjectOptionsForClassGroup($classGroup))->pluck('value')->all();

        if (! in_array((string) $validated['subject_id'], $allowedSubjectIds, true)) {
            return response('', 200)->withHeaders(
                ['HX-Reswap' => 'none'] + $this->notify(
                    'Mata pelajaran tidak ada pada struktur kurikulum rombel ini atau sudah ditugaskan.',
                    'error',
                    false
                )
            );
        }

        TeachingAssignment::create([
            'class_group_id' => $classGroup->id,
            'subject_id'     => $validated['subject_id'],
            'staff_id'       => $validated['staff_id'] ?? null,
        ]);

        return $this->tableResponse($request, $classGroup, $this->notify('Penugasan guru mengajar berhasil ditambahkan.'));
    }

    public function update(ClassGroupTeacherRequest $request, ClassGroup $classGroup, TeachingAssignment $teachingAssignment)
    {
        abort_unless((string) $teachingAssignment->class_group_id === (string) $classGroup->id, 404);

        $validated = $request->validated();

        $teachingAssignment->update([
            'staff_id' => $validated['staff_id'] ?? null,
        ]);

        return $this->tableResponse($request, $classGroup, $this->notify('Penugasan guru mengajar berhasil diperbarui.'));
    }

    public function destroy(Request $request, ClassGroup $classGroup, TeachingAssignment $teachingAssignment)
    {
        abort_unless((string) $teachingAssignment->class_group_id === (string) $classGroup->id, 404);

        $teachingAssignment->delete();

        return $this->tableResponse($request, $classGroup, $this->notify('Penugasan guru mengajar berhasil dihapus.'));
    }

    public static function filters(array $query): array
    {
        return [
            'search' => trim((string) ($query['teacher_search'] ?? '')),
            'page'   => max(1, (int) ($query['teacher_page'] ?? 1)),
        ];
    }

    public static function perPage(): int
    {
        return self::PER_PAGE;
    }

    /**
     * ID mapel pada STRUKTUR KURIKULUM rombel: semester + kurikulum efektif + tingkat,
     * untuk jurusan umum (concentration_id null) atau jurusan rombel ini.
     * Kosong bila kurikulum belum ditetapkan atau strukturnya belum diatur.
     *
     * @return string[]
     */
    public static function curriculumSubjectIds(ClassGroup $classGroup): array
    {
        $curriculumId = $classGroup->effectiveAcademicYearCurriculum()?->curriculum_id;

        if (blank($curriculumId)) {
            return [];
        }

        return CurriculumSubject::query()
            ->where('semester_id', $classGroup->semester_id)
            ->where('curriculum_id', $curriculumId)
            ->where('grade_level', (int) $classGroup->grade_level)
            ->where(function ($q) use ($classGroup) {
                $q->whereNull('concentration_id')
                    ->orWhere('concentration_id', $classGroup->concentration_id);
            })
            ->pluck('subject_id')
            ->map(fn($id) => (string) $id)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Pilihan mapel untuk penugasan guru: HANYA mapel yang sudah diatur di struktur kurikulum rombel
     * dan belum ditugaskan. Jika struktur belum ada, hasilnya kosong (tidak ada fallback ke semua mapel).
     */
    public static function subjectOptionsForClassGroup(ClassGroup $classGroup): array
    {
        $structureSubjectIds = self::curriculumSubjectIds($classGroup);

        if ($structureSubjectIds === []) {
            return [];
        }

        $assignedSubjectIds = TeachingAssignment::query()
            ->where('class_group_id', $classGroup->id)
            ->pluck('subject_id')
            ->all();

        $query = Subject::query()
            ->where('status', Subject::STATUS_ACTIVE)
            ->whereIn('id', $structureSubjectIds)
            ->when(! empty($assignedSubjectIds), fn($q) => $q->whereNotIn('id', $assignedSubjectIds))
            ->orderBy('name');

        return $query->get(['id', 'code', 'name', 'is_religion_subject', 'religion'])
            ->map(fn(Subject $s) => [
                'value'               => (string) $s->id,
                'label'               => filled($s->code) ? "{$s->name} ({$s->code})" : (string) $s->name,
                'is_religion_subject' => (bool) $s->is_religion_subject,
                'religion'            => $s->religion,
            ])
            ->values()
            ->all();
    }

    public static function staffFormData(array $subjectOptions = [], ?Subject $extraSubject = null): array
    {
        $query = Data::query()
            ->with(['vault', 'religionTeacher'])
            ->orderBy('name');

        if (Schema::hasColumn('staff_data', 'status')) {
            $query->where('status', 'active');
        }

        $staffList = $query->get();

        $defaultOption = ['value' => '', 'label' => '-- Belum Ditentukan (Opsional) --'];

        $allStaffOptions = $staffList
            ->map(fn(Data $staff) => [
                'value' => (string) $staff->id,
                'label' => $staff->name_with_title ?: (string) $staff->name,
            ])
            ->prepend($defaultOption)
            ->values()
            ->all();

        $subjectIds = collect($subjectOptions)
            ->filter(fn(array $opt) => ! empty($opt['is_religion_subject']))
            ->pluck('value')
            ->all();

        if ($extraSubject?->is_religion_subject) {
            $subjectIds[] = (string) $extraSubject->id;
        }

        $religionSubjects = empty($subjectIds)
            ? collect()
            : Subject::query()->whereIn('id', array_unique($subjectIds))->get();

        $religionStaffBySubject = [];

        foreach ($religionSubjects as $subject) {
            $filtered = $staffList->filter(fn(Data $staff) => self::staffMatchesSubjectReligion($staff, $subject));

            $religionStaffBySubject[(string) $subject->id] = $filtered
                ->map(fn(Data $staff) => [
                    'value' => (string) $staff->id,
                    'label' => $staff->name_with_title ?: (string) $staff->name,
                ])
                ->prepend($defaultOption)
                ->values()
                ->all();
        }

        return [
            'allStaffOptions'        => $allStaffOptions,
            'religionStaffBySubject' => $religionStaffBySubject,
        ];
    }

    public static function allowedStaffIdsForSubject(?Subject $subject): ?array
    {
        if (! $subject || ! $subject->is_religion_subject) {
            return null;
        }

        $query = Data::query()->with(['vault', 'religionTeacher']);

        if (Schema::hasColumn('staff_data', 'status')) {
            $query->where('status', 'active');
        }

        return $query->get()
            ->filter(fn(Data $staff) => self::staffMatchesSubjectReligion($staff, $subject))
            ->pluck('id')
            ->map(fn($id) => (string) $id)
            ->values()
            ->all();
    }

    private static function staffMatchesSubjectReligion(Data $staff, Subject $subject): bool
    {
        if (! $staff->religionTeacher || ! $staff->religionTeacher->is_religion_teacher) {
            return false;
        }

        $vault = $staff->vault;

        if (! $vault) {
            return false;
        }

        if (blank($subject->religion_hash) && blank($subject->religion)) {
            return true;
        }

        if (
            filled($subject->religion_hash) && filled($vault->religion_hash)
            && hash_equals((string) $subject->religion_hash, (string) $vault->religion_hash)
        ) {
            return true;
        }

        if (filled($subject->religion) && filled($vault->religion_encrypted)) {
            return mb_strtolower(trim((string) $subject->religion))
                === mb_strtolower(trim((string) $vault->religion_encrypted));
        }

        return false;
    }

    private function tableResponse(Request $request, ClassGroup $classGroup, array $headers = [])
    {
        parse_str((string) parse_url((string) $request->header('HX-Current-URL'), PHP_URL_QUERY), $query);
        $filters = self::filters($query);

        $extraAppends = array_filter([
            'student_search' => trim((string) ($query['student_search'] ?? '')),
            'teacher_search' => $filters['search'],
        ]);

        $list = TeachingAssignment::paginateForClassGroup(
            $classGroup->id,
            $filters['search'],
            $filters['page'],
            self::PER_PAGE,
            route('classes.classes.show', $classGroup->id),
            $extraAppends
        );

        if ($list->isEmpty() && $list->currentPage() > 1) {
            $list = TeachingAssignment::paginateForClassGroup(
                $classGroup->id,
                $filters['search'],
                $list->lastPage(),
                self::PER_PAGE,
                route('classes.classes.show', $classGroup->id),
                $extraAppends
            );
        }

        return response()
            ->view(self::VIEW . '.partials._teacher', [
                'classGroup'          => $classGroup,
                'teachingAssignments' => $list,
                'teacherListUrl'      => $list->url($list->currentPage()),
            ])
            ->withHeaders($headers);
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
