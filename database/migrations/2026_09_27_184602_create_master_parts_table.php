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
        Schema::create('master_parts', function (Blueprint $table) {
            $table->id();

            // Kode unik untuk setiap kombinasi part + proses
            $table->string('kode_part')->unique();

            // Kode induk part, contoh: FS202
            // FS202-W, FS202-1-P1, FS202-1-P2
            // dapat memiliki parent_kode = FS202
            $table->string('parent_kode')->nullable()->index();

            $table->string('part_number');
            $table->string('part_name');
            $table->string('project');
            $table->string('customer');
            $table->string('proses');

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('master_parts');
    }
};