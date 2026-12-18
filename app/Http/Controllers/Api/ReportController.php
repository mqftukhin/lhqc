<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\QcRecord;
use App\Models\MasterPart;
use Illuminate\Http\Request;
use App\Models\DppsAdditional;
use App\Models\DashboardTarget;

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
            'shift',
            'masterRejectNgr'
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
                'master_reject_ngr_id' => $record->master_reject_ngr_id,
                'jenis_reject' => $record->masterRejectNgr?->jenis_reject,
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
    $qcQuery = QcRecord::with(['masterPart', 'shift', 'masterReject'])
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
                'master_reject_id' => $record->master_reject_id,
                'jenis_reject' => $record->masterReject?->jenis_reject,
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
    $additionalQuery = DppsAdditional::with(['masterPart', 'shift', 'masterReject'])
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
                'master_reject_id' => $record->master_reject_id,
                'jenis_reject' => $record->masterReject?->jenis_reject,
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

/**
 * Dashboard bulan berjalan.
 *
 * Reject = QC RECORD (ngt) + DPPS QC LINE (qty),
 * tanpa DPPS dari "after repair - gagal dari proses bpbar".
 * Reject rate = reject / OK x 100.
 */
public function dashboard(Request $request)
{
    // Filter periode: ?bulan=1-12&tahun=YYYY (default: bulan berjalan).
    $validated = $request->validate([
        'bulan' => ['nullable', 'integer', 'min:1', 'max:12'],
        'tahun' => ['nullable', 'integer', 'min:2000', 'max:2100'],
    ], [
        'bulan.*' => 'Bulan tidak valid.',
        'tahun.*' => 'Tahun tidak valid.',
    ]);

    $today = now('Asia/Jakarta');

    $now = \Carbon\Carbon::create(
        (int) ($validated['tahun'] ?? $today->year),
        (int) ($validated['bulan'] ?? $today->month),
        1
    );

    $start = $now->copy()->startOfMonth()->toDateString();
    $end = $now->copy()->endOfMonth()->toDateString();

    $globalDaily = $this->getDailySeries($start, $end);

    $totalOk = array_sum(array_column($globalDaily, 'total_ok'));
    $totalReject = array_sum(array_column($globalDaily, 'total_reject'));

    $targets = DashboardTarget::query()->pluck('target_percent', 'proses');

    $perProses = [];

    foreach (['STAMPING', 'WELDING'] as $proses) {
        $paretoPart = $this->getParetoData($start, $end, $proses);

        $topPart = $paretoPart[0] ?? null;

        $perProses[strtolower($proses)] = [
            'daily' => $this->getDailySeries($start, $end, $proses),
            'target_percent' => isset($targets[$proses])
                ? (float) $targets[$proses]
                : null,
            'pareto_part' => $paretoPart,
            'pareto_jenis' => [
                'kode_part' => $topPart['kode_part'] ?? null,
                'part_name' => $topPart['part_name'] ?? null,
                'items' => $topPart
                    ? $this->getParetoJenisReject($start, $end, $proses, $topPart['kode_part'])
                    : [],
            ],
        ];
    }

    return response()->json([
        'periode' => [
            'bulan' => $now->month,
            'tahun' => $now->year,
            'start' => $start,
            'end' => $end,
        ],
        'summary' => [
            'total_ok' => $totalOk,
            'total_reject' => $totalReject,
            'percent' => $this->rejectPercent($totalOk, $totalReject),
        ],
        'global_daily' => $globalDaily,
        'stamping' => $perProses['stamping'],
        'welding' => $perProses['welding'],
    ]);
}

/**
 * Monitoring harian: pareto part reject & pareto jenis reject
 * (part reject tertinggi) per proses untuk satu tanggal.
 *
 * Aturan reject sama dengan dashboard().
 */
