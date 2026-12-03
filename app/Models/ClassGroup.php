<?php

namespace App\Models;

use App\Models\Concerns\ReadOnlyModel;
use App\Models\Rapor\AcademicYearCurriculum;
use App\Models\Rapor\ClassGroupCurriculum;
use App\Models\Rapor\TeachingAssignment;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Throwable;

/** Class group per semester (table acd_class_groups). */
class ClassGroup extends Model
{
    use HasUuids, ReadOnlyModel;

    protected $table = 'acd_class_groups';

    private bool $effectiveCurriculumResolved = false;
    private ?AcademicYearCurriculum $effectiveCurriculumCache = null;

    protected function casts(): array
    {
        return [
            'group_number' => 'integer',
        ];
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(CoreSemester::class, 'semester_id');
    }

    public function concentration(): BelongsTo
    {
        return $this->belongsTo(CoreConcentration::class, 'concentration_id');
    }

    public function homeroomTeacher(): BelongsTo
    {
        return $this->belongsTo(Data::class, 'homeroom_teacher_id');
    }

    public function classGroupStudents(): HasMany
    {
        return $this->hasMany(ClassGroupStudent::class, 'class_group_id');
    }

    /**
     * Anggota rombel yang dihitung/ditampilkan, mengikuti periode semester rombel itu:
     *
     * - Semester AKTIF  : exit_date masih kosong (siswa belum keluar dari rombel).
     * - Semester LAMPAU : exit_date diabaikan (terisi massal saat proses naik kelas, sehingga tidak
     *   membedakan siswa yang naik dari yang keluar). Anggota adalah siswa berstatus 'active' atau
     *   'graduated' (lulus setelah menyelesaikan rombel tsb). Siswa dropped_out/transferred_out dst. tidak ikut.
     *
     * Ditulis dengan subquery agar aman dipakai di withCount()/loadCount() (tanpa instance rombel).
     */
    public function activeClassGroupStudents(): HasMany
    {
        $table = 'acd_class_group_students';

        $semesterIsActive = function ($sq) use ($table) {
            $sq->selectRaw('1')
                ->from('acd_class_groups as cg_period')
                ->join('core_semesters as sm_period', 'sm_period.id', '=', 'cg_period.semester_id')
                ->whereColumn('cg_period.id', "{$table}.class_group_id")
                ->where('sm_period.status', CoreSemester::STATUS_ACTIVE);
        };

        return $this->hasMany(ClassGroupStudent::class, 'class_group_id')
            ->where(function (Builder $q) use ($table, $semesterIsActive) {
                $q->where(function (Builder $current) use ($table, $semesterIsActive) {
                    $current->whereNull("{$table}.exit_date")
                        ->whereExists($semesterIsActive);
                })->orWhere(function (Builder $past) use ($table, $semesterIsActive) {
                    $past->whereNotExists($semesterIsActive)
                        ->whereIn("{$table}.student_id", function ($sq) {
                            $sq->select('id')
                                ->from('acd_students')
                                ->whereIn('status', ['active', 'graduated']);
                        });
                });
            });
    }

    public function classGroupCurriculum(): HasOne
    {
        return $this->hasOne(ClassGroupCurriculum::class, 'class_group_id');
    }

