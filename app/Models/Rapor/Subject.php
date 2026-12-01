<?php

namespace App\Models\Rapor;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Subject extends Model
{
    use HasUuids;

    public const STATUS_ACTIVE = 'active';
    public const STATUS_ARCHIVED = 'archived';

    /**
     * Relasi yang menandakan mapel sudah dipakai: nama relasi => class model terkait.
     * Relasi yang class-nya belum ada otomatis dilewati (lihat usageRelations()).
     */
    private const USAGE_RELATIONS = [
        'curriculumSubjects' => CurriculumSubject::class,
        'concentrationSubjects' => ConcentrationSubject::class,
        'classGroupSubjects' => ClassGroupSubject::class,
        'teachingAssignments' => TeachingAssignment::class,
        'scores' => Score::class,
    ];

    protected $table = 'rapor_subjects';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'is_religion_subject' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function ($m) {
            $m->religion_hash = $m->religion
                ? hash('sha256', mb_strtolower(trim($m->religion)))
                : null;
        });
    }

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

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);

        if ($term === '') {
            return $query;
        }

        return $query->where(function (Builder $sub) use ($term) {
            $sub->where('name', 'like', "%{$term}%")
                ->orWhere('code', 'like', "%{$term}%")
                ->orWhere('religion', 'like', "%{$term}%");
        });
    }

    public function scopeOfStatus(Builder $query, ?string $status): Builder
    {
        if (! in_array($status, [self::STATUS_ACTIVE, self::STATUS_ARCHIVED], true)) {
            return $query;
        }

        return $query->where('status', $status);
    }

    public function curriculumSubjects(): HasMany
    {
        return $this->hasMany(CurriculumSubject::class, 'subject_id');
    }

    public function concentrationSubjects(): HasMany
    {
        return $this->hasMany(ConcentrationSubject::class, 'subject_id');
    }

    public function classGroupSubjects(): HasMany
    {
        return $this->hasMany(ClassGroupSubject::class, 'subject_id');
    }

    public function teachingAssignments(): HasMany
    {
        return $this->hasMany(TeachingAssignment::class, 'subject_id');
    }

    public function scores(): HasMany
    {
        return $this->hasMany(Score::class, 'subject_id');
    }

    /** Nama relasi pemakaian yang class model DAN tabelnya benar-benar ada. */
    public static function usageRelations(): array
    {
        static $cache = null;

        return $cache ??= array_keys(array_filter(
            self::USAGE_RELATIONS,
            function (string $class) {
                if (! class_exists($class)) {
                    return false;
                }

                $model = new $class();

                return $model->getConnection()->getSchemaBuilder()->hasTable($model->getTable());
            }
        ));
    }

    public function isInUse(): bool
    {
        foreach (self::usageRelations() as $relation) {
            $query = $this->{$relation}();

            // Baris soft-deleted tetap ada di database dan tetap memblokir hapus lewat FK.
            if (in_array(SoftDeletes::class, class_uses_recursive($query->getRelated()), true)) {
                $query = $query->withTrashed();
            }

            if ($query->exists()) {
                return true;
            }
        }

        return false;
    }
}
