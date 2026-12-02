<?php

namespace App\Models;

use App\Models\Concerns\ReadOnlyModel;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentVault extends Model
{
    use HasUuids, ReadOnlyModel;

    protected $table = 'acd_students_vault';

    protected function casts(): array
    {
        return [
            'pob_encrypted'      => 'encrypted',
            'dob_encrypted'      => 'encrypted',
            'nisn_encrypted'     => 'encrypted',
            'religion_encrypted' => 'encrypted',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id');
    }
}
