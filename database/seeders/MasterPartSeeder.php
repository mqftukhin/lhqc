<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MasterPartSeeder extends Seeder
{
    public function run(): void
    {
        $parts = [
            [
                'kode_part' => 'FP028-W',
                'part_name' => 'PIPE THREAD',
                'part_number' => 'KZRA.1',
                'project' => 'KZRA',
                'customer' => 'PT.DHARMA POLIMETAL',
                'proses' => 'WELDING',
            ],
            [
                'kode_part' => 'FH035-W',
                'part_name' => 'HOLDER PILLION STEP R',
                'part_number' => '50715-LJJA-N001-24R',
                'project' => 'LA1A',
                'customer' => 'PT.DHARMA POLIMETAL',
                'proses' => 'WELDING',
            ],
            [
                'kode_part' => 'FH074-W',
                'part_name' => 'HOLDER PILLION STEP L',
                'part_number' => '50715-LJJA-N001-24L',
                'project' => 'LA1A',
                'customer' => 'PT.DHARMA POLIMETAL',
                'proses' => 'WELDING',
            ],
            [
                'kode_part' => 'FB303-W',
                'part_name' => 'BRACKET AB, R PILLION S/A',
                'part_number' => '50715-LJJA-N005/6 - 21/23',
                'project' => 'LA1A',
                'customer' => 'PT.DHARMA POLIMETAL',
                'proses' => 'WELDING',
            ],
            [
                'kode_part' => 'FB0304-W',
                'part_name' => 'BRACKET AB, L PILLION S/A',
                'part_number' => '50715-LJJA-N004/5 - 21/23',
                'project' => 'LA1A',
                'customer' => 'PT.DHARMA POLIMETAL',
                'proses' => 'WELDING',
            ],
            [
                'kode_part' => 'FP066-W',
                'part_name' => 'PIPE THREAD SUB ASSY',
                'part_number' => '50500-LA1L-N000-27',
                'project' => 'LA1L',
                'customer' => 'PT.DHARMA POLIMETAL',
                'proses' => 'WELDING',
            ],
            [
                'kode_part' => 'FC068-W',
                'part_name' => 'CAP REAR SUB ASSY',
                'part_number' => '18310-LA1L-N000-23',
                'project' => 'LA1L',
                'customer' => 'PT.DHARMA POLIMETAL',
                'proses' => 'WELDING',
            ],
            [
                'kode_part' => 'FS307-W',
                'part_name' => 'SEPARATOR B',
                'part_number' => '18310-K60-B600-28',
                'project' => 'LFJR',
                'customer' => 'PT.DHARMA POLIMETAL',
                'proses' => 'WELDING',
            ],
            [
                'kode_part' => 'FS206-W',
                'part_name' => 'SEPARATOR A',
                'part_number' => '18320-LA1L-N801-21',
                'project' => 'LA1L',
                'customer' => 'PT.DHARMA POLIMETAL',
                'proses' => 'WELDING',
            ],
            [
                'kode_part' => 'FB305-W',
                'part_name' => 'BRACKET AB, R PILLION S/A',
                'part_number' => 'A2HNDK1AL080002S',
                'project' => 'K1AL',
                'customer' => 'PT.DHARMA POLIMETAL',
                'proses' => 'WELDING',
            ],
            [
                'kode_part' => 'FB306-W',
                'part_name' => 'BRACKET AB, L PILLION S/A',
                'part_number' => 'A2HNDK1AL080002S',
                'project' => 'K1AL',
                'customer' => 'PT.DHARMA POLIMETAL',
                'proses' => 'WELDING',
            ],
            [
                'kode_part' => 'FB055-W',
                'part_name' => 'BRACKET SIDE STAND',
                'part_number' => '50170-K2C-V000-20',
                'project' => 'LC4A',
                'customer' => 'PT.DHARMA POLIMETAL',
                'proses' => 'WELDING',
            ],
            [
                'kode_part' => 'FS202-W',
                'part_name' => 'STAY A',
                'part_number' => '18305-LC4A-N000-20',
                'project' => 'LC4A',
                'customer' => 'PT.DHARMA POLIMETAL',
                'proses' => 'WELDING',
            ],
            [
                'kode_part' => 'FS058-W',
                'part_name' => 'STAY B',
                'part_number' => '18306-LC4A-N000-20',
                'project' => 'LC4A',
                'customer' => 'PT.DHARMA POLIMETAL',
                'proses' => 'WELDING',
            ],
            [
                'kode_part' => 'FS203-W',
                'part_name' => 'STAY C',
                'part_number' => '18307-LC4A-N000-20',
                'project' => 'LC4A',
                'customer' => 'PT.DHARMA POLIMETAL',
                'proses' => 'WELDING',
            ],
            [
                'kode_part' => 'FP322-W',
                'part_name' => 'PIPE THREAD',
                'part_number' => 'K2VM',
                'project' => 'K2VM',
                'customer' => 'PT.DHARMA POLIMETAL',
                'proses' => 'WELDING',
            ],
        ];

        foreach ($parts as $part) {
            DB::table('master_parts')->updateOrInsert(
                ['kode_part' => $part['kode_part']],
                [
                    'parent_kode' => null,
                    'part_number' => $part['part_number'],
                    'part_name' => $part['part_name'],
                    'project' => $part['project'],
                    'customer' => $part['customer'],
                    'proses' => $part['proses'],
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );
        }
    }
}