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

    protected $hidden = ['nip_encrypted', 'email_encrypted', 'phone_number_encrypted'];

    protected function casts(): array
    {
        return [
            'nip_encrypted'          => 'encrypted',
            'email_encrypted'        => 'encrypted',
            'phone_number_encrypted' => 'encrypted',
            'religion_encrypted'     => 'encrypted',
        ];
    }

    /** Nomor telepon (didekripsi otomatis oleh cast). */
    public function getPhoneNumberAttribute(): ?string
    {
        return $this->phone_number_encrypted;
    }

    /** NIP (didekripsi otomatis oleh cast). */
    public function getNipAttribute(): ?string
    {
        return $this->nip_encrypted;
    }

    /** Email (didekripsi otomatis oleh cast). */
    public function getEmailAttribute(): ?string
    {
        return $this->email_encrypted;
    }
}
