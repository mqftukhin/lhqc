<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dpps_additionals', function (Blueprint $table) {
            $table->id();

            $table->foreignId('master_part_id')
                ->constrained('master_parts')
                ->restrictOnDelete()
                ->restrictOnUpdate();

            $table->string('lot', 50);
            $table->string('proses', 100);

            $table->unsignedInteger('qty');

            $table->text('keterangan')->nullable();

            $table->date('tanggal_kerja');

            $table->foreignId('shift_id')
                ->constrained('shifts')
                ->restrictOnDelete()
                ->restrictOnUpdate();

            $table->timestamps();

            $table->index(['master_part_id', 'lot']);
            $table->index(['tanggal_kerja', 'shift_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dpps_additionals');
    }
};
