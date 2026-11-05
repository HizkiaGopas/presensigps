<?php

use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\AdminPengajuanIzinController;
use App\Http\Controllers\AdminPengaturanController;
use App\Http\Controllers\AdminPresensiController;
use App\Http\Controllers\AdminRekapController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\KaryawanController;
use App\Http\Controllers\PengajuanIzinController;
use App\Http\Controllers\PresensiController;
use Illuminate\Support\Facades\Route;

// Halaman utama redirect ke login
Route::get('/', function () {
    return view('auth.login');
});

// Route Autentikasi Karyawan
Route::post('/proseslogin', [AuthController::class, 'proseslogin'])->name('proseslogin');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Autentikasi administrator
Route::prefix('panel')->name('admin.')->group(function () {
    Route::middleware('guest:web')->group(function () {
        Route::get('/login', [AuthController::class, 'formLoginAdmin'])->name('login');
        Route::post('/login', [AuthController::class, 'prosesLoginAdmin'])
            ->middleware('throttle:5,1')
            ->name('login.proses');
    });

    Route::middleware('auth:web')->group(function () {
        Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');
        Route::get('/presensi', [AdminPresensiController::class, 'index'])->name('presensi.index');
        Route::get('/presensi/export/excel', [AdminPresensiController::class, 'exportExcel'])->name('presensi.export.excel');
        Route::get('/presensi/export/pdf', [AdminPresensiController::class, 'exportPdf'])->name('presensi.export.pdf');
        Route::get('/rekap', [AdminRekapController::class, 'index'])->name('rekap.index');
        Route::get('/rekap/export/excel', [AdminRekapController::class, 'exportExcel'])->name('rekap.export.excel');
        Route::get('/rekap/export/pdf', [AdminRekapController::class, 'exportPdf'])->name('rekap.export.pdf');
        Route::get('/pengajuan-izin', [AdminPengajuanIzinController::class, 'index'])->name('pengajuan.index');
        Route::post('/pengajuan-izin/{pengajuan}/tolak', [AdminPengajuanIzinController::class, 'tolak'])->name('pengajuan.tolak');
        Route::post('/pengajuan-izin/{pengajuan}/setujui', [AdminPengajuanIzinController::class, 'setujui'])->name('pengajuan.setujui');
        Route::get('/pengaturan', [AdminPengaturanController::class, 'edit'])->name('pengaturan.edit');
        Route::put('/pengaturan', [AdminPengaturanController::class, 'update'])->name('pengaturan.update');
        Route::resource('karyawan', KaryawanController::class)
            ->except('show');
        Route::post('/logout', [AuthController::class, 'logoutAdmin'])->name('logout');
    });
});

// Route yang dilindungi middleware auth:karyawan
Route::middleware('auth:karyawan')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Route Presensi
    Route::get('/presensi/histori', [PresensiController::class, 'histori'])->name('presensi.histori');
    Route::get('/presensi', [PresensiController::class, 'index'])->name('presensi.index');
    Route::post('/presensi', [PresensiController::class, 'store'])->name('presensi.store');

    // Route Pengajuan Izin / Sakit / Cuti
    Route::get('/pengajuan', [PengajuanIzinController::class, 'index'])->name('pengajuan.index');
    Route::get('/pengajuan/create', [PengajuanIzinController::class, 'create'])->name('pengajuan.create');
    Route::post('/pengajuan', [PengajuanIzinController::class, 'store'])->name('pengajuan.store');
});
