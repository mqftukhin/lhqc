<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MasterOpSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('master_ops')->updateOrInsert(
            ['id_op' => 'OP001'],
            [
                'name_op' => 'Operator 1',
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );

        DB::table('master_ops')->updateOrInsert(
            ['id_op' => 'OP002'],
            [
                'name_op' => 'Operator 2',
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );

        DB::table('master_ops')->updateOrInsert(
            ['id_op' => 'OP003'],
            [
                'name_op' => 'Operator 3',
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );
    }
}