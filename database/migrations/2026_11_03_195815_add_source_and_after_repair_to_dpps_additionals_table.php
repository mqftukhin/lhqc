
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('dpps_additionals', function (Blueprint $table) {
            $table->string('sumber', 30)
                ->default('additional');

            $table->foreignId('after_repair_id')
                ->nullable()
                ->unique()
                ->constrained('after_repairs')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('dpps_additionals', function (Blueprint $table) {
            $table->dropForeign(['after_repair_id']);
            $table->dropUnique(['after_repair_id']);
            $table->dropColumn([
                'after_repair_id',
                'sumber',
            ]);
        });
    }
};
