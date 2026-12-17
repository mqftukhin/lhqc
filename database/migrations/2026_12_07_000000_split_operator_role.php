<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/*
 * Role "operator" dipecah menjadi "operator_1" dan "operator_2".
 * Akun operator yang sudah ada dipindah ke operator_1 (hak aksesnya paling mirip).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')->where('role', 'operator')->update(['role' => 'operator_1']);
    }

    public function down(): void
    {
        DB::table('users')->whereIn('role', ['operator_1', 'operator_2'])->update(['role' => 'operator']);
    }
};
