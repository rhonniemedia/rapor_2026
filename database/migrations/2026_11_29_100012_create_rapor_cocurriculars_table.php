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
        Schema::create('rapor_cocurriculars', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('student_id')->constrained('acd_students')->cascadeOnDelete();
            $table->foreignUuid('class_group_id')->constrained('acd_class_groups')->cascadeOnDelete();
            $table->foreignUuid('staff_id')->nullable()->constrained('staff_data')->nullOnDelete();
            $table->string('predicate', 25)->nullable();
            $table->text('achievement')->nullable();
            $table->date('entered_date')->nullable();
            $table->timestamps();

            $table->index(['student_id', 'class_group_id'], 'rapor_cc_student_cg_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rapor_cocurriculars');
    }
};
