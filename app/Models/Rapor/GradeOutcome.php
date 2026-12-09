<?php

namespace App\Models\Rapor;

use App\Models\CoreSemester;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class GradeOutcome extends Model
{
    use HasUuids;

    protected $table = 'rapor_score_achievement_templates';

    protected $guarded = ['id'];

    public const PREDICATES = ['A', 'B', 'C', 'D'];

    public const DEFAULT_RANGES = [
        'A' => ['min_range' => 92, 'max_range' => 100],
        'B' => ['min_range' => 84, 'max_range' => 91],
        'C' => ['min_range' => 75, 'max_range' => 83],
        'D' => ['min_range' => 0,  'max_range' => 74],
    ];

    public const GRADE_LEVELS = [
        ['value' => '10', 'label' => 'Kelas X (10)'],
        ['value' => '11', 'label' => 'Kelas XI (11)'],
        ['value' => '12', 'label' => 'Kelas XII (12)'],
    ];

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
                ->orWhere('grade_level', 'like', "%{$term}%")
                ->orWhereHas('subject', function (Builder $s) use ($term) {
                    $s->where('name', 'like', "%{$term}%")
                        ->orWhere('code', 'like', "%{$term}%");
                });
        });
    }

    /**
     * Mengambil grup (subject_id + grade_level) yang dipaginasi secara utuh (masing-masing memuat A, B, C, D).
     *
     * @param array{subject_id?: ?string, grade_level?: ?string} $filters
     */
    public static function paginateGroupedForTab(
        ?string $semesterId,
        string $search,
        int $page,
        int $perPage,
        string $path,
        array $appends = [],
        array $filters = []
    ): LengthAwarePaginator {
        $page = max(1, $page);
        $queryAppends = array_filter(array_merge($appends, [
            'grade_search'       => $search,
            'filter_subject'     => $filters['subject_id'] ?? null,
            'filter_grade_level' => $filters['grade_level'] ?? null,
        ]));

        if (blank($semesterId)) {
            return (new LengthAwarePaginator([], 0, $perPage, $page, [
                'path' => $path,
                'pageName' => 'grade_page',
            ]))->appends($queryAppends);
        }

        $baseQuery = static::query()
            ->where('rapor_score_achievement_templates.semester_id', $semesterId)
            ->when(
                filled($filters['subject_id'] ?? null),
                fn(Builder $q) => $q->where('rapor_score_achievement_templates.subject_id', $filters['subject_id'])
            )
            ->when(
                filled($filters['grade_level'] ?? null),
                fn(Builder $q) => $q->where('rapor_score_achievement_templates.grade_level', $filters['grade_level'])
            )
            ->search($search);

        // Ambil daftar pasangan unik (subject_id, grade_level)
        $pairs = (clone $baseQuery)
            ->leftJoin('rapor_subjects', 'rapor_subjects.id', '=', 'rapor_score_achievement_templates.subject_id')
            ->select([
                'rapor_score_achievement_templates.subject_id',
                'rapor_score_achievement_templates.grade_level',
            ])
            ->selectRaw('MIN(rapor_subjects.name) as subject_name')
            ->groupBy('rapor_score_achievement_templates.subject_id', 'rapor_score_achievement_templates.grade_level')
            ->orderBy('subject_name')
            ->orderByRaw('CAST(rapor_score_achievement_templates.grade_level AS UNSIGNED) ASC')
            ->get();

        $total = $pairs->count();
        $slicedPairs = $pairs->slice(($page - 1) * $perPage, $perPage)->values();

        if ($slicedPairs->isEmpty()) {
            return (new LengthAwarePaginator([], $total, $perPage, $page, [
                'path' => $path,
                'pageName' => 'grade_page',
            ]))->appends($queryAppends);
        }

        $rows = static::query()
            ->with('subject')
            ->where('semester_id', $semesterId)
            ->where(function (Builder $q) use ($slicedPairs) {
                foreach ($slicedPairs as $pair) {
                    $q->orWhere(function (Builder $sub) use ($pair) {
                        $sub->where('subject_id', $pair->subject_id)
                            ->when(
                                $pair->grade_level === null,
                                fn(Builder $w) => $w->whereNull('grade_level'),
                                fn(Builder $w) => $w->where('grade_level', $pair->grade_level)
                            );
                    });
                }
            })
            ->orderByRaw("FIELD(predicate, 'A', 'B', 'C', 'D')")
            ->get();

        $groupedRows = $rows->groupBy(fn(self $r) => ($r->subject_id ?? '') . '|' . ($r->grade_level ?? ''));

        $items = $slicedPairs->map(function ($pair) use ($groupedRows) {
            $key = ($pair->subject_id ?? '') . '|' . ($pair->grade_level ?? '');
            /** @var Collection<int, self> $items */
            $items = $groupedRows->get($key, collect());
            $first = $items->first();

            return [
                'key'         => $key,
                'anchor_id'   => $first?->id,
                'subject_id'  => $pair->subject_id,
                'subject'     => $first?->subject,
                'grade_level' => $pair->grade_level,
                'items'       => $items->values(),
            ];
        });

        return (new LengthAwarePaginator($items, $total, $perPage, $page, [
            'path' => $path,
            'pageName' => 'grade_page',
        ]))->appends($queryAppends);
    }

    public static function defaultTemplatesPayload(): array
    {
        $payload = [];
        foreach (self::PREDICATES as $p) {
            $payload[$p] = [
                'min_range'   => self::DEFAULT_RANGES[$p]['min_range'],
                'max_range'   => self::DEFAULT_RANGES[$p]['max_range'],
                'description' => '',
            ];
        }

        return $payload;
    }
}
