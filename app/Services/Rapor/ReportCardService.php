<?php

namespace App\Services\Rapor;

use App\Enums\Student\Profession;
use App\Models\ClassGroup;
use App\Models\CoreSchool;
use App\Models\Data;
use App\Models\Guardian;
use App\Models\Rapor\Attendance;
use App\Models\Rapor\Cocurricular;
use App\Models\Rapor\ExtracurricularMember;
use App\Models\Rapor\HomeroomNote;
use App\Models\Rapor\ReportSetting;
use App\Models\Rapor\Score;
use App\Models\Student;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

/**
 * Menyusun data satu rapor (halaman biodata dan halaman nilai) untuk satu peserta didik.
 *
 * Mapel yang tampil = mapel yang sudah diatur pada penugasan guru rombel itu, dikelompokkan dan diurutkan
 * menurut struktur kurikulum (kelompok mapel + sort_order). Mapel agama hanya yang sesuai agama siswa.
 * Mapel yang belum punya nilai tetap tampil dengan nilai "-".
 */
class ReportCardService
{
    /** @return array<int, array{id:string, nama:string, nis:string}> */
    public function students(ClassGroup $group): array
    {
        return $group->activeClassGroupStudents()
            ->with('student')
            ->get()
            ->filter(fn($m) => $m->student)
            ->unique('student_id')
            ->sortBy(fn($m) => mb_strtolower((string) $m->student->name))
            ->values()
            ->map(fn($m) => [
                'id'   => $m->student_id,
                'nama' => $m->student->name,
                'nis'  => $m->student->nis ?: '-',
            ])
            ->all();
    }

