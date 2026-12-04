<?php

namespace App\Services\Rapor;

use App\Http\Controllers\Classes\Classes\ClassGroupTeacherController;
use App\Models\ClassGroup;
use App\Models\CoreSchool;
use App\Models\Data;
use App\Models\Rapor\Attendance;
use App\Models\Rapor\Cocurricular;
use App\Models\Rapor\ReportSetting;
use App\Models\Rapor\Score;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Menyusun data leger nilai satu rombel.
 *
 * Aturan hitung:
 *  - JML  = jumlah nilai semua mapel yang sudah terisi (> 0). Kokurikuler tidak ikut (isinya predikat).
 *  - RATA = JML / banyaknya mapel yang terisi pada siswa itu.
 *  - PRKT = urutan JML tertinggi di rombel; JML sama = peringkat sama, berikutnya melompat (1, 2, 2, 4).
 *  - Siswa tanpa satu pun nilai: JML/RATA/PRKT kosong ("-").
 */
class LegerService
{
    /**
     * @param  array<int,string>|null  $onlySubjectIds  null = semua mapel rombel
     * @param  bool  $full  false = tanpa KK, JML, RATA, PRKT, dan kehadiran (tampilan guru mapel)
     */
    public function build(ClassGroup $group, ?array $onlySubjectIds = null, bool $full = true): array
    {
        $group->loadMissing(['semester.academicYear', 'concentration', 'homeroomTeacher.vault']);

        $subjects = $this->subjects($group, $onlySubjectIds);
        $subjectIds = array_column($subjects, 'id');

        $members = $group->activeClassGroupStudents()
            ->with('student.vault')
            ->get()
            ->filter(fn($m) => $m->student)
            ->unique('student_id')
            ->sortBy(fn($m) => mb_strtolower((string) $m->student->name))
            ->values();

        $studentIds = $members->pluck('student_id')->all();

        $scores = [];
        if ($studentIds !== [] && $subjectIds !== []) {
            foreach (
                Score::query()
                    ->where('semester_id', $group->semester_id)
                    ->whereIn('student_id', $studentIds)
                    ->whereIn('subject_id', $subjectIds)
                    ->get(['student_id', 'subject_id', 'score']) as $row
            ) {
                $scores[$row->student_id][$row->subject_id] = (float) $row->score;
            }
        }

        $cocurriculars = $full
            ? Cocurricular::where('class_group_id', $group->id)->get(['student_id', 'predicate'])->keyBy('student_id')
            : collect();
        $attendances = $full
            ? Attendance::where('class_group_id', $group->id)->get()->keyBy('student_id')
            : collect();

        $rows = [];
        foreach ($members as $i => $member) {
            $student = $member->student;
            $values = [];
            foreach ($subjectIds as $sid) {
                $v = $scores[$student->id][$sid] ?? null;
                $values[$sid] = ($v !== null && $v > 0) ? $v : null;
            }

            $filled = array_filter($values, fn($v) => $v !== null);
            $sum = $filled === [] ? null : round(array_sum($filled), 2);
            $avg = $filled === [] ? null : round($sum / count($filled), 2);

            $att = $attendances->get($student->id);

            $rows[] = [
                'student_id'       => $student->id,
                'no'               => $i + 1,
                'nis'              => $student->nis ?: '-',
                'nisn'             => $student->vault?->nisn_encrypted ?: '-',
                'nama'             => $student->name,
                'jenis_kelamin'    => $student->gender ?? '-',
                'nilai'            => $values,
                'kokurikuler'      => $cocurriculars->get($student->id)?->predicate ?: '-',
                'jumlah'           => $sum,
                'rata_rata'        => $avg,
                'peringkat'        => null,
                'sakit'            => (int) ($att->sick_count ?? 0),
                'izin'             => (int) ($att->permission_count ?? 0),
                'tanpa_keterangan' => (int) ($att->unexcused_count ?? 0),
            ];
        }

        if ($full) {
            $rows = $this->applyRanks($rows);
        }

        return [
            'full'     => $full,
            'meta'     => $this->meta($group),
            'subjects' => $subjects,
            'students' => $rows,
        ];
    }

