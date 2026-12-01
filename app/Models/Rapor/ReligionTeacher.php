<?php

namespace App\Models\Rapor;

use App\Models\Data;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReligionTeacher extends Model
{
    use HasUuids;

    protected $table = 'rapor_religion_teachers';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'is_religion_teacher'      => 'boolean',
            'specialization_encrypted' => 'encrypted',
        ];
    }

    public function staff(): BelongsTo
    {
        return $this->belongsTo(Data::class, 'staff_id');
    }

    public function isInUse(): bool
    {
        return TeachingAssignment::query()
            ->where('staff_id', $this->staff_id)
            ->whereHas('subject', fn($q) => $q->where('is_religion_subject', true))
            ->exists();
    }
}
