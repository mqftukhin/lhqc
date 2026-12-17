<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MasterOp;
use App\Models\MasterPart;
use App\Models\MasterReject;
use App\Models\QcRecord;
use App\Services\QcShiftService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Services\StockService;
use Illuminate\Validation\ValidationException;

class QcRecordController extends Controller
{
    /**
     * Mengambil daftar data QC dengan filter opsional.
     */
    public function index(Request $request)
    {
        $query = QcRecord::with([
            'masterPart',
            'masterOp',
            'shift',
        ]);

        if ($request->filled('tanggal_qc')) {
            $query->whereDate(
                'tanggal_qc',
                $request->tanggal_qc
            );
        }

        if ($request->filled('kode_part')) {
            $query->whereHas('masterPart', function ($q) use ($request) {
                $q->where('kode_part', $request->kode_part);
            });
        }

        if ($request->filled('id_op')) {
            $query->whereHas('masterOp', function ($q) use ($request) {
                $q->where('id_op', $request->id_op);
            });
        }

        if ($request->filled('shift_id')) {
            $query->where('shift_id', $request->shift_id);
        }

        if ($request->filled('line')) {
            $query->whereHas('masterPart', function ($partQuery) use ($request) {
                $partQuery->where('line', $request->line);
            });
        }

        $records = $query
            ->with('masterReject')
            ->latest('tanggal_qc')
            ->latest('time_awal')
            ->get();

        return response()->json([
            'message' => 'Data QC berhasil diambil',
            'line_options' => MasterPart::query()
                ->whereNotNull('line')
                ->where('line', '<>', '')
                ->distinct()
                ->orderBy('line')
                ->pluck('line')
                ->values(),
            'data' => $records->map(function ($record) {
                return [
                    'id' => $record->id,

                    'tanggal_qc' => $record->tanggal_qc->format('Y-m-d'),
                    'time_awal' => $record->time_awal->format('H:i:s'),
                    'time_akhir' => $record->time_akhir->format('H:i:s'),

                    'kode_part' => $record->masterPart->kode_part,
                    'part_number' => $record->masterPart->part_number,
                    'part_name' => $record->masterPart->part_name,
                    'line' => $record->masterPart?->line,
                    'customer' => $record->masterPart->customer,
                    'proses' => $record->masterPart->proses,

                    'id_op' => $record->masterOp->id_op,
                    'name_op' => $record->masterOp->name_op,

                    'shift' => $record->shift->nama_shift,

                    'lot' => $record->lot,

                    'ok' => $record->ok,

                    'ngr' => $record->ngr,
                    'ket_ngr' => $record->ket_ngr,

                    'ngt' => $record->ngt,
                    'master_reject_ngr_id' => $record->master_reject_ngr_id,
                    'jenis_reject_ngr' => $record->masterRejectNgr?->jenis_reject,
                    'master_reject_id' => $record->master_reject_id,
                    'jenis_reject_ngt' => $record->masterReject?->jenis_reject,
                    'jenis_reject' => $record->masterReject?->jenis_reject,
                    'ket_ngt' => $record->ket_ngt,

                    'ket_losttime' => $record->ket_losttime,
                ];
            }),
        ]);
    }

    /**
     * Memvalidasi urutan waktu QC.
     *
     * Jam akhir yang lebih kecil dari jam awal hanya
     * diperbolehkan jika proses melewati tengah malam
     * pada rentang waktu Shift 3.
     */
    private function validateJamAkhir(
        string $timeAwal,
        string $timeAkhir
    ): bool {
        $awal = strtotime($timeAwal);
        $akhir = strtotime($timeAkhir);

        if ($awal === false || $akhir === false) {
            return false;
        }

        // Jam akhir setelah jam awal pada hari yang sama.
        if ($akhir > $awal) {
            return true;
        }

        // Proses melewati tengah malam:
        // jam awal mulai pukul 23:00 dan jam akhir
        // berada antara 00:00 sampai 07:59.
        $jamAwal = (int) substr($timeAwal, 0, 2);
        $jamAkhir = (int) substr($timeAkhir, 0, 2);

        return $jamAwal >= 23 && $jamAkhir <= 7;
    }

