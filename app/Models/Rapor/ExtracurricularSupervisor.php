<?php

namespace App\Models\Rapor;

use App\Models\Data;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExtracurricularSupervisor extends Model
{
    use HasUuids;

    protected $table = 'rapor_extracurricular_supervisors';

    protected $fillable = [
        'extracurricular_id',
        'semester_id',
        'staff_id',
    ];

    public function extracurricular(): BelongsTo
    {
        return $this->belongsTo(Extracurricular::class, 'extracurricular_id');
    }

    public function staff(): BelongsTo
    {
        return $this->belongsTo(Data::class, 'staff_id');
    }
}
