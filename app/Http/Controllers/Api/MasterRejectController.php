<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MasterReject;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class MasterRejectController extends Controller
{
    public function index(Request $request)
    {
        $query = MasterReject::query();

        if ($request->filled('search')) {
            $search = trim((string) $request->search);
            $query->where(function ($q) use ($search) {
                $q->where('jenis_reject', 'like', "%{$search}%")
                    ->orWhere('proses', 'like', "%{$search}%");
            });
        }

        if ($request->filled('proses')) {
            $proses = strtoupper(trim((string) $request->proses));
            $query->forProses($proses);
        }

        if ($request->boolean('active_only')) {
            $query->where('is_active', true);
        }

        $data = $query->orderBy('proses')->orderBy('jenis_reject')->get();

        return response()->json([
            'message' => 'Data master reject berhasil diambil.',
            'data' => $data,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $this->validatePayload($request);

        $exists = MasterReject::query()
            ->where('proses', $validated['proses'])
            ->where('jenis_reject', $validated['jenis_reject'])
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'jenis_reject' => 'Jenis reject sudah ada untuk proses tersebut.',
            ]);
        }

        $record = MasterReject::create($validated);

        return response()->json([
            'message' => 'Master reject berhasil ditambahkan.',
            'data' => $record,
        ], 201);
    }

    public function show(MasterReject $masterReject)
    {
        return response()->json([
            'message' => 'Data master reject berhasil diambil.',
            'data' => $masterReject,
        ]);
    }

    public function update(Request $request, MasterReject $masterReject)
    {
        $validated = $this->validatePayload($request);

        $exists = MasterReject::query()
            ->where('proses', $validated['proses'])
            ->where('jenis_reject', $validated['jenis_reject'])
            ->where('id', '<>', $masterReject->id)
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'jenis_reject' => 'Jenis reject sudah ada untuk proses tersebut.',
            ]);
        }

        $masterReject->update($validated);

        return response()->json([
            'message' => 'Master reject berhasil diperbarui.',
            'data' => $masterReject->fresh(),
        ]);
    }

    public function destroy(MasterReject $masterReject)
    {
        $masterReject->delete();

        return response()->json([
            'message' => 'Master reject berhasil dihapus.',
        ]);
    }

    /**
     * List opsi jenis reject untuk proses part tertentu (untuk form input).
     */
    public function options(Request $request)
    {
        $proses = strtoupper(trim((string) $request->query('proses', '')));

        $query = MasterReject::query()->where('is_active', true);
        if ($proses !== '') {
            $query->forProses($proses);
        }

        /*
         * Satu jenis reject hanya boleh muncul sekali di dropdown.
         * Baris dengan proses persis sama lebih diprioritaskan daripada SEMUA
         * supaya tidak ada dua opsi bernama sama dengan id berbeda.
         */
        $prosesOf = function ($item) {
            return strtoupper(trim((string) $item->proses));
        };

        $data = $query
            ->orderBy('jenis_reject')
            ->orderBy('proses')
            ->get(['id', 'jenis_reject', 'proses'])
            ->groupBy(fn ($item) => MasterReject::normalizeJenis($item->jenis_reject))
            ->map(function ($items) use ($proses, $prosesOf) {
                if ($proses !== '') {
                    $exact = $items->first(
                        fn ($item) => $prosesOf($item) === $proses
                    );
                    if ($exact) {
                        return $exact;
                    }

                    $semua = $items->first(
                        fn ($item) => $prosesOf($item) === 'SEMUA'
                    );
                    if ($semua) {
                        return $semua;
                    }
                }

                return $items->first();
            })
            ->values();

        return response()->json([
            'message' => 'Opsi jenis reject berhasil diambil.',
            'data' => $data,
        ]);
    }

    private function validatePayload(Request $request): array
    {
        $validated = $request->validate([
            'jenis_reject' => ['required', 'string', 'max:150'],
            'proses' => ['required', 'string', Rule::in(['STAMPING', 'WELDING', 'SEMUA'])],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $validated['jenis_reject'] = MasterReject::normalizeJenis($validated['jenis_reject']);
        $validated['proses'] = strtoupper(trim($validated['proses']));
        $validated['is_active'] = $request->boolean('is_active', true);

        return $validated;
    }
}
