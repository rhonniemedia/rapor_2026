<?php

namespace App\Services\Rapor;

use App\Models\ClassGroup;
use App\Models\CoreSchool;
use App\Models\Data;
use App\Models\Rapor\Attendance;
use App\Models\Rapor\Cocurricular;
use App\Models\Rapor\ReportSetting;
use App\Models\Rapor\Score;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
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
 *
 * Aturan mapel:
 *  - Semua mapel Pendidikan Agama (Islam, Kristen, Katolik, Hindu, Buddha, Konghucu) digabung menjadi
 *    SATU kolom. Nilai tiap siswa diambil dari mapel agama yang terisi untuknya (satu siswa = satu agama),
 *    sehingga dihitung satu kali saja pada JML/RATA.
 *  - Kolom diurutkan per group mapel (Kelompok A dulu, lalu B), lalu sort_order di dalam group.
 */
class LegerService
{
    /** ID virtual untuk kolom gabungan Pendidikan Agama. */
    private const RELIGION_ID = 'agama';
    private const RELIGION_CODE = 'PA';
    private const RELIGION_NAME = 'Pendidikan Agama';

    /** Mapel dianggap mapel agama bila namanya diawali pola ini. */
    private const RELIGION_PATTERN = '/^\s*pendidikan\s+agama/i';

    /** Tabel master kelompok mapel: id, name, code (A = Umum, B = Kejuruan). */
    private const GROUP_TABLE = 'rapor_subject_groups';

    /** Label agama => pola yang dicari pada nama mapel agama. */
    private const RELIGION_LABELS = [
        'Islam'    => 'islam',
        'Kristen'  => 'kristen|protestan',
        'Katolik'  => 'kath?olik',
        'Hindu'    => 'hindu',
        'Buddha'   => 'budd?ha',
        'Konghucu' => 'kh?onghucu',
    ];

    /** subject_id mapel agama => label agama (Islam, Kristen, ...). Diisi oleh subjects(). */
    private array $religionLabels = [];

