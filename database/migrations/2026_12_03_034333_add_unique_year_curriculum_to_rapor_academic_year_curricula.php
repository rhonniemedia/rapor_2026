<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rapor_academic_year_curricula', function (Blueprint $table) {
            // 1. Unique dulu: otomatis menjadi index pendukung FK academic_year_id
            $table->unique(['academic_year_id', 'curriculum_id'], 'rapor_ayc_year_curr_unique');
        });

        Schema::table('rapor_academic_year_curricula', function (Blueprint $table) {
            // 2. Baru hapus index biasa yang kini redundan
            $table->dropIndex('rapor_ayc_year_curr_index');
        });
    }

    public function down(): void
    {
        Schema::table('rapor_academic_year_curricula', function (Blueprint $table) {
            $table->index(['academic_year_id', 'curriculum_id'], 'rapor_ayc_year_curr_index');
        });

        Schema::table('rapor_academic_year_curricula', function (Blueprint $table) {
            $table->dropUnique('rapor_ayc_year_curr_unique');
        });
    }
};
