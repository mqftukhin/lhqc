
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('repair_returns', function (Blueprint $table) {
            $table->id();

            // QC Record asal part yang diperbaiki
            $table->foreignId('qc_record_id')
                ->constrained('qc_records')
                ->restrictOnDelete()
                ->restrictOnUpdate();

            // Part dan lot yang dikembalikan
            $table->foreignId('master_part_id')
                ->constrained('master_parts')
                ->restrictOnDelete()
                ->restrictOnUpdate();

            $table->string('lot', 50);

            // Tanggal dan jumlah hasil repair
            $table->date('tanggal_repair');
            $table->unsignedInteger('qty_repair');

            $table->text('keterangan')->nullable();

            // Setiap repair return memiliki satu transaksi stok
            $table->foreignId('stock_transaction_id')
                ->unique()
                ->constrained('stock_transactions')
                ->restrictOnDelete()
                ->restrictOnUpdate();

            $table->timestamps();

            $table->index(['master_part_id', 'lot']);
            $table->index('tanggal_repair');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('repair_returns');
    }
};
