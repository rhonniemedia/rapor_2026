<?php

namespace App\Models\Rapor;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SubjectGroup extends Model
{
    use HasUuids;

    protected $table = 'rapor_subject_groups';

    protected $guarded = ['id'];

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);

        if ($term === '') {
            return $query;
        }

        return $query->where(function (Builder $sub) use ($term) {
            $sub->where('name', 'like', "%{$term}%")
                ->orWhere('code', 'like', "%{$term}%");
        });
    }

    public function curriculumSubjects(): HasMany
    {
        return $this->hasMany(CurriculumSubject::class, 'subject_group_id');
    }

    public function classGroupSubjects(): HasMany
    {
        return $this->hasMany(ClassGroupSubject::class, 'subject_group_id');
    }

    public function isInUse(): bool
    {
        return $this->curriculumSubjects()->exists()
            || $this->classGroupSubjects()->exists();
    }

    public static function paginateForTab(
        string $search,
        int $page,
        int $perPage,
        string $path,
        array $appends = []
    ): LengthAwarePaginator {
        $queryAppends = array_filter(array_merge($appends, [
            'group_search' => $search,
        ]));

        return static::query()
            ->withCount(['curriculumSubjects', 'classGroupSubjects'])
            ->search($search)
            ->orderBy('name')
            ->paginate($perPage, ['*'], 'group_page', max(1, $page))
            ->withPath($path)
            ->appends($queryAppends);
    }
}
