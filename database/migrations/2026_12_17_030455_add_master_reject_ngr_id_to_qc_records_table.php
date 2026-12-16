<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('qc_records', function (Blueprint $table) {
            $table->foreignId('master_reject_ngr_id')
                ->nullable()
                ->after('ngr')
                ->constrained('master_rejects')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('qc_records', function (Blueprint $table) {
            $table->dropConstrainedForeignId('master_reject_ngr_id');
        });
    }
};
