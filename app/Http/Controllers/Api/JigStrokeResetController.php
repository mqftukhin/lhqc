<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\JigStrokeResetRequest;
use App\Models\MasterJig;
use App\Services\JigStrokeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Pengajuan preventive JIG.
 *
 * operator_1 mengajukan preventive setelah melakukan maintenance,
 * admin menyetujui atau menolak. Saat disetujui, usage_offset jig diisi
 * dengan pemakaian kumulatif saat pengajuan sehingga pemakaian menjadi 0.
 */
class JigStrokeResetController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'status' => ['nullable', 'in:pending,approved,rejected'],
        ]);

        $user = $request->user();

        $query = JigStrokeResetRequest::query()
            ->with(['masterJig', 'requester', 'reviewer']);

        // Operator hanya melihat pengajuannya sendiri.
        if (! $user->isAdmin()) {
            $query->where('requested_by', $user->id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $data = $query
            ->orderByRaw("CASE status WHEN 'pending' THEN 0 WHEN 'approved' THEN 1 ELSE 2 END")
            ->orderByDesc('created_at')
            ->get()
            ->map(fn (JigStrokeResetRequest $item) => $this->serialize($item))
            ->values();

        return response()->json([
            'message' => 'Data pengajuan preventive berhasil diambil.',
            'data' => $data,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'master_jig_id' => ['required', 'integer', 'exists:master_jigs,id'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $jig = MasterJig::findOrFail($validated['master_jig_id']);

        $sudahAda = JigStrokeResetRequest::query()
            ->where('master_jig_id', $jig->id)
            ->where('status', JigStrokeResetRequest::STATUS_PENDING)
            ->exists();

        if ($sudahAda) {
            return response()->json([
                'message' => 'Jig ini sudah memiliki pengajuan preventive yang menunggu approval.',
            ], 422);
        }

        $usage = app(JigStrokeService::class)->cumulativeUsageForJig($jig);

        $resetRequest = JigStrokeResetRequest::create([
            'master_jig_id' => $jig->id,
            'requested_by' => $request->user()->id,
            'status' => JigStrokeResetRequest::STATUS_PENDING,
            'usage_at_request' => $usage,
            'note' => $validated['note'] ?? null,
        ]);

        $resetRequest->load(['masterJig', 'requester', 'reviewer']);

        return response()->json([
            'message' => 'Pengajuan preventive berhasil dikirim dan menunggu approval admin.',
            'data' => $this->serialize($resetRequest),
        ], 201);
    }

    public function approve(Request $request, JigStrokeResetRequest $resetRequest)
    {
        return $this->review($request, $resetRequest, true);
    }

    public function reject(Request $request, JigStrokeResetRequest $resetRequest)
    {
        return $this->review($request, $resetRequest, false);
    }

    /**
     * Setujui atau tolak pengajuan reset.
     */
    private function review(Request $request, JigStrokeResetRequest $resetRequest, bool $approve)
    {
        $validated = $request->validate([
            'admin_note' => ['nullable', 'string', 'max:500'],
        ]);

        $hasil = DB::transaction(function () use ($request, $resetRequest, $approve, $validated) {
            $locked = JigStrokeResetRequest::query()
                ->whereKey($resetRequest->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $locked->isPending()) {
                return null;
            }

            if ($approve) {
                $jig = MasterJig::query()
                    ->whereKey($locked->master_jig_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                // Offset tidak boleh mundur (aman jika ada data tidak sinkron).
                $offset = max(
                    (int) $jig->usage_offset,
                    (int) $locked->usage_at_request,
                );

                $jig->update([
                    'usage_offset' => $offset,
                    'reset_cycle' => (int) $jig->reset_cycle + 1,
                    'last_reset_at' => now(),
                ]);
            }

            $locked->update([
                'status' => $approve
                    ? JigStrokeResetRequest::STATUS_APPROVED
                    : JigStrokeResetRequest::STATUS_REJECTED,
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
                'admin_note' => $validated['admin_note'] ?? null,
            ]);

            return $locked->fresh(['masterJig', 'requester', 'reviewer']);
        });

        if ($hasil === null) {
            return response()->json([
                'message' => 'Pengajuan ini sudah diproses sebelumnya.',
            ], 422);
        }

        return response()->json([
            'message' => $approve
                ? 'Preventive disetujui. Pemakaian stroke jig kembali ke 0.'
                : 'Pengajuan preventive ditolak.',
            'data' => $this->serialize($hasil),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function serialize(JigStrokeResetRequest $item): array
    {
        return [
            'id' => $item->id,
            'master_jig_id' => $item->master_jig_id,
            'kode_jig' => $item->masterJig?->kode_jig,
            'part_name' => $item->masterJig?->part_name,
            'status' => $item->status,
            'usage_at_request' => (int) $item->usage_at_request,
            'note' => $item->note,
            'admin_note' => $item->admin_note,
            'requested_by' => $item->requested_by,
            'requester' => $item->requester?->name,
            'reviewed_by' => $item->reviewed_by,
            'reviewer' => $item->reviewer?->name,
            'reviewed_at' => $item->reviewed_at?->toDateTimeString(),
            'created_at' => $item->created_at?->toDateTimeString(),
        ];
    }
}
