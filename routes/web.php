<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

// Semua halaman berikut membutuhkan login.
Route::middleware('auth')->group(function () {

    // Dashboard: semua role yang login.
    Route::get('/', function () {
        return Inertia::render('Dashboard');
    })->middleware('role:admin,operator,viewer')->name('home');

    // Monitoring harian: semua role yang login.
    Route::get('/monitoring-harian', function () {
        return Inertia::render('MonitoringHarian');
    })->middleware('role:admin,operator,viewer')->name('monitoring-harian');

    // Input: Admin dan Operator.
    Route::get('/input', function () {
        return Inertia::render('Input');
    })->middleware('role:admin,operator')->name('input');
    Route::get('/bpbwip', function () {
        return Inertia::render('Bpbwip');
    })->middleware('role:admin,operator')->name('bpbwip');
    Route::get('/input-dpps-additional', function () {
        return Inertia::render('InputDppsAdditional');
    })->middleware('role:admin,operator')->name('input-dpps-additional');

    // Laporan: semua role yang login.
    Route::middleware('role:admin,operator,viewer')->group(function () {
        Route::get('/bpbfg', function () {
            return Inertia::render('Bpbfg');
        })->name('bpbfg');

        Route::get('/bpbr', function () {
            return Inertia::render('Bpbr');
        })->name('bpbr');

        Route::get('/dpps', function () {
            return Inertia::render('Dpps');
        })->name('dpps');
    });

        // Input After Repair: Admin dan Viewer.
    Route::get('/after-repair', function () {
        return Inertia::render('AfterRepair');
    })->middleware('role:admin,viewer')->name('after-repair');

    // Report After Repair: khusus Admin.
    Route::get('/report-after-repair', function () {
        return Inertia::render('ReportAfterRepair');
    })->middleware('role:admin')->name('report-after-repair');

    // Khusus Admin.
    Route::middleware('role:admin')->group(function () {
        Route::get('/qc-record', function () {
            return Inertia::render('QcRecord');
        })->name('qc-record');

        Route::get('/master-part', function () {
            return Inertia::render('MasterPart');
        })->name('master-part');

        Route::get('/master-op', function () {
            return Inertia::render('MasterOp');
        })->name('master-op');

        Route::get('/pengaturan-akun', function () {
            return Inertia::render('PengaturanAkun');
        })->name('pengaturan-akun');
    });

    // Kartu Stok: semua role yang login.
Route::get('/kartu-stok', function () {
    return Inertia::render('KartuStok');
})->middleware('role:admin,operator,viewer')->name('kartu-stok');
});
