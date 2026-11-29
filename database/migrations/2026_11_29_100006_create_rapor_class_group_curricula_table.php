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
        Schema::create('rapor_class_group_curricula', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('class_group_id')->unique()->constrained('acd_class_groups')->cascadeOnDelete();
            $table->foreignUuid('academic_year_curriculum_id')->constrained('rapor_academic_year_curricula')->cascadeOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rapor_class_group_curricula');
    }
};