    /**
     * Menyimpan data QC baru.
     */
    public function store(
        Request $request,
        QcShiftService $shiftService,
         StockService $stockService
    ) {
        $validated = $request->validate([
            'kode_part' => [
                'required',
                'string',
                'exists:master_parts,kode_part',
            ],
            'id_op' => [
                'required',
                'string',
                'exists:master_ops,id_op',
            ],

            'time_awal' => ['required', 'date_format:H:i:s'],
            'time_akhir' => ['required', 'date_format:H:i:s'],

            'lot' => ['required', 'string', 'max:50'],

            'ok' => ['required', 'integer', 'min:0'],
            'ngr' => ['required', 'integer', 'min:0'],
            'ngt' => ['required', 'integer', 'min:0'],

            'master_reject_id' => ['nullable', 'integer', 'exists:master_rejects,id'],
            'ket_ngr' => ['nullable', 'string'],
            'ket_ngt' => ['nullable', 'string'],
            'ket_losttime' => ['nullable', 'string'],
        ]);

        if (!$this->validateJamAkhir(
            $validated['time_awal'],
            $validated['time_akhir']
        )) {
            return response()->json([
                'message' => 'Jam akhir tidak valid.',
                'errors' => [
                    'time_akhir' => [
                        'Jam akhir harus lebih besar dari jam awal, kecuali proses melewati tengah malam pada Shift 3.',
                    ],
                ],
            ], 422);
        }

        $part = MasterPart::where(
            'kode_part',
            $validated['kode_part']
        )->firstOrFail();

        $masterRejectId = $this->resolveMasterRejectId(
            $validated['master_reject_id'] ?? null,
            $part->proses,
            (int) ($validated['ngt'] ?? 0),
            'ngt'
        );
        $validated['master_reject_id'] = $masterRejectId;

        $operator = MasterOp::where(
            'id_op',
            $validated['id_op']
        )->firstOrFail();

        $shiftData = $shiftService->determine(
            $validated['time_awal']
        );

        $qcRecord = DB::transaction(function () use (
            $validated,
            $part,
            $operator,
            $shiftData,
            $stockService
        ) {
            $record = QcRecord::create([
                'master_part_id' => $part->id,
                'master_op_id' => $operator->id,

                'shift_id' => $shiftData['shift_id'],
                'tanggal_qc' => $shiftData['tanggal_qc'],

                'time_awal' => $validated['time_awal'],
                'time_akhir' => $validated['time_akhir'],

                'lot' => $validated['lot'],

                'ok' => $validated['ok'],
                'ngr' => $validated['ngr'],
                'master_reject_ngr_id' => $validated['master_reject_ngr_id'] ?? null,
                'ngt' => $validated['ngt'],
                'master_reject_id' => $validated['master_reject_id'] ?? null,

                'ket_ngr' => $validated['ket_ngr'] ?? null,
                'ket_ngt' => $validated['ket_ngt'] ?? null,
                'ket_losttime' => $validated['ket_losttime'] ?? null,
            ]);

            $stockService->consumeForQc($record);

            return $record;
        });

        return response()->json([
            'message' => 'Data QC berhasil disimpan',
            'data' => [
                'id' => $qcRecord->id,

                'kode_part' => $part->kode_part,
                'part_name' => $part->part_name,
                'part_number' => $part->part_number,
                'proses' => $part->proses,

                'id_op' => $operator->id_op,
                'name_op' => $operator->name_op,

                'shift_id' => $qcRecord->shift_id,
                'tanggal_qc' => $qcRecord->tanggal_qc->format('Y-m-d'),

                'time_awal' => $qcRecord->time_awal->format('H:i:s'),
                'time_akhir' => $qcRecord->time_akhir->format('H:i:s'),

                'lot' => $qcRecord->lot,

                'ok' => $qcRecord->ok,
                'ngr' => $qcRecord->ngr,
                'master_reject_ngr_id' => $qcRecord->master_reject_ngr_id,
                'ket_ngr' => $qcRecord->ket_ngr,
                'ngt' => $qcRecord->ngt,
                'master_reject_id' => $qcRecord->master_reject_id,
                'jenis_reject' => $qcRecord->masterReject?->jenis_reject,
                'ket_ngt' => $qcRecord->ket_ngt,
                'ket_losttime' => $qcRecord->ket_losttime,
            ],
        ], 201);
    }

    /**
     * Memperbarui data QC.
     */
    
