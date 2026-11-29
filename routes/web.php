<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\BarangController;
use App\Http\Controllers\DashboardController;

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
    
Route::get('/manajemen-barang', [BarangController::class, 'index'])
    ->name('manajemen-barang.index');

Route::post('/manajemen-barang', [BarangController::class, 'store'])
    ->name('manajemen-barang.store');
Route::view('/formulir-peminjaman', 'page.formulir-peminjaman');
Route::view('/persetujuan-peminjaman', 'page.persetujuan-peminjaman');
Route::view('/dashboard-karyawan', 'page.dashboard-karyawan');
Route::view('/jadwal-pengembalian', 'page.jadwal-pengembalian');
Route::view('/permohonan', 'page.permohonan');
Route::view('/riwayat-peminjaman', 'page.riwayat-peminjaman');
Route::view('/pengembalian-barang', 'page.pengembalian-barang');