<?php

namespace App\Http\Controllers\Classes\Classes;

use App\Http\Controllers\Controller;
use App\Models\ClassGroup;
use App\Models\CoreConcentration;
use App\Models\Rapor\TeachingAssignment;
use App\Services\AcademicPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;

class ClassGroupController extends Controller
{
    private const VIEW = 'pages.classes.classes';
    private const PER_PAGE = 10;

    public function index(Request $request)
    {
        $semesterId = $this->selectedSemesterId();
        $filters = $this->filters($request->query());

        $classGroups = ClassGroup::paginateForIndex(
            $semesterId,
            $filters['search'],
            $filters['grade_level'],
            $filters['concentration_id'],
            $filters['page'],
            self::PER_PAGE,
            route('classes.classes.index'),
            array_filter([
                'search'           => $filters['search'],
                'grade_level'      => $filters['grade_level'],
                'concentration_id' => $filters['concentration_id'],
            ])
        );

        return view(self::VIEW . '.index', [
            'classGroups'          => $classGroups,
            'search'               => $filters['search'],
            'filterGradeLevel'     => $filters['grade_level'],
            'filterConcentration'  => $filters['concentration_id'],
            'gradeLevelOptions'    => [
                ['value' => '', 'label' => 'Semua Tingkat'],
                ['value' => '10', 'label' => 'Tingkat 10 (X)'],
                ['value' => '11', 'label' => 'Tingkat 11 (XI)'],
                ['value' => '12', 'label' => 'Tingkat 12 (XII)'],
            ],
            'concentrationOptions' => $this->concentrationOptions(),
        ]);
    }

    public function show(Request $request, ClassGroup $classGroup)
    {
        $semesterId = $this->selectedSemesterId();

        // Pastikan rombel sesuai dengan tahun ajaran / semester yang dipilih user
        if (filled($semesterId) && (string) $classGroup->semester_id !== (string) $semesterId) {
            return redirect()
                ->route('classes.classes.index')
                ->with('warning', 'Rombongan belajar tersebut bukan bagian dari tahun ajaran/semester yang sedang dipilih.');
        }

        $classGroup->load([
            'semester.academicYear',
            'concentration',
            'homeroomTeacher.vault',
            'classGroupCurriculum.academicYearCurriculum.curriculum',
        ])->loadCount([
            'activeClassGroupStudents as total_students_count',
            'activeClassGroupStudents as male_students_count' => fn($q) => $q->whereHas('student', fn($s) => $s->where('gender', 'L')),
            'activeClassGroupStudents as female_students_count' => fn($q) => $q->whereHas('student', fn($s) => $s->where('gender', 'P')),
            'teachingAssignments as total_teachers_count',
        ]);

        // Kurikulum efektif (pilihan eksplisit rombel, atau pemetaan tingkat di tahun ajaran) + jumlah mapel
        // pada struktur kurikulumnya; dipakai untuk info rombel dan membatasi penugasan guru.
        $effectiveCurriculum   = $classGroup->effectiveAcademicYearCurriculum()?->curriculum;
        $structureSubjectCount = count(ClassGroupTeacherController::curriculumSubjectIds($classGroup));

        $studentFilters = ClassGroupStudentController::filters($request->query());
        $teacherFilters = ClassGroupTeacherController::filters($request->query());

        $sharedAppends = array_filter([
            'student_search' => $studentFilters['search'],
            'teacher_search' => $teacherFilters['search'],
        ]);

        $students = $classGroup->paginateActiveStudents(
            $studentFilters['search'],
            $studentFilters['page'],
            ClassGroupStudentController::perPage(),
            route('classes.classes.show', $classGroup->id),
            $sharedAppends
        );

        $teachingAssignments = TeachingAssignment::paginateForClassGroup(
            $classGroup->id,
            $teacherFilters['search'],
            $teacherFilters['page'],
            ClassGroupTeacherController::perPage(),
            route('classes.classes.show', $classGroup->id),
            $sharedAppends
        );

        $activeTab = $request->query('tab') === 'teachers' ? 'teachers' : 'students';

        return view(self::VIEW . '.show.index', [
            'classGroup'          => $classGroup,
            'activeTab'           => $activeTab,
            'effectiveCurriculum'   => $effectiveCurriculum,
            'structureSubjectCount' => $structureSubjectCount,
            'students'            => $students,
            'studentSearch'       => $studentFilters['search'],
            'studentListUrl'      => $students->url($students->currentPage()),
            'teachingAssignments' => $teachingAssignments,
            'teacherSearch'       => $teacherFilters['search'],
            'teacherListUrl'      => $teachingAssignments->url($teachingAssignments->currentPage()),
        ]);
    }

    private function selectedSemesterId(): ?string
    {
        $shared = View::shared('currentAcademicPeriod');

        if (is_object($shared) && filled($shared->id ?? null)) {
            return (string) $shared->id;
        }

        $period = app(AcademicPeriod::class);

        if (method_exists($period, 'selectedId')) {
            return $period->selectedId();
        }

        if (method_exists($period, 'id')) {
            return $period->id();
        }

        return $period->currentId();
    }

    private function filters(array $query): array
    {
        $gradeLevel = (string) ($query['grade_level'] ?? '');

        return [
            'search'           => trim((string) ($query['search'] ?? '')),
            'grade_level'      => in_array($gradeLevel, ['10', '11', '12'], true) ? $gradeLevel : '',
            'concentration_id' => trim((string) ($query['concentration_id'] ?? '')),
            'page'             => max(1, (int) ($query['page'] ?? 1)),
        ];
    }

    private function concentrationOptions(): array
    {
        return CoreConcentration::query()
            ->where('status', 'active')
            ->orderBy('name')
            ->get(['id', 'name', 'alias'])
            ->map(fn($c) => [
                'value' => (string) $c->id,
                'label' => $c->alias ? "{$c->name} ({$c->alias})" : (string) $c->name,
            ])
            ->prepend(['value' => '', 'label' => 'Semua Konsentrasi Keahlian'])
            ->values()
            ->all();
    }
}
