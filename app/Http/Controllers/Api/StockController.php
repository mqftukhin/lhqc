<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MasterPart;
use App\Models\StockTransaction;
use Illuminate\Http\Request;

class StockController extends Controller
{
    /**
     * Menampilkan kartu stok berdasarkan kode part.
     */
    public function show(Request $request)
    {
        $validated = $request->validate([
            'kode_part' => ['required', 'string', 'max:100'],
        ]);

        $part = MasterPart::where(
            'kode_part',
            $validated['kode_part']
        )->first();

        if (!$part) {
            return response()->json([
                'message' => 'Kode part tidak ditemukan.',
            ], 404);
        }

        // Ambil seluruh transaksi stok part.
        // Urutkan dari transaksi paling lama untuk menghitung saldo berjalan.
        $transactions = StockTransaction::query()
            ->where('master_part_id', $part->id)
            ->orderBy('tanggal_transaksi')
            ->orderBy('id')
            ->get();

        $saldoBeforeCheck = 0;
        $saldoBeforeRepair = 0;

        $history = $transactions->map(function ($transaction) use (
            &$saldoBeforeCheck,
            &$saldoBeforeRepair
        ) {
            $qtyMasuk = (int) $transaction->qty_masuk;
            $qtyKeluar = (int) $transaction->qty_keluar;

            $tipe = $transaction->tipe_transaksi;

            // Tentukan kategori stok.
            if (in_array($tipe, [
                'bpbwip_in',
                'after_repair_in',
                'qc_out',
            ])) {
                $kategori = 'Before Check';

                $saldoBeforeCheck += $qtyMasuk - $qtyKeluar;
            } elseif (in_array($tipe, [
                'qc_ngr_in',
                'after_repair_out',
            ])) {
                $kategori = 'Before Repair';

                $saldoBeforeRepair += $qtyMasuk - $qtyKeluar;
            } else {
                $kategori = 'Tidak diketahui';
            }

            return [
                'id' => $transaction->id,
                'tanggal_transaksi' => $transaction->tanggal_transaksi,
                'tipe_transaksi' => $tipe,
                'kategori_stok' => $kategori,
                'lot' => $transaction->lot,
                'qty_masuk' => $qtyMasuk,
                'qty_keluar' => $qtyKeluar,
                'saldo_before_check' => $saldoBeforeCheck,
                'saldo_before_repair' => $saldoBeforeRepair,
                'keterangan' => $transaction->keterangan,
            ];
        });

        // Saldo akhir dari StockService.
        $stockService = app(\App\Services\StockService::class);

        $beforeCheck = $stockService->getBeforeCheckBalance($part->id);
        $beforeRepair = $stockService->getBeforeRepairBalance($part->id);

        return response()->json([
            'message' => 'Kartu stok berhasil diambil.',

            'part' => [
                'id' => $part->id,
                'kode_part' => $part->kode_part,
                'part_number' => $part->part_number,
                'part_name' => $part->part_name,
                'project' => $part->project,
                'customer' => $part->customer,
                'proses' => $part->proses,
                'line' => $part->line,
            ],

            'saldo' => [
                'before_check' => $beforeCheck,
                'before_repair' => $beforeRepair,
                'total' => $beforeCheck + $beforeRepair,
            ],

            // Riwayat ditampilkan dari yang terbaru.
            'history' => $history->reverse()->values(),
        ]);
    }

        /**
     * Menampilkan ringkasan saldo Before Check seluruh part.
     */
    public function summary()
    {
        $parts = MasterPart::query()
            ->orderBy('part_name')
            ->get();

        $stockService = app(\App\Services\StockService::class);

        $data = $parts->map(function ($part) use ($stockService) {
            return [
                'id' => $part->id,
                'part_name' => $part->part_name,
                'part_number' => $part->part_number,
                'before_check' => $stockService->getBeforeCheckBalance($part->id),
            ];
        });

        return response()->json([
            'message' => 'Ringkasan stok berhasil diambil.',
            'data' => $data,
        ]);
    }
}
