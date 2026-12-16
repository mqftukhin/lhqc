<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MasterJig;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Master JIG.
 * Khusus Admin melalui middleware route.
 */
class MasterJigController extends Controller
{
    /**
     * Daftar semua master jig.
     */
    public function index(Request $request)
    {
        $query = MasterJig::query();

        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('kode_jig', 'like', "%{$search}%")
                    ->orWhere('part_number', 'like', "%{$search}%")
                    ->orWhere('part_name', 'like', "%{$search}%")
                    ->orWhere('customer', 'like', "%{$search}%")
                    ->orWhere('tool_inspect', 'like', "%{$search}%")
                    ->orWhere('method_inspect', 'like', "%{$search}%");
            });
        }

        return response()->json([
            'message' => 'Data master jig berhasil diambil.',
            'data' => $query->orderBy('kode_jig')->get(),
        ]);
    }

    /**
     * Tambah master jig baru.
     */
    public function store(Request $request)
    {
        $validated = $request->validate($this->rules());

        $masterJig = MasterJig::create($validated);

        return response()->json([
            'message' => 'Master jig berhasil ditambahkan.',
            'data' => $masterJig,
        ], 201);
    }

    /**
     * Tampilkan satu master jig.
     */
    public function show(MasterJig $masterJig)
    {
        return response()->json([
            'message' => 'Data master jig berhasil diambil.',
            'data' => $masterJig,
        ]);
    }

    /**
     * Ubah master jig.
     */
    public function update(Request $request, MasterJig $masterJig)
    {
        $validated = $request->validate($this->rules($masterJig));

        $masterJig->update($validated);

        return response()->json([
            'message' => 'Master jig berhasil diperbarui.',
            'data' => $masterJig->fresh(),
        ]);
    }

    /**
     * Hapus master jig.
     */
    public function destroy(MasterJig $masterJig)
    {
        $masterJig->delete();

        return response()->json([
            'message' => 'Master jig berhasil dihapus.',
        ]);
    }

    /**
     * Aturan validasi.
     *
     * @return array<string, array<int, mixed>>
     */
    private function rules(?MasterJig $masterJig = null): array
    {
        $uniqueKodeJig = Rule::unique('master_jigs', 'kode_jig');

        if ($masterJig) {
            $uniqueKodeJig->ignore($masterJig->id);
        }

        return [
            'kode_jig' => ['required', 'string', 'max:50', $uniqueKodeJig],
            'part_number' => ['required', 'string', 'max:100'],
            'part_name' => ['required', 'string', 'max:150'],
            'customer' => ['nullable', 'string', 'max:150'],
            'tool_inspect' => ['required', 'string', 'max:150'],
            'method_inspect' => ['nullable', 'string', 'max:65535'],
            'strokes' => ['required', 'integer', 'min:0', 'max:4294967295'],
        ];
    }
}
