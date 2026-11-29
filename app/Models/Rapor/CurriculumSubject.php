<?php

namespace App\Models\Rapor;

use App\Models\CoreConcentration;
use App\Models\CoreSemester;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CurriculumSubject extends Model
{
    use HasUuids;

    protected $table = 'rapor_curriculum_subjects';

    public const GRADE_10 = 10;
    public const GRADE_11 = 11;
    public const GRADE_12 = 12;

    public const TYPE_REQUIRED = 'required';
    public const TYPE_ELECTIVE = 'elective';

    public const GENERAL_CONCENTRATION_KEY = '00000000-0000-0000-0000-000000000000';

    protected $fillable = [
        'semester_id',
        'curriculum_id',
        'subject_id',
        'subject_group_id',
        'concentration_id',
        'grade_level',
        'type',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'grade_level' => 'integer',
            'sort_order'  => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $model): void {
            $model->concentration_key = $model->concentration_id ?: self::GENERAL_CONCENTRATION_KEY;
        });
    }

    public static function gradeOptions(): array
    {
        return [
            self::GRADE_10 => 'Kelas X (10)',
            self::GRADE_11 => 'Kelas XI (11)',
            self::GRADE_12 => 'Kelas XII (12)',
        ];
    }

    public static function typeOptions(): array
    {
        return [
            self::TYPE_REQUIRED => 'Wajib',
            self::TYPE_ELECTIVE => 'Pilihan',
        ];
    }

    public function gradeLabel(): string
    {
        return match ((int) $this->grade_level) {
            self::GRADE_10 => 'Kelas X',
            self::GRADE_11 => 'Kelas XI',
            self::GRADE_12 => 'Kelas XII',
            default        => 'Tingkat ' . $this->grade_level,
        };
    }

    public function typeLabel(): string
    {
        return self::typeOptions()[$this->type] ?? ucfirst((string) $this->type);
    }

    public function isGeneral(): bool
    {
        return blank($this->concentration_id);
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(CoreSemester::class, 'semester_id');
    }

    public function curriculum(): BelongsTo
    {
        return $this->belongsTo(Curriculum::class, 'curriculum_id');
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class, 'subject_id');
    }

    public function subjectGroup(): BelongsTo
    {
        return $this->belongsTo(SubjectGroup::class, 'subject_group_id');
    }

    public function concentration(): BelongsTo
    {
        return $this->belongsTo(CoreConcentration::class, 'concentration_id');
    }

    public static function paginateForTab(
        ?string $semesterId,
        string $search = '',
        ?int $gradeLevel = null,
        ?string $concentrationId = null,
        int $page = 1,
        int $perPage = 10,
        ?string $path = null,
        array $appends = []
    ): LengthAwarePaginator {
        return self::query()
            ->with(['curriculum', 'subject', 'subjectGroup', 'concentration'])
            ->when(
                filled($semesterId),
                fn($q) => $q->where('semester_id', $semesterId),
                fn($q) => $q->whereRaw('1 = 0')
            )
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->whereHas('subject', fn($sq) => $sq->where('name', 'like', "%{$search}%")->orWhere('code', 'like', "%{$search}%"))
                        ->orWhereHas('curriculum', fn($cq) => $cq->where('name', 'like', "%{$search}%")->orWhere('code', 'like', "%{$search}%"))
                        ->orWhereHas('subjectGroup', fn($gq) => $gq->where('name', 'like', "%{$search}%")->orWhere('code', 'like', "%{$search}%"))
                        ->orWhereHas('concentration', fn($jq) => $jq->where('name', 'like', "%{$search}%")->orWhere('alias', 'like', "%{$search}%"));
                });
            })
            ->when($gradeLevel !== null, fn($q) => $q->where('grade_level', $gradeLevel))
            ->when(filled($concentrationId), function ($q) use ($concentrationId) {
                if ($concentrationId === 'general') {
                    $q->whereNull('concentration_id');
                } else {
                    $q->where('concentration_id', $concentrationId);
                }
            })
            ->orderBy('curriculum_id')
            ->orderBy('grade_level')
            ->orderByRaw('CASE WHEN concentration_id IS NULL THEN 0 ELSE 1 END')
            ->orderBy('sort_order')
            ->paginate($perPage, ['*'], 'cs_page', $page)
            ->withPath($path ?? route('academics.subjects.index'))
            ->appends($appends);
    }
}
