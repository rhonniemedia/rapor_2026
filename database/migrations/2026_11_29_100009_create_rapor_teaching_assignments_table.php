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
        Schema::create('rapor_teaching_assignments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('class_group_id')->constrained('acd_class_groups')->cascadeOnDelete();
            $table->foreignUuid('subject_id')->constrained('rapor_subjects');
            $table->foreignUuid('staff_id')->nullable()->constrained('staff_data')->nullOnDelete();
            $table->timestamps();

            $table->unique(['class_group_id', 'subject_id'], 'rapor_ta_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rapor_teaching_assignments');
    }
};
