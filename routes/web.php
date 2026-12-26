<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BarangController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PeminjamanController;
use App\Http\Controllers\ProfilController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('login');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])
        ->name('login');

    Route::post('/login', [AuthController::class, 'login'])
        ->name('login.attempt');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])
        ->name('logout');

    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->name('dashboard');

    Route::get('/formulir-peminjaman', [PeminjamanController::class, 'index'])
        ->name('formulir-peminjaman.index');

    Route::post('/formulir-peminjaman', [PeminjamanController::class, 'store'])
        ->name('formulir-peminjaman.store');

    Route::middleware('admin')->group(function () {
        Route::get('/manajemen-barang', [BarangController::class, 'index'])
            ->name('manajemen-barang.index');

        Route::post('/manajemen-barang', [BarangController::class, 'store'])
            ->name('manajemen-barang.store');

        Route::put('/manajemen-barang/{barang}', [BarangController::class, 'update'])
            ->name('manajemen-barang.update');

        Route::delete('/manajemen-barang/{barang}', [BarangController::class, 'destroy'])
            ->name('manajemen-barang.destroy');

        Route::get('/manajemen-pengguna', [UserController::class, 'index'])
            ->name('manajemen-pengguna.index');

        Route::post('/manajemen-pengguna', [UserController::class, 'store'])
            ->name('manajemen-pengguna.store');

        Route::put('/manajemen-pengguna/{user}', [UserController::class, 'update'])
            ->name('manajemen-pengguna.update');

        Route::delete('/manajemen-pengguna/{user}', [UserController::class, 'destroy'])
            ->name('manajemen-pengguna.destroy');

        Route::get('/persetujuan-peminjaman', [PeminjamanController::class, 'persetujuan'])
            ->name('persetujuan-peminjaman.index');

        Route::post('/persetujuan-peminjaman', [PeminjamanController::class, 'storePersetujuan'])
            ->name('persetujuan-peminjaman.store');

        Route::put('/persetujuan-peminjaman/{peminjaman}', [PeminjamanController::class, 'updatePersetujuan'])
            ->name('persetujuan-peminjaman.update');

        Route::delete('/persetujuan-peminjaman/{peminjaman}', [PeminjamanController::class, 'destroyPersetujuan'])
            ->name('persetujuan-peminjaman.destroy');

        Route::post('/persetujuan-peminjaman/{peminjaman}/setujui', [PeminjamanController::class, 'setujui'])
            ->name('persetujuan-peminjaman.setujui');

        Route::post('/persetujuan-peminjaman/{peminjaman}/tolak', [PeminjamanController::class, 'tolak'])
            ->name('persetujuan-peminjaman.tolak');

        Route::get('/pengembalian-barang', [PeminjamanController::class, 'pengembalian'])
            ->name('pengembalian-barang.index');

        Route::get('/pengembalian-barang/{pengembalian}/bast', [PeminjamanController::class, 'cetakBast'])
            ->name('pengembalian-barang.bast');

        Route::post('/pengembalian-barang/{peminjaman}/kembalikan', [PeminjamanController::class, 'kembalikan'])
            ->name('pengembalian-barang.kembalikan');
    });

    Route::get('/katalog-barang', [BarangController::class, 'katalog'])
        ->name('katalog-barang.index');

    Route::get('/jadwal-pengembalian', [PeminjamanController::class, 'jadwalPengembalian'])
        ->name('jadwal-pengembalian.index');

    Route::get('/riwayat-peminjaman', [PeminjamanController::class, 'riwayat'])
        ->name('riwayat-peminjaman.index');

    Route::get('/riwayat-peminjaman/export', [PeminjamanController::class, 'exportRiwayat'])
        ->name('riwayat-peminjaman.export');

    Route::get('/profil', [ProfilController::class, 'edit'])
        ->name('profil.edit');

    Route::put('/profil', [ProfilController::class, 'update'])
        ->name('profil.update');

    Route::put('/profil/password', [ProfilController::class, 'updatePassword'])
        ->name('profil.password');

    Route::view('/dashboard-karyawan', 'page.dashboard-karyawan')->name('dashboard.karyawan');
    Route::get('/permohonan', [PeminjamanController::class, 'permohonan'])->name('permohonan.index');
    Route::post('/permohonan/{peminjaman}/batalkan', [PeminjamanController::class, 'batalkan'])->name('permohonan.batalkan');
    Route::view('/tentang-kami', 'page.tentang')->name('tentang-kami');
});