    /** Null bila siswa bukan anggota aktif rombel. */
    public function build(ClassGroup $group, string $studentId): ?array
    {
        $isMember = $group->activeClassGroupStudents()
            ->where('acd_class_group_students.student_id', $studentId)
            ->exists();

        $student = $isMember ? Student::with('vault')->find($studentId) : null;

        if (! $student) {
            return null;
        }

        $group->loadMissing(['semester.academicYear', 'concentration', 'homeroomTeacher.vault']);

        $school = CoreSchool::current();
        $setting = ReportSetting::with('headmaster.vault')->where('semester_id', $group->semester_id)->first();
        $semester = $group->semester;
        $vault = $student->vault;

        $guardians = Guardian::with('vault')->where('student_id', $student->id)->get()->keyBy('relationship');

        $attendance = Attendance::where('student_id', $student->id)->where('class_group_id', $group->id)->first();
        $note = HomeroomNote::where('student_id', $student->id)->where('class_group_id', $group->id)
            ->orderByDesc('entered_at')->first();
        $cocurricular = Cocurricular::where('student_id', $student->id)->where('class_group_id', $group->id)->first();

        $extracurriculars = ExtracurricularMember::with('extracurricular')
            ->where('student_id', $student->id)
            ->where('semester_id', $group->semester_id)
            ->get()
            ->sortBy(fn($m) => mb_strtolower((string) $m->extracurricular?->name))
            ->map(fn($m) => [
                'nama'       => $m->extracurricular?->name ?? '-',
                'keterangan' => filled($m->description) ? $m->description : 'Predikat ' . $m->score,
            ])
            ->values()
            ->all();

        $entryGrade = (string) $student->entry_grade_level;

        return [
            // identitas peserta didik
            'id'                    => $student->id,
            'nis'                   => $student->nis ?: '-',
            'nisn'                  => $this->plain($vault?->nisn_encrypted) ?: '-',
            'nama'                  => $student->name,
            'tempat_lahir'          => $this->plain($vault?->pob_encrypted) ?: '-',
            'tanggal_lahir_label'   => $this->dateLabel($this->plain($vault?->dob_encrypted)),
            'jenis_kelamin'         => $student->gender,
            'agama'                 => $this->plain($vault?->religion_encrypted) ?: '-',
            'status_dalam_keluarga' => $student->family_status ?? '-',
            'anak_ke'               => $student->child_order ?: '-',
            'alamat'                => $this->address($vault),
            'desa_kelurahan'        => $this->plain($vault?->village_encrypted) ?: '-',
            'kecamatan'             => $this->plain($vault?->district_encrypted) ?: '-',
            'kabupaten'             => $this->plain($vault?->regency_encrypted) ?: '-',
            'telepon'               => $this->plain($vault?->phone_number_encrypted) ?: '-',
            'sekolah_asal'          => $student->previous_school ?: '-',
            'diterima_di_kelas'     => $this->roman($entryGrade),
            'pada_tanggal_label'    => $this->dateLabel($student->entry_date),
            'ayah'                  => $this->guardian($guardians->get(Guardian::FATHER)),
            'ibu'                   => $this->guardian($guardians->get(Guardian::MOTHER)),
            'wali'                  => $this->guardian($guardians->get(Guardian::GUARDIAN)),

            // rombel & periode
            'kelas'           => $group->display_name,
            'fase'            => (int) $group->grade_level === 10 ? 'E' : 'F',
            'tahun_ajaran'    => $semester?->academicYear?->name ?? '-',
            'semester_nama'   => ReportSetting::typeLabel($semester?->type),
            'semester_urutan' => $semester?->type === 'odd' ? 1 : 2,

            // isi rapor
            'nilai_grouped'   => $this->groupedScores($group, $student),
            'kokurikuler'     => $cocurricular?->achievement ?: '',
            'ekstrakurikuler' => $extracurriculars,
            'ketidakhadiran'  => [
                'sakit'            => (int) ($attendance->sick_count ?? 0),
                'izin'             => (int) ($attendance->permission_count ?? 0),
                'tanpa_keterangan' => (int) ($attendance->unexcused_count ?? 0),
            ],
            'catatan_wali'   => $note?->note ?: '',
            'tanggapan_ortu' => '',

            // sekolah, pejabat, tanggal
            'sekolah'            => $this->schoolInfo($school),
            'logo_sekolah'       => $this->logoPath($school->logo_path ?? null),
            'logo_pemda'         => $this->existing(public_path('assets/images/logo-bengkulu.png')),
            'wali_kelas'         => $this->person($group->homeroomTeacher),
            'kepala_sekolah'     => $this->person($setting?->headmaster),
            'tanggal_rapor_label' => $setting?->report_date ? $this->dateLabel($setting->report_date) : '-',
            'has_setting'        => $setting !== null,
        ];
    }

    /* ------------------------------ Nilai ------------------------------ */

