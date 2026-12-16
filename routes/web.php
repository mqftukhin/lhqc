<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Laravel\Fortify\Features;

Route::get('/', function () {
    if (Auth::check()) {
        return redirect()->route('dashboard');
    }

    return redirect()->route('login');
})->name('home');

// Pintu masuk utama setelah login - arahkan ke halaman sesuai role.
Route::get('dashboard', function () {
    $role = Auth::user()?->role;

    return match ($role) {
        'admin' => Inertia::render('Dashboard'),
        'operator_1' => redirect()->route('input'),
        'operator_2' => redirect()->route('bpbwip'),
        'viewer' => Inertia::render('Dashboard'),
        default => Inertia::render('Dashboard'),
    };
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware(['auth', 'verified'])->group(function () {

    // Dashboard Monitoring: Admin dan Viewer saja.
    Route::get('dashboard', function () {
        return Inertia::render('Dashboard');
    })->middleware('role:admin,viewer')->name('dashboard');

    // Khusus Admin & Viewer.
    Route::middleware('role:admin,viewer')->group(function () {
        Route::get('/monitoring-harian', function () {
            return Inertia::render('MonitoringHarian');
        })->name('monitoring-harian');

        Route::get('/kartu-stok', function () {
            return Inertia::render('KartuStok');
        })->name('kartu-stok');
    });

    // BPBWIP (Work In Process): Admin dan Operator 2.
    Route::get('/bpbwip', function () {
        return Inertia::render('Bpbwip');
    })->middleware('role:admin,operator_2')->name('bpbwip');

    // BPBAR (After Repair): Admin dan Operator 2.
    Route::get('/after-repair', function () {
        return Inertia::render('AfterRepair');
    })->middleware('role:admin,operator_2')->name('after-repair');

    // BPBFG (Finish Good): Admin, Operator 1, dan Viewer.
    Route::get('/bpbfg', function () {
        return Inertia::render('Bpbfg');
    })->middleware('role:admin,operator_1,viewer')->name('bpbfg');

    // Input QC: Admin dan Operator 1 saja.
    Route::middleware('role:admin,operator_1')->group(function () {
        Route::get('/input', function () {
            return Inertia::render('Input');
        })->name('input');

        // Monitoring JIG INSP: Admin dan Operator 1.
        Route::get('/monitoring-jig-insp', function () {
            return Inertia::render('MonitoringJigInsp');
        })->name('monitoring-jig-insp');

        // Preventive JIG: Admin dan Operator 1.
        Route::get('/preventive-jig', function () {
            return Inertia::render('PreventiveJig');
        })->name('preventive-jig');

        // QC Line DPPS (NG Total): Admin dan Operator 1 saja.
        Route::get('/input-dpps-additional', function () {
            return Inertia::render('InputDppsAdditional');
        })->name('input-dpps-additional');
    });

    // BPBR (Repair): Admin, Operator 1, dan Operator 2.
    Route::get('/bpbr', function () {
        return Inertia::render('Bpbr');
    })->middleware('role:admin,operator_1,operator_2')->name('bpbr');

    // DPPS (NG Total): semua role.
    Route::get('/dpps', function () {
        return Inertia::render('Dpps');
    })->middleware('role:admin,operator_1,operator_2,viewer')->name('dpps');

    // Khusus Admin.
    Route::middleware('role:admin')->group(function () {
        Route::get('/report-after-repair', function () {
            return Inertia::render('ReportAfterRepair');
        })->name('report-after-repair');

        Route::get('/qc-record', function () {
            return Inertia::render('QcRecord');
        })->name('qc-record');

        Route::get('/master-part', function () {
            return Inertia::render('MasterPart');
        })->name('master-part');

        Route::get('/master-op', function () {
            return Inertia::render('MasterOp');
        })->name('master-op');

        Route::get('/master-reject', function () {
            return Inertia::render('MasterReject');
        })->name('master-reject');

        Route::get('/master-jig', function () {
            return Inertia::render('MasterJig');
        })->name('master-jig');

        Route::get('/pengaturan-akun', function () {
            return Inertia::render('PengaturanAkun');
        })->name('pengaturan-akun');
    });
});

require __DIR__ . '/settings.php';
