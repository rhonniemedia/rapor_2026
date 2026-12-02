<?php

namespace App\Models\Rapor;

use App\Models\CoreSemester;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class ExtracurricularOutcome extends Model
{
    use HasUuids;

    protected $table = 'rapor_extracurricular_description_templates';

    protected $guarded = ['id'];

    public const PREDICATES = ['A', 'B', 'C', 'D'];

    public const PREDICATE_LABELS = [
        'A' => 'Sangat Aktif',
        'B' => 'Aktif',
        'C' => 'Cukup Aktif',
        'D' => 'Kurang Aktif',
    ];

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

    public function scopeSearch(Builder $query, ?string $term, ?string $semesterId = null): Builder
    {
        $term = trim((string) $term);

        if ($term === '') {
            return $query;
        }

        return $query->where(function (Builder $sub) use ($term, $semesterId) {
            $sub->where('description', 'like', "%{$term}%")
                ->orWhere('predicate', 'like', "%{$term}%")
                ->orWhereHas('extracurricular', function (Builder $e) use ($term, $semesterId) {
                    $e->where('name', 'like', "%{$term}%")
                        ->orWhereHas('supervisors', function (Builder $sup) use ($term, $semesterId) {
                            if (filled($semesterId)) {
                                $sup->where('semester_id', $semesterId);
                            }
                            $sup->whereHas('staff', fn(Builder $st) => $st->where('name', 'like', "%{$term}%"));
                        });
                });
        });
    }

    /**
     * Mengambil grup ekstrakurikuler yang dipaginasi secara utuh (masing-masing memuat A, B, C, D + pembina semester aktif).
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
            'extracurricular_search' => $search,
        ]));

        if (blank($semesterId)) {
            return (new LengthAwarePaginator([], 0, $perPage, $page, [
                'path'     => $path,
                'pageName' => 'extracurricular_page',
            ]))->appends($queryAppends);
        }

        $matchedExtraIds = static::query()
            ->where('semester_id', $semesterId)
            ->search($search, $semesterId)
            ->distinct()
            ->pluck('extracurricular_id')
            ->filter()
            ->values();

        $extraIds = Extracurricular::query()
            ->whereIn('id', $matchedExtraIds)
            ->orderBy('name')
            ->pluck('id')
            ->values();

        $total = $extraIds->count();
        $slicedExtraIds = $extraIds->slice(($page - 1) * $perPage, $perPage)->values();

        if ($slicedExtraIds->isEmpty()) {
            return (new LengthAwarePaginator([], $total, $perPage, $page, [
                'path'     => $path,
                'pageName' => 'extracurricular_page',
            ]))->appends($queryAppends);
        }

        $rows = static::query()
            ->with([
                'extracurricular.supervisors' => fn($q) => $q->where('semester_id', $semesterId)->with('staff'),
            ])
            ->where('semester_id', $semesterId)
            ->whereIn('extracurricular_id', $slicedExtraIds)
            ->get()
            ->sortBy(fn(self $row) => array_search($row->predicate, self::PREDICATES, true));

        $groupedRows = $rows->groupBy('extracurricular_id');

        $items = $slicedExtraIds->map(function (string $extraId) use ($groupedRows) {
            /** @var Collection<int, self> $items */
            $items = $groupedRows->get($extraId, collect())->values();
            $first = $items->first();
            $extra = $first?->extracurricular;
            $supervisor = $extra?->supervisors->first();

            return [
                'extracurricular_id' => $extraId,
                'anchor_id'          => $first?->id,
                'extracurricular'    => $extra,
                'supervisor'         => $supervisor,
                'items'              => $items,
            ];
        });

        return (new LengthAwarePaginator($items, $total, $perPage, $page, [
            'path'     => $path,
            'pageName' => 'extracurricular_page',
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
