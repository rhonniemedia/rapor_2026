<?php

namespace App\Http\Controllers\Homeroom;

use App\Http\Controllers\Controller;
use App\Models\ClassGroup;
use App\Services\AcademicPeriod;
use App\Services\Rapor\RaporAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;

/** Kelas Binaan > Data Pelajar: siswa dari kelas perwalian user yang login (read-only untuk saat ini). */
class HomeroomStudentController extends Controller
{
    private const VIEW = 'pages.homeroom.students.index';
    private const PER_PAGE = 10;

    public function index(Request $request, RaporAccess $access)
    {
        $semesterId = $this->selectedSemesterId();

        // Hanya kelas yang user wali-i pada semester terpilih.
        $groups = filled($semesterId)
            ? $access->homeroomClassGroups($request->user(), $semesterId)
            : collect();

        if ($groups->isEmpty()) {
            return view(self::VIEW, ['groups' => $groups, 'classGroup' => null]);
        }

        // Kalau wali punya lebih dari satu kelas, boleh pilih lewat ?class_group_id=
        $row = $groups->firstWhere('id', (string) $request->query('class_group_id')) ?? $groups->first();

        $classGroup = ClassGroup::with([
            'semester.academicYear',
            'concentration',
            'homeroomTeacher.vault',
            'classGroupCurriculum.academicYearCurriculum.curriculum',
        ])->findOrFail($row->id);

        // Pengaman lapis kedua (admin lolos lewat before(), wali hanya kelasnya sendiri).
        Gate::authorize('view', $classGroup);

        // Ringkasan info rombel (sama seperti halaman detail rombel milik admin).
        $classGroup->loadCount([
            'activeClassGroupStudents as total_students_count',
            'activeClassGroupStudents as male_students_count' => fn($q) => $q->whereHas('student', fn($s) => $s->where('gender', 'L')),
            'activeClassGroupStudents as female_students_count' => fn($q) => $q->whereHas('student', fn($s) => $s->where('gender', 'P')),
            'teachingAssignments as total_teachers_count',
        ]);
        $effectiveCurriculum = $classGroup->effectiveAcademicYearCurriculum()?->curriculum;

        $search = trim((string) $request->query('student_search', ''));
        $page   = max(1, (int) $request->query('student_page', 1));

        $students = $classGroup->paginateActiveStudents(
            $search,
            $page,
            self::PER_PAGE,
            route('homeroom.students.index'),
            ['student_search' => $search, 'class_group_id' => $classGroup->id]
        );

        return view(self::VIEW, [
            'groups'         => $groups,
            'classGroup'     => $classGroup,
            'effectiveCurriculum' => $effectiveCurriculum,
            'students'       => $students,
            'studentSearch'  => $search,
            'studentListUrl' => $students->url($students->currentPage()),
        ]);
    }

    private function selectedSemesterId(): ?string
    {
        $shared = View::shared('currentAcademicPeriod');

        if (is_object($shared) && filled($shared->id ?? null)) {
            return (string) $shared->id;
        }

        $period = app(AcademicPeriod::class);

        return method_exists($period, 'selectedId') ? $period->selectedId() : $period->currentId();
    }
}
