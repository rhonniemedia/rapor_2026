<?php

namespace App\Services\Rapor;

use App\Models\ClassGroup;
use App\Models\Data;
use App\Models\Rapor\ReportSetting;
use App\Models\Rapor\Score;
use App\Models\StudentVault;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Data dashboard: progres pengisian penilaian per rombel, per mapel, dan ringkasan sekolah.
 *
 * Definisi "terisi" mengikuti halaman pengisiannya:
 *  - Nilai akhir  : baris rapor_scores (tidak dihapus) untuk tiap siswa yang berhak pada tiap penugasan mapel aktif.
 *                   Mapel agama hanya dihitung untuk siswa seagama (sama dengan GradeAssessmentController).
 *  - Kokurikuler  : siswa rombel yang sudah punya predikat.
 *  - Kehadiran    : siswa rombel yang sudah punya rekap kehadiran.
 *  - Catatan wali : siswa rombel yang sudah punya catatan (tidak kosong).
 *  - Ekstrakurikuler : peserta ekskul (siswa rombel yang punya nilai ekskul) yang keterangannya sudah terisi.
 */
class DashboardService
{
    private const METRICS = ['nilai', 'kokurikuler', 'kehadiran', 'catatan', 'ekskul'];

    /* ------------------------------ Admin ------------------------------ */

    public function admin(string $semesterId): array
    {
        $snap = $this->snapshot($semesterId, null, true, null);
        $classes = $snap['classes'];

        $overall = [];
        foreach (self::METRICS as $metric) {
            $overall[$metric] = $this->sum($classes, $metric);
        }

        $noHomeroom = array_values(array_filter($classes, fn($c) => $c['homeroom_id'] === null));
        $noAssignments = array_values(array_filter($classes, fn($c) => $c['assignments'] === []));

        $noTeacher = [];
        foreach ($classes as $class) {
            foreach ($class['assignments'] as $assignment) {
                if ($assignment['staff_id'] === null) {
                    $noTeacher[] = ['class' => $class['name'], 'subject' => $assignment['subject'], 'url' => $class['urls']['rombel']];
                }
            }
        }

        $lowest = collect($classes)
            ->filter(fn($c) => $c['metrics']['nilai']['pct'] !== null)
            ->sortBy(fn($c) => $c['metrics']['nilai']['pct'])
            ->take(5)
            ->values()
            ->all();

        $setting = ReportSetting::with('headmaster')->where('semester_id', $semesterId)->first();

        $activities = Score::query()
            ->with(['student', 'subject', 'updater.staff'])
            ->where('semester_id', $semesterId)
            ->orderByDesc('updated_at')
            ->limit(8)
            ->get()
            ->map(fn($s) => [
                'student' => $s->student?->name ?? '-',
                'subject' => $s->subject?->name ?? '-',
                'by'      => $s->updater?->staff?->name ?? $s->updater?->username ?? 'Sistem',
                'at'      => $s->updated_at,
            ])
            ->all();

        return [
            'classes'     => $classes,
            'overall'     => $overall,
            'stats'       => [
                'classes'     => count($classes),
                'students'    => $snap['students'],
                'teachers'    => $snap['teachers'],
                'assignments' => $snap['assignments'],
            ],
            'issues'      => [
                'no_homeroom'     => $noHomeroom,
                'no_assignments'  => $noAssignments,
                'no_teacher'      => $noTeacher,
                'no_setting'      => $setting === null,
            ],
            'lowest'      => $lowest,
            'setting'     => $setting ? [
                'date'      => $setting->report_date,
                'headmaster' => $setting->headmaster?->name_with_title,
            ] : null,
            'activities'  => $activities,
        ];
    }

    /* ---------------------------- Wali kelas --------------------------- */

    /** Rombel yang diwalikan pengguna, lengkap dengan lima jenis progres dan rincian per mapel. */
    public function homeroom(User $user, string $semesterId): array
    {
        if ($user->staff_id === null) {
            return [];
        }

        $groupIds = ClassGroup::query()
            ->where('semester_id', $semesterId)
            ->where('homeroom_teacher_id', $user->staff_id)
            ->pluck('id')
            ->all();

        if ($groupIds === []) {
            return [];
        }

        return $this->snapshot($semesterId, $groupIds, true, null)['classes'];
    }

    /* ------------------------------- Guru ------------------------------ */

