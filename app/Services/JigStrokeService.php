<?php

namespace App\Services;

use App\Models\MasterJig;
use App\Models\QcRecord;
use Illuminate\Support\Collection;

/**
 * Aturan pemakaian stroke JIG.
 *
 * Kode jig 5000..., kode part 1000.../2000.... Penghubungnya adalah
 * 3 angka terakhir kode jig = master_parts.parent_kode.
 */
class JigStrokeService
{
    private const PARENT_KODE_LENGTH = 3;

    /**
     * Ambil parent_kode dari 3 angka terakhir kode jig.
     *
     * Contoh: 5000322 -> "322", 5000028 -> "028".
     */
    public static function parentKodeFromJig(?string $kodeJig): ?string
    {
        $kode = trim((string) $kodeJig);

        if ($kode === '') {
            return null;
        }

        return substr($kode, -self::PARENT_KODE_LENGTH);
    }

    /**
     * Total pemakaian stroke (ok + ngr + ngt) per parent_kode,
     * dihitung dari seluruh INPUT QC FINAL.
     */
    public function cumulativeUsageByParentKode(): Collection
    {
        return QcRecord::query()
            ->join('master_parts', 'master_parts.id', '=', 'qc_records.master_part_id')
            ->whereNotNull('master_parts.parent_kode')
            ->selectRaw('master_parts.parent_kode as parent_kode')
            ->selectRaw('SUM(qc_records.ok) as ok_strokes')
            ->selectRaw('SUM(qc_records.ngr) as ngr_strokes')
            ->selectRaw('SUM(qc_records.ngt) as ngt_strokes')
            ->selectRaw('MAX(qc_records.tanggal_qc) as last_qc_date')
            ->groupBy('master_parts.parent_kode')
            ->get()
            ->keyBy('parent_kode');
    }

    /**
     * Total pemakaian kumulatif untuk satu jig (sebelum dikurangi offset reset).
     */
    public function cumulativeUsageForJig(MasterJig $jig): int
    {
        $parentKode = self::parentKodeFromJig($jig->kode_jig);

        if ($parentKode === null) {
            return 0;
        }

        $record = $this->cumulativeUsageByParentKode()->get($parentKode);

        return max(
            0,
            (int) ($record->ok_strokes ?? 0)
                + (int) ($record->ngr_strokes ?? 0)
                + (int) ($record->ngt_strokes ?? 0),
        );
    }
}
