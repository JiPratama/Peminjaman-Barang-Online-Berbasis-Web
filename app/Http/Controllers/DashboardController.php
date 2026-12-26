<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\Peminjaman;
use App\Models\Pengembalian;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View|RedirectResponse
    {
        if (!Auth::user()?->isAdmin()) {
            return redirect()->route('dashboard.karyawan');
        }

        $today = now()->toDateString();

        $terlambatCount = Peminjaman::query()
            ->where(function ($query) use ($today): void {
                $query->where('status', 'Terlambat')
                    ->orWhere(function ($subQuery) use ($today): void {
                        $subQuery->whereIn('status', ['Disetujui', 'Dipinjam'])
                            ->whereDate('tanggal_kembali_rencana', '<', $today);
                    });
            })
            ->count();

        $stats = [
            'total_unit' => (int) Barang::sum('jumlah'),
            'total_jenis' => Barang::count(),
            'tersedia' => (int) Barang::where('status', 'Tersedia')->sum('jumlah'),
            'dipinjam' => (int) Peminjaman::whereIn('status', ['Disetujui', 'Dipinjam', 'Terlambat'])->sum('jumlah'),
            'menunggu' => Peminjaman::where('status', 'Menunggu')->count(),
            'terlambat' => $terlambatCount,
            'perlu_cek' => (int) Barang::where(function ($query): void {
                $query->whereIn('status', ['Tidak Tersedia', 'Sedang Diajukan'])
                    ->orWhere('kondisi', 'Perlu Cek');
            })->sum('jumlah'),
            'selesai' => Pengembalian::count(),
        ];

        $peminjamanAktif = Peminjaman::query()
            ->with(['user', 'barang'])
            ->whereIn('status', ['Disetujui', 'Dipinjam', 'Terlambat'])
            ->orderBy('tanggal_kembali_rencana')
            ->take(5)
            ->get();

        $permohonanMenunggu = Peminjaman::query()
            ->with(['user', 'barang'])
            ->where('status', 'Menunggu')
            ->latest()
            ->take(5)
            ->get();

        $pengembalianTerbaru = Pengembalian::query()
            ->with(['peminjaman.user', 'peminjaman.barang', 'verifikator'])
            ->latest('tanggal_kembali_aktual')
            ->take(5)
            ->get();

        $recentBarangs = Barang::query()
            ->latest()
            ->take(5)
            ->get();

        $ringkasanKategori = Barang::query()
            ->selectRaw('kategori, COUNT(*) as total_jenis, COALESCE(SUM(jumlah), 0) as total_unit')
            ->groupBy('kategori')
            ->orderByDesc('total_unit')
            ->get();

        $ringkasanPengguna = [
            'total' => User::where('is_active', true)->count(),
            'admin' => User::where('is_active', true)->where('role', 'admin')->count(),
            'karyawan' => User::where('is_active', true)->where('role', 'karyawan')->count(),
        ];

        return view('page.dashboard', compact(
            'stats',
            'peminjamanAktif',
            'permohonanMenunggu',
            'pengembalianTerbaru',
            'recentBarangs',
            'ringkasanKategori',
            'ringkasanPengguna'
        ));
    }
}
