<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Data terenkripsi siswa (table acd_students_vault). DAPAT DITULIS dari e-rapor, tetapi hanya lewat
 * StudentProfileService: semua kolom *_hash wajib ditulis lewat HasBlindIndex::blindIndexHash().
 */
class StudentVault extends Model
{
    use HasUuids;

    protected $table = 'acd_students_vault';

    protected $guarded = ['id'];

    protected $hidden = [
        'nisn_encrypted', 'nik_encrypted', 'pob_encrypted', 'dob_encrypted', 'religion_encrypted',
        'email_encrypted', 'phone_number_encrypted', 'address_encrypted', 'rt_encrypted', 'rw_encrypted',
        'village_encrypted', 'district_encrypted', 'regency_encrypted', 'province_encrypted', 'postal_code_encrypted',
    ];

    protected function casts(): array
    {
        return [
            'nisn_encrypted'         => 'encrypted',
            'nik_encrypted'          => 'encrypted',
            'pob_encrypted'          => 'encrypted',
            'dob_encrypted'          => 'encrypted',
            'religion_encrypted'     => 'encrypted',
            'email_encrypted'        => 'encrypted',
            'phone_number_encrypted' => 'encrypted',
            'address_encrypted'      => 'encrypted',
            'rt_encrypted'           => 'encrypted',
            'rw_encrypted'           => 'encrypted',
            'village_encrypted'      => 'encrypted',
            'district_encrypted'     => 'encrypted',
            'regency_encrypted'      => 'encrypted',
            'province_encrypted'     => 'encrypted',
            'postal_code_encrypted'  => 'encrypted',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id');
    }
}
