
<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\MasterPartController;
use App\Http\Controllers\Api\MasterOpController;
use App\Http\Controllers\Api\QcRecordController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\AfterRepairController;
use App\Http\Controllers\Api\DppsAdditionalController;
use App\Http\Controllers\Api\BpbwipController;
use App\Http\Controllers\Api\StockController;
use App\Http\Controllers\Api\ImportController;
use App\Http\Controllers\Api\UserController;

Route::middleware(['web', 'auth'])->group(function () {

    /*
    |--------------------------------------------------------------------------
    | Admin, Operator, dan Viewer
    |--------------------------------------------------------------------------
    */
    Route::middleware('role:admin,operator,viewer')->group(function () {

        // Lookup Master Part
        Route::get('/master-part/{kode_part}', [MasterPartController::class, 'showByKodePart']);

        // Reports
        Route::get('/reports/bpbfg', [ReportController::class, 'bpbfg']);
        Route::get('/reports/bpbr', [ReportController::class, 'bpbr']);
        Route::get('/reports/dpps', [ReportController::class, 'dpps']);
        Route::get('/dashboard', [ReportController::class, 'dashboard']);
        Route::get('/monitoring-harian', [ReportController::class, 'monitoringHarian']);

        // Kartu Stok
        Route::get('/stock', [StockController::class, 'show']);
        Route::get('/stock/summary', [StockController::class, 'summary']);
    });


    /*
    |--------------------------------------------------------------------------
    | Admin dan Operator
    |--------------------------------------------------------------------------
    */
    Route::middleware('role:admin,operator')->group(function () {

        // Lookup Master Operator
        Route::get('/master-op/{id_op}', [MasterOpController::class, 'showByIdOp']);

        // Input QC dan BPBWIP
        Route::post('/qc-records', [QcRecordController::class, 'store']);
        Route::post('/bpbwip', [BpbwipController::class, 'store']);

        // DPPS Additional - List dan Tambah
        Route::get('/dpps-additionals', [DppsAdditionalController::class, 'index']);
        Route::post('/dpps-additionals', [DppsAdditionalController::class, 'store']);
    });


    /*
    |--------------------------------------------------------------------------
    | Admin dan Viewer - BPBAR / After Repair
    |--------------------------------------------------------------------------
    */
    Route::middleware('role:admin,viewer')->group(function () {

        // Input BPBAR / After Repair
        Route::post('/after-repairs', [AfterRepairController::class, 'store']);

        // Stok After Repair
        Route::get('/after-repairs/stock', [AfterRepairController::class, 'stock']);
    });


    /*
    |--------------------------------------------------------------------------
    | Admin Saja
    |--------------------------------------------------------------------------
    */
    Route::middleware('role:admin')->group(function () {

        // QC Record
        Route::get('/qc-records', [QcRecordController::class, 'index']);
        Route::put('/qc-records/{qcRecord}', [QcRecordController::class, 'update']);
        Route::delete('/qc-records/{qcRecord}', [QcRecordController::class, 'destroy']);

        // QC NGT
        Route::put('/qc-records/{qcRecord}/ngt', [QcRecordController::class, 'updateNgt']);
        Route::delete('/qc-records/{qcRecord}/ngt', [QcRecordController::class, 'destroyNgt']);

        // Report After Repair
        Route::get('/reports/after-repair', [AfterRepairController::class, 'index']);

        // Target reject rate Dashboard
        Route::put('/dashboard/targets', [ReportController::class, 'updateDashboardTarget']);

        // Riwayat BPBWIP
        Route::get('/bpbwip', [BpbwipController::class, 'index']);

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
    });

});
