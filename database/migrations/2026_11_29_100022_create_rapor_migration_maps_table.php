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
        Schema::create('rapor_migration_maps', function (Blueprint $table) {
            $table->id();
            $table->string('table_name', 100);
            $table->char('old_id', 36);
            $table->char('new_id', 36)->nullable();
            $table->string('note')->nullable();
            $table->timestamps();

            $table->unique(['table_name', 'old_id'], 'rapor_maps_table_old_unique');
            $table->index(['table_name', 'new_id'], 'rapor_maps_table_new_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rapor_migration_maps');
    }
};
