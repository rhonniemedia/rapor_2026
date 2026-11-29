<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('rapor_extracurricular_supervisors', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('extracurricular_id')->constrained('rapor_extracurriculars')->cascadeOnDelete();
            $table->foreignUuid('semester_id')->constrained('core_semesters')->cascadeOnDelete();
            $table->foreignUuid('staff_id')->nullable()->constrained('staff_data')->nullOnDelete();
            $table->timestamps();

            $table->unique(['extracurricular_id', 'semester_id'], 'rapor_es_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rapor_extracurricular_supervisors');
    }
};
