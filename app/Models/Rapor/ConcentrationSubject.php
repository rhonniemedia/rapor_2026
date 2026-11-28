<?php

namespace App\Models\Rapor;

use App\Models\CoreConcentration;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ConcentrationSubject extends Model
{
    use HasUuids;

    public const TYPE_REQUIRED = 'required';
    public const TYPE_ELECTIVE = 'elective';

    protected $table = 'rapor_concentration_subjects';

    protected $fillable = [
        'concentration_id',
        'subject_id',
        'curriculum_id',
        'type',
    ];

    public static function types(): array
    {
        return [self::TYPE_REQUIRED, self::TYPE_ELECTIVE];
    }

    public static function typeOptions(): array
    {
        return [
            ['value' => self::TYPE_REQUIRED, 'label' => 'Wajib'],
            ['value' => self::TYPE_ELECTIVE, 'label' => 'Pilihan'],
        ];
    }

    public function typeLabel(): string
    {
        return match ($this->type) {
            self::TYPE_REQUIRED => 'Wajib',
            self::TYPE_ELECTIVE => 'Pilihan',
            default => (string) $this->type,
        };
    }

    public function concentration(): BelongsTo
    {
        return $this->belongsTo(CoreConcentration::class, 'concentration_id');
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class, 'subject_id');
    }

    public function curriculum(): BelongsTo
    {
        return $this->belongsTo(Curriculum::class, 'curriculum_id');
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);

        if ($term === '') {
            return $query;
        }

        return $query->where(function (Builder $sub) use ($term) {
            $sub->whereHas('subject', function (Builder $s) use ($term) {
                $s->where('name', 'like', "%{$term}%")
                    ->orWhere('code', 'like', "%{$term}%");
            })->orWhereHas('concentration', function (Builder $c) use ($term) {
                $c->where('name', 'like', "%{$term}%")
                    ->orWhere('alias', 'like', "%{$term}%")
                    ->orWhere('code', 'like', "%{$term}%");
            })->orWhereHas('curriculum', function (Builder $k) use ($term) {
                $k->where('name', 'like', "%{$term}%")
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
            'ms_search' => $search,
        ]));

        return static::query()
            ->with(['concentration', 'subject', 'curriculum'])
            ->search($search)
            ->orderBy('concentration_id')
            ->orderBy('type')
            ->paginate($perPage, ['*'], 'ms_page', max(1, $page))
            ->withPath($path)
            ->appends($queryAppends);
    }
}