    /** Kelas yang diampu pengguna, hanya mapel penugasannya sendiri. */
    public function teacher(User $user, string $semesterId): array
    {
        if ($user->staff_id === null) {
            return [];
        }

        $groupIds = DB::table('rapor_teaching_assignments as t')
            ->join('rapor_subjects as s', 's.id', '=', 't.subject_id')
            ->join('acd_class_groups as g', 'g.id', '=', 't.class_group_id')
            ->where('g.semester_id', $semesterId)
            ->where('t.staff_id', $user->staff_id)
            ->where('s.status', 'active')
            ->pluck('t.class_group_id')
            ->unique()
            ->values()
            ->all();

        if ($groupIds === []) {
            return [];
        }

        $classes = $this->snapshot($semesterId, $groupIds, false, $user->staff_id)['classes'];

        return array_values(array_filter($classes, fn($c) => $c['assignments'] !== []));
    }

    /** Total terisi/seharusnya dari satu jenis metrik pada daftar rombel. */
    public function sum(array $classes, string $metric): array
    {
        $filled = array_sum(array_map(fn($c) => $c['metrics'][$metric]['filled'], $classes));
        $expected = array_sum(array_map(fn($c) => $c['metrics'][$metric]['expected'], $classes));

        return ['filled' => $filled, 'expected' => $expected, 'pct' => $this->pct($filled, $expected)];
    }

    /* ----------------------------- Inti hitung ----------------------------- */

