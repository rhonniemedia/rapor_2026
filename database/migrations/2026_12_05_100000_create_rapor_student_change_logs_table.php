<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Jejak perubahan data siswa dan orang tua yang dilakukan lewat e-rapor.
     * Milik e-rapor (prefix rapor_). Kolom `changes` terenkripsi karena berisi data pribadi (lama dan baru).
     */
    public function up(): void
    {
        Schema::create('rapor_student_change_logs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('student_id')->index();
            $table->foreignUuid('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('entity', 20);              // student | guardian
            $table->uuid('entity_id')->nullable();
            $table->string('action', 10);              // create | update | delete
            $table->longText('changes');               // terenkripsi: {field: [lama, baru]}
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['student_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rapor_student_change_logs');
    }
};
