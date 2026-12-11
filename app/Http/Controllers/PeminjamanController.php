<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\Peminjaman;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PeminjamanController extends Controller
{
    public function index(Request $request)
    {
        $barangs = Barang::query()
            ->where('status', 'Tersedia')
            ->where('jumlah', '>', 0)
            ->orderBy('nama_barang')
            ->get();

        $query = Peminjaman::query()->with('barang')->latest();

        if ($request->filled('search')) {
            $search = trim($request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('kode_peminjaman', 'like', "%{$search}%")
                    ->orWhere('nama_peminjam', 'like', "%{$search}%")
                    ->orWhere('divisi', 'like', "%{$search}%")
                    ->orWhereHas('barang', function ($b) use ($search) {
                        $b->where('nama_barang', 'like', "%{$search}%")
                            ->orWhere('kode_barang', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $peminjamans = $query->paginate(10)->withQueryString();

        $stats = [
            'total' => Peminjaman::count(),
            'menunggu' => Peminjaman::where('status', 'Menunggu Persetujuan')->count(),
            'disetujui' => Peminjaman::where('status', 'Disetujui')->count(),
            'dikembalikan' => Peminjaman::where('status', 'Dikembalikan')->count(),
        ];

        return view('page.formulir-peminjaman', compact('barangs', 'peminjamans', 'stats'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'barang_id' => ['required', 'exists:barangs,id'],
            'nama_peminjam' => ['required', 'string', 'max:255'],
            'divisi' => ['nullable', 'string', 'max:255'],
            'kontak' => ['nullable', 'string', 'max:255'],
            'jumlah_pinjam' => ['required', 'integer', 'min:1'],
            'tanggal_pinjam' => ['required', 'date'],
            'tanggal_kembali_rencana' => ['required', 'date', 'after_or_equal:tanggal_pinjam'],
            'keperluan' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($validated) {
            $barang = Barang::lockForUpdate()->findOrFail($validated['barang_id']);

            if ($barang->status !== 'Tersedia' || $barang->jumlah < $validated['jumlah_pinjam']) {
                throw ValidationException::withMessages([
                    'jumlah_pinjam' => "Jumlah pinjam melebihi stok tersedia ({$barang->jumlah} unit) atau status barang belum tersedia.",
                ]);
            }

            $nextNumber = (Peminjaman::max('id') ?? 0) + 1;
            $kode = 'PJM-' . now()->format('Ymd') . '-' . str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);

            Peminjaman::create([
                'kode_peminjaman' => $kode,
                'barang_id' => $barang->id,
                'nama_peminjam' => $validated['nama_peminjam'],
                'divisi' => $validated['divisi'] ?? null,
                'kontak' => $validated['kontak'] ?? null,
                'jumlah_pinjam' => $validated['jumlah_pinjam'],
                'tanggal_pinjam' => $validated['tanggal_pinjam'],
                'tanggal_kembali_rencana' => $validated['tanggal_kembali_rencana'],
                'keperluan' => $validated['keperluan'] ?? null,
                'status' => 'Menunggu Persetujuan',
            ]);
        });

        return redirect()
            ->route('formulir-peminjaman.index')
            ->with('success', 'Pengajuan peminjaman berhasil dikirim dan menunggu persetujuan.');
    }

    public function persetujuan(Request $request)
    {
        $query = Peminjaman::query()->with('barang')->latest();

        if ($request->filled('search')) {
            $search = trim($request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('kode_peminjaman', 'like', "%{$search}%")
                    ->orWhere('nama_peminjam', 'like', "%{$search}%")
                    ->orWhere('divisi', 'like', "%{$search}%")
                    ->orWhereHas('barang', function ($b) use ($search) {
                        $b->where('nama_barang', 'like', "%{$search}%")
                            ->orWhere('kode_barang', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $peminjamans = $query->paginate(10)->withQueryString();

        $stats = [
            'menunggu' => Peminjaman::where('status', 'Menunggu Persetujuan')->count(),
            'disetujui' => Peminjaman::where('status', 'Disetujui')->count(),
            'ditolak' => Peminjaman::where('status', 'Ditolak')->count(),
            'dikembalikan' => Peminjaman::where('status', 'Dikembalikan')->count(),
        ];

        return view('page.persetujuan-peminjaman', compact('peminjamans', 'stats'));
    }

    public function setujui(Request $request, Peminjaman $peminjaman)
    {
        $validated = $request->validate([
            'catatan_admin' => ['nullable', 'string', 'max:500'],
        ]);

        if ($peminjaman->status !== 'Menunggu Persetujuan') {
            return back()->withErrors([
                'status' => 'Pengajuan ini sudah diproses sebelumnya.',
            ]);
        }

        DB::transaction(function () use ($peminjaman, $validated) {
            $peminjaman->refresh();
            $barang = Barang::lockForUpdate()->findOrFail($peminjaman->barang_id);

            if ($barang->jumlah < $peminjaman->jumlah_pinjam) {
                throw ValidationException::withMessages([
                    'stok' => "Stok barang tidak mencukupi untuk menyetujui peminjaman (tersisa {$barang->jumlah} unit).",
                ]);
            }

            $sisaStok = $barang->jumlah - $peminjaman->jumlah_pinjam;

            $barang->update([
                'jumlah' => $sisaStok,
                'status' => $sisaStok === 0 ? 'Dipinjam' : 'Tersedia',
            ]);

            $peminjaman->update([
                'status' => 'Disetujui',
                'catatan_admin' => $validated['catatan_admin'] ?? $peminjaman->catatan_admin,
            ]);
        });

        return redirect()
            ->route('persetujuan-peminjaman.index')
            ->with('success', "Pengajuan {$peminjaman->kode_peminjaman} berhasil disetujui dan stok barang diperbarui.");
    }

    public function tolak(Request $request, Peminjaman $peminjaman)
    {
        $validated = $request->validate([
            'catatan_admin' => ['nullable', 'string', 'max:500'],
        ]);

        if ($peminjaman->status !== 'Menunggu Persetujuan') {
            return back()->withErrors([
                'status' => 'Pengajuan ini sudah diproses sebelumnya.',
            ]);
        }

        $peminjaman->update([
            'status' => 'Ditolak',
            'catatan_admin' => $validated['catatan_admin'] ?? 'Ditolak oleh admin.',
        ]);

        return redirect()
            ->route('persetujuan-peminjaman.index')
            ->with('success', "Pengajuan {$peminjaman->kode_peminjaman} telah ditolak.");
    }

    public function pengembalian(Request $request)
    {
        $query = Peminjaman::query()
            ->with('barang')
            ->whereIn('status', ['Disetujui', 'Dikembalikan'])
            ->latest();

        if ($request->filled('search')) {
            $search = trim($request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('kode_peminjaman', 'like', "%{$search}%")
                    ->orWhere('nama_peminjam', 'like', "%{$search}%")
                    ->orWhere('divisi', 'like', "%{$search}%")
                    ->orWhereHas('barang', function ($b) use ($search) {
                        $b->where('nama_barang', 'like', "%{$search}%")
                            ->orWhere('kode_barang', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->filled('status') && in_array($request->input('status'), ['Disetujui', 'Dikembalikan'], true)) {
            $query->where('status', $request->input('status'));
        }

        $peminjamans = $query->paginate(10)->withQueryString();

        $today = now()->startOfDay();

        $stats = [
            'aktif' => Peminjaman::where('status', 'Disetujui')->count(),
            'jatuh_tempo' => Peminjaman::where('status', 'Disetujui')
                ->whereDate('tanggal_kembali_rencana', '<', $today)
                ->count(),
            'dikembalikan' => Peminjaman::where('status', 'Dikembalikan')->count(),
            'unit_dipinjam' => Peminjaman::where('status', 'Disetujui')->sum('jumlah_pinjam'),
        ];

        return view('page.pengembalian-barang', compact('peminjamans', 'stats'));
    }

    public function kembalikan(Request $request, Peminjaman $peminjaman)
    {
        $validated = $request->validate([
            'tanggal_kembali_aktual' => ['required', 'date'],
            'kondisi_kembali' => ['required', 'string', 'max:100'],
            'catatan_admin' => ['nullable', 'string', 'max:500'],
        ]);

        if ($peminjaman->status !== 'Disetujui') {
            return back()->withErrors([
                'status' => 'Hanya peminjaman berstatus Disetujui yang dapat diproses pengembaliannya.',
            ]);
        }

        DB::transaction(function () use ($peminjaman, $validated) {
            $peminjaman->refresh();
            $barang = Barang::lockForUpdate()->findOrFail($peminjaman->barang_id);

            $stokBaru = $barang->jumlah + $peminjaman->jumlah_pinjam;

            $barang->update([
                'jumlah' => $stokBaru,
                'status' => $stokBaru > 0 ? 'Tersedia' : $barang->status,
            ]);

            $peminjaman->update([
                'status' => 'Dikembalikan',
                'tanggal_kembali_aktual' => $validated['tanggal_kembali_aktual'],
                'kondisi_kembali' => $validated['kondisi_kembali'],
                'catatan_admin' => $validated['catatan_admin'] ?? $peminjaman->catatan_admin,
            ]);
        });

        return redirect()
            ->route('pengembalian-barang.index')
            ->with('success', "Pengembalian {$peminjaman->kode_peminjaman} berhasil dicatat dan stok barang dikembalikan.");
    }

    public function riwayat(Request $request)
    {
        $query = Peminjaman::query()->with('barang')->latest();

        if ($request->filled('search')) {
            $search = trim($request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('kode_peminjaman', 'like', "%{$search}%")
                    ->orWhere('nama_peminjam', 'like', "%{$search}%")
                    ->orWhere('divisi', 'like', "%{$search}%")
                    ->orWhereHas('barang', function ($b) use ($search) {
                        $b->where('nama_barang', 'like', "%{$search}%")
                            ->orWhere('kode_barang', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('dari_tanggal')) {
            $query->whereDate('tanggal_pinjam', '>=', $request->input('dari_tanggal'));
        }

        if ($request->filled('sampai_tanggal')) {
            $query->whereDate('tanggal_pinjam', '<=', $request->input('sampai_tanggal'));
        }

        $peminjamans = $query->paginate(15)->withQueryString();

        $stats = [
            'total' => Peminjaman::count(),
            'menunggu' => Peminjaman::where('status', 'Menunggu Persetujuan')->count(),
            'disetujui' => Peminjaman::where('status', 'Disetujui')->count(),
            'ditolak' => Peminjaman::where('status', 'Ditolak')->count(),
            'dikembalikan' => Peminjaman::where('status', 'Dikembalikan')->count(),
        ];

        return view('page.riwayat-peminjaman', compact('peminjamans', 'stats'));
    }

    public function jadwalPengembalian(Request $request)
    {
        $query = Peminjaman::query()
            ->with('barang')
            ->where('status', 'Disetujui')
            ->orderBy('tanggal_kembali_rencana', 'asc');

        if ($request->filled('search')) {
            $search = trim($request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('kode_peminjaman', 'like', "%{$search}%")
                    ->orWhere('nama_peminjam', 'like', "%{$search}%")
                    ->orWhere('divisi', 'like', "%{$search}%")
                    ->orWhereHas('barang', function ($b) use ($search) {
                        $b->where('nama_barang', 'like', "%{$search}%")
                            ->orWhere('kode_barang', 'like', "%{$search}%");
                    });
            });
        }

        $today = now()->startOfDay();

        if ($request->input('filter') === 'jatuh_tempo') {
            $query->whereDate('tanggal_kembali_rencana', '<', $today);
        } elseif ($request->input('filter') === 'hari_ini') {
            $query->whereDate('tanggal_kembali_rencana', $today);
        }

        $jadwal = $query->paginate(10)->withQueryString();

        $stats = [
            'aktif' => Peminjaman::where('status', 'Disetujui')->count(),
            'hari_ini' => Peminjaman::where('status', 'Disetujui')
                ->whereDate('tanggal_kembali_rencana', $today)
                ->count(),
            'jatuh_tempo' => Peminjaman::where('status', 'Disetujui')
                ->whereDate('tanggal_kembali_rencana', '<', $today)
                ->count(),
            'unit_dipinjam' => Peminjaman::where('status', 'Disetujui')->sum('jumlah_pinjam'),
        ];

        return view('page.jadwal-pengembalian', compact('jadwal', 'stats'));
    }
}