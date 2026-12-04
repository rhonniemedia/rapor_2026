<?php

namespace App\Models\Rapor;

use App\Models\CoreAcademicYear;
use App\Models\CoreSemester;
use App\Models\Data;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

/**
 * Tabel: rapor_settings
 * (id, semester_id [unique], headmaster_staff_id, report_date, display_config[json])
 */
class ReportSetting extends Model
{
    use HasUuids;

    protected $table = 'rapor_settings';

    protected $fillable = [
        'semester_id',
        'headmaster_staff_id',
        'report_date',
        'display_config',
    ];

    protected $casts = [
        'report_date'    => 'date',
        'display_config' => 'array',
    ];

    /* ------------------------------ Relasi ------------------------------ */

    public function semester(): BelongsTo
    {
        return $this->belongsTo(CoreSemester::class, 'semester_id');
    }

    public function headmaster(): BelongsTo
    {
        return $this->belongsTo(Data::class, 'headmaster_staff_id');
    }

    /* ----------------------------- Accessor ----------------------------- */

    /** Contoh: "Ganjil". */
    public function getSemesterTypeLabelAttribute(): string
    {
        return self::typeLabel($this->semester?->type);
    }

    public static function typeLabel(?string $type): string
    {
        return match ($type) {
            'odd'   => 'Ganjil',
            'even'  => 'Genap',
            default => '-',
        };
    }

    /* ------------------------------ Aturan ------------------------------ */

    /** Pengaturan dianggap "dipakai" bila semesternya sudah punya nilai rapor. */
    public function isInUse(): bool
    {
        return DB::table('rapor_scores')
            ->where('semester_id', $this->semester_id)
            ->whereNull('deleted_at')
            ->exists();
    }

    /* ------------------------------ Scope ------------------------------- */

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);

        if ($term === '') {
            return $query;
        }

        return $query->whereHas('headmaster', fn(Builder $q) => $q->where('name', 'like', "%{$term}%"));
    }

    public function scopeOfAcademicYear(Builder $query, ?string $academicYearId): Builder
    {
        if (! $academicYearId) {
            return $query;
        }

        return $query->whereHas('semester', fn(Builder $q) => $q->where('academic_year_id', $academicYearId));
    }

    public static function paginateForIndex(
        string $search,
        string $academicYearId,
        int $page,
        int $perPage,
        string $path,
        array $appends = []
    ): LengthAwarePaginator {
        return static::query()
            ->with(['semester.academicYear', 'headmaster'])
            ->search($search)
            ->ofAcademicYear($academicYearId)
            ->orderByDesc(
                CoreSemester::query()
                    ->select('start_date')
                    ->whereColumn('core_semesters.id', 'rapor_settings.semester_id')
            )
            ->paginate($perPage, ['*'], 'page', max(1, $page))
            ->withPath($path)
            ->appends(array_filter($appends, fn($v) => $v !== null && $v !== ''));
    }

    /* ------------------------- Opsi untuk dropdown ----------------------- */

    /** Semester yang belum punya pengaturan (+ semester milik data yang sedang diedit). */
    public static function semesterOptions(?string $includeSemesterId = null): array
    {
        return CoreSemester::query()
            ->with('academicYear')
            ->where(function (Builder $q) use ($includeSemesterId) {
                $q->whereNotIn('id', static::query()->select('semester_id'));

                if ($includeSemesterId) {
                    $q->orWhere('id', $includeSemesterId);
                }
            })
            ->orderByDesc('code')
            ->get()
            ->map(fn(CoreSemester $s) => [
                'value' => $s->id,
                'label' => ($s->academicYear?->name ?? '-') . ' - ' . self::typeLabel($s->type),
            ])
            ->values()
            ->all();
    }

    /** Pegawai aktif (+ kepala sekolah yang tersimpan, kalau statusnya sudah berubah). */
    public static function headmasterOptions(?string $includeStaffId = null): array
    {
        return Data::query()
            ->where(function (Builder $q) use ($includeStaffId) {
                $q->where('status', 'active');

                if ($includeStaffId) {
                    $q->orWhere('id', $includeStaffId);
                }
            })
            ->orderBy('name')
            ->get()
            ->map(fn(Data $d) => ['value' => $d->id, 'label' => $d->name_with_title])
            ->values()
            ->all();
    }

    public static function academicYearOptions(): array
    {
        return CoreAcademicYear::query()
            ->orderByDesc('start_date')
            ->get(['id', 'name'])
            ->map(fn($y) => ['value' => $y->id, 'label' => $y->name])
            ->values()
            ->all();
    }
}
