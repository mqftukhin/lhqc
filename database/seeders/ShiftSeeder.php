<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ShiftSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('shifts')->updateOrInsert(
            ['nama_shift' => 'Shift 1'],
            [
                'jam_mulai' => '07:05:00',
                'jam_selesai' => '15:04:59',
                'updated_at' => now(),
                'created_at' => now(),
            ]
        );

        DB::table('shifts')->updateOrInsert(
            ['nama_shift' => 'Shift 2'],
            [
                'jam_mulai' => '15:05:00',
                'jam_selesai' => '23:04:59',
                'updated_at' => now(),
                'created_at' => now(),
            ]
        );

        DB::table('shifts')->updateOrInsert(
            ['nama_shift' => 'Shift 3'],
            [
                'jam_mulai' => '23:05:00',
                'jam_selesai' => '07:04:59',
                'updated_at' => now(),
                'created_at' => now(),
            ]
        );
    }
}