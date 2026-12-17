<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DppsAdditional;
use App\Models\MasterPart;
use App\Models\MasterReject;
use App\Services\QcShiftService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Carbon\Carbon;

class DppsAdditionalController extends Controller
{
    /**
     * Menampilkan laporan DPPS Additional.
     */
    
public function index(Request $request)
{
    $validated = $request->validate([
        'tanggal_mulai' => ['nullable', 'date_format:Y-m-d'],
        'tanggal_akhir' => ['nullable', 'date_format:Y-m-d'],
        'search' => ['nullable', 'string', 'max:150'],
        'page' => ['nullable', 'integer', 'min:1'],
    ]);

    $query = DppsAdditional::with(['masterPart', 'shift']);

    if (!empty($validated['tanggal_mulai'])) {
        $query->whereDate(
            'tanggal_kerja',
            '>=',
            $validated['tanggal_mulai']
        );
    }

    if (!empty($validated['tanggal_akhir'])) {
        $query->whereDate(
            'tanggal_kerja',
            '<=',
            $validated['tanggal_akhir']
        );
    }

    if (!empty($validated['search'])) {
        $search = $validated['search'];

        $query->where(function ($q) use ($search) {
            $q->where('lot', 'like', "%{$search}%")
                ->orWhere('proses', 'like', "%{$search}%")
                ->orWhere('keterangan', 'like', "%{$search}%")
                ->orWhereHas('masterPart', function ($partQuery) use ($search) {
                    $partQuery->where('kode_part', 'like', "%{$search}%")
                        ->orWhere('part_name', 'like', "%{$search}%")
                        ->orWhere('part_number', 'like', "%{$search}%");
                });
        });
    }

    $records = $query
        ->orderByDesc('tanggal_kerja')
        ->orderByDesc('id')
        ->paginate(10);

    $records->getCollection()->transform(function ($record) {
        return $this->formatRecord($record);
    });

    return response()->json([
        'message' => 'Data DPPS Additional berhasil diambil.',
        'data' => $records->items(),
        'total_records' => $records->total(),
        'total_qty' => (int) DppsAdditional::query()
            ->when(!empty($validated['tanggal_mulai']), function ($q) use ($validated) {
                $q->whereDate('tanggal_kerja', '>=', $validated['tanggal_mulai']);
            })
            ->when(!empty($validated['tanggal_akhir']), function ($q) use ($validated) {
                $q->whereDate('tanggal_kerja', '<=', $validated['tanggal_akhir']);
            })
            ->when(!empty($validated['search']), function ($q) use ($validated) {
                $search = $validated['search'];
                $q->where(function ($subQuery) use ($search) {
                    $subQuery->where('lot', 'like', "%{$search}%")
                        ->orWhere('proses', 'like', "%{$search}%")
                        ->orWhere('keterangan', 'like', "%{$search}%")
                        ->orWhereHas('masterPart', function ($partQuery) use ($search) {
                            $partQuery->where('kode_part', 'like', "%{$search}%")
                                ->orWhere('part_name', 'like', "%{$search}%")
                                ->orWhere('part_number', 'like', "%{$search}%");
                        });
                });
            })
            ->sum('qty'),
        'pagination' => [
            'current_page' => $records->currentPage(),
            'last_page' => $records->lastPage(),
            'per_page' => $records->perPage(),
            'total' => $records->total(),
        ],
    ]);
}

            /**
             * Menyimpan DPPS Additional manual.
             * Admin dan Operator.
             */
            
