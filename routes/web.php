
<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\BarangController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PeminjamanController;

// Halaman utama
Route::redirect('/', '/dashboard');

// LOGIN
Route::middleware('guest')->group(function () {

    Route::get('/login', function () {
        return view('page.login');
    })->name('login');

    Route::post('/login', function (Request $request) {

        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        if (!Auth::attempt($credentials)) {
            return back()->withErrors([
                'email' => 'Email atau password salah.',
            ])->onlyInput('email');
        }

        $request->session()->regenerate();

        if (!Auth::user()->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()->withErrors([
                'email' => 'Akun tidak aktif.',
            ]);
        }

        return redirect()->intended(route('dashboard'));

    })->name('login.process');

    Route::get('/register', function () {
        return redirect()->route('login');
    })->name('register');
});

// ROUTE YANG MEMERLUKAN LOGIN
Route::middleware('auth')->group(function () {

    // LOGOUT
    Route::post('/logout', function (Request $request) {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    })->name('logout');

    // DASHBOARD ADMIN DAN KARYAWAN
    Route::get('/dashboard', function () {

        if (Auth::user()->role === 'karyawan') {
            return redirect()->route('dashboard.karyawan');
        }

        return app(DashboardController::class)->index();

    })->name('dashboard');

    Route::get('/dashboard-karyawan', function () {
        abort_unless(Auth::user()->role === 'karyawan', 403);

        return view('page.dashboard-karyawan');
    })->name('dashboard.karyawan');


    // MANAJEMEN BARANG
    Route::get('/manajemen-barang', [BarangController::class, 'index'])
        ->name('manajemen-barang.index');

    Route::post('/manajemen-barang', [BarangController::class, 'store'])
        ->name('manajemen-barang.store');

    Route::put('/manajemen-barang/{barang}', [BarangController::class, 'update'])
        ->name('manajemen-barang.update');

    Route::delete('/manajemen-barang/{barang}', [BarangController::class, 'destroy'])
        ->name('manajemen-barang.destroy');


    // ALIAS ROUTE BARANG
    // Digunakan oleh Blade versi terbaru
    Route::get('/barang', [BarangController::class, 'index'])
        ->name('barang.index');

    Route::post('/barang', [BarangController::class, 'store'])
        ->name('barang.store');

    Route::put('/barang/{barang}', [BarangController::class, 'update'])
        ->name('barang.update');

    Route::delete('/barang/{barang}', [BarangController::class, 'destroy'])
        ->name('barang.destroy');


    // FORM PEMINJAMAN
    Route::get('/formulir-peminjaman', [PeminjamanController::class, 'create'])
        ->name('peminjaman.create');

    Route::post('/formulir-peminjaman', [PeminjamanController::class, 'store'])
        ->name('peminjaman.store');


    // PERMOHONAN KARYAWAN
    Route::get('/permohonan', [PeminjamanController::class, 'permohonanSaya'])
        ->name('peminjaman.permohonan');


    // PERSETUJUAN ADMIN
    Route::get('/persetujuan-peminjaman', [PeminjamanController::class, 'persetujuan'])
        ->name('peminjaman.persetujuan');

    Route::put('/persetujuan-peminjaman/{peminjaman}', [PeminjamanController::class, 'prosesPersetujuan'])
        ->name('peminjaman.approve');


    // PENGEMBALIAN
    Route::get('/pengembalian-barang', [PeminjamanController::class, 'pengembalian'])
        ->name('peminjaman.pengembalian');

    Route::post('/pengembalian-barang/{peminjaman}', [PeminjamanController::class, 'prosesPengembalian'])
        ->name('peminjaman.kembali');


    // JADWAL PENGEMBALIAN
    Route::get('/jadwal-pengembalian', [PeminjamanController::class, 'jadwalPengembalian'])
        ->name('peminjaman.jadwal');


    // RIWAYAT PEMINJAMAN
    Route::get('/riwayat-peminjaman', [PeminjamanController::class, 'riwayat'])
        ->name('peminjaman.riwayat');

});
