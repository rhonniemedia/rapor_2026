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
        Schema::create('rapor_score_achievement_templates', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('semester_id')->constrained('core_semesters')->cascadeOnDelete();
            $table->foreignUuid('subject_id')->nullable()->constrained('rapor_subjects')->cascadeOnDelete();
            $table->string('grade_level', 10)->nullable();
            $table->integer('min_range');
            $table->integer('max_range');
            $table->string('predicate');
            $table->text('description');
            $table->boolean('is_active')->default(true);
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignUuid('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['semester_id', 'subject_id', 'grade_level', 'min_range'], 'rapor_sat_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rapor_score_achievement_templates');
    }
};
