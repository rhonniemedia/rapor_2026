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
        Schema::create('rapor_settings', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('semester_id')->unique()->constrained('core_semesters')->cascadeOnDelete();
            $table->foreignUuid('headmaster_staff_id')->nullable()->constrained('staff_data')->nullOnDelete();
            $table->date('report_date');
            $table->json('display_config')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rapor_settings');
    }
};
