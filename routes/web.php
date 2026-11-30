<?php

use App\Http\Controllers\BarangController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PeminjamanController;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect('/dashboard');
});

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->name('dashboard');

Route::get('/login', function () {
    return view('page/login');
})->name('login');

Route::post('/login', function (Request $request) {
    $credentials = $request->validate([
        'email' => ['required', 'email'],
        'password' => ['required'],
    ]);

    if (Auth::attempt($credentials)) {
        $request->session()->regenerate();

        return redirect()->intended('/dashboard');
    }

    return back()->withErrors([
        'email' => 'Email atau password tidak sesuai.',
    ])->onlyInput('email');
});

Route::get('/manajemen-barang', [BarangController::class, 'index'])
    ->name('manajemen-barang.index');

Route::post('/manajemen-barang', [BarangController::class, 'store'])
    ->name('manajemen-barang.store');

Route::put('/manajemen-barang/{barang}', [BarangController::class, 'update'])
    ->name('manajemen-barang.update');

Route::delete('/manajemen-barang/{barang}', [BarangController::class, 'destroy'])
    ->name('manajemen-barang.destroy');

Route::get('/manajemen-pengguna', function () {
    $users = User::latest()->get();

    return view('page.manajemen-pengguna', compact('users'));
})->name('manajemen-pengguna.index');

Route::get('/formulir-peminjaman', [PeminjamanController::class, 'index'])
    ->name('formulir-peminjaman.index');

Route::post('/formulir-peminjaman', [PeminjamanController::class, 'store'])
    ->name('formulir-peminjaman.store');

Route::get('/persetujuan-peminjaman', [PeminjamanController::class, 'persetujuan'])
    ->name('persetujuan-peminjaman.index');

Route::post('/persetujuan-peminjaman/{peminjaman}/setujui', [PeminjamanController::class, 'setujui'])
    ->name('persetujuan-peminjaman.setujui');

Route::post('/persetujuan-peminjaman/{peminjaman}/tolak', [PeminjamanController::class, 'tolak'])
    ->name('persetujuan-peminjaman.tolak');

Route::get('/pengembalian-barang', [PeminjamanController::class, 'pengembalian'])
    ->name('pengembalian-barang.index');

Route::post('/pengembalian-barang/{peminjaman}/kembalikan', [PeminjamanController::class, 'kembalikan'])
    ->name('pengembalian-barang.kembalikan');

Route::view('/dashboard-karyawan', 'page.dashboard-karyawan');
Route::view('/jadwal-pengembalian', 'page.jadwal-pengembalian');
Route::view('/permohonan', 'page.permohonan');
Route::view('/riwayat-peminjaman', 'page.riwayat-peminjaman');