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
        Schema::create('qc_records', function (Blueprint $table) {
            $table->id();

            // Relasi ke master part
            $table->foreignId('master_part_id')
                ->constrained('master_parts')
                ->restrictOnDelete()
                ->restrictOnUpdate();

            // Relasi ke master operator
            $table->foreignId('master_op_id')
                ->constrained('master_ops')
                ->restrictOnDelete()
                ->restrictOnUpdate();

            // Relasi ke shift
            $table->foreignId('shift_id')
                ->constrained('shifts')
                ->restrictOnDelete()
                ->restrictOnUpdate();

            // Tanggal kerja QC.
            // Diisi otomatis oleh Laravel berdasarkan time_awal.
            $table->date('tanggal_qc');

            // Waktu awal dan akhir proses QC
            $table->time('time_awal');
            $table->time('time_akhir');

            // Nomor / kode lot produksi
            $table->string('lot', 50)->nullable();

            // Jumlah hasil QC
            $table->unsignedInteger('ok')->default(0);
            $table->unsignedInteger('ngr')->default(0);
            $table->unsignedInteger('ngt')->default(0);

            // Keterangan NG
            $table->text('ket_ngr')->nullable();
            $table->text('ket_ngt')->nullable();

            // Keterangan lost time
            $table->text('ket_losttime')->nullable();

            $table->timestamps();

            // Index untuk kebutuhan pencarian/report
            $table->index('tanggal_qc');
            $table->index(['master_part_id', 'tanggal_qc']);
            $table->index(['master_op_id', 'tanggal_qc']);
            $table->index(['shift_id', 'tanggal_qc']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('qc_records');
    }
};