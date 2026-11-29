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
        Schema::create('rapor_scores', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('student_id')->constrained('acd_students');
            $table->foreignUuid('subject_id')->constrained('rapor_subjects');
            $table->foreignUuid('teaching_assignment_id')->nullable()->constrained('rapor_teaching_assignments')->nullOnDelete();
            $table->foreignUuid('semester_id')->constrained('core_semesters');
            $table->foreignUuid('staff_id')->nullable()->constrained('staff_data')->nullOnDelete();
            $table->decimal('score', 5, 2);
            $table->enum('predicate', ['A', 'B', 'C', 'D'])->nullable();
            $table->text('competency_description')->nullable();
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignUuid('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['student_id', 'subject_id', 'semester_id'], 'rapor_scores_unique');
            $table->index(['semester_id', 'student_id'], 'rapor_scores_sem_student_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rapor_scores');
    }
};