    private function groupedScores(ClassGroup $group, Student $student): array
    {
        $assigned = DB::table('rapor_teaching_assignments as t')
            ->join('rapor_subjects as s', 's.id', '=', 't.subject_id')
            ->where('t.class_group_id', $group->id)
            ->select('s.id', 's.name', 's.is_religion_subject', 's.religion', 's.religion_hash')
            ->distinct()
            ->get();

        // Semua mapel pada penugasan ditampilkan, walau nilainya belum diisi. Satu-satunya penyaring: mapel agama
        // yang agamanya jelas berbeda dengan agama siswa. Bila agama siswa atau mapel tidak diketahui, tetap tampil.
        $studentReligion = mb_strtolower($this->plain($student->vault?->religion_encrypted));
        $studentHash = $student->vault?->religion_hash;

        $subjects = $assigned->filter(function ($s) use ($studentReligion, $studentHash) {
            if (! $s->is_religion_subject) {
                return true;
            }

            $subjectReligion = mb_strtolower(trim((string) $s->religion));

            $subjectKnown = $subjectReligion !== '' || filled($s->religion_hash);
            $studentKnown = $studentReligion !== '' || filled($studentHash);

            if (! $subjectKnown || ! $studentKnown) {
                return true;
            }

            return (filled($studentHash) && filled($s->religion_hash) && $s->religion_hash === $studentHash)
                || ($studentReligion !== '' && $subjectReligion !== '' && $studentReligion === $subjectReligion);
        })->values();

        if ($subjects->isEmpty()) {
            return [];
        }

        $ids = $subjects->pluck('id')->all();
        $structure = $this->structure($group, $ids);

        $scores = Score::query()
            ->where('student_id', $student->id)
            ->where('semester_id', $group->semester_id)
            ->whereIn('subject_id', $ids)
            ->get()
            ->keyBy('subject_id');

        $rows = $subjects->map(function ($s) use ($structure, $scores) {
            $st = $structure->get($s->id);
            $score = $scores->get($s->id);
            $value = $score && (float) $score->score > 0 ? (int) round((float) $score->score) : null;

            return [
                'mapel'       => $s->name,
                'kelompok'    => $st->group_name ?? 'Mata Pelajaran Lainnya',
                'kode'        => $st->group_code ?? 'Z',
                'sort'        => $st->sort_order ?? 999,
                'nilai'       => $value,
                'capaian'     => filled($score?->competency_description) ? $score->competency_description : '',
            ];
        })->sortBy(fn($r) => sprintf('%s|%03d|%s', $r['kode'], $r['sort'], mb_strtolower($r['mapel'])))->values();

        $grouped = [];
        foreach ($rows as $r) {
            $grouped[$r['kelompok']]['kode'] = $r['kode'];
            $grouped[$r['kelompok']]['items'][] = [
                'mapel'   => $r['mapel'],
                'nilai'   => $r['nilai'],
                'capaian' => $r['capaian'],
            ];
        }

        return $grouped;
    }

    /**
     * Kelompok dan urutan mapel pada struktur kurikulum rombel (kurikulum efektif, tingkat, dan konsentrasi).
     * Baris khusus konsentrasi menang atas baris umum bila mapel yang sama ada di keduanya.
     */
    private function structure(ClassGroup $group, array $subjectIds)
    {
        $curriculumId = $group->effectiveAcademicYearCurriculum()?->curriculum?->id;

        if (! $curriculumId) {
            return collect();
        }

        return DB::table('rapor_curriculum_subjects as cs')
            ->leftJoin('rapor_subject_groups as g', 'g.id', '=', 'cs.subject_group_id')
            ->where('cs.semester_id', $group->semester_id)
            ->where('cs.curriculum_id', $curriculumId)
            ->where('cs.grade_level', (int) $group->grade_level)
            ->whereIn('cs.subject_id', $subjectIds)
            ->where(function ($q) use ($group) {
                $q->whereNull('cs.concentration_id');

                if (filled($group->concentration_id)) {
                    $q->orWhere('cs.concentration_id', $group->concentration_id);
                }
            })
            ->get(['cs.subject_id', 'cs.sort_order', 'cs.concentration_id', 'g.name as group_name', 'g.code as group_code'])
            ->groupBy('subject_id')
            ->map(fn($rows) => $rows->sortByDesc(fn($r) => $r->concentration_id !== null)->first());
    }

    /* --------------------------- Data pendukung --------------------------- */

    /**
     * Nilai kolom *_encrypted sebagai teks biasa. Kolom yang model vault-nya belum punya cast "encrypted"
     * (alamat, telepon, RT/RW, desa, kecamatan, dst.) didekripsi di sini; yang sudah di-cast dikembalikan apa adanya.
     */
    private function plain($value): string
    {
        $value = trim((string) $value);

        if ($value === '') {
            return '';
        }

        try {
            return trim((string) Crypt::decrypt($value, false));
        } catch (\Throwable) {
            return $value;
        }
    }

    private function guardian(?Guardian $g): array
    {
        if (! $g) {
            return ['nama' => '-', 'pekerjaan' => '-', 'telepon' => '-', 'alamat' => '-'];
        }

        $job = $g->occupation;

        return [
            'nama'      => $g->name ?: '-',
            'pekerjaan' => $this->professionLabel($job),
            'telepon'   => $this->plain($g->vault?->phone_number_encrypted) ?: '-',
            'alamat'    => $this->plain($g->vault?->address_encrypted) ?: '-',
        ];
    }

