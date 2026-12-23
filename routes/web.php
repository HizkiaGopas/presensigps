<?php

use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\AdminDosenController;
use App\Http\Controllers\AdminJadwalController;
use App\Http\Controllers\AdminPengajuanIzinController;
use App\Http\Controllers\AdminPengaturanController;
use App\Http\Controllers\AdminPresensiController;
use App\Http\Controllers\AdminRekapController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DosenAuthController;
use App\Http\Controllers\DosenDashboardController;
use App\Http\Controllers\JadwalMahasiswaController;
use App\Http\Controllers\KaryawanController;
use App\Http\Controllers\PengajuanIzinController;
use App\Http\Controllers\PresensiController;
use App\Http\Controllers\PrivateFileController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (Auth::guard('karyawan')->check()) {
        return redirect()->route('dashboard');
    }

    if (Auth::guard('web')->check()) {
        $user = Auth::guard('web')->user();
        if ($user !== null && $user->role === 'dosen') {
            return redirect()->route('dosen.dashboard');
        }

        return redirect()->route('admin.dashboard');
    }

    if (Auth::guard('dosen')->check()) {
        return redirect()->route('dosen.dashboard');
    }

    return view('auth.login');
});

Route::post('/proseslogin', [AuthController::class, 'proseslogin'])
    ->middleware('throttle:5,1')
    ->name('proseslogin');
Route::post('/prosesloginadmin', [AuthController::class, 'proseslogin'])
    ->middleware('throttle:5,1')
    ->name('prosesloginadmin');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::get('/files/absensi/{presensi}', [PrivateFileController::class, 'absensi'])->name('files.absensi');
Route::get('/files/izin/{pengajuan}', [PrivateFileController::class, 'izin'])->name('files.izin');

Route::prefix('dosen')->name('dosen.')->group(function () {
    Route::middleware('guest:dosen')->group(function () {
        Route::get('/login', [DosenAuthController::class, 'formLogin'])->name('login');
        Route::post('/login', [DosenAuthController::class, 'prosesLogin'])
            ->middleware('throttle:5,1')
            ->name('login.proses');
    });

    Route::middleware('auth:dosen')->group(function () {
        Route::get('/', [DosenDashboardController::class, 'index'])->name('dashboard');
        Route::get('/jadwal/{jadwal}/qr-token', [DosenDashboardController::class, 'qrToken'])->name('jadwal.qr-token');
        Route::get('/jadwal/{jadwal}', [DosenDashboardController::class, 'show'])->name('jadwal.show');
        Route::get('/jadwal/{jadwal}/export/excel', [DosenDashboardController::class, 'exportExcel'])->name('jadwal.export.excel');
        Route::get('/jadwal/{jadwal}/export/pdf', [DosenDashboardController::class, 'exportPdf'])->name('jadwal.export.pdf');
        Route::post('/logout', [DosenAuthController::class, 'logout'])->name('logout');
    });
});

Route::prefix('panel')->name('admin.')->group(function () {
    Route::middleware('guest:web')->group(function () {
        Route::get('/login', [AuthController::class, 'formLoginAdmin'])->name('login');
        Route::post('/login', [AuthController::class, 'proseslogin'])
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

        Route::get('/karyawan/template', [KaryawanController::class, 'template'])->name('karyawan.template');
        Route::post('/karyawan/import', [KaryawanController::class, 'import'])->name('karyawan.import');
        Route::resource('karyawan', KaryawanController::class)->except('show');

        Route::resource('dosen', AdminDosenController::class)->except('show');

        Route::get('/jadwal/import', [AdminJadwalController::class, 'importForm'])->name('jadwal.import');
        Route::post('/jadwal/import/preview', [AdminJadwalController::class, 'importPreview'])->name('jadwal.import.preview');
        Route::post('/jadwal/import/store', [AdminJadwalController::class, 'importStore'])->name('jadwal.import.store');
        Route::resource('jadwal', AdminJadwalController::class)->except('show');

        Route::post('/logout', [AuthController::class, 'logoutAdmin'])->name('logout');
    });
});

Route::middleware('auth:karyawan')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/jadwal', [JadwalMahasiswaController::class, 'index'])->name('jadwal.index');
    Route::get('/profil', [DashboardController::class, 'profil'])->name('profil');

    Route::get('/presensi/histori', [PresensiController::class, 'histori'])->name('presensi.histori');
    Route::get('/presensi', [PresensiController::class, 'index'])->name('presensi.index');
    Route::post('/presensi', [PresensiController::class, 'store'])
        ->middleware('throttle:15,1')
        ->name('presensi.store');

    Route::get('/pengajuan', [PengajuanIzinController::class, 'index'])->name('pengajuan.index');
    Route::get('/pengajuan/create', [PengajuanIzinController::class, 'create'])->name('pengajuan.create');
    Route::post('/pengajuan', [PengajuanIzinController::class, 'store'])
        ->middleware('throttle:15,1')
        ->name('pengajuan.store');
});
