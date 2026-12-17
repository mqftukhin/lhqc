<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Penghitung pemakaian stroke per siklus.
     *
     * usage_offset = total pemakaian kumulatif saat reset terakhir disetujui.
     * Pemakaian berjalan = total QC - usage_offset.
     */
    public function up(): void
    {
        Schema::table('master_jigs', function (Blueprint $table) {
            $table->unsignedBigInteger('usage_offset')
                ->default(0)
                ->after('strokes');

            $table->unsignedInteger('reset_cycle')
                ->default(0)
                ->after('usage_offset');

            $table->timestamp('last_reset_at')
                ->nullable()
                ->after('reset_cycle');
        });
    }

    public function down(): void
    {
        Schema::table('master_jigs', function (Blueprint $table) {
            $table->dropColumn(['usage_offset', 'reset_cycle', 'last_reset_at']);
        });
    }
};
