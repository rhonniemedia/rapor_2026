<?php

namespace App\Models\Rapor;

use App\Models\ClassGroup;
use App\Models\Student;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attendance extends Model
{
    use HasUuids;

    protected $table = 'rapor_attendances';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'sick_count'       => 'integer',
            'permission_count' => 'integer',
            'unexcused_count'  => 'integer',
        ];
    }

    public function getTotalAbsenceAttribute(): int
    {
        return (int) $this->sick_count
            + (int) $this->permission_count
            + (int) $this->unexcused_count;
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    public function classGroup(): BelongsTo
    {
        return $this->belongsTo(ClassGroup::class, 'class_group_id');
    }
}
