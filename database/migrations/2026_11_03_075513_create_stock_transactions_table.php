
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_transactions', function (Blueprint $table) {
            $table->id();

            // Part dan lot yang mengalami pergerakan stok
            $table->foreignId('master_part_id')
                ->constrained('master_parts')
                ->restrictOnDelete()
                ->restrictOnUpdate();

            $table->string('lot', 50);

            // Tanggal transaksi stok
            $table->date('tanggal_transaksi');

            // bpbwip_in, qc_out, repair_return
            $table->string('tipe_transaksi', 30);

            // Jumlah stok masuk dan keluar
            $table->unsignedInteger('qty_masuk')->default(0);
            $table->unsignedInteger('qty_keluar')->default(0);

            // Relasi ke QC Record jika transaksi berasal dari QC
            $table->foreignId('qc_record_id')
                ->nullable()
                ->constrained('qc_records')
                ->restrictOnDelete()
                ->restrictOnUpdate();

            $table->text('keterangan')->nullable();

            $table->timestamps();

            // Index untuk pencarian dan perhitungan stok
            $table->index(
                ['master_part_id', 'lot', 'tanggal_transaksi'],
                'stock_part_lot_date_idx'
            );

            $table->index('tipe_transaksi');
            $table->index('qc_record_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_transactions');
    }
};
