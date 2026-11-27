<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('after_repairs', function (Blueprint $table) {
            $table->unsignedInteger('qty_diproses')
                ->default(0)
                ->after('nama_operator');

            $table->unsignedInteger('qty_gagal')
                ->default(0)
                ->after('qty_after_repair');
        });

        // Data lama dianggap sudah diproses sebanyak qty_after_repair.
        DB::table('after_repairs')->update([
            'qty_diproses' => DB::raw('qty_after_repair'),
        ]);
    }

    public function down(): void
    {
        Schema::table('after_repairs', function (Blueprint $table) {
            $table->dropColumn(['qty_diproses', 'qty_gagal']);
        });
    }
};