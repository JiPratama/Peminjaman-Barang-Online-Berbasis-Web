@extends('Layout.navbar')

@php
    $db = \Illuminate\Support\Facades\DB::class;
    $isAdmin = auth()->user()->role === 'admin';

    $base = $db::table('peminjaman')
        ->whereIn('status', ['Disetujui', 'Dipinjam', 'Terlambat']);

    if (!$isAdmin) {
        $base->where('user_id', auth()->id());
    }

    $stats = [
        'aktif' => (clone $base)->count(),
        'hari_ini' => (clone $base)
            ->whereDate('tanggal_kembali_rencana', today())
            ->count(),
        'terlambat' => (clone $base)
            ->where('status', 'Terlambat')
            ->count(),
    ];

    $peminjamans = $db::table('peminjaman as p')
        ->join('users as u', 'u.id', '=', 'p.user_id')
        ->join('barangs as b', 'b.id', '=', 'p.barang_id')
        ->leftJoin('pengembalian as pg', 'pg.peminjaman_id', '=', 'p.id')
        ->whereIn('p.status', ['Disetujui', 'Dipinjam', 'Terlambat'])
        ->when(!$isAdmin, fn($q) => $q->where('p.user_id', auth()->id()))
        ->select(
            'p.*',
            'u.name as nama_peminjam',
            'b.nama_barang',
            'b.kode_barang',
            'pg.id as pengembalian_id'
        )
        ->orderBy('p.tanggal_kembali_rencana')
        ->get();
@endphp

@section('navbar')
@include('Layout.sepak-style')

<div class="sepak-page">

    <div class="sp-page-head">
        <div>
            <div class="sp-eyebrow">Inventaris / Pengembalian</div>
            <h1 class="sp-title">Pengembalian Barang</h1>
            <p class="sp-subtitle">Daftar peminjaman aktif dan proses verifikasi pengembalian.</p>
        </div>

        <a href="{{ url('/riwayat-peminjaman') }}" class="sp-btn sp-btn-outline">
            Lihat Riwayat
        </a>
    </div>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger">
            @foreach($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <div class="sp-stat-grid">
        <div class="sp-card sp-stat">
            <div>
                <div class="sp-stat-label">Peminjaman Aktif</div>
                <div class="sp-stat-value">{{ $stats['aktif'] }}</div>
                <div class="sp-stat-foot">Belum dikembalikan</div>
            </div>
        </div>

        <div class="sp-card sp-stat">
            <div>
                <div class="sp-stat-label">Jatuh Tempo Hari Ini</div>
                <div class="sp-stat-value">{{ $stats['hari_ini'] }}</div>
                <div class="sp-stat-foot">Perlu dikembalikan hari ini</div>
            </div>
        </div>

        <div class="sp-card sp-stat">
            <div>
                <div class="sp-stat-label">Terlambat</div>
                <div class="sp-stat-value">{{ $stats['terlambat'] }}</div>
                <div class="sp-stat-foot">Perlu tindak lanjut</div>
            </div>
        </div>
    </div>

    <div class="sp-card sp-card-pad">
        <h2 class="sp-card-title">Daftar Pengembalian</h2>
        <p class="sp-card-note mb-3">Data diambil dari transaksi peminjaman database.</p>

        <div class="sp-table-wrap">
            <table class="sp-table">
                <thead>
                    <tr>
                        <th>Kode Peminjaman</th>
                        <th>Peminjam</th>
                        <th>Barang</th>
                        <th>Jumlah</th>
                        <th>Tanggal Kembali</th>
                        <th>Status</th>
                        @if($isAdmin)
                            <th>Verifikasi</th>
                        @endif
                    </tr>
                </thead>

                <tbody>
                    @forelse($peminjamans as $p)
                        <tr>
                            <td><strong>{{ $p->kode_peminjaman }}</strong></td>
                            <td>{{ $p->nama_peminjam }}</td>
                            <td>
                                <div class="sp-item-name">{{ $p->nama_barang }}</div>
                                <div class="sp-item-code">{{ $p->kode_barang }}</div>
                            </td>
                            <td>{{ $p->jumlah }} unit</td>
                            <td>
                                {{ \Carbon\Carbon::parse($p->tanggal_kembali_rencana)->format('d-m-Y') }}
                            </td>
                            <td>
                                <span class="sp-badge {{ $p->status == 'Terlambat' ? 'sp-badge-red' : 'sp-badge-blue' }}">
                                    {{ $p->status }}
                                </span>
                            </td>

                            @if($isAdmin)
                                <td>
                                    <details>
                                        <summary class="sp-btn sp-btn-primary sp-btn-sm">
                                            Verifikasi
                                        </summary>

                                        <form
                                            action="{{ route('peminjaman.kembali', $p->id) }}"
                                            method="POST"
                                            class="mt-3"
                                            style="min-width:230px">

                                            @csrf

                                            <label class="sp-label">Tanggal Pengembalian Aktual</label>
                                            <input
                                                type="datetime-local"
                                                name="tanggal_kembali_aktual"
                                                class="sp-input mb-2"
                                                value="{{ now()->format('Y-m-d\TH:i') }}">

                                            <label class="sp-label">Kondisi Fisik</label>
                                            <select name="kondisi_fisik" class="sp-select mb-2" required>
                                                <option value="Baik">Baik</option>
                                                <option value="Rusak Ringan">Rusak Ringan</option>
                                                <option value="Rusak Berat">Rusak Berat</option>
                                                <option value="Hilang">Hilang</option>
                                            </select>

                                            <label class="sp-label">Kelengkapan Aksesori</label>
                                            <select name="aksesoris_lengkap" class="sp-select mb-2" required>
                                                <option value="1">Lengkap</option>
                                                <option value="0">Tidak Lengkap</option>
                                            </select>

                                            <label class="sp-label">Nomor BAST</label>
                                            <input name="nomor_bast" class="sp-input mb-2">

                                            <label class="sp-label">Catatan Inspeksi</label>
                                            <textarea name="catatan_inspeksi" class="sp-input mb-2" rows="3"></textarea>

                                            <button type="submit" class="sp-btn sp-btn-success w-100">
                                                Simpan Verifikasi
                                            </button>
                                        </form>
                                    </details>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $isAdmin ? 7 : 6 }}" class="text-center py-4 sp-muted">
                                Tidak ada barang yang menunggu pengembalian.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection