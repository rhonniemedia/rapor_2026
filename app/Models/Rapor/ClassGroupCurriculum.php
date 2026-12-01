<?php

namespace App\Models\Rapor;

use App\Models\ClassGroup;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClassGroupCurriculum extends Model
{
    use HasUuids;

    protected $table = 'rapor_class_group_curricula';

    protected $guarded = ['id'];

    public function classGroup(): BelongsTo
    {
        return $this->belongsTo(ClassGroup::class, 'class_group_id');
    }

    public function academicYearCurriculum(): BelongsTo
    {
        return $this->belongsTo(AcademicYearCurriculum::class, 'academic_year_curriculum_id');
    }
}
