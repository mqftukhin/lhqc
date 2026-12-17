<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('master_rejects', function (Blueprint $table) {
            $table->id();
            $table->string('jenis_reject', 150);
            $table->string('proses', 20); // STAMPING | WELDING | SEMUA
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['proses', 'jenis_reject']);
            $table->index(['proses', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('master_rejects');
    }
};
