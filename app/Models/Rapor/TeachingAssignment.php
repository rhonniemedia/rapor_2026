<?php

namespace App\Models\Rapor;

use App\Models\ClassGroup;
use App\Models\Data;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TeachingAssignment extends Model
{
    use HasUuids;

    protected $table = 'rapor_teaching_assignments';

    protected $guarded = ['id'];

    public function classGroup(): BelongsTo
    {
        return $this->belongsTo(ClassGroup::class, 'class_group_id');
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class, 'subject_id');
    }

    public function staff(): BelongsTo
    {
        return $this->belongsTo(Data::class, 'staff_id');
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
            })->orWhereHas('staff', function (Builder $st) use ($term) {
                $st->where('name', 'like', "%{$term}%");
            });
        });
    }

    public static function paginateForClassGroup(
        string $classGroupId,
        string $search,
        int $page,
        int $perPage,
        string $path,
        array $appends = []
    ): LengthAwarePaginator {
        return static::query()
            ->with([
                'subject',
                'staff.vault',
            ])
            ->where('class_group_id', $classGroupId)
            ->search($search)
            ->orderBy(
                Subject::select('name')
                    ->whereColumn('rapor_subjects.id', 'rapor_teaching_assignments.subject_id')
                    ->limit(1)
            )
            ->paginate($perPage, ['*'], 'teacher_page', max(1, $page))
            ->withPath($path)
            ->appends(array_filter($appends, fn($v) => $v !== null && $v !== ''));
    }
}
