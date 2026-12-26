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
    public function index()
    {
        $barangs = Barang::query()
            ->where('status', 'Tersedia')
            ->where('jumlah', '>', 0)
            ->orderBy('nama_barang')
            ->get();

        $user = Auth::user();
        $isAdmin = $user?->role === 'admin';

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

        $kuota = (int) ($user?->kuota_pinjam ?? 3);
        $pinjamanAktif = $user ? $user->jumlahPinjamanAktif() : 0;
        $sisaKuota = max(0, $kuota - $pinjamanAktif);

        return view('page.formulir-peminjaman', compact('barangs', 'stats', 'kuota', 'sisaKuota'));
    }

    public function permohonan(Request $request)
    {
        $userId = Auth::id();

        $statsBase = Peminjaman::query()->where('user_id', $userId);

        $stats = [
            'total' => (clone $statsBase)->count(),
            'menunggu' => (clone $statsBase)->where('status', 'Menunggu')->count(),
            'disetujui' => (clone $statsBase)->whereIn('status', ['Disetujui', 'Dipinjam'])->count(),
            'selesai' => (clone $statsBase)->where('status', 'Selesai')->count(),
        ];

        $query = Peminjaman::query()
            ->with('barang')
            ->where('user_id', $userId)
            ->latest();

        if ($request->filled('search')) {
            $search = trim((string) $request->query('search'));

            $query->where(function ($q) use ($search): void {
                $q->where('kode_peminjaman', 'like', "%{$search}%")
                    ->orWhere('nama_peminjam', 'like', "%{$search}%")
                    ->orWhere('departemen', 'like', "%{$search}%")
                    ->orWhere('kontak', 'like', "%{$search}%")
                    ->orWhere('keperluan', 'like', "%{$search}%")
                    ->orWhereHas('barang', function ($b) use ($search): void {
                        $b->where('nama_barang', 'like', "%{$search}%")
                            ->orWhere('kode_barang', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->filled('status')) {
            $query->where('status', (string) $request->query('status'));
        }

        $peminjamans = $query->paginate(10)->withQueryString();

        return view('page.permohonan', compact('peminjamans', 'stats'));
    }

    public function batalkan(Peminjaman $peminjaman)
    {
        abort_unless($peminjaman->user_id === Auth::id(), 403);

        if ($peminjaman->status !== 'Menunggu') {
            return redirect()
                ->route('permohonan.index')
                ->with('error', 'Hanya permohonan berstatus Menunggu yang dapat dibatalkan.');
        }

        $kode = $peminjaman->kode_peminjaman;
        $peminjaman->delete();

        return redirect()
            ->route('permohonan.index')
            ->with('success', "Permohonan {$kode} berhasil dibatalkan.");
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
            $user = Auth::user();
            $kuota = (int) ($user?->kuota_pinjam ?? 3);
            $pinjamanAktif = $user ? $user->jumlahPinjamanAktif() : 0;
            $sisaKuota = max(0, $kuota - $pinjamanAktif);

            if ($user && !$user->isAdmin() && ($pinjamanAktif + $validated['jumlah']) > $kuota) {
                throw ValidationException::withMessages([
                    'jumlah' => "Jumlah pinjam melebihi sisa kuota Anda (sisa kuota: {$sisaKuota} dari {$kuota} unit).",
                ]);
            }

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
        $isAdmin = Auth::user()?->isAdmin() ?? false;

        $baseQuery = Peminjaman::query()
            ->whereIn('status', ['Selesai', 'Ditolak']);

        if (!$isAdmin) {
            $baseQuery->where('user_id', Auth::id());
        }

        $stats = [
            'total' => (clone $baseQuery)->count(),
            'selesai' => (clone $baseQuery)->where('status', 'Selesai')->count(),
            'ditolak' => (clone $baseQuery)->where('status', 'Ditolak')->count(),
        ];

        $query = (clone $baseQuery)
            ->with(['barang', 'user', 'pengembalian.verifikator'])
            ->latest('updated_at');

        if ($request->filled('search')) {
            $search = trim((string) $request->query('search'));

            $query->where(function ($q) use ($search): void {
                $q->where('kode_peminjaman', 'like', "%{$search}%")
                    ->orWhere('nama_peminjam', 'like', "%{$search}%")
                    ->orWhere('departemen', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($u) use ($search): void {
                        $u->where('name', 'like', "%{$search}%");
                    })
                    ->orWhereHas('barang', function ($b) use ($search): void {
                        $b->where('nama_barang', 'like', "%{$search}%")
                            ->orWhere('kode_barang', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->filled('status')) {
            $query->where('status', (string) $request->query('status'));
        }

        $riwayats = $query->paginate(10)->withQueryString();

        return view('page.riwayat-peminjaman', compact('riwayats', 'stats', 'isAdmin'));
    }

    public function exportRiwayat(Request $request)
    {
        $isAdmin = Auth::user()?->isAdmin() ?? false;

        $query = Peminjaman::query()
            ->with(['barang', 'user', 'pengembalian.verifikator'])
            ->whereIn('status', ['Selesai', 'Ditolak'])
            ->latest('updated_at');

        if (!$isAdmin) {
            $query->where('user_id', Auth::id());
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->query('search'));

            $query->where(function ($q) use ($search): void {
                $q->where('kode_peminjaman', 'like', "%{$search}%")
                    ->orWhere('nama_peminjam', 'like', "%{$search}%")
                    ->orWhere('departemen', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($u) use ($search): void {
                        $u->where('name', 'like', "%{$search}%");
                    })
                    ->orWhereHas('barang', function ($b) use ($search): void {
                        $b->where('nama_barang', 'like', "%{$search}%")
                            ->orWhere('kode_barang', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->filled('status')) {
            $query->where('status', (string) $request->query('status'));
        }

        $rows = $query->get();
        $filename = 'laporan-peminjaman-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($rows): void {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'Kode Peminjaman',
                'Peminjam',
                'Departemen',
                'Kode Barang',
                'Nama Barang',
                'Jumlah',
                'Tanggal Pinjam',
                'Rencana Kembali',
                'Aktual Kembali',
                'Kondisi Fisik',
                'Nomor BAST',
                'Petugas Verifikator',
                'Status',
            ]);

            foreach ($rows as $row) {
                $pengembalian = $row->pengembalian;
                fputcsv($handle, [
                    $row->kode_peminjaman,
                    $row->nama_peminjam ?: ($row->user?->name ?? '-'),
                    $row->departemen ?: ($row->user?->departemen ?? '-'),
                    $row->barang?->kode_barang ?? '-',
                    $row->barang?->nama_barang ?? '-',
                    $row->jumlah,
                    $row->tanggal_pinjam?->format('Y-m-d') ?? '-',
                    $row->tanggal_kembali_rencana?->format('Y-m-d') ?? '-',
                    $pengembalian?->tanggal_kembali_aktual?->format('Y-m-d H:i') ?? '-',
                    $pengembalian?->kondisi_fisik ?? '-',
                    $pengembalian?->nomor_bast ?? '-',
                    $pengembalian?->verifikator?->name ?? '-',
                    $row->status,
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function cetakBast(Pengembalian $pengembalian)
    {
        abort_unless(Auth::user()?->isAdmin(), 403);

        $pengembalian->load(['peminjaman.barang', 'peminjaman.user', 'verifikator']);

        return view('page.cetak-bast', compact('pengembalian'));
    }

    public function jadwalPengembalian(Request $request)
    {
        $isAdmin = Auth::user()?->isAdmin() ?? false;

        $baseQuery = Peminjaman::query()
            ->whereIn('status', ['Disetujui', 'Dipinjam', 'Terlambat']);

        if (!$isAdmin) {
            $baseQuery->where('user_id', Auth::id());
        }

        $today = today();

        $stats = [
            'total' => (clone $baseQuery)->count(),
            'hari_ini' => (clone $baseQuery)
                ->whereDate('tanggal_kembali_rencana', $today)
                ->count(),
            'akan_datang' => (clone $baseQuery)
                ->whereBetween('tanggal_kembali_rencana', [
                    $today->copy()->addDay()->toDateString(),
                    $today->copy()->addDays(7)->toDateString(),
                ])
                ->count(),
            'terlambat' => (clone $baseQuery)
                ->where(function ($q) use ($today): void {
                    $q->where('status', 'Terlambat')
                        ->orWhereDate('tanggal_kembali_rencana', '<', $today);
                })
                ->count(),
        ];

        $query = (clone $baseQuery)
            ->with(['user', 'barang'])
            ->orderBy('tanggal_kembali_rencana');

        if ($request->filled('search')) {
            $search = trim((string) $request->query('search'));

            $query->where(function ($q) use ($search): void {
                $q->where('kode_peminjaman', 'like', "%{$search}%")
                    ->orWhere('nama_peminjam', 'like', "%{$search}%")
                    ->orWhere('departemen', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($u) use ($search): void {
                        $u->where('name', 'like', "%{$search}%");
                    })
                    ->orWhereHas('barang', function ($b) use ($search): void {
                        $b->where('nama_barang', 'like', "%{$search}%")
                            ->orWhere('kode_barang', 'like', "%{$search}%");
                    });
            });
        }

        $jadwals = $query->get();

        return view('page.jadwal-pengembalian', compact('jadwals', 'stats', 'isAdmin'));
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