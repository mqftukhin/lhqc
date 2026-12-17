<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('qc_records', function (Blueprint $table) {
            $table->foreignId('master_reject_id')
                ->nullable()
                ->after('ngt')
                ->constrained('master_rejects')
                ->nullOnDelete();
        });

        Schema::table('dpps_additionals', function (Blueprint $table) {
            $table->foreignId('master_reject_id')
                ->nullable()
                ->after('qty')
                ->constrained('master_rejects')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('qc_records', function (Blueprint $table) {
            $table->dropConstrainedForeignId('master_reject_id');
        });

        Schema::table('dpps_additionals', function (Blueprint $table) {
            $table->dropConstrainedForeignId('master_reject_id');
        });
    }
};
