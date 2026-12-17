<?php

namespace App\Services;

use App\Models\Shift;
use Carbon\Carbon;
use InvalidArgumentException;

class QcShiftService
{
    public function determine(
        string $timeAwal,
        ?Carbon $waktuInput = null
    ): array {
        $timezone = 'Asia/Jakarta';

        $now = ($waktuInput ?? Carbon::now($timezone))
            ->copy()
            ->setTimezone($timezone);

        // Validasi format jam awal.
        try {
            $time = Carbon::createFromFormat(
                '!H:i:s',
                $timeAwal,
                $timezone
            );
        } catch (\Throwable $e) {
            throw new InvalidArgumentException(
                'Format jam awal tidak valid. Gunakan format HH:MM:SS.',
                0,
                $e
            );
        }

        if (!$time || $time->format('H:i:s') !== $timeAwal) {
            throw new InvalidArgumentException(
                'Format jam awal tidak valid. Gunakan format HH:MM:SS.'
            );
        }

        $jam = $time->format('H:i:s');

        // Tentukan shift berdasarkan jam awal QC.
        if ($jam >= '07:05:00' && $jam < '15:05:00') {
            $shiftName = 'Shift 1';
            $jamPembukaan = '06:00:00';
        } elseif ($jam >= '15:05:00' && $jam < '23:05:00') {
            $shiftName = 'Shift 2';
            $jamPembukaan = '14:00:00';
        } else {
            $shiftName = 'Shift 3';
            $jamPembukaan = '18:00:00';
        }

        // Tentukan tanggal QC berdasarkan jam pembukaan shift.
        if ($now->format('H:i:s') >= $jamPembukaan) {
            $tanggalQc = $now->copy();
        } else {
            $tanggalQc = $now->copy()->subDay();
        }

        // Ambil data shift dari database.
        $shift = Shift::where('nama_shift', $shiftName)
            ->firstOrFail();

        return [
            'shift_id' => $shift->id,
            'tanggal_qc' => $tanggalQc->toDateString(),
        ];
    }
}