    /** Label pekerjaan dari enum Profession (mis. "pns" -> "PNS"); nilai di luar enum dirapikan saja. */
    private function professionLabel($job): string
    {
        if ($job instanceof Profession) {
            return $job->label();
        }

        $job = trim((string) $job);

        return Profession::tryFrom($job)?->label() ?? $this->properCase($job);
    }

    /** Rapikan teks yang seluruhnya huruf kecil (mis. "pegawai_swasta" -> "Pegawai Swasta"). */
    private function properCase($value): string
    {
        $value = trim((string) $value);

        if ($value === '' || $value === '-') {
            return '-';
        }

        $value = trim(str_replace('_', ' ', $value));

        if ($value === mb_strtolower($value)) {
            return mb_convert_case($value, MB_CASE_TITLE, 'UTF-8');
        }

        return $value;
    }

    private function person(?Data $staff): array
    {
        return [
            'nama' => $staff?->name_with_title ?: '-',
            'nip'  => $this->plain($staff?->vault?->nip_encrypted) ?: '-',
        ];
    }

    private function schoolInfo(CoreSchool $s): array
    {
        $regency = (string) ($s->regency ?? '');

        return [
            'nama_sekolah'   => $s->name ?? '-',
            'npsn'           => $s->npsn ?? '-',
            'nss'            => $s->nss ?: '-',
            'alamat'         => $s->address ?? '-',
            'kode_pos'       => $s->postal_code ?: '-',
            'kelurahan'      => $s->village ?? '-',
            'kecamatan'      => $s->district ?? '-',
            'kota_kabupaten' => $regency ?: '-',
            'kota'           => preg_replace('/^(Kabupaten|Kota)\s+/i', '', $regency) ?: '-',
            'provinsi'       => $s->province ?? '-',
            'telepon'        => $s->phone ?: '-',
            'website'        => $s->website ?: '-',
            'email'          => $s->email ?: '-',
        ];
    }

    private function address($vault): string
    {
        if (! $vault) {
            return '-';
        }

        $parts = [];
        $line = $this->plain($vault->address_encrypted);
        $rt = $this->plain($vault->rt_encrypted);
        $rw = $this->plain($vault->rw_encrypted);

        if ($line !== '') {
            $parts[] = $line;
        }
        if ($rt !== '' || $rw !== '') {
            $parts[] = 'RT ' . ($rt ?: '-') . '/RW ' . ($rw ?: '-');
        }
        foreach ([['Desa/Kel. ', 'village_encrypted'], ['Kec. ', 'district_encrypted'], ['', 'regency_encrypted']] as [$prefix, $field]) {
            $value = $this->plain($vault->{$field});
            if ($value !== '') {
                $parts[] = $prefix . $value;
            }
        }

        return $parts ? implode(', ', $parts) : '-';
    }

    private function dateLabel($value): string
    {
        if (blank($value)) {
            return '-';
        }

        try {
            return Carbon::parse($value)->locale('id')->translatedFormat('d F Y');
        } catch (\Throwable) {
            return (string) $value;
        }
    }

    private function roman(string $grade): string
    {
        return match ($grade) {
            '10'    => 'X',
            '11'    => 'XI',
            '12'    => 'XII',
            default => $grade !== '' ? $grade : '-',
        };
    }

    private function logoPath(?string $logoPath): ?string
    {
        $candidates = [];

        if (filled($logoPath)) {
            $candidates[] = storage_path('app/public/' . ltrim($logoPath, '/'));
            $candidates[] = public_path('storage/' . ltrim($logoPath, '/'));
        }

        $candidates[] = public_path('assets/images/logo-sekolah.png');

        foreach ($candidates as $path) {
            if ($found = $this->existing($path)) {
                return $found;
            }
        }

        return null;
    }

    private function existing(string $path): ?string
    {
        return is_file($path) ? $path : null;
    }
}
