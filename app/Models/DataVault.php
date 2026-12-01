<?php

namespace App\Models;

use App\Models\Concerns\ReadOnlyModel;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/** Encrypted staff data (table staff_data_vault). Only the attributes the report card app needs. */
class DataVault extends Model
{
    use HasUuids, ReadOnlyModel;

    protected $table = 'staff_data_vault';

    protected $hidden = ['nip_encrypted', 'email_encrypted'];

    protected function casts(): array
    {
        return [
            'nip_encrypted'      => 'encrypted',
            'email_encrypted'    => 'encrypted',
            'religion_encrypted' => 'encrypted',
        ];
    }
}