    /**
     * Kurikulum yang berlaku untuk rombel ini (nilai AcademicYearCurriculum, bukan master Curriculum).
     *
     * 1. Pilihan eksplisit di rapor_class_group_curricula (pengecualian per rombel) menang.
     * 2. Jika tidak ada: kurikulum yang dipetakan ke tingkat rombel ini pada tahun ajaran semesternya
     *    (rapor_academic_year_curriculum_grades), selama kurikulum itu masih aktif di tahun ajaran tsb.
     * 3. Jika keduanya tidak ada: null (belum ditetapkan).
     *
     * Hanya membaca, tidak menulis apa pun. Hasil di-cache per instance.
     */
    public function effectiveAcademicYearCurriculum(): ?AcademicYearCurriculum
    {
        if ($this->effectiveCurriculumResolved) {
            return $this->effectiveCurriculumCache;
        }

        $this->effectiveCurriculumResolved = true;

        $explicit = $this->classGroupCurriculum?->academicYearCurriculum;
        if ($explicit) {
            return $this->effectiveCurriculumCache = $explicit;
        }

        $yearId = $this->semester?->academic_year_id;
        if (blank($yearId) || blank($this->grade_level)) {
            return null;
        }

        $pivotId = DB::table('rapor_academic_year_curriculum_grades as g')
            ->join('rapor_academic_year_curricula as ayc', 'ayc.id', '=', 'g.academic_year_curriculum_id')
            ->where('g.academic_year_id', $yearId)
            ->where('g.grade_level', (int) $this->grade_level)
            ->where('ayc.status', 'active')
            ->value('ayc.id');

        return $this->effectiveCurriculumCache = $pivotId
            ? AcademicYearCurriculum::with('curriculum')->find($pivotId)
            : null;
    }

    /**
     * Versi massal dari effectiveAcademicYearCurriculum() untuk daftar rombel (hindari N+1 query):
     * semester, pilihan eksplisit, pemetaan tingkat, dan kurikulumnya diambil sekali untuk seluruh halaman.
     *
     * @param  iterable<int, self>  $groups
     */
    public static function preloadEffectiveCurricula(iterable $groups): void
    {
        $groups = new \Illuminate\Database\Eloquent\Collection(collect($groups)->all());

        if ($groups->isEmpty()) {
            return;
        }

        $groups->loadMissing(['semester', 'classGroupCurriculum.academicYearCurriculum.curriculum']);

        // Rombel tanpa pilihan eksplisit perlu dicocokkan lewat pemetaan tingkat.
        $needMapping = $groups->filter(fn(self $g) => ! $g->classGroupCurriculum?->academicYearCurriculum);
        $yearIds = $needMapping->map(fn(self $g) => $g->semester?->academic_year_id)->filter()->unique()->values()->all();

        $pivotByYearGrade = [];
        if ($yearIds !== []) {
            $rows = DB::table('rapor_academic_year_curriculum_grades as g')
                ->join('rapor_academic_year_curricula as ayc', 'ayc.id', '=', 'g.academic_year_curriculum_id')
                ->whereIn('g.academic_year_id', $yearIds)
                ->where('ayc.status', 'active')
                ->get(['g.academic_year_id', 'g.grade_level', 'ayc.id as pivot_id']);

            foreach ($rows as $row) {
                $pivotByYearGrade[$row->academic_year_id][(int) $row->grade_level] = $row->pivot_id;
            }
        }

        $pivots = $pivotByYearGrade === []
            ? collect()
            : AcademicYearCurriculum::with('curriculum')
            ->whereIn('id', collect($pivotByYearGrade)->flatten()->unique()->values()->all())
            ->get()
            ->keyBy('id');

        foreach ($groups as $group) {
            $explicit = $group->classGroupCurriculum?->academicYearCurriculum;
            $pivotId = $pivotByYearGrade[$group->semester?->academic_year_id][(int) $group->grade_level] ?? null;

            $group->effectiveCurriculumCache = $explicit ?: ($pivotId ? $pivots->get($pivotId) : null);
            $group->effectiveCurriculumResolved = true;
        }
    }

    public function teachingAssignments(): HasMany
    {
        return $this->hasMany(TeachingAssignment::class, 'class_group_id');
    }

