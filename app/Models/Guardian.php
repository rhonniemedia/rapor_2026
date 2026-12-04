<?php

namespace App\Models;

use App\Models\Concerns\ReadOnlyModel;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** Orang tua / wali peserta didik (table acd_guardians). */
class Guardian extends Model
{
    use HasUuids, ReadOnlyModel;

    public const FATHER = 'father';
    public const MOTHER = 'mother';
    public const GUARDIAN = 'guardian';

    protected $table = 'acd_guardians';

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    public function vault(): HasOne
    {
        return $this->hasOne(GuardianVault::class, 'guardian_id');
    }
}
