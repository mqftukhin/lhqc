<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Master data JIG untuk inspection.
     *
     * kode_jig dipakai untuk mencocokkan pemakaian stroke dari QC RECORD
     * (INPUT QC FINAL): ok + ngr + ngt.
     *
     * Kode jig diawali 5000, kode part diawali 1000/2000. Acuan
     * penghubungnya adalah 3 angka terakhir kode jig = master_parts.parent_kode.
     * Contoh: jig 5000322 terhubung ke part dengan parent_kode 322.
     */
    public function up(): void
    {
        Schema::create('master_jigs', function (Blueprint $table) {
            $table->id();

            $table->string('kode_jig', 50)->unique();
            $table->string('part_number', 100);
            $table->string('part_name', 150);
            $table->string('customer', 150)->nullable();

            // Tool / jig yang dipakai untuk inspeksi
            $table->string('tool_inspect', 150);

            // Metode inspeksi
            $table->text('method_inspect')->nullable();

            // Total stroke yang tersedia sebelum maintenance
            $table->unsignedBigInteger('strokes')->default(0);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('master_jigs');
    }
};
