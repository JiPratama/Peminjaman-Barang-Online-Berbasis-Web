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
        'total' => (clone $base)->count(),
        'hari_ini' => (clone $base)
            ->whereDate('tanggal_kembali_rencana', today())
            ->count(),
        'akan_datang' => (clone $base)
            ->whereBetween('tanggal_kembali_rencana', [
                today()->addDay()->toDateString(),
                today()->addDays(7)->toDateString()
            ])
            ->count(),
        'terlambat' => (clone $base)
            ->where('status', 'Terlambat')
            ->count(),
    ];

    $jadwals = $db::table('peminjaman as p')
        ->join('users as u', 'u.id', '=', 'p.user_id')
        ->join('barangs as b', 'b.id', '=', 'p.barang_id')
        ->whereIn('p.status', ['Disetujui', 'Dipinjam', 'Terlambat'])
        ->when(!$isAdmin, fn($q) => $q->where('p.user_id', auth()->id()))
        ->select(
            'p.*',
            'u.name as nama_peminjam',
            'b.nama_barang',
            'b.kode_barang'
        )
        ->orderBy('p.tanggal_kembali_rencana')
        ->get();
@endphp

@section('navbar')
@include('Layout.sepak-style')

<div class="sepak-page">

    <div class="sp-page-head">
        <div>
            <div class="sp-eyebrow">Inventaris / Jadwal</div>
            <h1 class="sp-title">Jadwal Pengembalian</h1>
            <p class="sp-subtitle">Pantau seluruh tenggat pengembalian barang.</p>
        </div>
    </div>

    <div class="sp-stat-grid">
        @foreach([
            ['Total Jadwal Aktif', $stats['total']],
            ['Jatuh Tempo Hari Ini', $stats['hari_ini']],
            ['Akan Jatuh Tempo 7 Hari', $stats['akan_datang']],
            ['Terlambat', $stats['terlambat']],
        ] as $item)
            <div class="sp-card sp-stat">
                <div>
                    <div class="sp-stat-label">{{ $item[0] }}</div>
                    <div class="sp-stat-value">{{ $item[1] }}</div>
                    <div class="sp-stat-foot">Berdasarkan database</div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="sp-card sp-card-pad">

        <div class="sp-toolbar">
            <div>
                <h2 class="sp-card-title">Daftar Jadwal Pengembalian</h2>
                <p class="sp-card-note">Diurutkan berdasarkan tanggal pengembalian terdekat.</p>
            </div>
        </div>

        <div class="sp-table-wrap">
            <table class="sp-table">
                <thead>
                    <tr>
                        <th>Kode Peminjaman</th>
                        @if($isAdmin)
                            <th>Nama Peminjam</th>
                        @endif
                        <th>Nama Barang</th>
                        <th>Jumlah</th>
                        <th>Tanggal Pinjam</th>
                        <th>Tanggal Kembali</th>
                        <th>Sisa Waktu</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($jadwals as $jadwal)
                        @php
                            $tanggalKembali = \Carbon\Carbon::parse($jadwal->tanggal_kembali_rencana);
                            $sisaHari = now()->startOfDay()->diffInDays($tanggalKembali, false);
                        @endphp

                        <tr>
                            <td><strong>{{ $jadwal->kode_peminjaman }}</strong></td>

                            @if($isAdmin)
                                <td>{{ $jadwal->nama_peminjam }}</td>
                            @endif

                            <td>
                                <div class="sp-item-name">{{ $jadwal->nama_barang }}</div>
                                <div class="sp-item-code">{{ $jadwal->kode_barang }}</div>
                            </td>

                            <td>{{ $jadwal->jumlah }} unit</td>

                            <td>{{ \Carbon\Carbon::parse($jadwal->tanggal_pinjam)->format('d-m-Y') }}</td>

                            <td>{{ $tanggalKembali->format('d-m-Y') }}</td>

                            <td>
                                @if($sisaHari < 0)
                                    <span class="sp-badge sp-badge-red">Terlambat {{ abs($sisaHari) }} hari</span>
                                @elseif($sisaHari == 0)
                                    <span class="sp-badge sp-badge-yellow">Hari ini</span>
                                @else
                                    <span class="sp-badge sp-badge-blue">{{ $sisaHari }} hari lagi</span>
                                @endif
                            </td>

                            <td>{{ $jadwal->status }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $isAdmin ? 8 : 7 }}" class="text-center py-4 sp-muted">
                                Belum ada jadwal pengembalian aktif.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

    </div>
</div>
@endsection