public function monitoringHarian(Request $request)
{
    $validated = $request->validate([
        'tanggal' => ['nullable', 'date_format:Y-m-d'],
    ], [
        'tanggal.*' => 'Tanggal tidak valid.',
    ]);

    $tanggal = $validated['tanggal'] ?? now('Asia/Jakarta')->toDateString();

    $perProses = [];

    foreach (['STAMPING', 'WELDING'] as $proses) {
        // NG per parent part (QC RECORD + DPPS QC LINE), dibagi qty
        // produksi part yang sama: reject rate = NG / (OK + NG) x 100.
        $okPerPart = $this->getOkPerParentPart($tanggal, $tanggal, $proses);

        $parts = collect($this->getParetoData($tanggal, $tanggal, $proses))
            ->map(function ($item) use ($okPerPart) {
                $ok = (int) ($okPerPart[$item['kode_part']] ?? 0);

                return [
                    'part_name' => $item['part_name'],
                    'kode_part' => $item['kode_part'],
                    'ok_qty' => $ok,
                    'reject_qty' => $item['reject_qty'],
                    'produksi_qty' => $ok + $item['reject_qty'],
                    'percent' => $this->rateOfOutput($ok, $item['reject_qty']),
                    'rate_raw' => $item['reject_qty'] / max($ok + $item['reject_qty'], 1),
                ];
            });

        // NG tanpa OK di tanggal tsb: rate akan selalu 100% dan menutupi
        // part lain, jadi dipisah sebagai catatan.
        $tanpaOk = $parts
            ->filter(fn ($item) => $item['ok_qty'] === 0)
            ->map(fn ($item) => \Illuminate\Support\Arr::except($item, 'rate_raw'))
            ->values();

        $paretoPart = $this->withRateCumulative(
            $parts
                ->filter(fn ($item) => $item['ok_qty'] > 0)
                ->sortByDesc('percent')
                ->values()
        );

        $topPart = $paretoPart[0] ?? null;

        // Rate jenis = NG jenis / produksi part teratas x 100.
        $jenisItems = $topPart
            ? $this->withRateCumulative(
                collect($this->getParetoJenisReject($tanggal, $tanggal, $proses, $topPart['kode_part']))
                    ->map(fn ($item) => [
                        'jenis' => $item['jenis'],
                        'reject_qty' => $item['reject_qty'],
                        'percent' => $this->rateOfDenominator($topPart['produksi_qty'], $item['reject_qty']),
                        'rate_raw' => $item['reject_qty'] / max($topPart['produksi_qty'], 1),
                    ])
                    ->sortByDesc('percent')
                    ->values()
            )
            : [];

        $totalOk = (int) array_sum($okPerPart);
        $totalReject = (int) $parts->sum('reject_qty');

        $perProses[strtolower($proses)] = [
            'total_ok' => $totalOk,
            'total_reject' => $totalReject,
            'total_produksi' => $totalOk + $totalReject,
            'percent' => $this->rateOfOutput($totalOk, $totalReject),
            'pareto_part' => $paretoPart,
            'reject_tanpa_ok' => $tanpaOk->toArray(),
            'pareto_jenis' => [
                'kode_part' => $topPart['kode_part'] ?? null,
                'part_name' => $topPart['part_name'] ?? null,
                'ok_qty' => $topPart['ok_qty'] ?? null,
                'reject_qty' => $topPart['reject_qty'] ?? null,
                'produksi_qty' => $topPart['produksi_qty'] ?? null,
                'percent' => $topPart['percent'] ?? null,
                'items' => $jenisItems,
            ],
        ];
    }

    return response()->json([
        'tanggal' => $tanggal,
        'stamping' => $perProses['stamping'],
        'welding' => $perProses['welding'],
    ]);
}

/**
 * Simpan target reject rate (%) per proses. Khusus admin.
 */
public function updateDashboardTarget(Request $request)
{
    $validated = $request->validate([
        'proses' => ['required', 'string', 'in:STAMPING,WELDING'],
        'target_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
    ]);

    $target = DashboardTarget::updateOrCreate(
        ['proses' => $validated['proses']],
        ['target_percent' => $validated['target_percent'] ?? null],
    );

    return response()->json([
        'message' => 'Target berhasil disimpan.',
        'proses' => $target->proses,
        'target_percent' => $target->target_percent,
    ]);
}

private function rejectPercent(int $totalOk, int $totalReject): ?float
{
    return $totalOk > 0
        ? round(($totalReject / $totalOk) * 100, 2)
        : null;
}

/**
 * Reject rate terhadap qty produksi: NG / (OK + NG) x 100.
 */
private function rateOfOutput(int $ok, int $ng): ?float
{
    return $this->rateOfDenominator($ok + $ng, $ng);
}

private function rateOfDenominator(int $denominator, int $ng): ?float
{
    return $denominator > 0
        ? round(($ng / $denominator) * 100, 2)
        : null;
}

