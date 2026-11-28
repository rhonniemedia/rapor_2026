<?php

namespace App\Models\Rapor;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class CocurricularOutcome extends Model
{
    use HasUuids;

    protected $table = 'rapor_cocurricular_achievement_templates';

    protected $guarded = ['id'];

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);

        if ($term === '') {
            return $query;
        }

        return $query->where(function (Builder $sub) use ($term) {
            $sub->where('name', 'like', "%{$term}%")
                ->orWhere('description', 'like', "%{$term}%");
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
            'cocurricular_search' => $search,
        ]));

        return static::query()
            ->search($search)
            ->latest()
            ->paginate($perPage, ['*'], 'cocurricular_page', max(1, $page))
            ->withPath($path)
            ->appends($queryAppends);
    }
}