    /** Format nilai: 85,00 menjadi "85", 85,5 menjadi "85,5". */
    public static function fmt(?float $value): string
    {
        if ($value === null) {
            return '-';
        }

        return rtrim(rtrim(number_format($value, 2, ',', '.'), '0'), ',');
    }

    /**
     * Mapel rombel = mapel pada struktur kurikulum rombel (sumber yang sama dengan halaman Rombongan Belajar
     * dan penugasan guru), ditambah mapel yang dicatat langsung di rapor_class_group_subjects bila ada.
     * Urutan mengikuti sort_order pada struktur kurikulum, lalu nama.
     */
    private function subjects(ClassGroup $group, ?array $onlyIds): array
    {
        $ids = collect(ClassGroupTeacherController::curriculumSubjectIds($group))
            ->merge(DB::table('rapor_class_group_subjects')->where('class_group_id', $group->id)->pluck('subject_id'))
            ->filter()
            ->unique()
            ->values();

        if ($onlyIds !== null) {
            $ids = $ids->intersect($onlyIds)->values();
        }

        if ($ids->isEmpty()) {
            return [];
        }

        $order = $this->sortOrders($group, $ids->all());

        return DB::table('rapor_subjects')
            ->whereIn('id', $ids->all())
            ->get(['id', 'code', 'name'])
            ->map(fn($r) => ['id' => $r->id, 'kode' => $r->code, 'nama' => $r->name])
            ->sortBy(fn($s) => sprintf('%03d|%s', $order[$s['id']] ?? 999, mb_strtolower($s['nama'])))
            ->values()
            ->all();
    }

    /** @return array<string,int> subject_id => sort_order terkecil pada struktur kurikulum semester & tingkat rombel */
    private function sortOrders(ClassGroup $group, array $subjectIds): array
    {
        if (! Schema::hasColumns('rapor_curriculum_subjects', ['semester_id', 'grade_level', 'subject_id', 'sort_order'])) {
            return [];
        }

        return DB::table('rapor_curriculum_subjects')
            ->where('semester_id', $group->semester_id)
            ->where('grade_level', (int) $group->grade_level)
            ->whereIn('subject_id', $subjectIds)
            ->whereNotNull('sort_order')
            ->groupBy('subject_id')
            ->selectRaw('subject_id, MIN(sort_order) as so')
            ->pluck('so', 'subject_id')
            ->map(fn($v) => (int) $v)
            ->all();
    }

    private function applyRanks(array $rows): array
    {
        $sorted = collect($rows)
            ->filter(fn($r) => $r['jumlah'] !== null)
            ->sortByDesc('jumlah')
            ->values();

        $ranks = [];
        $rank = 0;
        $prev = null;
        foreach ($sorted as $index => $row) {
            if ($prev === null || $row['jumlah'] !== $prev) {
                $rank = $index + 1;
                $prev = $row['jumlah'];
            }
            $ranks[$row['student_id']] = $rank;
        }

        foreach ($rows as &$row) {
            $row['peringkat'] = $ranks[$row['student_id']] ?? null;
        }

        return $rows;
    }

    private function meta(ClassGroup $group): array
    {
        $school = CoreSchool::current();
        $setting = ReportSetting::with('headmaster.vault')->where('semester_id', $group->semester_id)->first();

        $person = fn(?Data $d) => [
            'nama' => $d?->name_with_title ?: '-',
            'nip'  => $d?->vault?->nip_encrypted ?: '-',
        ];

        $city = preg_replace('/^(Kabupaten|Kota)\s+/i', '', (string) ($school?->regency ?? ''));

        return [
            'setting'        => $setting,
            'sekolah'        => $school?->name ?? '-',
            'kota'           => $city !== '' ? $city : 'Kota',
            'tahun_ajaran'   => $group->semester?->academicYear?->name ?? '-',
            'semester'       => ReportSetting::typeLabel($group->semester?->type),
            'kelas'          => $group->display_name,
            'wali_kelas'     => $person($group->homeroomTeacher),
            'kepala_sekolah' => $person($setting?->headmaster),
            'tanggal_rapor'  => $setting?->report_date
                ? Carbon::parse($setting->report_date)->locale('id')->isoFormat('D MMMM Y')
                : '-',
        ];
    }
}