/**
 * Kumulatif pareto berbasis rate:
 * cumulative_percent = jumlah rate berjalan / total rate x 100.
 * Dihitung dari rate_raw (belum dibulatkan) agar tidak meleset.
 */
private function withRateCumulative($items): array
{
    $total = $items->sum('rate_raw');

    $cumulative = 0;

    return $items->map(function ($item) use ($total, &$cumulative) {
        $cumulative += $item['rate_raw'];

        $item['cumulative_percent'] = $total > 0
            ? round(($cumulative / $total) * 100, 2)
            : 0;

        unset($item['rate_raw']);

        return $item;
    })->values()->toArray();
}

/**
 * Filter proses pada master part (dipakai QC RECORD).
 */
private function filterPartProses($query, string $proses)
{
    return $query->whereHas('masterPart', function ($partQuery) use ($proses) {
        $partQuery->whereRaw('UPPER(TRIM(proses)) = ?', [$proses]);
    });
}

/**
 * Query DPPS QC LINE yang dihitung sebagai reject.
 */
private function dppsRejectQuery(string $start, string $end, ?string $proses = null)
{
    return DppsAdditional::query()
        ->whereBetween('tanggal_kerja', [$start, $end])
        ->when($proses, fn ($query) => $query->whereRaw('UPPER(TRIM(proses)) = ?', [$proses]))
        ->whereRaw(
            "LOWER(TRIM(COALESCE(keterangan, ''))) NOT LIKE ?",
            ['after repair - gagal dari proses bpbar%']
        );
}

/**
 * OK, reject, dan reject rate per tanggal (tanggal 1 - akhir bulan).
 * Tanpa $proses = global (semua proses).
 */
private function getDailySeries(string $start, string $end, ?string $proses = null): array
{
    $qcQuery = QcRecord::query()
        ->whereBetween('tanggal_qc', [$start, $end])
        ->when($proses, fn ($query) => $this->filterPartProses($query, $proses));

    $qcDaily = $qcQuery
        ->selectRaw('DATE(tanggal_qc) as tgl, SUM(ok) as total_ok, SUM(ngt) as total_ngt')
        ->groupByRaw('DATE(tanggal_qc)')
        ->get()
        ->keyBy('tgl');

    $dppsDaily = $this->dppsRejectQuery($start, $end, $proses)
        ->selectRaw('DATE(tanggal_kerja) as tgl, SUM(qty) as total_reject')
        ->groupByRaw('DATE(tanggal_kerja)')
        ->pluck('total_reject', 'tgl');

    $result = [];

    $date = \Carbon\Carbon::parse($start);
    $last = \Carbon\Carbon::parse($end);

    while ($date->lte($last)) {
        $key = $date->toDateString();

        $totalOk = (int) ($qcDaily[$key]->total_ok ?? 0);

        $totalReject = (int) ($qcDaily[$key]->total_ngt ?? 0)
            + (int) ($dppsDaily[$key] ?? 0);

        $result[] = [
            'tanggal' => $key,
            'hari' => $date->day,
            'label' => (string) $date->day,
            'total_ok' => $totalOk,
            'total_reject' => $totalReject,
            'percent' => $this->rejectPercent($totalOk, $totalReject),
        ];

        $date->addDay();
    }

    return $result;
}

/**
 * Pareto Reject per Parent Part dalam rentang tanggal.
 *
 * Pengelompokan berdasarkan parent_kode.
 * Jika parent_kode kosong, gunakan kode_part.
 */
private function getParetoData(string $start, string $end, string $proses): array
{
    $qcData = $this->filterPartProses(
        QcRecord::query()
            ->whereBetween('tanggal_qc', [$start, $end])
            ->where('ngt', '>', 0),
        $proses
    )
        ->with('masterPart')
        ->get()
        ->map(fn ($record) => [
            'parent_kode' => $record->masterPart?->parent_kode
                ?: $record->masterPart?->kode_part,
            'part_name' => $record->masterPart?->part_name,
            'reject_qty' => (int) $record->ngt,
        ]);

    $dppsData = $this->dppsRejectQuery($start, $end, $proses)
        ->with('masterPart')
        ->get()
        ->map(fn ($record) => [
            'parent_kode' => $record->masterPart?->parent_kode
                ?: $record->masterPart?->kode_part,
            'part_name' => $record->masterPart?->part_name,
            'reject_qty' => (int) $record->qty,
        ]);

    $result = $qcData
        ->concat($dppsData)
        ->groupBy('parent_kode')
        ->map(fn ($items, $parentKode) => [
            'part_name' => $items->first()['part_name'],
            'kode_part' => (string) $parentKode,
            'reject_qty' => (int) $items->sum('reject_qty'),
        ])
        ->filter(fn ($item) => $item['reject_qty'] > 0)
        ->sortByDesc('reject_qty')
        ->values();

    return $this->withCumulative($result);
}

