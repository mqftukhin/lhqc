<?php

namespace App\Services;

use App\Models\MasterPart;
use App\Models\QcRecord;
use App\Models\StockTransaction;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

class StockService
{
    /**
     * Memastikan lot menggunakan format ddmmyy
     * dan merupakan tanggal yang valid.
     */
    private function validateLot(string $lot): void
    {
        if (!preg_match('/^\d{6}$/', $lot)) {
            throw ValidationException::withMessages([
                'tanggal_produksi' => 'Lot harus menggunakan format ddmmyy.',
            ]);
        }

        try {
            $date = Carbon::createFromFormat('!dmy', $lot);

            if (!$date || $date->format('dmy') !== $lot) {
                throw new \Exception('Tanggal tidak valid.');
            }
        } catch (\Throwable $e) {
            throw ValidationException::withMessages([
                'tanggal_produksi' => 'Tanggal produksi pada lot tidak valid.',
            ]);
        }
    }

    /**
     * Mengunci master part agar transaksi untuk part
     * yang sama berjalan secara bergantian.
     *
     * Wajib dipanggil di dalam DB transaction.
     */
    private function lockParts(array $partIds): void
    {
        $ids = array_values(array_unique($partIds));
        sort($ids);

        MasterPart::whereIn('id', $ids)
            ->orderBy('id')
            ->lockForUpdate()
            ->get();
    }

    /**
     * Mengambil tanggal produksi dari lot ddmmyy.
     */
    private function getProductionDate(
        ?string $lot,
        string $fallbackDate
    ): string {
        if ($lot && preg_match('/^\d{6}$/', $lot)) {
            try {
                $date = Carbon::createFromFormat('!dmy', $lot);

                if ($date && $date->format('dmy') === $lot) {
                    return $date->format('Y-m-d');
                }
            } catch (\Throwable $e) {
                // Gunakan tanggal transaksi sebagai fallback.
            }
        }

        return Carbon::parse($fallbackDate)->format('Y-m-d');
    }

    /**
     * Mengambil saldo lot Before Check berdasarkan FIFO.
     *
     * Hanya transaksi berikut yang dihitung:
     * bpbwip_in, after_repair_in, qc_out.
     *
     * Transaksi Before Repair tidak boleh masuk FIFO ini.
     */
    private function getFifoLots(int $masterPartId)
    {
        $lots = StockTransaction::query()
            ->where('master_part_id', $masterPartId)
            ->whereIn('tipe_transaksi', [
                'bpbwip_in',
                'after_repair_in',
                'qc_out',
            ])
            ->select('lot')
            ->selectRaw(
                'MIN(CASE WHEN qty_masuk > 0 THEN tanggal_transaksi END) AS fifo_date'
            )
            ->selectRaw(
                'MIN(CASE WHEN qty_masuk > 0 THEN id END) AS fifo_id'
            )
            ->selectRaw(
                'SUM(qty_masuk) - SUM(qty_keluar) AS saldo'
            )
            ->groupBy('lot')
            ->havingRaw('SUM(qty_masuk) - SUM(qty_keluar) > 0')
            ->get();

        return $lots
            ->map(function ($item) {
                $item->production_date = $this->getProductionDate(
                    $item->lot,
                    $item->fifo_date
                );

                return $item;
            })
            ->sort(function ($a, $b) {
                $dateComparison = strcmp(
                    $a->production_date,
                    $b->production_date
                );

                if ($dateComparison !== 0) {
                    return $dateComparison;
                }

                return (int) $a->fifo_id <=> (int) $b->fifo_id;
            })
            ->values();
    }

    /**
     * Menghitung kebutuhan stok QC.
     * OK + NGR + NGT.
     */
    private function getQcQty(QcRecord $qcRecord): int
    {
        return (int) $qcRecord->ok
            + (int) $qcRecord->ngr
            + (int) $qcRecord->ngt;
    }

    /**
     * Mengalokasikan stok Before Check berdasarkan FIFO.
     *
     * Selain membuat qc_out, metode ini juga mencatat
     * NGR sebagai stok masuk Before Repair.
     */
    private function allocateFifoForQc(QcRecord $qcRecord): void
    {
        $qtyNeeded = $this->getQcQty($qcRecord);

        if ($qtyNeeded > 0) {
            $lots = $this->getFifoLots(
                (int) $qcRecord->master_part_id
            );

            $totalAvailable = (int) $lots->sum('saldo');

            if ($totalAvailable < $qtyNeeded) {
                throw ValidationException::withMessages([
                    'stock' => "Stok Before Check tidak cukup. Stok tersedia: {$totalAvailable}, kebutuhan QC: {$qtyNeeded}.",
                ]);
            }

            $remaining = $qtyNeeded;

            foreach ($lots as $lotStock) {
                if ($remaining <= 0) {
                    break;
                }

                $available = (int) $lotStock->saldo;
                $qtyOut = min($available, $remaining);

                StockTransaction::create([
                    'master_part_id' => $qcRecord->master_part_id,
                    'lot' => $lotStock->lot,
                    'tanggal_transaksi' => $qcRecord->tanggal_qc,
                    'tipe_transaksi' => 'qc_out',
                    'qty_masuk' => 0,
                    'qty_keluar' => $qtyOut,
                    'qc_record_id' => $qcRecord->id,
                    'keterangan' => 'Pengeluaran stok FIFO untuk QC Record #' . $qcRecord->id,
                ]);

                $remaining -= $qtyOut;
            }
        }

        // NGR dari QC menjadi stok masuk Before Repair.
        $qtyNgr = (int) $qcRecord->ngr;

        if ($qtyNgr > 0) {
            StockTransaction::create([
                'master_part_id' => $qcRecord->master_part_id,
                'lot' => 'NGR',
                'tanggal_transaksi' => $qcRecord->tanggal_qc,
                'tipe_transaksi' => 'qc_ngr_in',
                'qty_masuk' => $qtyNgr,
                'qty_keluar' => 0,
                'qc_record_id' => $qcRecord->id,
                'keterangan' => 'Stok NGR masuk Before Repair dari QC Record #' . $qcRecord->id,
            ]);
        }
    }

