<?php

namespace App\Models\Rapor;

use App\Models\CoreSemester;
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

    protected function casts(): array
    {
        return [
            'use_placeholder' => 'boolean',
            'is_active'       => 'boolean',
        ];
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(CoreSemester::class, 'semester_id');
    }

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
                ->orWhere('predicate', 'like', "%{$term}%")
                ->orWhereHas('extracurricular', function (Builder $e) use ($term) {
                    $e->where('name', 'like', "%{$term}%");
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
            'extracurricular_search' => $search,
        ]));

        return static::query()
            ->with('extracurricular')
            ->when(
                filled($semesterId),
                fn(Builder $q) => $q->where('semester_id', $semesterId),
                fn(Builder $q) => $q->whereRaw('1 = 0')
            )
            ->search($search)
            ->latest()
            ->paginate($perPage, ['*'], 'extracurricular_page', max(1, $page))
            ->withPath($path)
            ->appends($queryAppends);
    }
}