    public function paginateActiveStudents(
        string $search,
        int $page,
        int $perPage,
        string $path,
        array $appends = []
    ): LengthAwarePaginator {
        $term = trim($search);

        return $this->activeClassGroupStudents()
            ->with(['student.vault'])
            ->when($term !== '', function (Builder $q) use ($term) {
                $q->whereHas('student', function (Builder $s) use ($term) {
                    $s->where('name', 'like', "%{$term}%")
                        ->orWhere('nis', 'like', "%{$term}%");
                });
            })
            ->orderBy(
                Student::select('name')
                    ->whereColumn('acd_students.id', 'acd_class_group_students.student_id')
                    ->limit(1)
            )
            ->paginate($perPage, ['*'], 'student_page', max(1, $page))
            ->withPath($path)
            ->appends(array_filter($appends, fn($v) => $v !== null && $v !== ''));
    }

    public function getDisplayNameAttribute(): string
    {
        if (filled($this->name)) {
            return (string) $this->name;
        }

        $roman = match ((string) $this->grade_level) {
            '10'    => 'X',
            '11'    => 'XI',
            '12'    => 'XII',
            default => (string) $this->grade_level,
        };

        $alias = $this->concentration?->alias ?? $this->concentration?->code ?? '';

        return trim("{$roman} {$alias} {$this->group_number}");
    }

    public function getHomeroomTeacherNipAttribute(): string
    {
        return $this->homeroomTeacher?->vault?->nip_encrypted ?: '-';
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);

        if ($term === '') {
            return $query;
        }

        return $query->where(function (Builder $sub) use ($term) {
            $sub->where('name', 'like', "%{$term}%")
                ->orWhere('grade_level', 'like', "%{$term}%")
                ->orWhereHas('concentration', function (Builder $c) use ($term) {
                    $c->where('name', 'like', "%{$term}%")
                        ->orWhere('alias', 'like', "%{$term}%")
                        ->orWhere('code', 'like', "%{$term}%");
                })
                ->orWhereHas('homeroomTeacher', function (Builder $t) use ($term) {
                    $t->where('name', 'like', "%{$term}%");
                });
        });
    }

    public function scopeOfGradeLevel(Builder $query, ?string $gradeLevel): Builder
    {
        if (! in_array((string) $gradeLevel, ['10', '11', '12'], true)) {
            return $query;
        }

        return $query->where('grade_level', $gradeLevel);
    }

    public function scopeOfConcentration(Builder $query, ?string $concentrationId): Builder
    {
        if (blank($concentrationId)) {
            return $query;
        }

        return $query->where('concentration_id', $concentrationId);
    }

    public static function paginateForIndex(
        ?string $semesterId,
        string $search,
        string $gradeLevel,
        string $concentrationId,
        int $page,
        int $perPage,
        string $path,
        array $appends = []
    ): LengthAwarePaginator {
        $paginator = static::query()
            ->with([
                'concentration',
                'homeroomTeacher.vault',
                'classGroupCurriculum.academicYearCurriculum.curriculum',
            ])
            ->withCount([
                'activeClassGroupStudents as total_students_count',
                'activeClassGroupStudents as male_students_count' => fn(Builder $q) => $q->whereHas(
                    'student',
                    fn(Builder $s) => $s->where('gender', 'L')
                ),
                'activeClassGroupStudents as female_students_count' => fn(Builder $q) => $q->whereHas(
                    'student',
                    fn(Builder $s) => $s->where('gender', 'P')
                ),
            ])
            ->when(
                filled($semesterId),
                fn(Builder $q) => $q->where('semester_id', $semesterId),
                fn(Builder $q) => $q->whereRaw('1 = 0')
            )
            ->search($search)
            ->ofGradeLevel($gradeLevel)
            ->ofConcentration($concentrationId)
            ->orderByRaw('CAST(grade_level AS UNSIGNED) ASC')
            ->orderBy('name')
            ->orderBy('group_number')
            ->paginate($perPage, ['*'], 'page', max(1, $page))
            ->withPath($path)
            ->appends(array_filter($appends, fn($v) => $v !== null && $v !== ''));

        // Kurikulum efektif seluruh halaman diambil sekali (tanpa N+1).
        static::preloadEffectiveCurricula($paginator->getCollection());

        return $paginator;
    }
}
