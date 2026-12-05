<?php

namespace App\Models\Rapor;

use App\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Jejak perubahan data siswa / orang tua. Hanya ditambah, tidak pernah diubah. Nilai lama/baru dienkripsi. */
class StudentChangeLog extends Model
{
    use HasUuids;

    public const UPDATED_AT = null;

    protected $table = 'rapor_student_change_logs';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'changes' => 'encrypted:array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
