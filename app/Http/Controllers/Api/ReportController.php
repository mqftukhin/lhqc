<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\QcRecord;
use App\Models\MasterPart;
use Illuminate\Http\Request;
use App\Models\DppsAdditional;

class ReportController extends Controller
{
    /**
     * BPBFG
     *
     * Rekap quantity OK berdasarkan part.
     */
    public function bpbfg(Request $request)
    {
        $query = QcRecord::with('masterPart', 'shift');

        if ($request->filled('tanggal_qc')) {
            $query->where(
                'tanggal_qc',
                $request->tanggal_qc
            );
        }

        if ($request->filled('shift_id')) {
            $query->where(
                'shift_id',
                $request->shift_id
            );
        }

        if ($request->filled('line')) {
            $query->whereHas('masterPart', function ($partQuery) use ($request) {
                $partQuery->where('line', $request->line);
            });
        }

        $records = $query
            ->where('ok', '>', 0)
            ->get();

        $result = $records
            ->groupBy('master_part_id')
            ->map(function ($items) {
                $first = $items->first();

                return [
                    'master_part_id' => $first->master_part_id,
                    'kode_part' => $first->masterPart->kode_part,
                    'part_name' => $first->masterPart->part_name,
                    'part_number' => $first->masterPart->part_number,
                    'qty' => $items->sum('ok'),
                ];
            })
            ->values();

        return response()->json([
            'message' => 'Data BPBFG berhasil diambil.',
            'line_options' => MasterPart::query()
                ->whereNotNull('line')
                ->where('line', '<>', '')
                ->distinct()
                ->orderBy('line')
                ->pluck('line')
                ->values(),
            'data' => $result,
        ]);
    }