        public function store(
            Request $request,
            QcShiftService $shiftService
        ) {
            $validated = $request->validate([
                'kode_part' => [
                    'required',
                    'string',
                    'exists:master_parts,kode_part',
                ],
                'lot' => [
                    'required',
                    'string',
                    'max:50',
                ],
                'proses' => [
                    'nullable',
                    'string',
                    'max:100',
                ],
                'qty' => [
                    'required',
                    'integer',
                    'min:1',
                ],
                'master_reject_id' => [
                    'nullable',
                    'integer',
                    'exists:master_rejects,id',
                ],
                'keterangan' => [
                    'nullable',
                    'string',
                    'max:1000',
                ],
            ]);

            // Ambil data Master Part
            $part = MasterPart::where(
                'kode_part',
                $validated['kode_part']
            )->firstOrFail();

            // Ambil proses dari Master Part
            $proses = trim($validated['proses'] ?? '');

            if ($proses === '') {
                $proses = trim($part->proses ?? '');
            }

            if ($proses === '') {
                throw ValidationException::withMessages([
                    'proses' => 'Proses wajib diisi.',
                ]);
            }

            // Validasi keterangan
            $keterangan = trim($validated['keterangan'] ?? '');

            $this->ensureManualDescription($keterangan);

            $masterRejectId = $this->resolveMasterRejectId(
                $validated['master_reject_id'] ?? null,
                $proses,
                (int) $validated['qty']
            );

            // Tentukan tanggal kerja dan shift otomatis
            $waktuInput = Carbon::now('Asia/Jakarta');

            $shiftData = $shiftService->determine(
                $waktuInput->format('H:i:s'),
                $waktuInput
            );

            // Simpan data
            $record = DB::transaction(function () use (
                $validated,
                $part,
                $proses,
                $keterangan,
                $masterRejectId,
                $shiftData
            ) {
                return DppsAdditional::create([
                    'master_part_id' => $part->id,
                    'lot' => trim($validated['lot']),
                    'proses' => $proses,
                    'qty' => $validated['qty'],
                    'master_reject_id' => $masterRejectId,
                    'keterangan' => $keterangan !== '' ? $keterangan : null,

                    'tanggal_kerja' => $shiftData['tanggal_qc'],
                    'shift_id' => $shiftData['shift_id'],
                ]);
            });

            $record->load(['masterPart', 'shift', 'masterReject']);

            return response()->json([
                'message' => 'DPPS Additional berhasil disimpan.',
                'data' => $this->formatRecord($record),
            ], 201);
}


    /**
     * Menolak keterangan manual yang menggunakan
     * penanda khusus data BPBAR.
     */
    private function ensureManualDescription(string $keterangan): void
    {
        $normalized = strtolower(trim($keterangan));

        if (
            str_starts_with($normalized, 'after repair -') ||
            str_starts_with($normalized, 'gagal dari proses after repair')
        ) {
            throw ValidationException::withMessages([
                'keterangan' => 'Awalan After Repair hanya digunakan untuk data otomatis dari BPBAR.',
            ]);
        }
    }

    /**
     * Memastikan data bukan data otomatis BPBAR.
     */
    private function ensureManualRecord(DppsAdditional $record): void
    {
        $keterangan = strtolower(trim($record->keterangan ?? ''));

        $isAfterRepair =
            str_starts_with($keterangan, 'after repair -') ||
            str_starts_with($keterangan, 'gagal dari proses after repair');

        if ($isAfterRepair) {
            throw ValidationException::withMessages([
                'dpps' => 'Data ini berasal dari BPBAR dan tidak dapat diedit atau dihapus melalui DPPS Additional.',
            ]);
        }
    }

    /**
     * Mengubah DPPS Additional manual.
     * Admin saja.
     */
    public function update(
        Request $request,
        DppsAdditional $dppsAdditional
    ) {
        $this->ensureManualRecord($dppsAdditional);

        $validated = $request->validate([
            'kode_part' => [
                'required',
                'string',
                'exists:master_parts,kode_part',
            ],
            'lot' => ['required', 'string', 'max:50'],
            'proses' => ['nullable', 'string', 'max:100'],
            'qty' => ['required', 'integer', 'min:1'],
            'master_reject_id' => ['nullable', 'integer', 'exists:master_rejects,id'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
        ]);

        $part = MasterPart::where(
            'kode_part',
            $validated['kode_part']
        )->firstOrFail();

        $proses = trim($validated['proses'] ?? '');

        if ($proses === '') {
            $proses = trim($part->proses ?? '');
        }

        if ($proses === '') {
            throw ValidationException::withMessages([
                'proses' => 'Proses wajib diisi.',
            ]);
        }

        $keterangan = trim($validated['keterangan'] ?? '');

        $this->ensureManualDescription($keterangan);

        $masterRejectId = $this->resolveMasterRejectId(
            $validated['master_reject_id'] ?? null,
            $proses,
            (int) $validated['qty']
        );

        DB::transaction(function () use (
            $validated,
            $part,
            $proses,
            $keterangan,
            $masterRejectId,
            $dppsAdditional
        ) {
            $record = DppsAdditional::whereKey($dppsAdditional->id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->ensureManualRecord($record);

            $record->update([
                'master_part_id' => $part->id,
                'lot' => trim($validated['lot']),
                'proses' => $proses,
                'qty' => $validated['qty'],
                'master_reject_id' => $masterRejectId,
                'keterangan' => $keterangan !== '' ? $keterangan : null,
            ]);
        });

        $dppsAdditional->refresh();
        $dppsAdditional->load(['masterPart', 'shift', 'masterReject']);

        return response()->json([
            'message' => 'DPPS Additional berhasil diperbarui.',
            'data' => $this->formatRecord($dppsAdditional),
        ]);
    }

    /**
     * Menghapus DPPS Additional manual.
     * Admin saja.
     */
    public function destroy(DppsAdditional $dppsAdditional)
    {
        DB::transaction(function () use ($dppsAdditional) {
            $record = DppsAdditional::whereKey($dppsAdditional->id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->ensureManualRecord($record);

            $record->delete();
        });

        return response()->json([
            'message' => 'DPPS Additional berhasil dihapus.',
        ]);
    }

    /**
     * Format data untuk response API.
     */
    
        private function formatRecord(DppsAdditional $record): array
        {
            return [
                'id' => $record->id,
                'kode_part' => $record->masterPart?->kode_part,
                'part_name' => $record->masterPart?->part_name,
                'part_number' => $record->masterPart?->part_number,
                'line' => $record->masterPart?->line,
                'lot' => $record->lot,
                'proses' => $record->proses,
                'qty' => (int) $record->qty,
                'master_reject_id' => $record->master_reject_id,
                'jenis_reject' => $record->masterReject?->jenis_reject,
                'keterangan' => $record->keterangan,
                'tanggal_kerja' => $record->tanggal_kerja
                    ? Carbon::parse($record->tanggal_kerja)->toDateString()
                    : null,
                'shift' => $record->shift?->nama_shift,
                'created_at' => $record->created_at,
            ];
        }

        /**
         * Validasi master reject sesuai proses part.
         * Jika qty NG > 0, jenis reject wajib dipilih.
         */
        private function resolveMasterRejectId($id, ?string $partProses, int $ngQty, string $field = 'master_reject_id'): ?int
        {
            $id = $id ? (int) $id : null;
            $proses = strtoupper(trim((string) $partProses));

            if ($ngQty > 0 && !$id) {
                throw ValidationException::withMessages([
                    $field => 'Jenis reject wajib dipilih saat ada NG.',
                ]);
            }

            if (!$id) {
                return null;
            }

            $reject = MasterReject::where('id', $id)
                ->where('is_active', true)
                ->first();

            if (!$reject) {
                throw ValidationException::withMessages([
                    'master_reject_id' => 'Jenis reject tidak valid atau tidak aktif.',
                ]);
            }

            $rejectProses = strtoupper(trim((string) $reject->proses));
            if ($rejectProses !== 'SEMUA' && $proses !== '' && $rejectProses !== $proses) {
                throw ValidationException::withMessages([
                    'master_reject_id' => "Jenis reject '{$reject->jenis_reject}' tidak berlaku untuk proses {$proses}.",
                ]);
            }

            return (int) $reject->id;
        }

}
