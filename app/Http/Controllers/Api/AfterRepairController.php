<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AfterRepair;
use App\Models\DppsAdditional;
use App\Models\MasterPart;
use App\Models\StockTransaction;
use App\Services\QcShiftService;
use App\Services\StockService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AfterRepairController extends Controller
{
    /**
     * Report After Repair.
     * Khusus Admin melalui middleware route.
     */
    
public function index(Request $request)
{
    $validated = $request->validate([
        'tanggal_mulai' => ['nullable', 'date_format:Y-m-d'],
        'tanggal_akhir' => ['nullable', 'date_format:Y-m-d'],
        'search' => ['nullable', 'string', 'max:150'],
    ]);

    $query = AfterRepair::with(['masterPart', 'shift']);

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
            $q->whereHas('masterPart', function ($partQuery) use ($search) {
                $partQuery->where('kode_part', 'like', "%{$search}%")
                    ->orWhere('part_name', 'like', "%{$search}%")
                    ->orWhere('part_number', 'like', "%{$search}%");
            })
                ->orWhere('nama_operator', 'like', "%{$search}%")
                ->orWhere('keterangan', 'like', "%{$search}%");
        });
    }

    $records = $query
        ->orderByDesc('tanggal_kerja')
        ->orderByDesc('id')
        ->get();

    return response()->json([
        'message' => 'Data Report After Repair berhasil diambil.',
        'total_qty' => $records->sum('qty_after_repair'),
        'total_records' => $records->count(),

        'data' => $records->map(function ($record) {
            return [
                'id' => $record->id,
                'tanggal_repair' => $record->tanggal_kerja->format('Y-m-d'),
                'shift' => $record->shift?->nama_shift,
                'kode_part' => $record->masterPart?->kode_part,
                'part_name' => $record->masterPart?->part_name,
                'part_number' => $record->masterPart?->part_number,
                'nama_operator' => $record->nama_operator,
                'qty_ok' => (int) $record->qty_after_repair,
                'keterangan' => $record->keterangan,
            ];
        })->values(),
    ]);
}


    /**
     * Mengambil saldo Before Repair.
     *
     * Sumber saldo:
     * qc_ngr_in - after_repair_out.
     */
    public function stock(
        Request $request,
        StockService $stockService
    ) {
        $validated = $request->validate([
            'kode_part' => [
                'required',
                'string',
                'exists:master_parts,kode_part',
            ],
        ]);

        $part = MasterPart::where(
            'kode_part',
            $validated['kode_part']
        )->firstOrFail();

        $totalNgr = (int) StockTransaction::query()
            ->where('master_part_id', $part->id)
            ->where('tipe_transaksi', 'qc_ngr_in')
            ->sum('qty_masuk');

        $totalDiproses = (int) StockTransaction::query()
            ->where('master_part_id', $part->id)
            ->where('tipe_transaksi', 'after_repair_out')
            ->sum('qty_keluar');

        $tersedia = $stockService->getBeforeRepairBalance(
            (int) $part->id
        );

        return response()->json([
            'message' => 'Stok Before Repair berhasil diambil.',
            'data' => [
                'kode_part' => $part->kode_part,
                'total_ngr' => $totalNgr,
                'total_diproses' => $totalDiproses,
                'qty_tersedia' => $tersedia,
            ],
        ]);
    }

    /**
     * Menyimpan proses After Repair.
     *
     * Dalam satu transaksi:
     * 1. Membuat data AfterRepair.
     * 2. Mengurangi Before Repair.
     * 3. Menambah Before Check dari hasil berhasil.
     * 4. Mencatat qty gagal ke DPPS Additional.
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

        'nama_operator' => [
            'required',
            'string',
            'max:150',
        ],

        'qty_after_repair' => [
            'required',
            'integer',
            'min:1',
        ],

        'tanggal_repair' => [
            'required',
            'date_format:Y-m-d',
        ],

        'keterangan' => [
            'nullable',
            'string',
            'max:1000',
        ],
    ]);

    // Shift ditentukan berdasarkan waktu input aktual.
    $waktuInput = Carbon::now('Asia/Jakarta');

    $shiftData = $shiftService->determine(
        $waktuInput->format('H:i:s'),
        $waktuInput
    );

    $tanggalRepair = $validated['tanggal_repair'];

    // Lot otomatis menggunakan format DDMMYY.
    $lot = Carbon::createFromFormat(
        '!Y-m-d',
        $tanggalRepair
    )->format('dmy');

    $tanggalTransaksi = $tanggalRepair;

    $keterangan = isset($validated['keterangan'])
        ? trim($validated['keterangan'])
        : null;

    $result = DB::transaction(function () use (
        $validated,
        $shiftData,
        $stockService,
        $lot,
        $tanggalRepair,
        $tanggalTransaksi,
        $keterangan
    ) {
        // Lock Master Part.
        $part = MasterPart::where(
            'kode_part',
            $validated['kode_part']
        )
            ->lockForUpdate()
            ->firstOrFail();

        $qtyOk = (int) $validated['qty_after_repair'];

        // BPBAR sekarang hanya memproses Qty OK.
        // Kolom lama tetap digunakan untuk kompatibilitas database.
        $afterRepair = AfterRepair::create([
            'master_part_id' => $part->id,
            'nama_operator' => trim($validated['nama_operator']),
            'qty_diproses' => $qtyOk,
            'qty_after_repair' => $qtyOk,
            'qty_gagal' => 0,
            'keterangan' => $keterangan,
            'tanggal_kerja' => $tanggalRepair,
            'shift_id' => $shiftData['shift_id'],
        ]);

        // Before Repair hanya berkurang sebesar Qty OK.
        $stockService->consumeBeforeRepairForAfterRepair([
            'master_part_id' => $part->id,
            'qty' => $qtyOk,
            'tanggal_transaksi' => $tanggalTransaksi,
            'keterangan' =>
                'Pengeluaran Before Repair untuk BPBAR #'
                . $afterRepair->id,
        ]);

        // Qty OK masuk ke Before Check.
        $stockService->receiveAfterRepair([
            'master_part_id' => $part->id,
            'lot' => $lot,
            'tanggal_transaksi' => $tanggalTransaksi,
            'qty' => $qtyOk,
            'keterangan' =>
                'Hasil After Repair #' . $afterRepair->id
                . ' | Tanggal Repair: ' . $tanggalRepair,
        ]);

        // Tidak ada pembuatan DPPS Additional dari BPBAR.

        // Ambil saldo Before Repair setelah transaksi.
        $qtyTersedia = $stockService->getBeforeRepairBalance(
            (int) $part->id
        );

        return [
            'after_repair' => $afterRepair,
            'part' => $part,
            'qty_tersedia' => $qtyTersedia,
        ];
    });

    $afterRepair = $result['after_repair'];
    $part = $result['part'];

    $afterRepair->load(['masterPart', 'shift']);

    return response()->json([
        'message' => 'Data After Repair dan stok berhasil disimpan.',
        'data' => [
            'id' => $afterRepair->id,
            'kode_part' => $part->kode_part,
            'part_name' => $part->part_name,
            'part_number' => $part->part_number,
            'nama_operator' => $afterRepair->nama_operator,
            'qty_diproses' => (int) $afterRepair->qty_diproses,
            'qty_after_repair' => (int) $afterRepair->qty_after_repair,
            'qty_gagal' => 0,
            'keterangan' => $afterRepair->keterangan,
            'tanggal_repair' => $tanggalRepair,
            'lot' => $lot,
            'qty_ngr_tersisa' => $result['qty_tersedia'],
            'tanggal_kerja' => $afterRepair->tanggal_kerja->format('Y-m-d'),
            'shift' => $afterRepair->shift?->nama_shift,
            'created_at' => $afterRepair->created_at,
        ],
    ], 201);
}
}