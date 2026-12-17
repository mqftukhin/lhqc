<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\JigStrokeResetRequest;
use App\Models\MasterJig;
use App\Services\JigStrokeService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * Monitoring JIG INSP.
 *
 * Pemakaian stroke berasal dari INPUT QC FINAL (qc_records): ok + ngr + ngt.
 * Kode jig 5000... dihubungkan ke master_parts lewat 3 angka terakhir
 * (= parent_kode). Setelah reset disetujui admin, pemakaian kumulatif
 * dikurangi usage_offset sehingga Pemakaian stroke menjadi 0 lagi.
 *
 * Status:
 * - overdue    : sisa <= 0
 * - preventive : pemakaian >= 94% dari STOKES
 * - ok         : selain itu
 */
class JigMonitoringController extends Controller
{
    private const PREVENTIVE_USAGE_PERCENT = 94;

    public function index(Request $request)
    {
        $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', 'in:ok,preventive,overdue'],
            'year' => ['nullable', 'integer', 'min:2000', 'max:2100'],
        ]);

        $search = trim((string) $request->input('search', ''));
        $statusFilter = $request->input('status');
        $year = (int) $request->input('year', now()->year);

        $service = app(JigStrokeService::class);

        // Pemakaian kumulatif per parent_kode dari QC RECORD (INPUT QC FINAL).
        $usage = $service->cumulativeUsageByParentKode();

        // Jig yang sedang menunggu approval reset.
        $pending = array_fill_keys(
            JigStrokeResetRequest::query()
                ->where('status', JigStrokeResetRequest::STATUS_PENDING)
                ->pluck('master_jig_id')
                ->all(),
            true,
        );

        $jigs = MasterJig::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('kode_jig', 'like', "%{$search}%")
                        ->orWhere('part_number', 'like', "%{$search}%")
                        ->orWhere('part_name', 'like', "%{$search}%")
                        ->orWhere('customer', 'like', "%{$search}%")
                        ->orWhere('tool_inspect', 'like', "%{$search}%")
                        ->orWhere('method_inspect', 'like', "%{$search}%");
                });
            })
            ->orderBy('kode_jig')
            ->get();

        // threshold_percent = sisa stroke maksimum (%) saat status preventive.
        $threshold = 100 - self::PREVENTIVE_USAGE_PERCENT;

        $all = $jigs->map(function (MasterJig $jig) use ($usage, $pending) {
            $parentKode = JigStrokeService::parentKodeFromJig($jig->kode_jig);
            $record = $parentKode !== null ? $usage->get($parentKode) : null;

            $cumOk = max(0, (int) ($record->ok_strokes ?? 0));
            $cumNgr = max(0, (int) ($record->ngr_strokes ?? 0));
            $cumNgt = max(0, (int) ($record->ngt_strokes ?? 0));

            // Pemakaian stroke berjalan = kumulatif - offset saat reset terakhir.
            $offset = max(0, (int) $jig->usage_offset);

            $sisaOffset = $offset;
            $okStrokes = max(0, $cumOk - $sisaOffset);
            $sisaOffset = max(0, $sisaOffset - $cumOk);
            $ngrStrokes = max(0, $cumNgr - $sisaOffset);
            $sisaOffset = max(0, $sisaOffset - $cumNgr);
            $ngtStrokes = max(0, $cumNgt - $sisaOffset);

            $usedStrokes = $okStrokes + $ngrStrokes + $ngtStrokes;
            $totalStrokes = max(0, (int) $jig->strokes);
            $remaining = $totalStrokes - $usedStrokes;

            if ($totalStrokes > 0) {
                $usagePercent = round(($usedStrokes / $totalStrokes) * 100, 2);
            } else {
                $usagePercent = $usedStrokes > 0 ? 100.0 : 0.0;
            }

            if ($totalStrokes <= 0) {
                $status = $usedStrokes > 0 ? 'overdue' : 'ok';
            } elseif ($remaining <= 0) {
                $status = 'overdue';
            } elseif ($usagePercent >= self::PREVENTIVE_USAGE_PERCENT) {
                $status = 'preventive';
            } else {
                $status = 'ok';
            }

            return [
                'id' => $jig->id,
                'kode_jig' => $jig->kode_jig,
                'parent_kode' => $parentKode,
                'part_number' => $jig->part_number,
                'part_name' => $jig->part_name,
                'customer' => $jig->customer,
                'tool_inspect' => $jig->tool_inspect,
                'method_inspect' => $jig->method_inspect,
                'strokes' => $totalStrokes,
                'ok_strokes' => $okStrokes,
                'ngr_strokes' => $ngrStrokes,
                'ngt_strokes' => $ngtStrokes,
                'used_strokes' => $usedStrokes,
                'remaining_strokes' => $remaining,
                'usage_percent' => $usagePercent,
                'status' => $status,
                'last_qc_date' => $record?->last_qc_date
                    ? Carbon::parse($record->last_qc_date)->toDateString()
                    : null,
                'usage_offset' => $offset,
                'reset_cycle' => (int) $jig->reset_cycle,
                'last_reset_at' => $jig->last_reset_at
                    ? Carbon::parse($jig->last_reset_at)->toDateString()
                    : null,
                'pending_reset' => isset($pending[$jig->id]),
            ];
        });

        $summary = [
            'total' => $all->count(),
            'ok' => $all->where('status', 'ok')->count(),
            'preventive' => $all->where('status', 'preventive')->count(),
            'overdue' => $all->where('status', 'overdue')->count(),
            'pending_reset' => $all->where('pending_reset', true)->count(),
        ];

        $statusOrder = ['overdue' => 0, 'preventive' => 1, 'ok' => 2];

        $data = $all
            ->when($statusFilter, fn ($items) => $items->where('status', $statusFilter))
            ->sort(function (array $a, array $b) use ($statusOrder) {
                return [
                    $statusOrder[$a['status']] ?? 9,
                    $a['remaining_strokes'],
                    $a['kode_jig'],
                ] <=> [
                    $statusOrder[$b['status']] ?? 9,
                    $b['remaining_strokes'],
                    $b['kode_jig'],
                ];
            })
            ->values();

        // Rekap preventive per bulan: jumlah reset stroke yang disetujui
        // admin pada bulan tersebut. Dipakai untuk diagram batang setahun.
        $monthlyApproved = JigStrokeResetRequest::query()
            ->where('status', JigStrokeResetRequest::STATUS_APPROVED)
            ->whereYear('reviewed_at', $year)
            ->selectRaw('MONTH(reviewed_at) as bulan')
            ->selectRaw('COUNT(*) as total')
            ->groupBy('bulan')
            ->pluck('total', 'bulan');

        $monthlyPreventive = [];

        for ($bulan = 1; $bulan <= 12; $bulan++) {
            $monthlyPreventive[$bulan] = (int) ($monthlyApproved[$bulan] ?? 0);
        }

        $availableYears = JigStrokeResetRequest::query()
            ->where('status', JigStrokeResetRequest::STATUS_APPROVED)
            ->whereNotNull('reviewed_at')
            ->selectRaw('DISTINCT YEAR(reviewed_at) as tahun')
            ->orderByDesc('tahun')
            ->pluck('tahun')
            ->map(fn ($tahun) => (int) $tahun)
            ->push($year)
            ->push((int) now()->year)
            ->unique()
            ->sortDesc()
            ->values()
            ->all();

        return response()->json([
            'message' => 'Data monitoring jig insp berhasil diambil.',
            'threshold_percent' => $threshold,
            'year' => $year,
            'available_years' => $availableYears,
            'monthly_preventive' => $monthlyPreventive,
            'summary' => $summary,
            'data' => $data,
        ]);
    }
}