    private function snapshot(string $semesterId, ?array $groupIds, bool $classMetrics, ?string $onlyStaffId): array
    {
        $groups = ClassGroup::query()
            ->with(['concentration', 'homeroomTeacher'])
            ->where('semester_id', $semesterId)
            ->when($groupIds !== null, fn($q) => $q->whereIn('id', $groupIds))
            ->orderByRaw('CAST(grade_level AS UNSIGNED) ASC')
            ->orderBy('name')
            ->orderBy('group_number')
            ->get();

        if ($groups->isEmpty()) {
            return ['classes' => [], 'students' => 0, 'teachers' => 0, 'assignments' => 0];
        }

        $groupIdList = $groups->pluck('id')->all();

        // Anggota rombel: aturan tunggal ClassGroup::activeClassGroupStudents().
        $members = [];
        foreach ($groups as $g) {
            $members[$g->id] = $g->activeClassGroupStudents()
                ->pluck('acd_class_group_students.student_id')
                ->unique()
                ->values()
                ->all();
        }
        $allStudents = collect($members)->flatten()->unique()->values();

        $assignmentRows = DB::table('rapor_teaching_assignments as t')
            ->join('rapor_subjects as s', 's.id', '=', 't.subject_id')
            ->whereIn('t.class_group_id', $groupIdList)
            ->where('s.status', 'active')
            ->when($onlyStaffId !== null, fn($q) => $q->where('t.staff_id', $onlyStaffId))
            ->get(['t.id', 't.class_group_id', 't.subject_id', 't.staff_id', 's.name as subject_name', 's.code as subject_code', 's.is_religion_subject', 's.religion']);

        // Nilai yang sudah ada: kunci "mapel|siswa".
        $scored = [];
        $subjectIds = $assignmentRows->pluck('subject_id')->unique()->values()->all();
        if ($subjectIds !== []) {
            $rows = DB::table('rapor_scores')
                ->where('semester_id', $semesterId)
                ->whereNull('deleted_at')
                ->whereIn('subject_id', $subjectIds)
                ->select('student_id', 'subject_id')
                ->cursor();

            foreach ($rows as $r) {
                $scored[$r->subject_id . '|' . $r->student_id] = true;
            }
        }

        // Agama siswa, hanya dimuat bila ada mapel agama.
        $religions = [];
        if ($assignmentRows->contains(fn($a) => $a->is_religion_subject && filled($a->religion))) {
            foreach ($allStudents->chunk(500) as $chunk) {
                foreach (StudentVault::whereIn('student_id', $chunk->all())->get(['student_id', 'religion_encrypted']) as $v) {
                    $religions[$v->student_id] = mb_strtolower(trim((string) $v->religion_encrypted));
                }
            }
        }

        $staffNames = Data::whereIn('id', $assignmentRows->pluck('staff_id')->filter()->unique()->values()->all())
            ->pluck('name', 'id');

        $sets = [];
        $ekskul = [];
        if ($classMetrics) {
            $sets['kokurikuler'] = $this->pairSet('rapor_cocurriculars', $groupIdList, fn($q) => $q->whereNotNull('predicate')->where('predicate', '!=', ''));
            $sets['kehadiran'] = $this->pairSet('rapor_attendances', $groupIdList);
            $sets['catatan'] = $this->pairSet('rapor_homeroom_notes', $groupIdList, fn($q) => $q->whereNotNull('note')->where('note', '!=', ''));

            $rows = DB::table('rapor_extracurricular_members')
                ->where('semester_id', $semesterId)
                ->select('student_id', 'description')
                ->cursor();

            foreach ($rows as $r) {
                $ekskul[$r->student_id]['total'] = ($ekskul[$r->student_id]['total'] ?? 0) + 1;
                if (filled($r->description)) {
                    $ekskul[$r->student_id]['filled'] = ($ekskul[$r->student_id]['filled'] ?? 0) + 1;
                }
            }
        }

        $classes = [];
        foreach ($groups as $g) {
            $ids = $members[$g->id];
            $assignments = [];
            $nilaiFilled = 0;
            $nilaiExpected = 0;

            foreach ($assignmentRows->where('class_group_id', $g->id) as $a) {
                $eligible = $ids;

                if ($a->is_religion_subject && filled($a->religion)) {
                    $target = mb_strtolower(trim((string) $a->religion));
                    $eligible = array_values(array_filter(
                        $ids,
                        fn($sid) => ($religions[$sid] ?? '') !== '' && $religions[$sid] === $target
                    ));
                }

                $expected = count($eligible);
                $filled = 0;
                foreach ($eligible as $sid) {
                    if (isset($scored[$a->subject_id . '|' . $sid])) {
                        $filled++;
                    }
                }

                $assignments[] = [
                    'id'       => $a->id,
                    'subject'  => $a->subject_name,
                    'code'     => $a->subject_code,
                    'staff_id' => $a->staff_id,
                    'staff'    => $staffNames[$a->staff_id] ?? null,
                    'filled'   => $filled,
                    'expected' => $expected,
                    'pct'      => $this->pct($filled, $expected),
                    'url'      => route('assessment.grades.index', ['class_group_id' => $g->id, 'teaching_assignment_id' => $a->id]),
                ];

                $nilaiFilled += $filled;
                $nilaiExpected += $expected;
            }

            usort($assignments, fn($x, $y) => strcmp(mb_strtolower($x['subject']), mb_strtolower($y['subject'])));

            $metrics = ['nilai' => $this->metric($nilaiFilled, $nilaiExpected)];

            if ($classMetrics) {
                $count = fn(string $key) => count(array_filter($ids, fn($sid) => isset($sets[$key][$g->id . '|' . $sid])));
                $total = count($ids);

                $metrics['kokurikuler'] = $this->metric($count('kokurikuler'), $total);
                $metrics['kehadiran'] = $this->metric($count('kehadiran'), $total);
                $metrics['catatan'] = $this->metric($count('catatan'), $total);

                $ekskulTotal = 0;
                $ekskulFilled = 0;
                foreach ($ids as $sid) {
                    $ekskulTotal += $ekskul[$sid]['total'] ?? 0;
                    $ekskulFilled += $ekskul[$sid]['filled'] ?? 0;
                }
                $metrics['ekskul'] = $this->metric($ekskulFilled, $ekskulTotal);
            }

            $query = ['class_group_id' => $g->id];

            $classes[] = [
                'id'          => $g->id,
                'name'        => $g->display_name,
                'students'    => count($ids),
                'homeroom_id' => $g->homeroom_teacher_id,
                'homeroom'    => $g->homeroomTeacher?->name_with_title,
                'metrics'     => $metrics,
                'assignments' => $assignments,
                'urls'        => [
                    'nilai'       => route('assessment.grades.index', $query),
                    'kokurikuler' => route('assessment.cocurricular.index', $query),
                    'kehadiran'   => route('assessment.attendance.index', $query),
                    'catatan'     => route('assessment.remarks.index', $query),
                    'ekskul'      => route('assessment.activities.index', $query),
                    'leger'       => route('reports.results.index', $query),
                    'rombel'      => route('classes.classes.show', $g->id),
                ],
            ];
        }

        return [
            'classes'     => $classes,
            'students'    => $allStudents->count(),
            'teachers'    => $assignmentRows->pluck('staff_id')->filter()->unique()->count(),
            'assignments' => $assignmentRows->count(),
        ];
    }

    private function pairSet(string $table, array $groupIds, ?callable $filter = null): array
    {
        $rows = DB::table($table)
            ->whereIn('class_group_id', $groupIds)
            ->when($filter, fn($q) => $filter($q))
            ->select('class_group_id', 'student_id')
            ->cursor();

        $set = [];
        foreach ($rows as $r) {
            $set[$r->class_group_id . '|' . $r->student_id] = true;
        }

        return $set;
    }

    private function metric(int $filled, int $expected): array
    {
        return ['filled' => $filled, 'expected' => $expected, 'pct' => $this->pct($filled, $expected)];
    }

    /** Persen bulat ke bawah; hanya 100 bila benar-benar lengkap. Null bila tidak ada yang diharapkan. */
    private function pct(int $filled, int $expected): ?int
    {
        if ($expected <= 0) {
            return null;
        }

        return $filled >= $expected ? 100 : (int) floor($filled / $expected * 100);
    }
}
