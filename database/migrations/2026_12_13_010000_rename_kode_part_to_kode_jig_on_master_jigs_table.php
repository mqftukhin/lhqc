<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Master Jig memakai kode jig (5000...), bukan kode part (1000...).
     *
     * Rename ini aman untuk database yang sudah memiliki tabel master_jigs
     * dengan kolom kode_part. Database baru (dibuat dari migration awal)
     * sudah memakai kode_jig, sehingga rename dilewati.
     */
    public function up(): void
    {
        if (
            Schema::hasColumn('master_jigs', 'kode_part')
            && ! Schema::hasColumn('master_jigs', 'kode_jig')
        ) {
            Schema::table('master_jigs', function (Blueprint $table) {
                $table->renameColumn('kode_part', 'kode_jig');
            });
        }
    }

    public function down(): void
    {
        if (
            Schema::hasColumn('master_jigs', 'kode_jig')
            && ! Schema::hasColumn('master_jigs', 'kode_part')
        ) {
            Schema::table('master_jigs', function (Blueprint $table) {
                $table->renameColumn('kode_jig', 'kode_part');
            });
        }
    }
};
