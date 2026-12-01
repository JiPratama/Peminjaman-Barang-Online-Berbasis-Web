@php
    $stats = [
        'total' => \Illuminate\Support\Facades\DB::table('barangs')->sum('jumlah'),
        'tersedia' => \Illuminate\Support\Facades\DB::table('barangs')->where('status', 'Tersedia')->sum('jumlah'),
        'penguasaan' => \Illuminate\Support\Facades\DB::table('barangs')->where('status', 'Dalam Penguasaan')->sum('jumlah'),
        'perlu_cek' => \Illuminate\Support\Facades\DB::table('barangs')
            ->where(function ($q) {
                $q->whereIn('status', ['Tidak Tersedia', 'Sedang Diajukan'])
                  ->orWhere('kondisi', 'Perlu Cek');
            })->sum('jumlah'),
    ];

    $recentBarangs = \Illuminate\Support\Facades\DB::table('barangs')
        ->latest()
        ->limit(5)
        ->get();
@endphp

@extends('Layout.navbar')

@section('navbar')
@include('Layout.sepak-style')

<div class="sepak-page">

    <div class="sp-page-head">
        <div>
            <div class="sp-eyebrow">Beranda / Dashboard</div>
            <h1 class="sp-title">Dashboard SEPAK</h1>
            <p class="sp-subtitle">Ringkasan inventaris dan aktivitas barang kantor.</p>
        </div>

        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('barang.index') }}" class="sp-btn sp-btn-primary">Kelola Barang</a>
            <a href="{{ url('/formulir-peminjaman') }}" class="sp-btn sp-btn-outline">Form Peminjaman</a>
        </div>
    </div>

    <div class="sp-stat-grid">
        @foreach([
            ['▣', 'Total Barang', $stats['total'], 'Seluruh unit terdaftar'],
            ['✓', 'Barang Tersedia', $stats['tersedia'], 'Siap untuk dipinjam'],
            ['↗', 'Dalam Penguasaan', $stats['penguasaan'], 'Sedang digunakan karyawan'],
            ['⚙', 'Perlu Pemeriksaan', $stats['perlu_cek'], 'Perawatan atau tidak tersedia'],
        ] as $item)
            <div class="sp-card sp-stat">
                <div class="sp-stat-icon">{{ $item[0] }}</div>
                <div>
                    <div class="sp-stat-label">{{ $item[1] }}</div>
                    <div class="sp-stat-value">{{ number_format($item[2], 0, ',', '.') }}</div>
                    <div class="sp-stat-foot">{{ $item[3] }}</div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="sp-card sp-card-pad">
        <div class="sp-toolbar">
            <div>
                <h2 class="sp-card-title">Barang Terbaru Terdaftar</h2>
                <p class="sp-card-note">Lima aset terakhir yang masuk ke database.</p>
            </div>
            <a href="{{ route('barang.index') }}" class="sp-btn sp-btn-outline sp-btn-sm">Lihat Semua</a>
        </div>

        <div class="sp-table-wrap">
            <table class="sp-table">
                <thead>
                    <tr>
                        <th>Kode Barang</th>
                        <th>Nama Barang</th>
                        <th>Kategori</th>
                        <th>Jumlah</th>
                        <th>Kondisi</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recentBarangs as $barang)
                        <tr>
                            <td><strong>{{ $barang->kode_barang }}</strong></td>
                            <td>{{ $barang->nama_barang }}</td>
                            <td>{{ $barang->kategori }}</td>
                            <td>{{ $barang->jumlah }} unit</td>
                            <td>{{ $barang->kondisi }}</td>
                            <td><span class="sp-badge sp-badge-blue">{{ $barang->status }}</span></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-4 sp-muted">
                                Belum ada data barang di database.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection