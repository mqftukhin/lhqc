<?php

use App\Http\Controllers\Api\AfterRepairController;
use App\Http\Controllers\Api\BpbwipController;
use App\Http\Controllers\Api\DppsAdditionalController;
use App\Http\Controllers\Api\ImportController;
use App\Http\Controllers\Api\JigMonitoringController;
use App\Http\Controllers\Api\JigStrokeResetController;
use App\Http\Controllers\Api\MasterJigController;
use App\Http\Controllers\Api\MasterOpController;
use App\Http\Controllers\Api\MasterPartController;
use App\Http\Controllers\Api\MasterRejectController;
use App\Http\Controllers\Api\QcRecordController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\StockController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth'])->group(function () {

    /*
    |--------------------------------------------------------------------------
    | Hak akses API per role - disamakan dengan routes/web.php
    |--------------------------------------------------------------------------
    | admin      : semua
    | operator_1 : Input QC Final, Monitoring JIG Insp, Preventive JIG, BPBFG, BPBR, DPPS, QC Line DPPS
    | operator_2 : BPBWIP, BPBAR, BPBR, DPPS
    | viewer     : Dashboard, Monitoring Harian, BPBFG, DPPS, Kartu Stock
    */

    // DPPS: semua role
    Route::middleware('role:admin,operator_1,operator_2,viewer')->group(function () {
        Route::get('/reports/dpps', [ReportController::class, 'dpps']);
    });

    // Dashboard, Monitoring Harian, Kartu Stok: Admin dan Viewer
    Route::middleware('role:admin,viewer')->group(function () {
        Route::get('/dashboard', [ReportController::class, 'dashboard']);
        Route::get('/monitoring-harian', [ReportController::class, 'monitoringHarian']);
        Route::get('/stock', [StockController::class, 'show']);
        Route::get('/stock/summary', [StockController::class, 'summary']);
    });

    // BPBFG: Admin, Operator 1, Viewer
    Route::middleware('role:admin,operator_1,viewer')->group(function () {
        Route::get('/reports/bpbfg', [ReportController::class, 'bpbfg']);
    });

    // BPBR + lookup Master Part: Admin, Operator 1, Operator 2
    Route::middleware('role:admin,operator_1,operator_2')->group(function () {
        Route::get('/reports/bpbr', [ReportController::class, 'bpbr']);

        // Lookup Master Part (dipakai halaman input Operator 1 & 2)
        Route::get('/master-part/{kode_part}', [MasterPartController::class, 'showByKodePart']);
    });

    // Input QC Final & QC Line DPPS: Admin dan Operator 1
    Route::middleware('role:admin,operator_1')->group(function () {
        // Lookup Master Operator
        Route::get('/master-op/{id_op}', [MasterOpController::class, 'showByIdOp']);

        // Input QC Final
        Route::post('/qc-records', [QcRecordController::class, 'store']);

        // QC Line DPPS - List dan Tambah
        Route::get('/dpps-additionals', [DppsAdditionalController::class, 'index']);
        Route::post('/dpps-additionals', [DppsAdditionalController::class, 'store']);

        // Opsi jenis reject (filter by proses part)
        Route::get('/master-rejects/options', [MasterRejectController::class, 'options']);

        // Monitoring JIG Insp
        Route::get('/monitoring-jig-insp', [JigMonitoringController::class, 'index']);

        // Preventive JIG: pengajuan reset stroke + riwayat pengajuan
        Route::get('/jig-stroke-reset-requests', [JigStrokeResetController::class, 'index']);
        Route::post('/jig-stroke-reset-requests', [JigStrokeResetController::class, 'store']);
    });

    // BPBWIP & BPBAR: Admin dan Operator 2 (input + lihat riwayat)
    Route::middleware('role:admin,operator_2')->group(function () {
        // BPBWIP
        Route::get('/bpbwip', [BpbwipController::class, 'index']);
        Route::post('/bpbwip', [BpbwipController::class, 'store']);

        // BPBAR / After Repair
        Route::post('/after-repairs', [AfterRepairController::class, 'store']);
        Route::get('/after-repairs/stock', [AfterRepairController::class, 'stock']);
        Route::get('/reports/after-repair', [AfterRepairController::class, 'index']);
    });

    /*
    |--------------------------------------------------------------------------
    | Admin Saja
    |--------------------------------------------------------------------------
    */
    Route::middleware('role:admin')->group(function () {

        // BPBWIP
        Route::put('/bpbwip/{bpbwip}', [BpbwipController::class, 'update']);
        Route::delete('/bpbwip/{bpbwip}', [BpbwipController::class, 'destroy']);

        // QC Record
        Route::get('/qc-records', [QcRecordController::class, 'index']);
        Route::put('/qc-records/{qcRecord}', [QcRecordController::class, 'update']);
        Route::delete('/qc-records/{qcRecord}', [QcRecordController::class, 'destroy']);

        // QC NGT
        Route::put('/qc-records/{qcRecord}/ngt', [QcRecordController::class, 'updateNgt']);
        Route::delete('/qc-records/{qcRecord}/ngt', [QcRecordController::class, 'destroyNgt']);

        // Target reject rate Dashboard
        Route::put('/dashboard/targets', [ReportController::class, 'updateDashboardTarget']);

        // DPPS Additional - Edit dan Hapus
        Route::put('/dpps-additionals/{dppsAdditional}', [DppsAdditionalController::class, 'update']);
        Route::delete('/dpps-additionals/{dppsAdditional}', [DppsAdditionalController::class, 'destroy']);

        // Pengaturan Akun
        Route::get('/users', [UserController::class, 'index']);
        Route::post('/users', [UserController::class, 'store']);
        Route::put('/users/{user}', [UserController::class, 'update']);
        Route::put('/users/{user}/password', [UserController::class, 'resetPassword']);
        Route::delete('/users/{user}', [UserController::class, 'destroy']);

        // Import Master Data dari Excel
        Route::post('/master-parts/import', [ImportController::class, 'importMasterPart']);
        Route::post('/master-ops/import', [ImportController::class, 'importMasterOp']);
        Route::post('/master-rejects/import', [ImportController::class, 'importMasterReject']);

        // Master Part
        Route::get('/master-parts', [MasterPartController::class, 'index']);
        Route::post('/master-parts', [MasterPartController::class, 'store']);
        Route::get('/master-parts/{masterPart}', [MasterPartController::class, 'show']);
        Route::put('/master-parts/{masterPart}', [MasterPartController::class, 'update']);
        Route::delete('/master-parts/{masterPart}', [MasterPartController::class, 'destroy']);

        // Master Operator
        Route::get('/master-ops', [MasterOpController::class, 'index']);
        Route::post('/master-ops', [MasterOpController::class, 'store']);
        Route::get('/master-ops/{masterOp}', [MasterOpController::class, 'show']);
        Route::put('/master-ops/{masterOp}', [MasterOpController::class, 'update']);
        Route::delete('/master-ops/{masterOp}', [MasterOpController::class, 'destroy']);

        // Master Reject
        Route::get('/master-rejects', [MasterRejectController::class, 'index']);
        Route::post('/master-rejects', [MasterRejectController::class, 'store']);
        Route::get('/master-rejects/{masterReject}', [MasterRejectController::class, 'show']);
        Route::put('/master-rejects/{masterReject}', [MasterRejectController::class, 'update']);
        Route::delete('/master-rejects/{masterReject}', [MasterRejectController::class, 'destroy']);

        // Master Jig
        Route::get('/master-jigs', [MasterJigController::class, 'index']);
        Route::post('/master-jigs', [MasterJigController::class, 'store']);
        Route::get('/master-jigs/{masterJig}', [MasterJigController::class, 'show']);
        Route::put('/master-jigs/{masterJig}', [MasterJigController::class, 'update']);
        Route::delete('/master-jigs/{masterJig}', [MasterJigController::class, 'destroy']);

        // Approval reset stroke JIG
        Route::put('/jig-stroke-reset-requests/{resetRequest}/approve', [JigStrokeResetController::class, 'approve']);
        Route::put('/jig-stroke-reset-requests/{resetRequest}/reject', [JigStrokeResetController::class, 'reject']);
    });

});
