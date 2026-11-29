<?php

namespace App\Models\Rapor;

use App\Models\CoreSemester;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GradeOutcome extends Model
{
    use HasUuids;

    protected $table = 'rapor_score_achievement_templates';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'min_range' => 'integer',
            'max_range' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(CoreSemester::class, 'semester_id');
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class, 'subject_id');
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);

        if ($term === '') {
            return $query;
        }

        return $query->where(function (Builder $sub) use ($term) {
            $sub->where('description', 'like', "%{$term}%")
                ->orWhere('predicate', 'like', "%{$term}%")
                ->orWhereHas('subject', function (Builder $s) use ($term) {
                    $s->where('name', 'like', "%{$term}%")
                        ->orWhere('code', 'like', "%{$term}%");
                });
        });
    }

    public static function paginateForTab(
        ?string $semesterId,
        string $search,
        int $page,
        int $perPage,
        string $path,
        array $appends = []
    ): LengthAwarePaginator {
        $queryAppends = array_filter(array_merge($appends, [
            'grade_search' => $search,
        ]));

        return static::query()
            ->with('subject')
            ->when(
                filled($semesterId),
                fn(Builder $q) => $q->where('semester_id', $semesterId),
                fn(Builder $q) => $q->whereRaw('1 = 0')
            )
            ->search($search)
            ->latest()
            ->paginate($perPage, ['*'], 'grade_page', max(1, $page))
            ->withPath($path)
            ->appends($queryAppends);
    }
}
