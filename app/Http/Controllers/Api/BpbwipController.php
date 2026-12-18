<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MasterPart;
use App\Models\StockTransaction;
use App\Services\StockService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BpbwipController extends Controller
{
    /**
     * Menampilkan riwayat stok masuk BPBWIP.
     */
    public function index(Request $request)
    {
        $validated = $request->validate([
            'tanggal_mulai' => ['nullable', 'date_format:Y-m-d'],
            'tanggal_akhir' => ['nullable', 'date_format:Y-m-d'],
            'search' => ['nullable', 'string', 'max:150'],
        ]);

        $query = StockTransaction::with('masterPart')
            ->where('tipe_transaksi', 'bpbwip_in');

        if (!empty($validated['tanggal_mulai'])) {
            $query->whereDate(
                'tanggal_transaksi',
                '>=',
                $validated['tanggal_mulai']
            );
        }

        if (!empty($validated['tanggal_akhir'])) {
            $query->whereDate(
                'tanggal_transaksi',
                '<=',
                $validated['tanggal_akhir']
            );
        }

        if (!empty($validated['search'])) {
            $search = $validated['search'];

            $query->where(function ($q) use ($search) {
                $q->where('lot', 'like', "%{$search}%")
                    ->orWhereHas('masterPart', function ($part) use ($search) {
                        $part->where('kode_part', 'like', "%{$search}%")
                            ->orWhere('part_name', 'like', "%{$search}%")
                            ->orWhere('part_number', 'like', "%{$search}%");
                    });
            });
        }

        $records = $query
            ->orderByDesc('tanggal_transaksi')
            ->orderByDesc('id')
            ->get();

        $data = $records->map(function ($record) {
            return [
                'id' => $record->id,
                'kode_part' => $record->masterPart?->kode_part,
                'part_name' => $record->masterPart?->part_name,
                'part_number' => $record->masterPart?->part_number,
                'lot' => $record->lot,
                'tanggal_transaksi' => $record->tanggal_transaksi?->format('Y-m-d'),
                'qty' => (int) $record->qty_masuk,
                'keterangan' => $record->keterangan,
                'created_at' => $record->created_at,
            ];
        });

        return response()->json([
            'message' => 'Riwayat BPBWIP berhasil diambil.',
            'total_records' => $data->count(),
            'total_qty' => $data->sum('qty'),
            'data' => $data,
        ]);
    }

    /**
     * Menyimpan penerimaan stok BPBWIP.
     */
    public function store(Request $request, StockService $stockService)
    {
        $validated = $request->validate([
            'kode_part' => [
                'required',
                'string',
                'exists:master_parts,kode_part',
            ],
            'tanggal_produksi' => [
                'required',
                'date_format:Y-m-d',
            ],
            'qty' => ['required', 'integer', 'min:1'],
            'keterangan' => ['nullable', 'string'],
        ]);

        $part = MasterPart::where(
            'kode_part',
            $validated['kode_part']
        )->firstOrFail();

        $tanggalProduksi = $validated['tanggal_produksi'];

        $lot = \Carbon\Carbon::createFromFormat(
            'Y-m-d',
            $tanggalProduksi
        )->format('dmy');

        $transaction = DB::transaction(function () use (
            $stockService,
            $part,
            $validated,
            $lot
        ) {
            return $stockService->receiveBpbwip([
                'master_part_id' => $part->id,
                'lot' => $lot,
                'tanggal_transaksi' => now('Asia/Jakarta')->toDateString(),
                'qty' => (int) $validated['qty'],
                'keterangan' => $validated['keterangan'] ?? null,
            ]);
        });

        return response()->json([
            'message' => 'Stok BPBWIP berhasil disimpan.',
            'data' => [
                'id' => $transaction->id,
                'kode_part' => $part->kode_part,
                'part_name' => $part->part_name,
                'part_number' => $part->part_number,
                'lot' => $lot,
                'tanggal_produksi' => $tanggalProduksi,
                'tanggal_transaksi' => $transaction->tanggal_transaksi?->format('Y-m-d'),
                'qty' => (int) $transaction->qty_masuk,
                'keterangan' => $transaction->keterangan,
            ],
        ], 201);
    }

    /**
     * Memperbarui data BPBWIP.
     */
    public function update(Request $request, StockTransaction $bpbwip)
    {
        $validated = $request->validate([
            'kode_part' => [
                'required',
                'string',
                'exists:master_parts,kode_part',
            ],
            'tanggal_produksi' => [
                'required',
                'date_format:Y-m-d',
            ],
            'qty' => ['required', 'integer', 'min:1'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
        ]);

        $part = MasterPart::where(
            'kode_part',
            $validated['kode_part']
        )->firstOrFail();

        $lot = \Carbon\Carbon::createFromFormat(
            'Y-m-d',
            $validated['tanggal_produksi']
        )->format('dmy');

        $updated = DB::transaction(function () use ($bpbwip, $part, $validated, $lot) {
            $record = StockTransaction::whereKey($bpbwip->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($record->tipe_transaksi !== 'bpbwip_in') {
                abort(422, 'Hanya transaksi BPBWIP yang dapat diedit.');
            }

            $record->update([
                'master_part_id' => $part->id,
                'lot' => $lot,
                'qty_masuk' => (int) $validated['qty'],
                'keterangan' => $validated['keterangan'] ?? null,
            ]);

            return $record->fresh('masterPart');
        });

        return response()->json([
            'message' => 'Data BPBWIP berhasil diperbarui.',
            'data' => [
                'id' => $updated->id,
                'kode_part' => $updated->masterPart?->kode_part,
                'part_name' => $updated->masterPart?->part_name,
                'part_number' => $updated->masterPart?->part_number,
                'lot' => $updated->lot,
                'tanggal_transaksi' => $updated->tanggal_transaksi?->format('Y-m-d'),
                'qty' => (int) $updated->qty_masuk,
                'keterangan' => $updated->keterangan,
            ],
        ]);
    }

    /**
     * Menghapus data BPBWIP.
     */
    public function destroy(StockTransaction $bpbwip)
    {
        DB::transaction(function () use ($bpbwip) {
            $record = StockTransaction::whereKey($bpbwip->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($record->tipe_transaksi !== 'bpbwip_in') {
                abort(422, 'Hanya transaksi BPBWIP yang dapat dihapus.');
            }

            $record->delete();
        });

        return response()->json([
            'message' => 'Data BPBWIP berhasil dihapus.',
        ]);
    }
}