            public function update(
                Request $request,
                QcRecord $qcRecord,
                QcShiftService $shiftService,
                StockService $stockService
            ) {
                $validated = $request->validate([
                    'kode_part' => [
                        'required',
                        'string',
                        'exists:master_parts,kode_part',
                    ],
                    'id_op' => [
                        'required',
                        'string',
                        'exists:master_ops,id_op',
                    ],
                    'time_awal' => ['required', 'date_format:H:i:s'],
                    'time_akhir' => ['required', 'date_format:H:i:s'],
                    'lot' => ['required', 'string', 'max:50'],
                    'ok' => ['required', 'integer', 'min:0'],
                    'ngr' => ['required', 'integer', 'min:0'],
                    'master_reject_ngr_id' => ['nullable', 'integer', 'exists:master_rejects,id'],
                    'ngt' => ['required', 'integer', 'min:0'],
                    'master_reject_id' => ['nullable', 'integer', 'exists:master_rejects,id'],
                    'ket_ngr' => ['nullable', 'string'],
                    'ket_ngt' => ['nullable', 'string'],
                    'ket_losttime' => ['nullable', 'string'],
                ]);

                if (!$this->validateJamAkhir(
                    $validated['time_awal'],
                    $validated['time_akhir']
                )) {
                    return response()->json([
                        'message' => 'Jam akhir tidak valid.',
                        'errors' => [
                            'time_akhir' => [
                                'Jam akhir harus lebih besar dari jam awal, kecuali proses melewati tengah malam pada Shift 3.',
                            ],
                        ],
                    ], 422);
                }

                $part = MasterPart::where(
                    'kode_part',
                    $validated['kode_part']
                )->firstOrFail();

                $validated['master_reject_id'] = $this->resolveMasterRejectId(
                    $validated['master_reject_id'] ?? null,
                    $part->proses,
                    (int) ($validated['ngt'] ?? 0),
                    'ngt'
                );

                $operator = MasterOp::where(
                    'id_op',
                    $validated['id_op']
                )->firstOrFail();

                $shiftData = $shiftService->determine(
                    $validated['time_awal']
                );

                DB::transaction(function () use (
                    $qcRecord,
                    $validated,
                    $part,
                    $operator,
                    $shiftData,
                    $stockService
                ) {
                    $record = QcRecord::whereKey($qcRecord->id)
                        ->lockForUpdate()
                        ->firstOrFail();

                    if ($record->repairReturns()->exists()) {
                        throw ValidationException::withMessages([
                            'qc_record' => 'QC Record tidak dapat diedit karena sudah memiliki riwayat Part After Repair.',
                        ]);
                    }

                    $record->update([
                        'master_part_id' => $part->id,
                        'master_op_id' => $operator->id,
                        'shift_id' => $shiftData['shift_id'],
                        'tanggal_qc' => $record->tanggal_qc,
                        'time_awal' => $validated['time_awal'],
                        'time_akhir' => $validated['time_akhir'],
                        'lot' => $validated['lot'],
                        'ok' => $validated['ok'],
                        'ngr' => $validated['ngr'],
                        'master_reject_ngr_id' => $validated['master_reject_ngr_id'] ?? null,
                        'ngt' => $validated['ngt'],
                        'master_reject_id' => $validated['master_reject_id'] ?? null,
                        'ket_ngr' => $validated['ket_ngr'] ?? null,
                        'ket_ngt' => $validated['ket_ngt'] ?? null,
                        'ket_losttime' => $validated['ket_losttime'] ?? null,
                    ]);

                    $stockService->updateQcConsumption($record);
                });

                $qcRecord->refresh()->load([
                    'masterPart',
                    'masterOp',
                    'shift',
                    'masterReject',
                ]);

                return response()->json([
                    'message' => 'Data QC berhasil diperbarui dan stok FIFO telah disesuaikan.',
                    'data' => [
                        'id' => $qcRecord->id,
                        'tanggal_qc' => $qcRecord->tanggal_qc->format('Y-m-d'),
                        'time_awal' => $qcRecord->time_awal->format('H:i:s'),
                        'time_akhir' => $qcRecord->time_akhir->format('H:i:s'),
                        'kode_part' => $qcRecord->masterPart->kode_part,
                        'part_name' => $qcRecord->masterPart->part_name,
                        'part_number' => $qcRecord->masterPart->part_number,
                        'proses' => $qcRecord->masterPart->proses,
                        'id_op' => $qcRecord->masterOp->id_op,
                        'name_op' => $qcRecord->masterOp->name_op,
                        'shift' => $qcRecord->shift->nama_shift,
                        'lot' => $qcRecord->lot,
                        'ok' => $qcRecord->ok,
                        'ngr' => $qcRecord->ngr,
                        'master_reject_ngr_id' => $qcRecord->master_reject_ngr_id,
                        'ket_ngr' => $qcRecord->ket_ngr,
                        'ngt' => $qcRecord->ngt,
                        'master_reject_id' => $qcRecord->master_reject_id,
                        'jenis_reject' => $qcRecord->masterReject?->jenis_reject,
                        'ket_ngt' => $qcRecord->ket_ngt,
                        'ket_losttime' => $qcRecord->ket_losttime,
                    ],
                ]);
            }

