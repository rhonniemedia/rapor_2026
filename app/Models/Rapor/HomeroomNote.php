<?php

namespace App\Models\Rapor;

use App\Models\ClassGroup;
use App\Models\Data;
use App\Models\Student;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HomeroomNote extends Model
{
    use HasUuids;

    protected $table = 'rapor_homeroom_notes';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'entered_at' => 'datetime',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    public function classGroup(): BelongsTo
    {
        return $this->belongsTo(ClassGroup::class, 'class_group_id');
    }

    public function staff(): BelongsTo
    {
        return $this->belongsTo(Data::class, 'staff_id');
    }
}
