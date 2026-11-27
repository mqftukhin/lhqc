
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('master_parts', function (Blueprint $table) {
            $table->string('line', 100)->nullable()->after('proses');
        });
    }

    public function down(): void
    {
        Schema::table('master_parts', function (Blueprint $table) {
            $table->dropColumn('line');
        });
    }
};
