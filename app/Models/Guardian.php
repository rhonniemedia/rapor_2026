<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** Orang tua / wali peserta didik (table acd_guardians). DAPAT DITULIS dari e-rapor lewat StudentProfileService. */
class Guardian extends Model
{
    use HasUuids;

    public const FATHER = 'father';
    public const MOTHER = 'mother';
    public const GUARDIAN = 'guardian';

    protected $table = 'acd_guardians';

    protected $guarded = ['id'];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    public function vault(): HasOne
    {
        return $this->hasOne(GuardianVault::class, 'guardian_id');
    }
}
