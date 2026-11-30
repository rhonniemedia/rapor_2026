<?php

namespace App\Models\Rapor;

use App\Models\CoreSemester;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class CocurricularOutcome extends Model
{
    use HasUuids;

    protected $table = 'rapor_cocurricular_achievement_templates';

    protected $guarded = ['id'];

    public const PREDICATES = ['A', 'B', 'C'];

    public const PREDICATE_LABELS = [
        'A' => 'Mahir',
        'B' => 'Cakap',
        'C' => 'Berkembang',
    ];

    public const GRADE_LEVELS = [
        ['value' => '10', 'label' => 'Kelas X (10)'],
        ['value' => '11', 'label' => 'Kelas XI (11)'],
        ['value' => '12', 'label' => 'Kelas XII (12)'],
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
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
                ->orWhere('grade_level', 'like', "%{$term}%")
                ->orWhere('predicate', 'like', "%{$term}%")
                ->orWhere('description', 'like', "%{$term}%");
        });
    }

    /**
     * Mengambil grup (subdimension + grade_level) yang dipaginasi secara utuh (masing-masing memuat A, B, C).
     */
    public static function paginateGroupedForTab(
        ?string $semesterId,
        string $search,
        int $page,
        int $perPage,
        string $path,
        array $appends = []
    ): LengthAwarePaginator {
        $page = max(1, $page);
        $queryAppends = array_filter(array_merge($appends, [
            'cocurricular_search' => $search,
        ]));

        if (blank($semesterId)) {
            return (new LengthAwarePaginator([], 0, $perPage, $page, [
                'path' => $path,
                'pageName' => 'cocurricular_page',
            ]))->appends($queryAppends);
        }

        $pairs = static::query()
            ->where('semester_id', $semesterId)
            ->search($search)
            ->select(['subdimension', 'grade_level'])
            ->groupBy('subdimension', 'grade_level')
            ->orderBy('subdimension')
            ->orderByRaw('CAST(grade_level AS UNSIGNED) ASC')
            ->get();

        $total = $pairs->count();
        $slicedPairs = $pairs->slice(($page - 1) * $perPage, $perPage)->values();

        if ($slicedPairs->isEmpty()) {
            return (new LengthAwarePaginator([], $total, $perPage, $page, [
                'path' => $path,
                'pageName' => 'cocurricular_page',
            ]))->appends($queryAppends);
        }

        $rows = static::query()
            ->where('semester_id', $semesterId)
            ->where(function (Builder $q) use ($slicedPairs) {
                foreach ($slicedPairs as $pair) {
                    $q->orWhere(function (Builder $sub) use ($pair) {
                        $sub->where('subdimension', $pair->subdimension)
                            ->when(
                                $pair->grade_level === null,
                                fn(Builder $w) => $w->whereNull('grade_level'),
                                fn(Builder $w) => $w->where('grade_level', $pair->grade_level)
                            );
                    });
                }
            })
            ->orderByRaw("FIELD(predicate, 'A', 'B', 'C')")
            ->get();

        $groupedRows = $rows->groupBy(fn(self $r) => mb_strtolower(trim((string) $r->subdimension)) . '|' . ($r->grade_level ?? ''));

        $items = $slicedPairs->map(function ($pair) use ($groupedRows) {
            $key = mb_strtolower(trim((string) $pair->subdimension)) . '|' . ($pair->grade_level ?? '');
            /** @var Collection<int, self> $items */
            $items = $groupedRows->get($key, collect());
            $first = $items->first();

            return [
                'key'          => $key,
                'anchor_id'    => $first?->id,
                'subdimension' => $first?->subdimension ?? $pair->subdimension,
                'grade_level'  => $pair->grade_level,
                'items'        => $items->values(),
            ];
        });

        return (new LengthAwarePaginator($items, $total, $perPage, $page, [
            'path' => $path,
            'pageName' => 'cocurricular_page',
        ]))->appends($queryAppends);
    }

    public static function defaultTemplatesPayload(): array
    {
        $payload = [];
        foreach (self::PREDICATES as $p) {
            $payload[$p] = [
                'description' => '',
            ];
        }

        return $payload;
    }
}