    /**
     * @param  array<int,string>|null  $onlySubjectIds  null = semua mapel rombel
     * @param  bool  $full  false = tanpa KK, JML, RATA, PRKT, dan kehadiran (tampilan guru mapel)
     */
    public function build(ClassGroup $group, ?array $onlySubjectIds = null, bool $full = true): array
    {
        $group->loadMissing(['semester.academicYear', 'concentration', 'homeroomTeacher.vault']);

        $subjects = $this->subjects($group, $onlySubjectIds);

        // Semua subject_id asli (kolom gabungan agama membawa beberapa id).
        $subjectIds = collect($subjects)->pluck('members')->flatten()->unique()->values()->all();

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
            $religionSid = null;
            foreach ($subjects as $subject) {
                // Kolom biasa: satu id. Kolom agama: ambil nilai mapel agama yang terisi pada siswa ini.
                $value = null;
                foreach ($subject['members'] as $sid) {
                    $v = $scores[$student->id][$sid] ?? null;
                    if ($v !== null && $v > 0) {
                        $value = $v;
                        if ($subject['id'] === self::RELIGION_ID) {
                            $religionSid = $sid;
                        }
                        break;
                    }
                }
                $values[$subject['id']] = $value;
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
                'agama'            => $this->religionOf($student, $religionSid),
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

    /** Inisial agama untuk kolom AGM: Islam = I, Kristen = KR, Katolik = KT, Hindu = H, Buddha = B, Konghucu = KH. */
    public static function religionInitial(?string $religion): string
    {
        $key = mb_strtolower(trim((string) $religion));
        if ($key === '') {
            return '-';
        }

        $map = [
            'islam'             => 'I',
            'kristen'           => 'KR',
            'protestan'         => 'KR',
            'kristen protestan' => 'KR',
            'katolik'           => 'KT',
            'katholik'          => 'KT',
            'hindu'             => 'H',
            'buddha'            => 'B',
            'budha'             => 'B',
            'konghucu'          => 'KH',
            'khonghucu'         => 'KH',
        ];

        return $map[$key] ?? mb_strtoupper(mb_substr($key, 0, 1));
    }

    /**
     * Mapel yang ditampilkan = mapel yang sudah diatur pada penugasan guru rombel ini
     * (rapor_teaching_assignments), tanpa duplikat bila satu mapel punya lebih dari satu penugasan.
     *
     * Mapel Pendidikan Agama digabung menjadi satu kolom. Urutan: group (A, B, ...), lalu sort_order
     * pada struktur kurikulum, lalu nama.
     *
     * @return array<int,array{id:string,kode:?string,nama:string,members:array<int,string>}>
     */
    private function subjects(ClassGroup $group, ?array $onlyIds): array
    {
        $this->religionLabels = [];

        $ids = DB::table('rapor_teaching_assignments')
            ->where('class_group_id', $group->id)
            ->distinct()
            ->pluck('subject_id');

        if ($onlyIds !== null) {
            $ids = $ids->intersect($onlyIds)->values();
        }

        if ($ids->isEmpty()) {
            return [];
        }

        $curriculum = $this->curriculumMeta($group, $ids->all());
        $subjectGroupCol = $this->groupColumn('rapor_subjects');
        $groupCodes = Schema::hasTable(self::GROUP_TABLE)
            ? DB::table(self::GROUP_TABLE)->pluck('code', 'id')->all()
            : [];

        $items = DB::table('rapor_subjects')
            ->whereIn('id', $ids->all())
            ->get()
            ->map(function ($r) use ($curriculum, $subjectGroupCol, $groupCodes) {
                $meta = $curriculum[$r->id] ?? ['so' => null, 'group' => null];

                $groupValue = $subjectGroupCol !== null ? ($r->{$subjectGroupCol} ?? null) : $meta['group'];
                // Ubah id kelompok menjadi kodenya (A, B, ...) agar bisa diurutkan.
                $groupValue = $groupValue === null ? null : ($groupCodes[$groupValue] ?? $groupValue);

                return [
                    'id'      => $r->id,
                    'kode'    => $r->code,
                    'nama'    => $r->name,
                    'group'   => $groupValue === null ? null : (string) $groupValue,
                    'so'      => $meta['so'],
                    'members' => [$r->id],
                    'is_rel'  => (bool) ($r->is_religion_subject ?? false),
                    'rel'     => $r->religion ?? null,
                ];
            });

        // Gabungkan semua mapel agama menjadi satu kolom.
        $religion = $items->filter(fn($s) => $s['is_rel'] || preg_match(self::RELIGION_PATTERN, (string) $s['nama']));

        if ($religion->isNotEmpty()) {
            foreach ($religion as $r) {
                $this->religionLabels[$r['id']] = trim((string) $r['rel']) !== ''
                    ? trim((string) $r['rel'])
                    : $this->religionLabel((string) $r['nama']);
            }

            $orders = $religion->pluck('so')->filter(fn($v) => $v !== null);
            $merged = [
                'id'      => self::RELIGION_ID,
                'kode'    => self::RELIGION_CODE,
                'nama'    => self::RELIGION_NAME,
                'group'   => $religion->pluck('group')->filter(fn($v) => $v !== null)->first(),
                'so'      => $orders->isEmpty() ? null : $orders->min(),
                'members' => $religion->pluck('id')->values()->all(),
            ];

            $items = $items->reject(fn($s) => in_array($s['id'], $merged['members'], true))->push($merged);
        }

        // Urutan: group (A dulu, lalu B, dst.; tanpa group paling akhir), lalu sort_order, lalu nama.
        return $items
            ->sort(function ($a, $b) {
                $ga = trim((string) ($a['group'] ?? ''));
                $gb = trim((string) ($b['group'] ?? ''));

                if ($ga === '' xor $gb === '') {
                    return $ga === '' ? 1 : -1;
                }

                return strnatcasecmp($ga, $gb)
                    ?: (($a['so'] ?? 999) <=> ($b['so'] ?? 999))
                    ?: strcasecmp($a['nama'], $b['nama']);
            })
            ->map(fn($s) => [
                'id'      => $s['id'],
                'kode'    => $s['kode'],
                'nama'    => $s['nama'],
                'members' => $s['members'],
            ])
            ->values()
            ->all();
    }

    /**
     * subject_id => ['so' => sort_order terkecil, 'group' => group (bila kolomnya ada di kurikulum)]
     * pada struktur kurikulum semester & tingkat rombel.
     *
     * @return array<string,array{so:?int,group:?string}>
     */
    private function curriculumMeta(ClassGroup $group, array $subjectIds): array
    {
        if (! Schema::hasColumns('rapor_curriculum_subjects', ['semester_id', 'grade_level', 'subject_id', 'sort_order'])) {
            return [];
        }

        $groupCol = $this->groupColumn('rapor_curriculum_subjects');

        $select = 'subject_id, MIN(sort_order) as so';
        if ($groupCol !== null) {
            $select .= ", MIN(`{$groupCol}`) as grp";
        }

        return DB::table('rapor_curriculum_subjects')
            ->where('semester_id', $group->semester_id)
            ->where('grade_level', (int) $group->grade_level)
            ->whereIn('subject_id', $subjectIds)
            ->groupBy('subject_id')
            ->selectRaw($select)
            ->get()
            ->mapWithKeys(fn($r) => [
                $r->subject_id => [
                    'so'    => $r->so === null ? null : (int) $r->so,
                    'group' => isset($r->grp) ? (string) $r->grp : null,
                ],
            ])
            ->all();
    }

    /** Kolom foreign key kelompok mapel pada tabel (nama berakhiran "group_id"); null bila tidak ada. */
    private function groupColumn(string $table): ?string
    {
        if (! Schema::hasTable($table)) {
            return null;
        }

        foreach (Schema::getColumnListing($table) as $col) {
            if (preg_match('/group_id$/i', $col)) {
                return $col;
            }
        }

        return null;
    }

    /**
     * Agama siswa diambil dari data siswa: acd_students_vault.religion_encrypted.
     * Bila kosong, ditebak dari mapel Pendidikan Agama yang nilainya terisi.
     */
    private function religionOf($student, ?string $religionSid): ?string
    {
        $own = $this->readEncrypted($student->vault?->religion_encrypted);

        if ($own !== null) {
            return $own;
        }

        return $religionSid !== null ? ($this->religionLabels[$religionSid] ?? null) : null;
    }

    /**
     * Baca kolom *_encrypted. Bila model vault sudah men-dekripsi otomatis (cast/accessor),
     * nilainya dipakai apa adanya; bila masih berupa payload Laravel, didekripsi di sini.
     */
    private function readEncrypted($value): ?string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }

        $payload = json_decode((string) base64_decode($value, true), true);
        if (is_array($payload) && isset($payload['iv'], $payload['value'], $payload['mac'])) {
            try {
                $value = Crypt::decryptString($value);
            } catch (DecryptException) {
                return null;
            }

            // Hasil encrypt() (ter-serialize), mis. s:5:"Islam";
            if (preg_match('/^s:\\d+:"(.*)";$/s', $value, $m)) {
                $value = $m[1];
            }
            $value = trim($value);
        }

        return $value === '' ? null : $value;
    }

    /** "Pendidikan Agama Islam dan Budi Pekerti" menjadi "Islam". */
    private function religionLabel(string $subjectName): ?string
    {
        $name = mb_strtolower($subjectName);

        foreach (self::RELIGION_LABELS as $label => $pattern) {
            if (preg_match('/\b(?:' . $pattern . ')\b/u', $name)) {
                return $label;
            }
        }

        return null;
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
