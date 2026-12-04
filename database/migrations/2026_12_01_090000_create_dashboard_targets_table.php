<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Target reject rate (%) per proses untuk garis target di Dashboard.
     * Diatur oleh admin dari halaman Dashboard.
     */
    public function up(): void
    {
        Schema::create('dashboard_targets', function (Blueprint $table) {
            $table->id();
            $table->string('proses', 100)->unique();
            $table->decimal('target_percent', 5, 2)->nullable();
            $table->timestamps();
        });

        $now = now();

        DB::table('dashboard_targets')->insert([
            ['proses' => 'STAMPING', 'target_percent' => null, 'created_at' => $now, 'updated_at' => $now],
            ['proses' => 'WELDING', 'target_percent' => null, 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('dashboard_targets');
    }
};
