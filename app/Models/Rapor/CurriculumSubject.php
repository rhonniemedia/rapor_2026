<?php

namespace App\Models\Rapor;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CurriculumSubject extends Model
{
    use HasUuids;

    public const GRADE_10 = 10;
    public const GRADE_11 = 11;
    public const GRADE_12 = 12;

    protected $table = 'rapor_curriculum_subjects';

    protected $fillable = [
        'curriculum_id',
        'subject_id',
        'subject_group_id',
        'grade_level',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'grade_level' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    public static function gradeLevels(): array
    {
        return [self::GRADE_10, self::GRADE_11, self::GRADE_12];
    }

    public static function gradeOptions(): array
    {
        return [
            ['value' => (string) self::GRADE_10, 'label' => 'Kelas X (10)'],
            ['value' => (string) self::GRADE_11, 'label' => 'Kelas XI (11)'],
            ['value' => (string) self::GRADE_12, 'label' => 'Kelas XII (12)'],
        ];
    }

    public function gradeLabel(): string
    {
        return match ((int) $this->grade_level) {
            self::GRADE_10 => 'Kelas X',
            self::GRADE_11 => 'Kelas XI',
            self::GRADE_12 => 'Kelas XII',
            default => 'Tingkat ' . $this->grade_level,
        };
    }

    public function curriculum(): BelongsTo
    {
        return $this->belongsTo(Curriculum::class, 'curriculum_id');
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class, 'subject_id');
    }

    public function subjectGroup(): BelongsTo
    {
        return $this->belongsTo(SubjectGroup::class, 'subject_group_id');
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);

        if ($term === '') {
            return $query;
        }

        return $query->where(function (Builder $sub) use ($term) {
            $sub->whereHas('curriculum', function (Builder $c) use ($term) {
                $c->where('name', 'like', "%{$term}%")
                    ->orWhere('code', 'like', "%{$term}%");
            })->orWhereHas('subject', function (Builder $s) use ($term) {
                $s->where('name', 'like', "%{$term}%")
                    ->orWhere('code', 'like', "%{$term}%");
            })->orWhereHas('subjectGroup', function (Builder $g) use ($term) {
                $g->where('name', 'like', "%{$term}%")
                    ->orWhere('code', 'like', "%{$term}%");
            });
        });
    }

    public function scopeOfGrade(Builder $query, ?int $grade): Builder
    {
        if (! in_array($grade, self::gradeLevels(), true)) {
            return $query;
        }

        return $query->where('grade_level', $grade);
    }

    public static function paginateForTab(
        string $search,
        ?int $gradeLevel,
        int $page,
        int $perPage,
        string $path,
        array $appends = []
    ): LengthAwarePaginator {
        $queryAppends = array_filter(array_merge($appends, [
            'cs_search' => $search,
            'cs_grade' => $gradeLevel,
        ]), fn($v) => $v !== null && $v !== '');

        return static::query()
            ->with(['curriculum', 'subject', 'subjectGroup'])
            ->search($search)
            ->ofGrade($gradeLevel)
            ->orderBy('grade_level')
            ->orderBy('sort_order')
            ->paginate($perPage, ['*'], 'cs_page', max(1, $page))
            ->withPath($path)
            ->appends($queryAppends);
    }
}
