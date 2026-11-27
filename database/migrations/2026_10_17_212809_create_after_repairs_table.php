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
            Schema::create('after_repairs', function (Blueprint $table) {
                $table->id();

                $table->foreignId('master_part_id')
                    ->constrained('master_parts')
                    ->restrictOnDelete();

                $table->string('nama_operator', 150);
                $table->unsignedInteger('qty_after_repair');

                $table->date('tanggal_kerja');

                $table->foreignId('shift_id')
                    ->constrained('shifts')
                    ->restrictOnDelete();

                $table->timestamps();
            });
        }

        public function down(): void
        {
            Schema::dropIfExists('after_repairs');
        }
};
