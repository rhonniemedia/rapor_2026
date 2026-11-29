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
        Schema::create('rapor_curriculum_subjects', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('semester_id')->constrained('core_semesters')->cascadeOnDelete();
            $table->foreignUuid('curriculum_id')->index()->constrained('rapor_curricula')->cascadeOnDelete();
            $table->foreignUuid('subject_id')->constrained('rapor_subjects')->cascadeOnDelete();
            $table->foreignUuid('subject_group_id')->nullable()->constrained('rapor_subject_groups')->nullOnDelete();
            $table->foreignUuid('concentration_id')->nullable()->constrained('core_concentrations')->cascadeOnDelete();
            // Kunci pengganti untuk concentration_id agar unique key tetap berlaku saat konsentrasi NULL.
            $table->char('concentration_key', 36)->default('00000000-0000-0000-0000-000000000000');
            $table->unsignedTinyInteger('grade_level');
            $table->enum('type', ['required', 'elective'])->default('required');
            $table->unsignedTinyInteger('sort_order')->nullable();
            $table->timestamps();

            $table->unique(
                ['semester_id', 'curriculum_id', 'subject_id', 'grade_level', 'concentration_key'],
                'rapor_cs_unique'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rapor_curriculum_subjects');
    }
};
