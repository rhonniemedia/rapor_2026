<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // MySQL tidak bisa membatalkan DDL: jika percobaan migrasi sebelumnya gagal di tengah jalan,
        // tabel setengah jadi bisa tertinggal. Tabel ini baru dan belum berisi data, jadi aman dibuang.
        Schema::dropIfExists('rapor_academic_year_curriculum_grades');

        Schema::create('rapor_academic_year_curriculum_grades', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('academic_year_curriculum_id');
            // Disalin dari pivot supaya unique key di bawah bisa menegakkan aturan "satu tingkat = satu kurikulum".
            $table->uuid('academic_year_id');
            $table->unsignedTinyInteger('grade_level'); // 10, 11, 12
            $table->timestamps();

            // Nama constraint sengaja dipendekkan: nama otomatis Laravel melebihi batas 64 karakter MySQL.
            $table->foreign('academic_year_curriculum_id', 'rapor_aycg_ayc_foreign')
                ->references('id')->on('rapor_academic_year_curricula')
                ->cascadeOnDelete();

            $table->foreign('academic_year_id', 'rapor_aycg_year_foreign')
                ->references('id')->on('core_academic_years')
                ->cascadeOnDelete();

            $table->unique(['academic_year_id', 'grade_level'], 'rapor_aycg_year_grade_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rapor_academic_year_curriculum_grades');
    }
};
