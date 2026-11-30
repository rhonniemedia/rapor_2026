<?php

namespace App\Models\Rapor;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Extracurricular extends Model
{
    use HasUuids;

    public const STATUS_ACTIVE = 'active';
    public const STATUS_ARCHIVED = 'archived';

    protected $table = 'rapor_extracurriculars';

    protected $fillable = [
        'name',
        'description',
        'status',
    ];

    public static function statusOptions(): array
    {
        return [
            ['value' => self::STATUS_ACTIVE, 'label' => 'Aktif'],
            ['value' => self::STATUS_ARCHIVED, 'label' => 'Arsip'],
        ];
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    public function supervisors(): HasMany
    {
        return $this->hasMany(ExtracurricularSupervisor::class, 'extracurricular_id');
    }

    public function isInUse(): bool
    {
        return $this->supervisors()->exists();
    }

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

    public function scopeOfStatus(Builder $query, ?string $status): Builder
    {
        if (! in_array($status, [self::STATUS_ACTIVE, self::STATUS_ARCHIVED], true)) {
            return $query;
        }

        return $query->where('status', $status);
    }

    public static function paginateForIndex(
        string $search,
        string $status,
        int $page,
        int $perPage,
        string $path,
        array $appends = []
    ): LengthAwarePaginator {
        return static::query()
            ->withCount('supervisors')
            ->search($search)
            ->ofStatus($status)
            ->orderByRaw("status = 'active' desc")
            ->orderBy('name')
            ->paginate($perPage, ['*'], 'page', max(1, $page))
            ->withPath($path)
            ->appends(array_filter($appends, fn($v) => $v !== null && $v !== ''));
    }
}
