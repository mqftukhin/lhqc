<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MasterPart;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MasterPartController extends Controller
{
    /**
     * Menampilkan semua master part.
     */
    public function index(Request $request)
    {
        $query = MasterPart::query();

        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('kode_part', 'like', "%{$search}%")
                    ->orWhere('parent_kode', 'like', "%{$search}%")
                    ->orWhere('part_number', 'like', "%{$search}%")
                    ->orWhere('part_name', 'like', "%{$search}%")
                    ->orWhere('project', 'like', "%{$search}%")
                    ->orWhere('customer', 'like', "%{$search}%")
                    ->orWhere('proses', 'like', "%{$search}%")
                    ->orWhere('line', 'like', "%{$search}%");
            });
        }

        $masterParts = $query
            ->orderBy('kode_part')
            ->get();

        return response()->json([
            'message' => 'Data master part berhasil diambil.',
            'data' => $masterParts,
        ]);
    }

    /**
     * Menambahkan master part baru.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'kode_part' => [
                'required',
                'string',
                'max:50',
                'unique:master_parts,kode_part',
            ],
            'parent_kode' => [
                'nullable',
                'string',
                'max:50',
            ],
            'part_number' => [
                'required',
                'string',
                'max:100',
            ],
            'part_name' => [
                'required',
                'string',
                'max:150',
            ],
            'project' => [
                'nullable',
                'string',
                'max:100',
            ],
            'customer' => [
                'nullable',
                'string',
                'max:150',
            ],
            'proses' => [
                'nullable',
                'string',
                'max:100',
            ],
            'line' => [
                'nullable',
                'string',
                'max:100',
            ],
        ]);

        $masterPart = MasterPart::create($validated);

        return response()->json([
            'message' => 'Master part berhasil ditambahkan.',
            'data' => $masterPart,
        ], 201);
    }

    /**
     * Menampilkan satu master part berdasarkan ID.
     */
    public function show(MasterPart $masterPart)
    {
        return response()->json([
            'message' => 'Data master part berhasil diambil.',
            'data' => $masterPart,
        ]);
    }

    /**
     * Mengubah master part.
     */
    public function update(Request $request, MasterPart $masterPart)
    {
        $validated = $request->validate([
            'kode_part' => [
                'required',
                'string',
                'max:50',
                Rule::unique('master_parts', 'kode_part')
                    ->ignore($masterPart->id),
            ],
            'parent_kode' => [
                'nullable',
                'string',
                'max:50',
            ],
            'part_number' => [
                'required',
                'string',
                'max:100',
            ],
            'part_name' => [
                'required',
                'string',
                'max:150',
            ],
            'project' => [
                'nullable',
                'string',
                'max:100',
            ],
            'customer' => [
                'nullable',
                'string',
                'max:150',
            ],
            'proses' => [
                'nullable',
                'string',
                'max:100',
            ],
            'line' => [
                'nullable',
                'string',
                'max:100',
            ],
        ]);

        $masterPart->update($validated);

        return response()->json([
            'message' => 'Master part berhasil diperbarui.',
            'data' => $masterPart->fresh(),
        ]);
    }

    /**
     * Menghapus master part.
     */
    public function destroy(MasterPart $masterPart)
    {
        $masterPart->delete();

        return response()->json([
            'message' => 'Master part berhasil dihapus.',
        ]);
    }

    /**
     * Mencari master part berdasarkan kode_part.
     */
    public function showByKodePart(string $kode_part)
    {
        $masterPart = MasterPart::where(
            'kode_part',
            $kode_part
        )->first();

        if (!$masterPart) {
            return response()->json([
                'message' => 'Kode part tidak ditemukan.',
            ], 404);
        }

        return response()->json([
            'message' => 'Master part berhasil ditemukan.',
            'data' => $masterPart,
        ]);
    }
}
