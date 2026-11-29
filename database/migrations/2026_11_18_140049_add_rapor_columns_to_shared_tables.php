<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kolom tambahan core_schools yang dipakai aplikasi rapor (data sekolah legacy).
 * Merupakan satu-satunya perubahan tabel bersama yang tersisa dari rangkaian migrasi lama
 * (2026_11_18_140049 + 2026_11_19_100003).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('core_schools', function (Blueprint $table) {
            if (! Schema::hasColumn('core_schools', 'nis')) {
                $table->string('nis', 20)->nullable()->after('nss');
            }
            if (! Schema::hasColumn('core_schools', 'nds')) {
                $table->string('nds', 20)->nullable()->after('nis');
            }
            if (! Schema::hasColumn('core_schools', 'education_level')) {
                $table->string('education_level', 20)->nullable();
            }
            if (! Schema::hasColumn('core_schools', 'accreditation_status')) {
                $table->string('accreditation_status', 5)->nullable();
            }
            if (! Schema::hasColumn('core_schools', 'accreditation_year')) {
                $table->year('accreditation_year')->nullable();
            }
            if (! Schema::hasColumn('core_schools', 'operational_permit_decree')) {
                $table->string('operational_permit_decree', 100)->nullable();
            }
            if (! Schema::hasColumn('core_schools', 'operational_permit_date')) {
                $table->date('operational_permit_date')->nullable();
            }
            if (! Schema::hasColumn('core_schools', 'local_government_logo_path')) {
                $table->string('local_government_logo_path')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('core_schools', function (Blueprint $table) {
            $table->dropColumn([
                'nis',
                'nds',
                'education_level',
                'accreditation_status',
                'accreditation_year',
                'operational_permit_decree',
                'operational_permit_date',
                'local_government_logo_path',
            ]);
        });
    }
};
