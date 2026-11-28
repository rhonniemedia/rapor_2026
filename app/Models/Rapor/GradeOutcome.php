<?php

namespace App\Models\Rapor;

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
                ->orWhereHas('subject', function (Builder $s) use ($term) {
                    $s->where('name', 'like', "%{$term}%")
                        ->orWhere('code', 'like', "%{$term}%");
                });
        });
    }

    public static function paginateForTab(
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
            ->search($search)
            ->latest()
            ->paginate($perPage, ['*'], 'grade_page', max(1, $page))
            ->withPath($path)
            ->appends($queryAppends);
    }
}
