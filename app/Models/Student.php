<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Student (table acd_students). Identity only; encrypted details live in the vault and are loaded when needed.
 *
 * DAPAT DITULIS dari e-rapor (tidak lagi ReadOnlyModel): hanya lewat StudentProfileService, dan hanya
 * kolom yang diizinkan (anak ke). Jangan menulis model ini langsung dari controller lain.
 */
class Student extends Model
{
    use HasUuids;

    protected $table = 'acd_students';

    protected $guarded = ['id'];

    public function concentration(): BelongsTo
    {
        return $this->belongsTo(CoreConcentration::class, 'concentration_id');
    }

    public function classGroupStudents(): HasMany
    {
        return $this->hasMany(ClassGroupStudent::class, 'student_id');
    }

    public function vault(): HasOne
    {
        return $this->hasOne(StudentVault::class, 'student_id');
    }

    public function guardians(): HasMany
    {
        return $this->hasMany(Guardian::class, 'student_id');
    }
}