    /**
     * BPBR
     *
     * Data NGR / Not Good Repair.
     */
    public function bpbr(Request $request)
    {
        $query = QcRecord::with(
            'masterPart',
            'masterOp',
            'shift'
        );

        if ($request->filled('tanggal_qc')) {
            $query->where(
                'tanggal_qc',
                $request->tanggal_qc
            );
        }

        if ($request->filled('shift_id')) {
            $query->where(
                'shift_id',
                $request->shift_id
            );
        }

        if ($request->filled('line')) {
            $query->whereHas('masterPart', function ($partQuery) use ($request) {
                $partQuery->where('line', $request->line);
            });
        }

        $records = $query
            ->where('ngr', '>', 0)
            ->orderBy('time_awal')
            ->get();

        $result = $records->map(function ($record) {
            return [
                'id' => $record->id,
                'kode_part' => $record->masterPart->kode_part,
                'part_name' => $record->masterPart->part_name,
                'part_number' => $record->masterPart->part_number,
                'lot' => $record->lot,
                'proses' => $record->masterPart->proses,
                'qty' => $record->ngr,
                'keterangan' => $record->ket_ngr,
                'tanggal_qc' => $record->tanggal_qc,
                'shift' => $record->shift->nama_shift,
            ];
        })->values();

        return response()->json([
            'message' => 'Data BPBR berhasil diambil.',
            'line_options' => MasterPart::query()
                ->whereNotNull('line')
                ->where('line', '<>', '')
                ->distinct()
                ->orderBy('line')
                ->pluck('line')
                ->values(),
            'data' => $result,
        ]);
    }

public function dpps(Request $request)
{
    $request->validate([
        'tanggal_mulai' => ['nullable', 'date'],
        'tanggal_akhir' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
        'shift_id' => ['nullable', 'integer'],
        'line' => ['nullable', 'string'],
        'search' => ['nullable', 'string', 'max:150'],
        'source_type' => ['nullable', 'in:qc_ngt,dpps_manual'],
    ]);

    $search = trim($request->input('search', ''));
    $source = $request->input('source_type');

    // =========================================
    // QC NG TOTAL (NGT)
    // =========================================
    $qcQuery = QcRecord::with(['masterPart', 'shift'])
        ->where('ngt', '>', 0);

    if ($request->filled('tanggal_mulai')) {
        $qcQuery->whereDate('tanggal_qc', '>=', $request->tanggal_mulai);
    }

    if ($request->filled('tanggal_akhir')) {
        $qcQuery->whereDate('tanggal_qc', '<=', $request->tanggal_akhir);
    }

    if ($request->filled('shift_id')) {
        $qcQuery->where('shift_id', $request->shift_id);
    }

    if ($request->filled('line')) {
        $qcQuery->whereHas('masterPart', fn ($q) =>
            $q->where('line', $request->line)
        );
    }

    if ($search !== '') {
        $qcQuery->whereHas('masterPart', function ($q) use ($search) {
            $q->where('kode_part', 'like', "%{$search}%")
                ->orWhere('part_name', 'like', "%{$search}%")
                ->orWhere('part_number', 'like', "%{$search}%");
        });
    }

    $qcData = collect();

    if (!$source || $source === 'qc_ngt') {
        $qcData = $qcQuery->get()->map(function ($record) {
            return [
                'id' => 'qc-' . $record->id,
                'source_type' => 'qc_ngt',
                'source_label' => 'QC NG TOTAL',
                'source_id' => (int) $record->id,
                'kode_part' => $record->masterPart?->kode_part,
                'part_name' => $record->masterPart?->part_name,
                'part_number' => $record->masterPart?->part_number,
                'line' => $record->masterPart?->line,
                'lot' => $record->lot,
                'proses' => $record->masterPart?->proses,
                'qty' => (int) $record->ngt,
                'keterangan' => $record->ket_ngt,
                'tanggal_qc' => $record->tanggal_qc?->toDateString(),
                'shift' => $record->shift?->nama_shift,
            ];
        });
    }

    // =========================================
    // DPPS QC LINE (MANUAL)
    // BPBAR NG TOTAL DIKECUALIKAN
    // =========================================
    $additionalQuery = DppsAdditional::with(['masterPart', 'shift'])
        ->whereRaw(
            "LOWER(TRIM(COALESCE(keterangan, ''))) NOT LIKE ?",
            ['after repair - gagal dari proses bpbar%']
        );

    if ($request->filled('tanggal_mulai')) {
        $additionalQuery->whereDate('tanggal_kerja', '>=', $request->tanggal_mulai);
    }

    if ($request->filled('tanggal_akhir')) {
        $additionalQuery->whereDate('tanggal_kerja', '<=', $request->tanggal_akhir);
    }

    if ($request->filled('shift_id')) {
        $additionalQuery->where('shift_id', $request->shift_id);
    }

    if ($request->filled('line')) {
        $additionalQuery->whereHas('masterPart', fn ($q) =>
            $q->where('line', $request->line)
        );
    }

    if ($search !== '') {
        $additionalQuery->where(function ($q) use ($search) {
            $q->where('lot', 'like', "%{$search}%")
                ->orWhere('proses', 'like', "%{$search}%")
                ->orWhere('keterangan', 'like', "%{$search}%")
                ->orWhereHas('masterPart', function ($part) use ($search) {
                    $part->where('kode_part', 'like', "%{$search}%")
                        ->orWhere('part_name', 'like', "%{$search}%")
                        ->orWhere('part_number', 'like', "%{$search}%");
                });
        });
    }

    $additionalData = collect();

    if (!$source || $source === 'dpps_manual') {
        $additionalData = $additionalQuery->get()->map(function ($record) {
            return [
                'id' => 'additional-' . $record->id,
                'source_type' => 'dpps_manual',
                'source_label' => 'DPPS QC LINE',
                'source_id' => (int) $record->id,
                'kode_part' => $record->masterPart?->kode_part,
                'part_name' => $record->masterPart?->part_name,
                'part_number' => $record->masterPart?->part_number,
                'line' => $record->masterPart?->line,
                'lot' => $record->lot,
                'proses' => $record->proses,
                'qty' => (int) $record->qty,
                'keterangan' => $record->keterangan,
                'tanggal_qc' => $record->tanggal_kerja
                    ? \Illuminate\Support\Carbon::parse($record->tanggal_kerja)->toDateString()
                    : null,
                'shift' => $record->shift?->nama_shift,
            ];
        });
    }

    // =========================================
    // GABUNG DATA
    // =========================================
    $result = $qcData
        ->concat($additionalData)
        ->sortBy([
            ['tanggal_qc', 'asc'],
            ['id', 'asc'],
        ])
        ->values();

    // =========================================
    // LINE OPTIONS
    // =========================================
    $lineOptions = MasterPart::query()
        ->whereNotNull('line')
        ->where('line', '<>', '')
        ->distinct()
        ->orderBy('line')
        ->pluck('line')
        ->values();

    // =========================================
    // RESPONSE
    // =========================================
    return response()->json([
        'message' => 'Data DPPS berhasil diambil.',
        'total_records' => $result->count(),
        'total_qty' => (int) $result->sum('qty'),
        'line_options' => $lineOptions,
        'data' => $result,
    ]);
}

public function dashboard(Request $request)
{
    $periode = $request->query('periode', 'hari_kemarin');

    if (!in_array($periode, ['hari_ini', 'hari_kemarin'], true)) {
        return response()->json([
            'message' => 'Periode harus hari_ini atau hari_kemarin.',
        ], 422);
    }

    $now = now('Asia/Jakarta');

    $tanggal = $periode === 'hari_ini'
        ? $now->toDateString()
        : $now->copy()->subDay()->toDateString();

    // =========================================
    // GRAFIK REJECT P - BULANAN
    // =========================================
    $monthlyRejectP = $this->getMonthlyRejectP($now);

    // =========================================
    // REJECT WELDING & STAMPING - HARIAN
    // =========================================
    $rejectWelding = $this->getDailyRejectByProcess(
        $tanggal,
        'WELDING'
    );

    $rejectStamping = $this->getDailyRejectByProcess(
        $tanggal,
        'STAMPING'
    );

    // =========================================
    // PARETO
    // =========================================
    $paretoWelding = $this->getParetoData(
        $tanggal,
        'WELDING'
    );

    $paretoStamping = $this->getParetoData(
        $tanggal,
        'STAMPING'
    );

    return response()->json([
        'periode' => $periode,
        'tanggal' => $tanggal,

        'monthly_reject_p' => $monthlyRejectP,

        'reject_welding' => $rejectWelding,
        'reject_stamping' => $rejectStamping,

        'pareto_welding' => $paretoWelding,
        'pareto_stamping' => $paretoStamping,
    ]);
}


/**
 * Grafik Reject P bulanan.
 *
 * Total OK berasal dari QC RECORD.
 * Total Reject = QC NG TOTAL + DPPS QC LINE.
 */
/**
 * Grafik Reject P harian dalam bulan berjalan.
 *
 * Total OK berasal dari QC RECORD.
 * Total Reject = QC NG TOTAL + DPPS QC LINE.
 */
private function getMonthlyRejectP($now): array
{
    $startDate = $now->copy()->startOfMonth()->toDateString();
    $endDate = $now->copy()->endOfMonth()->toDateString();

    $daysInMonth = $now->daysInMonth;

    // =========================================
    // TOTAL OK PER HARI - QC RECORD
    // =========================================
    $qcOk = QcRecord::query()
        ->whereBetween('tanggal_qc', [$startDate, $endDate])
        ->selectRaw('DAY(tanggal_qc) as hari, SUM(ok) as total_ok')
        ->groupByRaw('DAY(tanggal_qc)')
        ->pluck('total_ok', 'hari');

    // =========================================
    // QC NG TOTAL PER HARI
    // =========================================
    $qcReject = QcRecord::query()
        ->whereBetween('tanggal_qc', [$startDate, $endDate])
        ->selectRaw('DAY(tanggal_qc) as hari, SUM(ngt) as total_reject')
        ->groupByRaw('DAY(tanggal_qc)')
        ->pluck('total_reject', 'hari');

    // =========================================
    // DPPS QC LINE PER HARI
    // =========================================
    $dppsReject = DppsAdditional::query()
        ->whereBetween('tanggal_kerja', [$startDate, $endDate])
        ->whereRaw(
            "LOWER(TRIM(COALESCE(keterangan, ''))) NOT LIKE ?",
            ['after repair - gagal dari proses bpbar%']
        )
        ->selectRaw('DAY(tanggal_kerja) as hari, SUM(qty) as total_reject')
        ->groupByRaw('DAY(tanggal_kerja)')
        ->pluck('total_reject', 'hari');

    // =========================================
    // REKAP TANGGAL 1 - AKHIR BULAN
    // =========================================
    $result = [];

    for ($day = 1; $day <= $daysInMonth; $day++) {

        $totalOk = (int) ($qcOk[$day] ?? 0);

        $totalReject =
            (int) ($qcReject[$day] ?? 0)
            + (int) ($dppsReject[$day] ?? 0);

        $result[] = [
            'tanggal' => $now->copy()
                ->startOfMonth()
                ->addDays($day - 1)
                ->toDateString(),

            'hari' => $day,

            'label' => (string) $day,

            'total_ok' => $totalOk,

            'total_reject' => $totalReject,
        ];
    }

    return $result;
}

/**
 * Reject harian berdasarkan proses.
 *
 * Sumber:
 * 1. QC RECORD - ngt
 * 2. DPPS QC LINE - qty
 */
private function getDailyRejectByProcess(
    string $tanggal,
    string $proses
): array {

    // =========================================
    // QC NG TOTAL
    // =========================================
    $qcReject = QcRecord::query()
        ->whereDate('tanggal_qc', $tanggal)
        ->where('ngt', '>', 0)
        ->whereHas('masterPart', function ($query) use ($proses) {
            $query->whereRaw(
                'UPPER(TRIM(proses)) = ?',
                [$proses]
            );
        })
        ->sum('ngt');

    // =========================================
    // DPPS QC LINE
    // =========================================
    $dppsReject = DppsAdditional::query()
        ->whereDate('tanggal_kerja', $tanggal)
        ->whereRaw(
            'UPPER(TRIM(proses)) = ?',
            [$proses]
        )
        ->whereRaw(
            "LOWER(TRIM(COALESCE(keterangan, ''))) NOT LIKE ?",
            ['after repair - gagal dari proses bpbar%']
        )
        ->sum('qty');

    // =========================================
    // TOTAL OK - QC RECORD
    // =========================================
    $totalOk = QcRecord::query()
        ->whereDate('tanggal_qc', $tanggal)
        ->whereHas('masterPart', function ($query) use ($proses) {
            $query->whereRaw(
                'UPPER(TRIM(proses)) = ?',
                [$proses]
            );
        })
        ->sum('ok');

    $totalReject = (int) $qcReject + (int) $dppsReject;

    return [
        'total_ok' => (int) $totalOk,
        'total_reject' => $totalReject,
        'percent' => $totalOk > 0
            ? round(($totalReject / $totalOk) * 100, 2)
            : null,
    ];
}


/**
 * Pareto Reject per Part.
 *
 * Sumber:
 * 1. QC RECORD - ngt
 * 2. DPPS QC LINE - qty
 */
/**
 * Pareto Reject per Parent Part.
 *
 * Sumber:
 * 1. QC RECORD - ngt
 * 2. DPPS QC LINE - qty
 *
 * Pengelompokan berdasarkan parent_kode.
 * Jika parent_kode kosong, gunakan kode_part.
 */
private function getParetoData(
    string $tanggal,
    string $proses
): array {

    // =========================================
    // QC NG TOTAL
    // =========================================
    $qcData = QcRecord::query()
        ->whereDate('tanggal_qc', $tanggal)
        ->where('ngt', '>', 0)
        ->whereHas('masterPart', function ($query) use ($proses) {
            $query->whereRaw(
                'UPPER(TRIM(proses)) = ?',
                [$proses]
            );
        })
        ->with('masterPart')
        ->get()
        ->map(function ($record) {
            $part = $record->masterPart;

            return [
                'parent_kode' => $part?->parent_kode
                    ?: $part?->kode_part,
                'part_name' => $part?->part_name,
                'kode_part' => $part?->kode_part,
                'reject_qty' => (int) $record->ngt,
            ];
        });

    // =========================================
    // DPPS QC LINE
    // =========================================
    $dppsData = DppsAdditional::query()
        ->whereDate('tanggal_kerja', $tanggal)
        ->whereRaw(
            'UPPER(TRIM(proses)) = ?',
            [$proses]
        )
        ->whereRaw(
            "LOWER(TRIM(COALESCE(keterangan, ''))) NOT LIKE ?",
            ['after repair - gagal dari proses bpbar%']
        )
        ->with('masterPart')
        ->get()
        ->map(function ($record) {
            $part = $record->masterPart;

            return [
                'parent_kode' => $part?->parent_kode
                    ?: $part?->kode_part,
                'part_name' => $part?->part_name,
                'kode_part' => $part?->kode_part,
                'reject_qty' => (int) $record->qty,
            ];
        });

    // =========================================
    // GABUNG & GROUP PER PARENT KODE
    // =========================================
    $result = $qcData
        ->concat($dppsData)
        ->groupBy('parent_kode')
        ->map(function ($items, $parentKode) {
            $first = $items->first();

            return [
                'part_name' => $first['part_name'],
                'kode_part' => $parentKode,
                'reject_qty' => (int) $items->sum('reject_qty'),
            ];
        })
        ->filter(fn ($item) => $item['reject_qty'] > 0)
        ->sortByDesc('reject_qty')
        ->take(10)
        ->values();

    // =========================================
    // CUMULATIVE PERCENTAGE
    // =========================================
    $total = $result->sum('reject_qty');

    $cumulative = 0;

    return $result->map(function ($item) use ($total, &$cumulative) {

        $cumulative += $item['reject_qty'];

        $item['cumulative_percent'] = $total > 0
            ? round(($cumulative / $total) * 100, 2)
            : 0;

        return $item;
    })->values()->toArray();
}

}