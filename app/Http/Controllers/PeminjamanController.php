<?php

namespace App\Http\Controllers;

use App\Models\Peminjaman;
use App\Models\Pengembalian;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PeminjamanController extends Controller
{
    private function admin()
    {
        abort_unless(auth()->user()->role === 'admin', 403);
    }

    private function statusAktif()
    {
        return ['Menunggu', 'Disetujui', 'Dipinjam', 'Terlambat'];
    }

    // Form peminjaman
    public function create()
    {
        abort_unless(auth()->user()->role === 'karyawan', 403);

        return view('page.formulir-peminjaman');
    }

    // Simpan pengajuan
    public function store(Request $request)
    {
        abort_unless(auth()->user()->role === 'karyawan', 403);

        $data = $request->validate([
            'barang_id' => 'required|exists:barangs,id',
            'jumlah' => 'required|integer|min:1',
            'tanggal_pinjam' => 'required|date|after_or_equal:today',
            'tanggal_kembali_rencana' => 'required|date|after_or_equal:tanggal_pinjam',
            'keperluan' => 'required|string|min:10',
        ]);

        $user = auth()->user();

        DB::transaction(function () use ($data, $user) {
            $barang = DB::table('barangs')
                ->where('id', $data['barang_id'])
                ->lockForUpdate()
                ->first();

            if (!$barang || $barang->kondisi !== 'Baik' ||
                $barang->status === 'Tidak Tersedia') {
                throw ValidationException::withMessages([
                    'barang_id' => 'Barang tidak tersedia.'
                ]);
            }

            $terpakai = DB::table('peminjaman')
                ->where('barang_id', $barang->id)
                ->whereIn('status', $this->statusAktif())
                ->sum('jumlah');

            if ($barang->jumlah - $terpakai < $data['jumlah']) {
                throw ValidationException::withMessages([
                    'jumlah' => 'Stok barang tidak mencukupi.'
                ]);
            }

            $pinjamanUser = DB::table('peminjaman')
                ->where('user_id', $user->id)
                ->whereIn('status', $this->statusAktif())
                ->sum('jumlah');

            if ($pinjamanUser + $data['jumlah'] > $user->kuota_pinjam) {
                throw ValidationException::withMessages([
                    'jumlah' => 'Kuota peminjaman Anda tidak mencukupi.'
                ]);
            }

            do {
                $kode = 'REQ' . str_pad(
                    (string) random_int(0, 9999999),
                    7,
                    '0',
                    STR_PAD_LEFT
                );
            } while (Peminjaman::where('kode_peminjaman', $kode)->exists());

            Peminjaman::create([
                'kode_peminjaman' => $kode,
                'user_id' => $user->id,
                'barang_id' => $barang->id,
                'jumlah' => $data['jumlah'],
                'tanggal_pinjam' => $data['tanggal_pinjam'],
                'tanggal_kembali_rencana' => $data['tanggal_kembali_rencana'],
                'keperluan' => $data['keperluan'],
                'status' => 'Menunggu',
            ]);
        });

        return redirect()->route('peminjaman.permohonan')
            ->with('success', 'Pengajuan berhasil dikirim.');
    }

    // Permohonan karyawan
    public function permohonanSaya()
    {
        return view('page.permohonan');
    }

    // Persetujuan admin
    public function persetujuan()
    {
        $this->admin();

        return view('page.persetujuan-peminjaman');
    }

    // Proses persetujuan
    public function prosesPersetujuan(Request $request, Peminjaman $peminjaman)
    {
        $this->admin();

        $data = $request->validate([
            'status' => 'required|in:Disetujui,Ditolak',
            'catatan_admin' => 'nullable|string|max:2000',
        ]);

        DB::transaction(function () use ($peminjaman, $data) {
            $pinjaman = Peminjaman::whereKey($peminjaman->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($pinjaman->status !== 'Menunggu') {
                throw ValidationException::withMessages([
                    'status' => 'Permohonan sudah diproses.'
                ]);
            }

            if ($data['status'] === 'Disetujui') {
                $barang = DB::table('barangs')
                    ->where('id', $pinjaman->barang_id)
                    ->lockForUpdate()
                    ->first();

                $terpakai = DB::table('peminjaman')
                    ->where('barang_id', $pinjaman->barang_id)
                    ->whereIn('status', ['Disetujui', 'Dipinjam', 'Terlambat'])
                    ->sum('jumlah');

                if (!$barang || $barang->kondisi !== 'Baik' ||
                    $barang->jumlah - $terpakai < $pinjaman->jumlah) {
                    throw ValidationException::withMessages([
                        'status' => 'Stok barang tidak mencukupi.'
                    ]);
                }

                $user = DB::table('users')
                    ->where('id', $pinjaman->user_id)
                    ->first();

                $pinjamanUser = DB::table('peminjaman')
                    ->where('user_id', $pinjaman->user_id)
                    ->whereIn('status', ['Disetujui', 'Dipinjam', 'Terlambat'])
                    ->sum('jumlah');

                if ($user && $pinjamanUser + $pinjaman->jumlah > $user->kuota_pinjam) {
                    throw ValidationException::withMessages([
                        'status' => 'Kuota karyawan tidak mencukupi.'
                    ]);
                }
            }

            $pinjaman->update([
                'status' => $data['status'],
                'approved_by' => auth()->id(),
                'approved_at' => now(),
                'catatan_admin' => $data['catatan_admin'] ?? null,
            ]);
        });

        return back()->with('success', 'Status peminjaman berhasil diperbarui.');
    }

    // Halaman pengembalian
    public function pengembalian()
    {
        return view('page.pengembalian-barang');
    }

    // Proses pengembalian
    public function prosesPengembalian(Request $request, Peminjaman $peminjaman)
    {
        $this->admin();

        $data = $request->validate([
            'tanggal_kembali_aktual' => 'nullable|date',
            'kondisi_fisik' => 'required|in:Baik,Rusak Ringan,Rusak Berat,Hilang',
            'aksesoris_lengkap' => 'required|boolean',
            'nomor_bast' => 'nullable|string|max:100|unique:pengembalian,nomor_bast',
            'catatan_inspeksi' => 'nullable|string|max:2000',
        ]);

        DB::transaction(function () use ($peminjaman, $data) {
            $pinjaman = Peminjaman::whereKey($peminjaman->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (!in_array($pinjaman->status, [
                'Disetujui', 'Dipinjam', 'Terlambat'
            ])) {
                throw ValidationException::withMessages([
                    'status' => 'Peminjaman tidak aktif.'
                ]);
            }

            Pengembalian::create([
                'peminjaman_id' => $pinjaman->id,
                'verified_by' => auth()->id(),
                'tanggal_kembali_aktual' => $data['tanggal_kembali_aktual'] ?? now(),
                'kondisi_fisik' => $data['kondisi_fisik'],
                'aksesoris_lengkap' => $data['aksesoris_lengkap'],
                'nomor_bast' => $data['nomor_bast'] ?? null,
                'catatan_inspeksi' => $data['catatan_inspeksi'] ?? null,
            ]);

            $pinjaman->update(['status' => 'Selesai']);

            $barang = DB::table('barangs')
                ->where('id', $pinjaman->barang_id)
                ->lockForUpdate()
                ->first();

            if ($barang) {
                if ($data['kondisi_fisik'] === 'Baik') {
                    $aktif = DB::table('peminjaman')
                        ->where('barang_id', $barang->id)
                        ->whereIn('status', $this->statusAktif())
                        ->sum('jumlah');

                    $pending = DB::table('peminjaman')
                        ->where('barang_id', $barang->id)
                        ->where('status', 'Menunggu')
                        ->sum('jumlah');

                    $tersedia = $barang->jumlah - $aktif;

                    DB::table('barangs')
                        ->where('id', $barang->id)
                        ->update([
                            'kondisi' => 'Baik',
                            'status' => $tersedia > 0
                                ? ($pending > 0 ? 'Sedang Diajukan' : 'Tersedia')
                                : 'Dalam Penguasaan',
                            'updated_at' => now(),
                        ]);
                } else {
                    DB::table('barangs')
                        ->where('id', $barang->id)
                        ->update([
                            'kondisi' => $data['kondisi_fisik'] === 'Rusak Ringan'
                                ? 'Perlu Cek'
                                : 'Rusak',
                            'status' => 'Tidak Tersedia',
                            'updated_at' => now(),
                        ]);
                }
            }
        });

        return back()->with('success', 'Pengembalian berhasil diverifikasi.');
    }

    // Jadwal pengembalian
    public function jadwalPengembalian()
    {
        return view('page.jadwal-pengembalian');
    }

    // Riwayat peminjaman
    public function riwayat()
    {
        return view('page.riwayat-peminjaman');
    }
}