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
        Schema::create('rapor_class_group_subjects', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('class_group_id')->constrained('acd_class_groups')->cascadeOnDelete();
            $table->foreignUuid('subject_id')->constrained('rapor_subjects');
            $table->foreignUuid('subject_group_id')->nullable()->constrained('rapor_subject_groups')->nullOnDelete();
            $table->unsignedTinyInteger('sort_order')->nullable();
            $table->enum('type', ['required', 'elective'])->default('required');
            $table->timestamps();

            $table->unique(['class_group_id', 'subject_id'], 'rapor_cgs_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rapor_class_group_subjects');
    }
};
