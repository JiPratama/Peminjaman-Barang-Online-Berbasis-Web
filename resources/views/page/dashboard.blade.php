@extends('Layout.navbar')

@section('navbar')
@include('Layout.sepak-style')

<div class="sepak-page">

    <div class="sp-page-head">
        <div>
            <div class="sp-eyebrow">Beranda / Dashboard</div>
            <h1 class="sp-title">Dashboard SEPAK</h1>
            <p class="sp-subtitle">Selamat datang di SEPAK. Ringkasan ketersediaan aset dan aktivitas inventaris kantor.</p>
        </div>

        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('manajemen-barang.index') }}" class="sp-btn sp-btn-primary">Kelola Barang</a>
            <a href="{{ url('/formulir-peminjaman') }}" class="sp-btn sp-btn-outline">Form Peminjaman</a>
        </div>
    </div>

    <!-- Statistik Ringkasan -->
    <div class="sp-stat-grid">
        <div class="sp-card sp-stat">
            <div class="sp-stat-icon">▣</div>
            <div>
                <div class="sp-stat-label">Total Barang</div>
                <div class="sp-stat-value">{{ number_format($stats['total'] ?? 0, 0, ',', '.') }}</div>
                <div class="sp-stat-foot">Seluruh unit terdaftar</div>
            </div>
        </div>

        <div class="sp-card sp-stat">
            <div class="sp-stat-icon">✓</div>
            <div>
                <div class="sp-stat-label">Barang Tersedia</div>
                <div class="sp-stat-value">{{ number_format($stats['tersedia'] ?? 0, 0, ',', '.') }}</div>
                <div class="sp-stat-foot">Siap untuk dipinjam</div>
            </div>
        </div>

        <div class="sp-card sp-stat">
            <div class="sp-stat-icon">↗</div>
            <div>
                <div class="sp-stat-label">Dalam Penguasaan</div>
                <div class="sp-stat-value">{{ number_format($stats['penguasaan'] ?? 0, 0, ',', '.') }}</div>
                <div class="sp-stat-foot">Sedang digunakan karyawan</div>
            </div>
        </div>

        <div class="sp-card sp-stat">
            <div class="sp-stat-icon">⚙</div>
            <div>
                <div class="sp-stat-label">Perlu Pemeriksaan</div>
                <div class="sp-stat-value">{{ number_format($stats['perlu_cek'] ?? 0, 0, ',', '.') }}</div>
                <div class="sp-stat-foot">Perawatan atau tidak tersedia</div>
            </div>
        </div>
    </div>

    <!-- Barang Terbaru -->
    <div class="sp-card sp-card-pad">
        <div class="sp-toolbar">
            <div>
                <h2 class="sp-card-title">Barang Terbaru Terdaftar</h2>
                <p class="sp-card-note">5 aset terakhir yang ditambahkan ke sistem inventaris.</p>
            </div>
            <a href="{{ route('manajemen-barang.index') }}" class="sp-btn sp-btn-outline sp-btn-sm">Lihat Semua</a>
        </div>

        <div class="sp-table-wrap">
            <table class="sp-table">
                <thead>
                    <tr>
                        <th>Kode Barang</th>
                        <th>Nama Barang</th>
                        <th>Kategori</th>
                        <th>Jumlah</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($recentBarangs as $barang)
                        <tr>
                            <td><strong>{{ $barang->kode_barang }}</strong></td>
                            <td>{{ $barang->nama_barang }}</td>
                            <td>{{ $barang->kategori }}</td>
                            <td>{{ $barang->jumlah }} Unit</td>
                            <td>{{ $barang->status }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-4 sp-muted">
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