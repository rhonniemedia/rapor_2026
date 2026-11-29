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
        Schema::create('rapor_extracurricular_description_templates', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('semester_id')->constrained('core_semesters')->cascadeOnDelete();
            // Nama constraint dibuat eksplisit karena nama default (>64 karakter) melebihi batas MySQL.
            $table->foreignUuid('extracurricular_id')->nullable();
            $table->string('predicate', 100);
            $table->text('description');
            $table->boolean('use_placeholder')->default(false);
            $table->boolean('is_active')->default(true);
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignUuid('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['semester_id', 'extracurricular_id', 'predicate'], 'rapor_edt_unique');

            $table->foreign('extracurricular_id', 'rapor_edt_rapor_extracurricular_fk')
                ->references('id')
                ->on('rapor_extracurriculars')
                ->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rapor_extracurricular_description_templates');
    }
};
