<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MasterOp;
use App\Models\MasterPart;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

/**
 * Import Master Data dari template Excel.
 *
 * File Excel dibaca di browser, lalu baris-barisnya dikirim
 * sebagai JSON. Semua baris divalidasi lebih dulu; jika ada
 * satu baris saja yang salah, tidak ada data yang disimpan.
 *
 * Data dengan kode yang sudah ada akan diperbarui (update),
 * data dengan kode baru akan ditambahkan.
 */
class ImportController extends Controller
{
    private const MAX_ROWS = 2000;

    /**
     * Import Master Part.
     */
    public function importMasterPart(Request $request): JsonResponse
    {
        $rows = $this->getRows($request);

        $rules = [
            'kode_part' => ['required', 'string', 'max:50'],
            'parent_kode' => ['nullable', 'string', 'max:50'],
            'part_number' => ['required', 'string', 'max:100'],
            'part_name' => ['required', 'string', 'max:150'],
            'project' => ['required', 'string', 'max:100'],
            'customer' => ['required', 'string', 'max:150'],
            'proses' => ['required', 'string', 'max:100'],
            'line' => ['nullable', 'string', 'max:100'],
        ];

        $labels = [
            'kode_part' => 'Kode Part',
            'parent_kode' => 'Parent Kode',
            'part_number' => 'Part Number',
            'part_name' => 'Part Name',
            'project' => 'Project',
            'customer' => 'Customer',
            'proses' => 'Proses',
            'line' => 'Line',
        ];

        [$data, $errors] = $this->validateRows(
            $rows,
            $rules,
            $labels,
            'kode_part'
        );

        if (!empty($errors)) {
            return $this->errorResponse($errors);
        }

        $existing = MasterPart::whereIn(
            'kode_part',
            array_column($data, 'kode_part')
        )->count();

        $now = now();

        $data = array_map(fn ($row) => $row + [
            'created_at' => $now,
            'updated_at' => $now,
        ], $data);

        DB::transaction(function () use ($data) {
            foreach (array_chunk($data, 500) as $chunk) {
                MasterPart::upsert(
                    $chunk,
                    ['kode_part'],
                    [
                        'parent_kode',
                        'part_number',
                        'part_name',
                        'project',
                        'customer',
                        'proses',
                        'line',
                        'updated_at',
                    ]
                );
            }
        });

        return $this->successResponse(
            'Master Part',
            count($data),
            $existing
        );
    }

    /**
     * Import Master Operator.
     */
    public function importMasterOp(Request $request): JsonResponse
    {
        $rows = $this->getRows($request);

        $rules = [
            'id_op' => ['required', 'string', 'max:50'],
            'name_op' => ['required', 'string', 'max:100'],
        ];

        $labels = [
            'id_op' => 'ID OP',
            'name_op' => 'Name OP',
        ];

        [$data, $errors] = $this->validateRows(
            $rows,
            $rules,
            $labels,
            'id_op'
        );

        if (!empty($errors)) {
            return $this->errorResponse($errors);
        }

        $existing = MasterOp::whereIn(
            'id_op',
            array_column($data, 'id_op')
        )->count();

        $now = now();

        $data = array_map(fn ($row) => $row + [
            'created_at' => $now,
            'updated_at' => $now,
        ], $data);

        DB::transaction(function () use ($data) {
            foreach (array_chunk($data, 500) as $chunk) {
                MasterOp::upsert(
                    $chunk,
                    ['id_op'],
                    ['name_op', 'updated_at']
                );
            }
        });

        return $this->successResponse(
            'Master Operator',
            count($data),
            $existing
        );
    }

    /**
     * Validasi struktur request dan ambil baris data.
     */
    private function getRows(Request $request): array
    {
        $request->validate([
            'rows' => ['required', 'array', 'min:1', 'max:' . self::MAX_ROWS],
            'rows.*' => ['array'],
        ], [
            'rows.required' => 'File Excel tidak berisi data.',
            'rows.min' => 'File Excel tidak berisi data.',
            'rows.max' => 'Maksimal ' . self::MAX_ROWS . ' baris per import.',
        ]);

        return $request->input('rows');
    }

    /**
     * Validasi setiap baris.
     *
     * Nomor baris pada pesan error mengikuti nomor baris
     * di Excel (baris 1 adalah header, data mulai baris 2).
     *
     * @return array{0: array, 1: array}
     */
    private function validateRows(
        array $rows,
        array $rules,
        array $labels,
        string $uniqueKey
    ): array {
        $data = [];
        $errors = [];
        $seen = [];

        foreach ($rows as $index => $row) {
            $excelRow = $index + 2;

            // Ambil hanya kolom yang dikenal, trim, dan kosong menjadi null.
            $clean = [];

            foreach (array_keys($rules) as $field) {
                $value = $row[$field] ?? null;
                $value = is_scalar($value) ? trim((string) $value) : null;
                $clean[$field] = $value === '' ? null : $value;
            }

            $validator = Validator::make(
                $clean,
                $rules,
                [
                    'required' => ':attribute wajib diisi.',
                    'string' => ':attribute harus berupa teks.',
                    'max' => ':attribute maksimal :max karakter.',
                ],
                $labels
            );

            if ($validator->fails()) {
                $errors[] = [
                    'row' => $excelRow,
                    'messages' => $validator->errors()->all(),
                ];

                continue;
            }

            // Cek kode duplikat di dalam file yang sama.
            $key = strtolower($clean[$uniqueKey]);

            if (isset($seen[$key])) {
                $errors[] = [
                    'row' => $excelRow,
                    'messages' => [
                        "{$labels[$uniqueKey]} \"{$clean[$uniqueKey]}\" duplikat dengan baris {$seen[$key]}.",
                    ],
                ];

                continue;
            }

            $seen[$key] = $excelRow;
            $data[] = $clean;
        }

        return [$data, $errors];
    }

    private function errorResponse(array $errors): JsonResponse
    {
        return response()->json([
            'message' => 'Import dibatalkan. Ada ' . count($errors)
                . ' baris yang tidak valid, tidak ada data yang disimpan.',
            'row_errors' => $errors,
        ], 422);
    }

    private function successResponse(
        string $name,
        int $total,
        int $updated
    ): JsonResponse {
        $created = $total - $updated;

        return response()->json([
            'message' => "Import {$name} berhasil: {$created} data baru, {$updated} data diperbarui.",
            'total' => $total,
            'created' => $created,
            'updated' => $updated,
        ]);
    }
}
