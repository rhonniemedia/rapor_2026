<?php

namespace App\Models\Rapor;

use App\Models\CoreSemester;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CocurricularOutcome extends Model
{
    use HasUuids;

    protected $table = 'rapor_cocurricular_achievement_templates';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /**
     * Alias 'name' -> kolom 'subdimension' di tabel rapor_cocurricular_achievement_templates.
     */
    protected function name(): Attribute
    {
        return Attribute::make(
            get: fn(mixed $value, array $attributes) => $attributes['subdimension'] ?? '',
            set: fn(mixed $value) => ['subdimension' => $value],
        );
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(CoreSemester::class, 'semester_id');
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);

        if ($term === '') {
            return $query;
        }

        return $query->where(function (Builder $sub) use ($term) {
            $sub->where('subdimension', 'like', "%{$term}%")
                ->orWhere('predicate', 'like', "%{$term}%")
                ->orWhere('description', 'like', "%{$term}%");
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
            'cocurricular_search' => $search,
        ]));

        return static::query()
            ->when(
                filled($semesterId),
                fn(Builder $q) => $q->where('semester_id', $semesterId),
                fn(Builder $q) => $q->whereRaw('1 = 0')
            )
            ->search($search)
            ->latest()
            ->paginate($perPage, ['*'], 'cocurricular_page', max(1, $page))
            ->withPath($path)
            ->appends($queryAppends);
    }
}
