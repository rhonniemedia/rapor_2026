<?php

namespace App\Http\Controllers\Teaching;

use App\Http\Controllers\Assessment\Grades\GradeAssessmentController;
use App\Models\Rapor\Score;
use App\Models\Rapor\TeachingAssignment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * Kelas Ajar > Rombongan Belajar.
 *
 * index : daftar penugasan mengajar (rombel x mapel) milik user pada semester terpilih, dengan progres input nilai.
 * show  : input nilai akhir untuk satu penugasan. Memakai ulang logika dan partial Nilai Akhir
 *         (GradeAssessmentController), sehingga aturan akses dan simpan/hapus/generate hanya ada di satu tempat.
 */
class TeachingClassController extends GradeAssessmentController
{
    public function index(Request $request)
    {
        $user = $request->user();
        $semester = $this->academicPeriod->current();

        $rows = collect();

        if ($semester && filled($user->staff_id)) {
            $rows = TeachingAssignment::query()
                ->with(['subject', 'classGroup.concentration'])
                ->where('staff_id', $user->staff_id)
                ->whereHas('classGroup', fn(Builder $q) => $q->where('semester_id', $semester->id))
                ->whereHas('subject', fn(Builder $s) => $s->where('status', 'active'))
                ->get()
                ->map(fn(TeachingAssignment $ta) => $this->progressFor($ta, (string) $semester->id))
                ->sortBy(fn(array $r) => sprintf(
                    '%02d|%s|%s',
                    (int) $r['classGroup']->grade_level,
                    mb_strtolower((string) $r['classGroup']->display_name),
                    mb_strtolower((string) $r['subject']->name)
                ))
                ->values();
        }

        $target = (int) $rows->sum('total');
        $filled = (int) $rows->sum('scored');

        return view('pages.teaching.classes.index', [
            'semester' => $semester,
            'rows'     => $rows,
            'summary'  => [
                'assignments' => $rows->count(),
                'complete'    => $rows->where('percent', '>=', 100)->count(),
                'target'      => $target,
                'filled'      => $filled,
                'percent'     => $target > 0 ? (int) floor($filled / $target * 100) : 0,
            ],
        ]);
    }

    public function show(Request $request, TeachingAssignment $teachingAssignment)
    {
        $semester = $this->academicPeriod->current();
        $teachingAssignment->load('classGroup');

        // Penugasan harus berada pada semester yang sedang dipilih.
        if (! $semester || (string) $teachingAssignment->classGroup?->semester_id !== (string) $semester->id) {
            return redirect()
                ->route('teaching.classes.index')
                ->with('warning', 'Penugasan tersebut bukan bagian dari semester yang sedang dipilih.');
        }

        // Aturan akses yang sama dengan Nilai Akhir: admin, wali kelas rombel itu, atau guru pengampu.
        $assignment = $this->resolveAuthorizedAssignment(
            $request->user(),
            (string) $semester->id,
            (string) $teachingAssignment->class_group_id,
            (string) $teachingAssignment->id
        );

        abort_if($assignment === null, 403);

        $request->merge([
            'class_group_id'         => $assignment->class_group_id,
            'teaching_assignment_id' => $assignment->id,
        ]);
        $request->attributes->set('workspaceLocked', true);

        return view('pages.teaching.classes.show', $this->buildWorkspaceData($request) + [
            'assignment' => $assignment,
        ]);
    }

    /** Progres input nilai satu penugasan: siswa yang sudah punya nilai / siswa yang berhak dinilai. */
    private function progressFor(TeachingAssignment $ta, string $semesterId): array
    {
        $eligible = $this->eligibleStudents($ta->classGroup, $ta->subject);
        $total = $eligible->count();

        $scored = $total === 0 ? 0 : Score::query()
            ->where('semester_id', $semesterId)
            ->where('subject_id', $ta->subject_id)
            ->whereIn('student_id', $eligible->pluck('id'))
            ->count();

        return [
            'assignment' => $ta,
            'classGroup' => $ta->classGroup,
            'subject'    => $ta->subject,
            'total'      => $total,
            'scored'     => $scored,
            'percent'    => $total > 0 ? (int) floor($scored / $total * 100) : 0,
        ];
    }
}