    /**
     * Mencatat konsumsi QC baru.
     * Wajib dipanggil di dalam DB transaction.
     */ 
    public function consumeForQc(QcRecord $qcRecord): void
    {
        $this->lockParts([
            (int) $qcRecord->master_part_id,
        ]);

        $this->allocateFifoForQc($qcRecord);
    }

    /**
 * Mengurangi konsumsi QC khusus setelah NGT dihapus.
 * Hanya memperbarui transaksi qc_out.
 * Transaksi qc_ngr_in dan after_repair_out tidak disentuh.
 * Wajib dipanggil di dalam DB transaction.
 */
public function restoreNgtConsumption(QcRecord $qcRecord): void
{
    $this->lockParts([
        (int) $qcRecord->master_part_id,
    ]);

    // Hapus hanya transaksi qc_out milik QC Record ini.
    StockTransaction::where('qc_record_id', $qcRecord->id)
        ->where('tipe_transaksi', 'qc_out')
        ->delete();

    // Konsumsi yang tersisa hanya OK + NGR.
    // NGT sudah diubah menjadi 0 oleh controller.
    $qtyNeeded = (int) $qcRecord->ok
        + (int) $qcRecord->ngr;

    if ($qtyNeeded <= 0) {
        return;
    }

    // Hitung ulang FIFO setelah qc_out milik record ini dihapus.
    $lots = $this->getFifoLots(
        (int) $qcRecord->master_part_id
    );

    $totalAvailable = (int) $lots->sum('saldo');

    if ($totalAvailable < $qtyNeeded) {
        throw ValidationException::withMessages([
            'stock' => "Stok Before Check tidak cukup untuk menghitung ulang konsumsi QC. Stok tersedia: {$totalAvailable}, kebutuhan: {$qtyNeeded}.",
        ]);
    }

    $remaining = $qtyNeeded;

    foreach ($lots as $lotStock) {
        if ($remaining <= 0) {
            break;
        }

        $available = (int) $lotStock->saldo;
        $qtyOut = min($available, $remaining);

        StockTransaction::create([
            'master_part_id' => $qcRecord->master_part_id,
            'lot' => $lotStock->lot,
            'tanggal_transaksi' => $qcRecord->tanggal_qc,
            'tipe_transaksi' => 'qc_out',
            'qty_masuk' => 0,
            'qty_keluar' => $qtyOut,
            'qc_record_id' => $qcRecord->id,
            'keterangan' => 'Pengeluaran stok FIFO untuk QC Record #' . $qcRecord->id,
        ]);

        $remaining -= $qtyOut;
    }
}

    private function ensureNoProcessedAfterRepair(int $masterPartId): void
    {
        $hasProcessedRepair = StockTransaction::query()
            ->where('master_part_id', $masterPartId)
            ->where('tipe_transaksi', 'after_repair_out')
            ->where('qty_keluar', '>', 0)
            ->exists();

        if ($hasProcessedRepair) {
            throw ValidationException::withMessages([
                'stock' => 'QC Record tidak dapat diedit atau dihapus karena stok Before Repair untuk part ini sudah pernah diproses melalui BPBAR.',
            ]);
        }
    }

    /**
     * Menghitung ulang konsumsi ketika QC diedit.
     * Wajib dipanggil di dalam DB transaction.
     */
    public function updateQcConsumption(QcRecord $qcRecord): void
    {
        $this->lockParts([
            (int) $qcRecord->master_part_id,
        ]);

        $this->ensureNoProcessedAfterRepair(
            (int) $qcRecord->master_part_id
        );

        StockTransaction::where('qc_record_id', $qcRecord->id)
            ->whereIn('tipe_transaksi', [
                'qc_out',
                'qc_ngr_in',
            ])
            ->delete();

        $this->allocateFifoForQc($qcRecord);
    }

    /**
     * Menghapus transaksi stok terkait ketika QC dihapus.
     * Wajib dipanggil di dalam DB transaction.
     */
    public function restoreForQc(QcRecord $qcRecord): void
    {
        $this->lockParts([
            (int) $qcRecord->master_part_id,
        ]);

        $this->ensureNoProcessedAfterRepair(
            (int) $qcRecord->master_part_id
        );

        StockTransaction::where('qc_record_id', $qcRecord->id)
            ->whereIn('tipe_transaksi', [
                'qc_out',
                'qc_ngr_in',
            ])
            ->delete();
    }

