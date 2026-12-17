<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Pengajuan reset stroke dari operator_1 dan approval dari admin.
     */
    public function up(): void
    {
        Schema::create('jig_stroke_reset_requests', function (Blueprint $table) {
            $table->id();

            $table->foreignId('master_jig_id')
                ->constrained('master_jigs')
                ->cascadeOnDelete();

            $table->foreignId('requested_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('reviewed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('status', 20)->default('pending');

            // Total pemakaian kumulatif saat reset diajukan.
            $table->unsignedBigInteger('usage_at_request')->default(0);

            $table->text('note')->nullable();
            $table->text('admin_note')->nullable();
            $table->timestamp('reviewed_at')->nullable();

            $table->timestamps();

            $table->index(['master_jig_id', 'status']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jig_stroke_reset_requests');
    }
};
