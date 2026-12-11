@extends('Layout.navbar')

@php
    $db = \Illuminate\Support\Facades\DB::class;
    $isAdmin = auth()->user()->role === 'admin';

    $base = $db::table('peminjaman')
        ->whereIn('status', ['Selesai', 'Ditolak']);

    if (!$isAdmin) {
        $base->where('user_id', auth()->id());
    }

    $stats = [
        'total' => (clone $base)->count(),
        'selesai' => (clone $base)->where('status', 'Selesai')->count(),
        'ditolak' => (clone $base)->where('status', 'Ditolak')->count(),
    ];

    $query = $db::table('peminjaman as p')
        ->join('barangs as b', 'b.id', '=', 'p.barang_id')
        ->join('users as u', 'u.id', '=', 'p.user_id')
        ->leftJoin('pengembalian as pg', 'pg.peminjaman_id', '=', 'p.id')
        ->leftJoin('users as v', 'v.id', '=', 'pg.verified_by')
        ->whereIn('p.status', ['Selesai', 'Ditolak'])
        ->select(
            'p.*',
            'b.nama_barang',
            'b.kode_barang',
            'b.kategori',
            'u.name as nama_peminjam',
            'pg.tanggal_kembali_aktual',
            'pg.kondisi_fisik',
            'pg.nomor_bast',
            'pg.catatan_inspeksi',
            'v.name as nama_verifikator'
        );

    if (!$isAdmin) {
        $query->where('p.user_id', auth()->id());
    }

    if (request('search')) {
        $search = request('search');

        $query->where(function ($q) use ($search) {
            $q->where('p.kode_peminjaman', 'like', "%{$search}%")
              ->orWhere('b.nama_barang', 'like', "%{$search}%")
              ->orWhere('u.name', 'like', "%{$search}%");
        });
    }

    if (request('status')) {
        $query->where('p.status', request('status'));
    }

    $riwayats = $query->orderByDesc('p.updated_at')
        ->paginate(10)
        ->withQueryString();
@endphp

@section('navbar')
@include('Layout.sepak-style')

<div class="sepak-page">

    <div class="sp-page-head">
        <div>
            <div class="sp-eyebrow">Peminjaman / Laporan</div>
            <h1 class="sp-title">Riwayat Peminjaman</h1>
            <p class="sp-subtitle">Riwayat transaksi peminjaman yang sudah selesai atau ditolak.</p>
        </div>
    </div>

    <div class="sp-stat-grid">
        @foreach([
            ['Total Riwayat', $stats['total']],
            ['Selesai', $stats['selesai']],
            ['Ditolak', $stats['ditolak']],
        ] as $item)
            <div class="sp-card sp-stat">
                <div>
                    <div class="sp-stat-label">{{ $item[0] }}</div>
                    <div class="sp-stat-value">{{ $item[1] }}</div>
                    <div class="sp-stat-foot">Data transaksi database</div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="sp-card sp-card-pad">

        <form method="GET" action="{{ route('riwayat-peminjaman.index') }}"
            class="sp-toolbar-group mb-3">

            <input
                type="search"
                name="search"
                class="sp-input sp-search"
                placeholder="Cari kode, nama barang, atau peminjam..."
                value="{{ request('search') }}">

            <select name="status" class="sp-select" onchange="this.form.submit()">
                <option value="">Semua Riwayat</option>
                <option value="Selesai" @selected(request('status') == 'Selesai')>Selesai</option>
                <option value="Ditolak" @selected(request('status') == 'Ditolak')>Ditolak</option>
            </select>

            <button class="sp-btn sp-btn-primary">Cari</button>
            <a href="{{ route('riwayat-peminjaman.index') }}" class="sp-btn sp-btn-outline">Reset</a>
        </form>

        <div class="sp-table-wrap">
            <table class="sp-table">
                <thead>
                    <tr>
                        <th>Kode Peminjaman</th>
                        @if($isAdmin)
                            <th>Peminjam</th>
                        @endif
                        <th>Barang</th>
                        <th>Tanggal Pinjam</th>
                        <th>Rencana Kembali</th>
                        <th>Aktual Kembali</th>
                        <th>Kondisi</th>
                        <th>Petugas</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($riwayats as $r)
                        <tr>
                            <td><strong>{{ $r->kode_peminjaman }}</strong></td>

                            @if($isAdmin)
                                <td>{{ $r->nama_peminjam }}</td>
                            @endif

                            <td>
                                <div class="sp-item-name">{{ $r->nama_barang }}</div>
                                <div class="sp-item-code">{{ $r->kode_barang }} · {{ $r->kategori }}</div>
                            </td>

                            <td>{{ \Carbon\Carbon::parse($r->tanggal_pinjam)->format('d-m-Y') }}</td>

                            <td>{{ \Carbon\Carbon::parse($r->tanggal_kembali_rencana)->format('d-m-Y') }}</td>

                            <td>
                                {{ $r->tanggal_kembali_aktual
                                    ? \Carbon\Carbon::parse($r->tanggal_kembali_aktual)->format('d-m-Y H:i')
                                    : '-' }}
                            </td>

                            <td>{{ $r->kondisi_fisik ?: '-' }}</td>

                            <td>{{ $r->nama_verifikator ?: '-' }}</td>

                            <td>
                                <span class="sp-badge {{ $r->status == 'Selesai' ? 'sp-badge-green' : 'sp-badge-red' }}">
                                    {{ $r->status }}
                                </span>
                            </td>
                        </tr>

                        @if($r->catatan_inspeksi)
                            <tr>
                                <td colspan="{{ $isAdmin ? 9 : 8 }}">
                                    <span class="sp-small sp-muted">
                                        Catatan inspeksi: {{ $r->catatan_inspeksi }}
                                    </span>
                                </td>
                            </tr>
                        @endif

                    @empty
                        <tr>
                            <td colspan="{{ $isAdmin ? 9 : 8 }}" class="text-center py-4 sp-muted">
                                Belum ada riwayat peminjaman.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-3">
            {{ $riwayats->links() }}
        </div>

    </div>
</div>
@endsection