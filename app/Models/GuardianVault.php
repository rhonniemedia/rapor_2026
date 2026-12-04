<?php

namespace App\Models;

use App\Models\Concerns\ReadOnlyModel;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Data terenkripsi orang tua / wali (table acd_guardians_vault). */
class GuardianVault extends Model
{
    use HasUuids, ReadOnlyModel;

    protected $table = 'acd_guardians_vault';

    protected $hidden = ['nik_encrypted', 'phone_number_encrypted', 'address_encrypted'];

    protected function casts(): array
    {
        return [
            'nik_encrypted'          => 'encrypted',
            'phone_number_encrypted' => 'encrypted',
            'address_encrypted'      => 'encrypted',
        ];
    }

    public function guardian(): BelongsTo
    {
        return $this->belongsTo(Guardian::class, 'guardian_id');
    }
}