    /**
     * Menghapus data QC.
     */
    public function destroy(
    QcRecord $qcRecord,
    StockService $stockService
) {
    DB::transaction(function () use ($qcRecord, $stockService) {
        $record = QcRecord::whereKey($qcRecord->id)
            ->lockForUpdate()
            ->firstOrFail();

        if ($record->repairReturns()->exists()) {
            throw ValidationException::withMessages([
                'qc_record' => 'QC Record tidak dapat dihapus karena sudah memiliki riwayat Part After Repair.',
            ]);
        }

        $stockService->restoreForQc($record);

        $record->delete();
    });

    return response()->json([
        'message' => 'Data QC berhasil dihapus dan stok telah dikembalikan.',
    ]);
}
/**
 * Mengedit khusus Qty NGT dan Keterangan NGT.
 */
public function updateNgt(
    Request $request,
    QcRecord $qcRecord,
    StockService $stockService
) {
    $validated = $request->validate([
        'ngt' => ['required', 'integer', 'min:0'],
        'master_reject_id' => ['nullable', 'integer', 'exists:master_rejects,id'],
        'ket_ngt' => ['nullable', 'string'],
    ]);

    DB::transaction(function () use (
        $qcRecord,
        $validated,
        $stockService
    ) {
        $record = QcRecord::whereKey($qcRecord->id)
            ->lockForUpdate()
            ->firstOrFail();

        if ($record->repairReturns()->exists()) {
            throw ValidationException::withMessages([
                'qc_record' =>
                    'QC NGT tidak dapat diubah karena QC Record ini sudah memiliki riwayat Part After Repair.',
            ]);
        }

        $record->ngt = $validated['ngt'];
        $record->master_reject_id = $this->resolveMasterRejectId(
            $validated['master_reject_id'] ?? null,
            $record->masterPart?->proses,
            (int) $validated['ngt'],
            'ngt'
        );
        $record->ket_ngt = $validated['ket_ngt'] ?? null;

        $record->save();

        // Hitung ulang konsumsi stok Before Check.
        // OK dan NGR tetap dipertahankan.
        $stockService->updateQcConsumption($record);
    });

    $record = $qcRecord->fresh()->load('masterReject');

    return response()->json([
        'message' => 'QC NG TOTAL berhasil diperbarui.',
        'data' => [
            'id' => $record->id,
            'ngt' => $record->ngt,
            'master_reject_id' => $record->master_reject_id,
            'jenis_reject' => $record->masterReject?->jenis_reject,
            'ket_ngt' => $record->ket_ngt,
        ],
    ]);
}

/**
 * Menghapus khusus NGT, bukan seluruh QC Record.
 */
public function destroyNgt(
    QcRecord $qcRecord,
    StockService $stockService
) {
    DB::transaction(function () use (
        $qcRecord,
        $stockService
    ) {
        $record = QcRecord::whereKey($qcRecord->id)
            ->lockForUpdate()
            ->firstOrFail();

        if ($record->repairReturns()->exists()) {
            throw ValidationException::withMessages([
                'qc_record' =>
                    'QC NGT tidak dapat dihapus karena QC Record ini sudah memiliki riwayat Part After Repair.',
            ]);
        }

        // Hanya menghapus nilai NGT.
        $record->ngt = 0;
        $record->ket_ngt = null;

        $record->save();
        // Penyesuaian konsumsi stok khusus penghapusan NGT.
        $stockService->restoreNgtConsumption($record);
    });

    return response()->json([
        'message' => 'QC NG TOTAL berhasil dihapus.',
    ]);
}

    /**
     * Validasi master reject sesuai proses part.
     * Jika qty NG > 0, jenis reject wajib dipilih.
     */
    private function resolveMasterRejectId($id, ?string $partProses, int $ngQty, string $field): ?int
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

        $reject = MasterReject::where('id', $id)->where('is_active', true)->first();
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

        return $reject->id;
    }
}
