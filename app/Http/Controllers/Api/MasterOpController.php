<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MasterOp;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MasterOpController extends Controller
{
    /**
     * Menampilkan semua master operator.
     */
    public function index(Request $request)
    {
        $query = MasterOp::query();

        // Search berdasarkan ID atau nama operator
        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('id_op', 'like', "%{$search}%")
                    ->orWhere('name_op', 'like', "%{$search}%");
            });
        }

        $masterOps = $query
            ->orderBy('id_op')
            ->get();

        return response()->json([
            'message' => 'Data master operator berhasil diambil.',
            'data' => $masterOps,
        ]);
    }

    /**
     * Menambahkan operator baru.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'id_op' => [
                'required',
                'string',
                'max:50',
                'unique:master_ops,id_op',
            ],

            'name_op' => [
                'required',
                'string',
                'max:100',
            ],
        ]);

        $masterOp = MasterOp::create($validated);

        return response()->json([
            'message' => 'Master operator berhasil ditambahkan.',
            'data' => $masterOp,
        ], 201);
    }

    /**
     * Menampilkan satu operator.
     */
    public function show(MasterOp $masterOp)
    {
        return response()->json([
            'message' => 'Data master operator berhasil diambil.',
            'data' => $masterOp,
        ]);
    }

    /**
     * Mengubah data operator.
     */
    public function update(Request $request, MasterOp $masterOp)
    {
        $validated = $request->validate([
            'id_op' => [
                'required',
                'string',
                'max:50',
                Rule::unique('master_ops', 'id_op')
                    ->ignore($masterOp->id),
            ],

            'name_op' => [
                'required',
                'string',
                'max:100',
            ],
        ]);

        $masterOp->update($validated);

        return response()->json([
            'message' => 'Master operator berhasil diperbarui.',
            'data' => $masterOp->fresh(),
        ]);
    }

    /**
     * Menghapus operator.
     */
    public function destroy(MasterOp $masterOp)
    {
        $masterOp->delete();

        return response()->json([
            'message' => 'Master operator berhasil dihapus.',
        ]);
    }

    /**
     * Mencari operator berdasarkan ID operator.
     *
     * Endpoint ini digunakan oleh halaman Input QC.
     */
    public function showByIdOp(string $id_op)
    {
        $masterOp = MasterOp::where(
            'id_op',
            $id_op
        )->first();

        if (!$masterOp) {
            return response()->json([
                'message' => 'ID operator tidak ditemukan.',
            ], 404);
        }

        return response()->json([
            'message' => 'Master operator berhasil ditemukan.',
            'data' => $masterOp,
        ]);
    }
}