    /**
     * Menghitung saldo Before Check.
     *
     * bpbwip_in       = stok masuk dari BPBWIP.
     * after_repair_in = stok masuk dari hasil BPBAR.
     * qc_out          = stok keluar untuk QC.
     *
     * Transaksi Before Repair tidak dihitung di sini.
     */
    public function getBeforeCheckBalance(int $masterPartId): int
    {
        $totalBpbwip = StockTransaction::query()
            ->where('master_part_id', $masterPartId)
            ->where('tipe_transaksi', 'bpbwip_in')
            ->sum('qty_masuk');

        $totalAfterRepair = StockTransaction::query()
            ->where('master_part_id', $masterPartId)
            ->where('tipe_transaksi', 'after_repair_in')
            ->sum('qty_masuk');

        $totalQcOut = StockTransaction::query()
            ->where('master_part_id', $masterPartId)
            ->where('tipe_transaksi', 'qc_out')
            ->sum('qty_keluar');

        return max(
            0,
            (int) $totalBpbwip
            + (int) $totalAfterRepair
            - (int) $totalQcOut
        );
    }

    /**
     * Menghitung saldo Before Repair.
     *
     * qc_ngr_in = stok masuk.
     * after_repair_out = stok keluar.
     */
    public function getBeforeRepairBalance(int $masterPartId): int
    {
        $totalMasuk = StockTransaction::query()
            ->where('master_part_id', $masterPartId)
            ->where('tipe_transaksi', 'qc_ngr_in')
            ->sum('qty_masuk');

        $totalKeluar = StockTransaction::query()
            ->where('master_part_id', $masterPartId)
            ->where('tipe_transaksi', 'after_repair_out')
            ->sum('qty_keluar');

        return max(0, (int) $totalMasuk - (int) $totalKeluar);
    }

    /**
     * Mengurangi stok Before Repair ketika BPBAR diproses.
     *
     * qty yang dikirim adalah qty_diproses,
     * yaitu qty_after_repair + qty_gagal.
     *
     * Wajib dipanggil di dalam DB transaction.
     */
    public function consumeBeforeRepairForAfterRepair(array $data): StockTransaction
    {
        $masterPartId = (int) $data['master_part_id'];
        $qty = (int) $data['qty'];

        $this->lockParts([$masterPartId]);

        $available = $this->getBeforeRepairBalance($masterPartId);

        if ($qty <= 0 || $qty > $available) {
            throw ValidationException::withMessages([
                'qty_diproses' => "Stok Before Repair tidak mencukupi. Stok tersedia: {$available}.",
            ]);
        }

        return StockTransaction::create([
            'master_part_id' => $masterPartId,
            'lot' => 'NGR',
            'tanggal_transaksi' => $data['tanggal_transaksi'],
            'tipe_transaksi' => 'after_repair_out',
            'qty_masuk' => 0,
            'qty_keluar' => $qty,
            'qc_record_id' => null,
            'keterangan' => $data['keterangan'] ?? 'Pengeluaran stok Before Repair untuk BPBAR',
        ]);
    }

    /**
     * Mencatat stok masuk Before Check dari hasil After Repair.
     *
     * Lot menggunakan tanggal produksi format ddmmyy.
     * Wajib dipanggil di dalam DB transaction.
     */
    public function receiveAfterRepair(array $data): StockTransaction
    {
        $lot = trim($data['lot']);

        $this->validateLot($lot);

        $this->lockParts([
            (int) $data['master_part_id'],
        ]);

        return StockTransaction::create([
            'master_part_id' => $data['master_part_id'],
            'lot' => $lot,
            'tanggal_transaksi' => $data['tanggal_transaksi'],
            'tipe_transaksi' => 'after_repair_in',
            'qty_masuk' => (int) $data['qty'],
            'qty_keluar' => 0,
            'qc_record_id' => null,
            'keterangan' => $data['keterangan'] ?? 'Stok masuk hasil After Repair',
        ]);
    }

    /**
     * Mencatat stok masuk dari BPBWIP.
     *
     * Lot menggunakan format ddmmyy.
     * Tanggal transaksi adalah tanggal penerimaan aktual.
     *
     * Wajib dipanggil di dalam DB transaction.
     */
    public function receiveBpbwip(array $data): StockTransaction
    {
        $lot = trim($data['lot']);

        $this->validateLot($lot);

        $this->lockParts([
            (int) $data['master_part_id'],
        ]);

        return StockTransaction::create([
            'master_part_id' => $data['master_part_id'],
            'lot' => $lot,
            'tanggal_transaksi' => $data['tanggal_transaksi'],
            'tipe_transaksi' => 'bpbwip_in',
            'qty_masuk' => (int) $data['qty'],
            'qty_keluar' => 0,
            'qc_record_id' => null,
            'keterangan' => $data['keterangan'] ?? null,
        ]);
    }
}
