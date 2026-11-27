<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('dpps_additionals', 'nama_operator')) {
            Schema::table('dpps_additionals', function (Blueprint $table) {
                $table->dropColumn('nama_operator');
            });
        }
    }

    public function down(): void
    {
        if (!Schema::hasColumn('dpps_additionals', 'nama_operator')) {
            Schema::table('dpps_additionals', function (Blueprint $table) {
                $table->string('nama_operator', 150)->nullable();
            });
        }
    }
};