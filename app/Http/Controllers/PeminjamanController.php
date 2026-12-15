<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\Peminjaman;
use App\Models\Pengembalian;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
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

        $isAdmin = Auth::user()?->role === 'admin';

        $query = Peminjaman::query()
            ->with(['barang', 'user'])
            ->latest();

        if (!$isAdmin) {
            $query->where('user_id', Auth::id());
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));

            $query->where(function ($q) use ($search): void {
                $q->where('kode_peminjaman', 'like', "%{$search}%")
                    ->orWhere('nama_peminjam', 'like', "%{$search}%")
                    ->orWhere('departemen', 'like', "%{$search}%")
                    ->orWhere('kontak', 'like', "%{$search}%")
                    ->orWhere('keperluan', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($u) use ($search): void {
                        $u->where('name', 'like', "%{$search}%")
                            ->orWhere('departemen', 'like', "%{$search}%")
                            ->orWhere('nip', 'like', "%{$search}%");
                    })
                    ->orWhereHas('barang', function ($b) use ($search): void {
                        $b->where('nama_barang', 'like', "%{$search}%")
                            ->orWhere('kode_barang', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $peminjamans = $query->paginate(10)->withQueryString();

        $statsQuery = Peminjaman::query();
        if (!$isAdmin) {
            $statsQuery->where('user_id', Auth::id());
        }

        $stats = [
            'total' => (clone $statsQuery)->count(),
            'menunggu' => (clone $statsQuery)->where('status', 'Menunggu')->count(),
            'disetujui' => (clone $statsQuery)->whereIn('status', ['Disetujui', 'Dipinjam'])->count(),
            'selesai' => (clone $statsQuery)->where('status', 'Selesai')->count(),
        ];

        return view('page.formulir-peminjaman', compact('barangs', 'peminjamans', 'stats'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama_peminjam' => ['required', 'string', 'max:255'],
            'departemen' => ['nullable', 'string', 'max:100'],
            'kontak' => ['nullable', 'string', 'max:100'],
            'barang_id' => ['required', 'exists:barangs,id'],
            'jumlah' => ['required', 'integer', 'min:1'],
            'tanggal_pinjam' => ['required', 'date'],
            'tanggal_kembali_rencana' => ['required', 'date', 'after_or_equal:tanggal_pinjam'],
            'keperluan' => ['required', 'string', 'max:1000'],
        ], [
            'nama_peminjam.required' => 'Nama peminjam wajib diisi.',
            'barang_id.required' => 'Barang wajib dipilih.',
            'barang_id.exists' => 'Barang yang dipilih tidak ditemukan.',
            'jumlah.required' => 'Jumlah pinjam wajib diisi.',
            'jumlah.integer' => 'Jumlah pinjam harus berupa angka.',
            'jumlah.min' => 'Jumlah pinjam minimal 1 unit.',
            'tanggal_pinjam.required' => 'Tanggal pinjam wajib diisi.',
            'tanggal_kembali_rencana.required' => 'Rencana tanggal kembali wajib diisi.',
            'tanggal_kembali_rencana.after_or_equal' => 'Rencana tanggal kembali tidak boleh sebelum tanggal pinjam.',
            'keperluan.required' => 'Keperluan peminjaman wajib diisi.',
        ]);

        DB::transaction(function () use ($validated): void {
            $barang = Barang::lockForUpdate()->findOrFail($validated['barang_id']);

            if ($barang->status !== 'Tersedia' || $barang->jumlah < $validated['jumlah']) {
                throw ValidationException::withMessages([
                    'jumlah' => "Jumlah pinjam melebihi stok tersedia ({$barang->jumlah} unit) atau status barang belum tersedia.",
                ]);
            }

            $kode = $this->generateKodePeminjaman();

            Peminjaman::create([
                'kode_peminjaman' => $kode,
                'user_id' => Auth::id(),
                'barang_id' => $barang->id,
                'nama_peminjam' => trim($validated['nama_peminjam']),
                'departemen' => filled($validated['departemen'] ?? null) ? trim((string) $validated['departemen']) : null,
                'kontak' => filled($validated['kontak'] ?? null) ? trim((string) $validated['kontak']) : null,
                'jumlah' => $validated['jumlah'],
                'tanggal_pinjam' => $validated['tanggal_pinjam'],
                'tanggal_kembali_rencana' => $validated['tanggal_kembali_rencana'],
                'keperluan' => trim($validated['keperluan']),
                'status' => 'Menunggu',
            ]);
        });

        return redirect()
            ->route('formulir-peminjaman.index')
            ->with('success', 'Pengajuan peminjaman berhasil dikirim dan menunggu persetujuan.');
    }

    public function persetujuan(Request $request)
    {
        abort_unless(Auth::user()?->role === 'admin', 403);

        $query = Peminjaman::query()
            ->with(['barang', 'user', 'approver'])
            ->latest();

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));

            $query->where(function ($q) use ($search): void {
                $q->where('kode_peminjaman', 'like', "%{$search}%")
                    ->orWhere('nama_peminjam', 'like', "%{$search}%")
                    ->orWhere('departemen', 'like', "%{$search}%")
                    ->orWhere('kontak', 'like', "%{$search}%")
                    ->orWhere('keperluan', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($u) use ($search): void {
                        $u->where('name', 'like', "%{$search}%")
                            ->orWhere('departemen', 'like', "%{$search}%")
                            ->orWhere('nip', 'like', "%{$search}%");
                    })
                    ->orWhereHas('barang', function ($b) use ($search): void {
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
            'menunggu' => Peminjaman::where('status', 'Menunggu')->count(),
            'disetujui' => Peminjaman::whereIn('status', ['Disetujui', 'Dipinjam'])->count(),
            'ditolak' => Peminjaman::where('status', 'Ditolak')->count(),
            'selesai' => Peminjaman::where('status', 'Selesai')->count(),
        ];

        $barangs = Barang::query()->orderBy('nama_barang')->get();
        $users = User::query()->where('is_active', true)->orderBy('name')->get();

        return view('page.persetujuan-peminjaman', compact('peminjamans', 'stats', 'barangs', 'users'));
    }

    public function storePersetujuan(Request $request)
    {
        abort_unless(Auth::user()?->role === 'admin', 403);

        $validated = $request->validate([
            'user_id' => ['required', 'exists:users,id'],
            'barang_id' => ['required', 'exists:barangs,id'],
            'jumlah' => ['required', 'integer', 'min:1'],
            'tanggal_pinjam' => ['required', 'date'],
            'tanggal_kembali_rencana' => ['required', 'date', 'after_or_equal:tanggal_pinjam'],
            'keperluan' => ['required', 'string', 'max:1000'],
            'status' => ['required', Rule::in(['Menunggu', 'Disetujui', 'Dipinjam', 'Ditolak'])],
            'catatan_admin' => ['nullable', 'string', 'max:500'],
        ], [
            'user_id.required' => 'Peminjam wajib dipilih.',
            'barang_id.required' => 'Barang wajib dipilih.',
            'jumlah.required' => 'Jumlah pinjam wajib diisi.',
            'jumlah.min' => 'Jumlah pinjam minimal 1 unit.',
            'tanggal_pinjam.required' => 'Tanggal pinjam wajib diisi.',
            'tanggal_kembali_rencana.required' => 'Rencana tanggal kembali wajib diisi.',
            'tanggal_kembali_rencana.after_or_equal' => 'Rencana tanggal kembali tidak boleh sebelum tanggal pinjam.',
            'keperluan.required' => 'Keperluan wajib diisi.',
        ]);

        DB::transaction(function () use ($validated): void {
            $barang = Barang::lockForUpdate()->findOrFail($validated['barang_id']);
            $isActiveStatus = $this->isActiveLoanStatus($validated['status']);

            if ($isActiveStatus) {
                if ($barang->jumlah < $validated['jumlah'] || $barang->status !== 'Tersedia') {
                    throw ValidationException::withMessages([
                        'jumlah' => "Stok barang tidak mencukupi atau status barang belum Tersedia (tersisa {$barang->jumlah} unit).",
                    ]);
                }

                $sisaStok = $barang->jumlah - $validated['jumlah'];
                $barang->update([
                    'jumlah' => $sisaStok,
                    'status' => $sisaStok === 0 ? 'Dalam Penguasaan' : 'Tersedia',
                ]);
            }

            $isProcessed = $validated['status'] !== 'Menunggu';

            Peminjaman::create([
                'kode_peminjaman' => $this->generateKodePeminjaman(),
                'user_id' => $validated['user_id'],
                'barang_id' => $barang->id,
                'jumlah' => $validated['jumlah'],
                'tanggal_pinjam' => $validated['tanggal_pinjam'],
                'tanggal_kembali_rencana' => $validated['tanggal_kembali_rencana'],
                'keperluan' => trim($validated['keperluan']),
                'status' => $validated['status'],
                'approved_by' => $isProcessed ? Auth::id() : null,
                'approved_at' => $isProcessed ? now() : null,
                'catatan_admin' => filled($validated['catatan_admin'] ?? null) ? trim((string) $validated['catatan_admin']) : null,
            ]);
        });

        return redirect()
            ->route('persetujuan-peminjaman.index')
            ->with('success', 'Data pengajuan peminjaman berhasil ditambahkan.');
    }

    public function updatePersetujuan(Request $request, Peminjaman $peminjaman)
    {
        abort_unless(Auth::user()?->role === 'admin', 403);

        $validated = $request->validate([
            'user_id' => ['required', 'exists:users,id'],
            'barang_id' => ['required', 'exists:barangs,id'],
            'jumlah' => ['required', 'integer', 'min:1'],
            'tanggal_pinjam' => ['required', 'date'],
            'tanggal_kembali_rencana' => ['required', 'date', 'after_or_equal:tanggal_pinjam'],
            'keperluan' => ['required', 'string', 'max:1000'],
            'status' => ['required', Rule::in(['Menunggu', 'Disetujui', 'Dipinjam', 'Terlambat', 'Ditolak', 'Selesai'])],
            'catatan_admin' => ['nullable', 'string', 'max:500'],
        ], [
            'user_id.required' => 'Peminjam wajib dipilih.',
            'barang_id.required' => 'Barang wajib dipilih.',
            'jumlah.required' => 'Jumlah pinjam wajib diisi.',
            'jumlah.min' => 'Jumlah pinjam minimal 1 unit.',
            'tanggal_kembali_rencana.after_or_equal' => 'Rencana tanggal kembali tidak boleh sebelum tanggal pinjam.',
            'keperluan.required' => 'Keperluan wajib diisi.',
        ]);

        if ($peminjaman->status === 'Selesai' && (
            $validated['status'] !== 'Selesai'
            || (int) $validated['barang_id'] !== (int) $peminjaman->barang_id
            || (int) $validated['jumlah'] !== (int) $peminjaman->jumlah
        )) {
            return back()->withErrors([
                'status' => 'Peminjaman yang sudah Selesai tidak dapat mengubah barang, jumlah, atau status.',
            ])->withInput();
        }

        DB::transaction(function () use ($peminjaman, $validated): void {
            $peminjaman->refresh();
            $oldStatus = $peminjaman->status;
            $newStatus = $validated['status'];
            $oldBarangId = (int) $peminjaman->barang_id;
            $newBarangId = (int) $validated['barang_id'];
            $oldJumlah = (int) $peminjaman->jumlah;
            $newJumlah = (int) $validated['jumlah'];

            if ($this->isActiveLoanStatus($oldStatus)) {
                $oldBarang = Barang::lockForUpdate()->findOrFail($oldBarangId);
                $stokPulih = $oldBarang->jumlah + $oldJumlah;
                $oldBarang->update([
                    'jumlah' => $stokPulih,
                    'status' => $stokPulih > 0 ? 'Tersedia' : $oldBarang->status,
                ]);
            }

            if ($this->isActiveLoanStatus($newStatus)) {
                $newBarang = Barang::lockForUpdate()->findOrFail($newBarangId);
                if ($newBarang->jumlah < $newJumlah) {
                    throw ValidationException::withMessages([
                        'jumlah' => "Stok barang tidak mencukupi (tersisa {$newBarang->jumlah} unit).",
                    ]);
                }

                $sisaStok = $newBarang->jumlah - $newJumlah;
                $newBarang->update([
                    'jumlah' => $sisaStok,
                    'status' => $sisaStok === 0 ? 'Dalam Penguasaan' : 'Tersedia',
                ]);
            }

            $isProcessed = $newStatus !== 'Menunggu';

            $peminjaman->update([
                'user_id' => $validated['user_id'],
                'barang_id' => $newBarangId,
                'jumlah' => $newJumlah,
                'tanggal_pinjam' => $validated['tanggal_pinjam'],
                'tanggal_kembali_rencana' => $validated['tanggal_kembali_rencana'],
                'keperluan' => trim($validated['keperluan']),
                'status' => $newStatus,
                'approved_by' => $isProcessed ? ($peminjaman->approved_by ?? Auth::id()) : null,
                'approved_at' => $isProcessed ? ($peminjaman->approved_at ?? now()) : null,
                'catatan_admin' => filled($validated['catatan_admin'] ?? null) ? trim((string) $validated['catatan_admin']) : null,
            ]);
        });

        return redirect()
            ->route('persetujuan-peminjaman.index')
            ->with('success', "Data pengajuan {$peminjaman->kode_peminjaman} berhasil diperbarui.");
    }

    public function destroyPersetujuan(Peminjaman $peminjaman)
    {
        abort_unless(Auth::user()?->role === 'admin', 403);

        $kode = $peminjaman->kode_peminjaman;

        DB::transaction(function () use ($peminjaman): void {
            $peminjaman->refresh();

            if ($this->isActiveLoanStatus($peminjaman->status)) {
                $barang = Barang::lockForUpdate()->findOrFail($peminjaman->barang_id);
                $stokPulih = $barang->jumlah + $peminjaman->jumlah;
                $barang->update([
                    'jumlah' => $stokPulih,
                    'status' => $stokPulih > 0 ? 'Tersedia' : $barang->status,
                ]);
            }

            $peminjaman->delete();
        });

        return redirect()
            ->route('persetujuan-peminjaman.index')
            ->with('success', "Pengajuan {$kode} berhasil dihapus.");
    }

    public function setujui(Request $request, Peminjaman $peminjaman)
    {
        abort_unless(Auth::user()?->role === 'admin', 403);

        $validated = $request->validate([
            'catatan_admin' => ['nullable', 'string', 'max:500'],
        ]);

        if ($peminjaman->status !== 'Menunggu') {
            return back()->withErrors([
                'status' => 'Pengajuan ini sudah diproses sebelumnya.',
            ]);
        }

        DB::transaction(function () use ($peminjaman, $validated): void {
            $peminjaman->refresh();
            $barang = Barang::lockForUpdate()->findOrFail($peminjaman->barang_id);

            if ($barang->jumlah < $peminjaman->jumlah) {
                throw ValidationException::withMessages([
                    'stok' => "Stok barang tidak mencukupi untuk menyetujui peminjaman (tersisa {$barang->jumlah} unit).",
                ]);
            }

            $sisaStok = $barang->jumlah - $peminjaman->jumlah;

            $barang->update([
                'jumlah' => $sisaStok,
                'status' => $sisaStok === 0 ? 'Dalam Penguasaan' : 'Tersedia',
            ]);

            $peminjaman->update([
                'status' => 'Disetujui',
                'approved_by' => Auth::id(),
                'approved_at' => now(),
                'catatan_admin' => filled($validated['catatan_admin'] ?? null)
                    ? trim((string) $validated['catatan_admin'])
                    : $peminjaman->catatan_admin,
            ]);
        });

        return redirect()
            ->route('persetujuan-peminjaman.index')
            ->with('success', "Pengajuan {$peminjaman->kode_peminjaman} berhasil disetujui dan stok barang diperbarui.");
    }

    public function tolak(Request $request, Peminjaman $peminjaman)
    {
        abort_unless(Auth::user()?->role === 'admin', 403);

        $validated = $request->validate([
            'catatan_admin' => ['nullable', 'string', 'max:500'],
        ]);

        if ($peminjaman->status !== 'Menunggu') {
            return back()->withErrors([
                'status' => 'Pengajuan ini sudah diproses sebelumnya.',
            ]);
        }

        $peminjaman->update([
            'status' => 'Ditolak',
            'approved_by' => Auth::id(),
            'approved_at' => now(),
            'catatan_admin' => filled($validated['catatan_admin'] ?? null)
                ? trim((string) $validated['catatan_admin'])
                : 'Ditolak oleh admin.',
        ]);

        return redirect()
            ->route('persetujuan-peminjaman.index')
            ->with('success', "Pengajuan {$peminjaman->kode_peminjaman} telah ditolak.");
    }

    public function pengembalian(Request $request)
    {
        abort_unless(Auth::user()?->role === 'admin', 403);

        $query = Pengembalian::query()
            ->with(['peminjaman.barang', 'peminjaman.user', 'verifikator'])
            ->latest('tanggal_kembali_aktual');

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));

            $query->where(function ($q) use ($search) {
                $q->where('nomor_bast', 'like', "%{$search}%")
                    ->orWhere('catatan_inspeksi', 'like', "%{$search}%")
                    ->orWhereHas('peminjaman', function ($p) use ($search) {
                        $p->where('kode_peminjaman', 'like', "%{$search}%")
                            ->orWhereHas('user', function ($u) use ($search) {
                                $u->where('name', 'like', "%{$search}%")
                                    ->orWhere('nip', 'like', "%{$search}%")
                                    ->orWhere('departemen', 'like', "%{$search}%");
                            })
                            ->orWhereHas('barang', function ($b) use ($search) {
                                $b->where('nama_barang', 'like', "%{$search}%")
                                    ->orWhere('kode_barang', 'like', "%{$search}%")
                                    ->orWhere('nomor_seri', 'like', "%{$search}%");
                            });
                    });
            });
        }

        if ($request->filled('kondisi')) {
            $query->where('kondisi_fisik', $request->input('kondisi'));
        }

        if ($request->input('aksesoris') === 'lengkap') {
            $query->where('aksesoris_lengkap', true);
        } elseif ($request->input('aksesoris') === 'tidak_lengkap') {
            $query->where('aksesoris_lengkap', false);
        }

        if ($request->filled('dari_tanggal')) {
            $query->whereDate('tanggal_kembali_aktual', '>=', $request->input('dari_tanggal'));
        }

        if ($request->filled('sampai_tanggal')) {
            $query->whereDate('tanggal_kembali_aktual', '<=', $request->input('sampai_tanggal'));
        }

        $pengembalians = $query->paginate(10)->withQueryString();

        $peminjamanAktif = Peminjaman::query()
            ->with(['barang', 'user'])
            ->whereIn('status', ['Disetujui', 'Dipinjam', 'Terlambat'])
            ->doesntHave('pengembalian')
            ->orderBy('tanggal_kembali_rencana')
            ->get();

        $stats = [
            'total_dikembalikan' => Pengembalian::count(),
            'kondisi_baik' => Pengembalian::where('kondisi_fisik', 'Baik')->count(),
            'perlu_perhatian' => Pengembalian::where(function ($q) {
                $q->whereIn('kondisi_fisik', ['Rusak Ringan', 'Rusak Berat', 'Hilang'])
                    ->orWhere('aksesoris_lengkap', false);
            })->count(),
            'sedang_dipinjam' => $peminjamanAktif->count(),
        ];

        return view('page.pengembalian-barang', compact('pengembalians', 'peminjamanAktif', 'stats'));
    }

    public function kembalikan(Request $request, Peminjaman $peminjaman)
    {
        abort_unless(Auth::user()?->role === 'admin', 403);

        $validated = $request->validate([
            'tanggal_kembali_aktual' => ['required', 'date'],
            'kondisi_fisik' => ['required', Rule::in(['Baik', 'Rusak Ringan', 'Rusak Berat', 'Hilang'])],
            'aksesoris_lengkap' => ['required', 'boolean'],
            'nomor_bast' => ['nullable', 'string', 'max:100', 'unique:pengembalian,nomor_bast'],
            'catatan_inspeksi' => ['nullable', 'string', 'max:1000'],
        ]);

        if (!in_array($peminjaman->status, ['Disetujui', 'Dipinjam', 'Terlambat'], true) || $peminjaman->pengembalian()->exists()) {
            return back()->withErrors([
                'status' => 'Peminjaman ini tidak berada dalam status aktif atau sudah pernah dikembalikan.',
            ]);
        }

        DB::transaction(function () use ($peminjaman, $validated) {
            $peminjaman->refresh();

            if (!in_array($peminjaman->status, ['Disetujui', 'Dipinjam', 'Terlambat'], true) || $peminjaman->pengembalian()->exists()) {
                throw ValidationException::withMessages([
                    'status' => 'Peminjaman ini sudah diproses pengembaliannya.',
                ]);
            }

            $barang = Barang::lockForUpdate()->findOrFail($peminjaman->barang_id);

            $nomorBast = filled($validated['nomor_bast'] ?? null)
                ? trim((string) $validated['nomor_bast'])
                : 'BAST-' . now()->format('Ymd') . '-' . str_pad((string) $peminjaman->id, 4, '0', STR_PAD_LEFT);

            Pengembalian::create([
                'peminjaman_id' => $peminjaman->id,
                'verified_by' => Auth::id(),
                'tanggal_kembali_aktual' => $validated['tanggal_kembali_aktual'],
                'kondisi_fisik' => $validated['kondisi_fisik'],
                'aksesoris_lengkap' => (bool) $validated['aksesoris_lengkap'],
                'nomor_bast' => $nomorBast,
                'catatan_inspeksi' => $validated['catatan_inspeksi'] ?? null,
            ]);

            $peminjaman->update([
                'status' => 'Selesai',
            ]);

            if ($validated['kondisi_fisik'] !== 'Hilang') {
                $stokBaru = $barang->jumlah + $peminjaman->jumlah;

                $barang->update([
                    'jumlah' => $stokBaru,
                    'kondisi' => $validated['kondisi_fisik'] === 'Baik' ? 'Baik' : 'Perlu Cek',
                    'status' => $stokBaru > 0 ? 'Tersedia' : $barang->status,
                ]);
            } else {
                $barang->update([
                    'kondisi' => 'Perlu Cek',
                    'status' => $barang->jumlah > 0 ? 'Tersedia' : 'Tidak Tersedia',
                ]);
            }
        });

        return redirect()
            ->route('pengembalian-barang.index')
            ->with('success', "Pengembalian {$peminjaman->kode_peminjaman} berhasil diverifikasi dan tercatat.");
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

    private function generateKodePeminjaman(): string
    {
        $nextNumber = (int) (Peminjaman::max('id') ?? 0) + 1;
        $kode = 'REQ-' . str_pad((string) $nextNumber, 5, '0', STR_PAD_LEFT);

        while (Peminjaman::where('kode_peminjaman', $kode)->exists()) {
            $nextNumber++;
            $kode = 'REQ-' . str_pad((string) $nextNumber, 5, '0', STR_PAD_LEFT);
        }

        return $kode;
    }

    private function isActiveLoanStatus(string $status): bool
    {
        return in_array($status, ['Disetujui', 'Dipinjam', 'Terlambat'], true);
    }
}