<?php

namespace App\Models\Rapor;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExtracurricularOutcome extends Model
{
    use HasUuids;

    protected $table = 'rapor_extracurricular_description_templates';

    protected $guarded = ['id'];

    public function extracurricular(): BelongsTo
    {
        return $this->belongsTo(Extracurricular::class, 'extracurricular_id');
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);

        if ($term === '') {
            return $query;
        }

        return $query->where(function (Builder $sub) use ($term) {
            $sub->where('description', 'like', "%{$term}%")
                ->orWhereHas('extracurricular', function (Builder $e) use ($term) {
                    $e->where('name', 'like', "%{$term}%");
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
            'extracurricular_search' => $search,
        ]));

        return static::query()
            ->with('extracurricular')
            ->search($search)
            ->latest()
            ->paginate($perPage, ['*'], 'extracurricular_page', max(1, $page))
            ->withPath($path)
            ->appends($queryAppends);
    }
}
