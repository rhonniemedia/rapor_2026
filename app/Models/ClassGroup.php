<?php

namespace App\Models;

use App\Models\Concerns\ReadOnlyModel;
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
use Throwable;

/** Class group per semester (table acd_class_groups). */
class ClassGroup extends Model
{
    use HasUuids, ReadOnlyModel;

    protected $table = 'acd_class_groups';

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

    public function activeClassGroupStudents(): HasMany
    {
        return $this->hasMany(ClassGroupStudent::class, 'class_group_id')
            ->whereNull('exit_date');
    }

    public function classGroupCurriculum(): HasOne
    {
        return $this->hasOne(ClassGroupCurriculum::class, 'class_group_id');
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
        return static::query()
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
    }
}