/**
 * Total OK (QC RECORD) per parent part dalam rentang tanggal.
 * Kunci = parent_kode, atau kode_part jika parent_kode kosong
 * (sama dengan pengelompokan getParetoData()).
 */
private function getOkPerParentPart(string $start, string $end, string $proses): array
{
    return $this->filterPartProses(
        QcRecord::query()->whereBetween('tanggal_qc', [$start, $end]),
        $proses
    )
        ->with('masterPart')
        ->get()
        ->groupBy(fn ($record) => (string) ($record->masterPart?->parent_kode
            ?: $record->masterPart?->kode_part))
        ->map(fn ($items) => (int) $items->sum('ok'))
        ->toArray();
}

    /**
     * Pareto jenis reject untuk satu parent part (part reject tertinggi).
     *
     * Sumber utama: master_rejects (master_reject_id). Fallback: teks
     * ket_ngt/keterangan yang dinormalisasi untuk data lama.
     */
    private function getParetoJenisReject(
        string $start,
        string $end,
        string $proses,
        string $parentKode
    ): array {
        $partFilter = function ($partQuery) use ($proses, $parentKode) {
            $partQuery
                ->whereRaw('UPPER(TRIM(proses)) = ?', [$proses])
                ->where(function ($q) use ($parentKode) {
                    $q->where('parent_kode', $parentKode)
                        ->orWhere(function ($q2) use ($parentKode) {
                            $q2->where(function ($q3) {
                                $q3->whereNull('parent_kode')->orWhere('parent_kode', '');
                            })->where('kode_part', $parentKode);
                        });
                });
        };

        $qcData = QcRecord::query()
            ->whereBetween('tanggal_qc', [$start, $end])
            ->where('ngt', '>', 0)
            ->whereHas('masterPart', $partFilter)
            ->with('masterReject:id,jenis_reject')
            ->get(['ngt', 'ket_ngt', 'master_reject_id'])
            ->map(fn ($record) => [
                'jenis' => $this->resolveJenisReject($record->masterReject?->jenis_reject, $record->ket_ngt),
                'reject_qty' => (int) $record->ngt,
            ]);

        $dppsData = $this->dppsRejectQuery($start, $end, $proses)
            ->whereHas('masterPart', $partFilter)
            ->with('masterReject:id,jenis_reject')
            ->get(['qty', 'keterangan', 'master_reject_id'])
            ->map(fn ($record) => [
                'jenis' => $this->resolveJenisReject($record->masterReject?->jenis_reject, $record->keterangan),
                'reject_qty' => (int) $record->qty,
            ]);

        $result = $qcData
            ->concat($dppsData)
            ->groupBy('jenis')
            ->map(fn ($items, $jenis) => [
                'jenis' => (string) $jenis,
                'reject_qty' => (int) $items->sum('reject_qty'),
            ])
            ->filter(fn ($item) => $item['reject_qty'] > 0)
            ->sortByDesc('reject_qty')
            ->values();

        return $this->withCumulative($result);
    }

    /**
     * Pakai nama master reject bila ada; fallback ke teks keterangan lama.
     */
    private function resolveJenisReject(?string $masterJenis, ?string $text): string
    {
        $master = strtoupper(trim((string) $masterJenis));
        if ($master !== '') {
            return $master;
        }

        return $this->normalizeJenisReject($text);
    }

    /**
     * Satu titik pengelompokan jenis reject (fallback data lama).
     */
    private function normalizeJenisReject(?string $text): string
    {
        $clean = strtoupper(trim(preg_replace('/\s+/', ' ', (string) $text)));

        return $clean !== '' ? $clean : 'TANPA KETERANGAN';
    }

private function withCumulative($items): array
{
    $total = $items->sum('reject_qty');

    $cumulative = 0;

    return $items->map(function ($item) use ($total, &$cumulative) {
        $cumulative += $item['reject_qty'];

        $item['cumulative_percent'] = $total > 0
            ? round(($cumulative / $total) * 100, 2)
            : 0;

        return $item;
    })->values()->toArray();
}

}
