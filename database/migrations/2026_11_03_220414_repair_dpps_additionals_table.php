<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $columns = [
            'master_part_id' => fn (Blueprint $table) => $table->foreignId('master_part_id')
                ->constrained('master_parts')
                ->restrictOnDelete()
                ->restrictOnUpdate(),

            'lot' => fn (Blueprint $table) => $table->string('lot', 50),
            'proses' => fn (Blueprint $table) => $table->string('proses', 100),
            'qty' => fn (Blueprint $table) => $table->unsignedInteger('qty'),
            'keterangan' => fn (Blueprint $table) => $table->text('keterangan')->nullable(),
            'tanggal_kerja' => fn (Blueprint $table) => $table->date('tanggal_kerja'),

            'shift_id' => fn (Blueprint $table) => $table->foreignId('shift_id')
                ->constrained('shifts')
                ->restrictOnDelete()
                ->restrictOnUpdate(),
        ];

        foreach ($columns as $column => $definition) {
            if (!Schema::hasColumn('dpps_additionals', $column)) {
                Schema::table('dpps_additionals', function (Blueprint $table) use ($definition) {
                    $definition($table);
                });
            }
        }
    }

    public function down(): void
    {
        // Tidak menghapus kolom untuk menghindari kehilangan data.
    }
};