@extends('Layout.navbar-karyawan')

@section('navbar')
@include('Layout.sepak-style')

<div class="sepak-page">
    <div class="sp-page-head">
        <div>
            <div class="sp-eyebrow">Karyawan / Katalog Barang</div>
            <h1 class="sp-title">Katalog Inventaris</h1>
            <p class="sp-subtitle">Cek ketersediaan stok barang sebelum mengajukan peminjaman.</p>
        </div>

        <a href="{{ route('formulir-peminjaman.index') }}" class="sp-btn sp-btn-primary">
            + Ajukan Peminjaman
        </a>
    </div>

    <div class="sp-stat-grid">
        <div class="sp-card sp-stat">
            <div class="sp-stat-icon">▣</div>
            <div>
                <div class="sp-stat-label">Jenis Barang</div>
                <div class="sp-stat-value">{{ number_format($stats['total_jenis'] ?? 0, 0, ',', '.') }}</div>
                <div class="sp-stat-foot">Terdaftar di inventaris</div>
            </div>
        </div>
        <div class="sp-card sp-stat">
            <div class="sp-stat-icon">✓</div>
            <div>
                <div class="sp-stat-label">Unit Tersedia</div>
                <div class="sp-stat-value">{{ number_format($stats['tersedia'] ?? 0, 0, ',', '.') }}</div>
                <div class="sp-stat-foot">Siap untuk dipinjam</div>
            </div>
        </div>
        <div class="sp-card sp-stat">
            <div class="sp-stat-icon">↗</div>
            <div>
                <div class="sp-stat-label">Dalam Penguasaan</div>
                <div class="sp-stat-value">{{ number_format($stats['dipinjam'] ?? 0, 0, ',', '.') }}</div>
                <div class="sp-stat-foot">Sedang digunakan</div>
            </div>
        </div>
    </div>

    <div class="sp-card sp-card-pad">
        <form method="GET" action="{{ route('katalog-barang.index') }}" class="sp-toolbar mb-3">
            <div class="sp-toolbar-group">
                <input
                    type="search"
                    name="search"
                    class="sp-input sp-search"
                    placeholder="Cari nama, kode, atau deskripsi..."
                    value="{{ request()->query('search') }}">

                <select name="kategori" class="sp-select" style="width: 190px;" onchange="this.form.submit()">
                    <option value="">Semua Kategori</option>
                    @foreach ($kategoriList as $kat)
                        <option value="{{ $kat }}" @selected(request()->query('kategori') === $kat)>{{ $kat }}</option>
                    @endforeach
                </select>

                <label class="d-flex align-items-center gap-2 sp-small mb-0 px-2">
                    <input type="checkbox" name="tersedia_saja" value="1" @checked(request()->boolean('tersedia_saja')) onchange="this.form.submit()">
                    <span>Hanya yang tersedia</span>
                </label>

                <button type="submit" class="sp-btn sp-btn-primary">Cari</button>
                <a href="{{ route('katalog-barang.index') }}" class="sp-btn sp-btn-outline">Reset</a>
            </div>
        </form>

        <div class="sp-table-wrap">
            <table class="sp-table">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Nama Barang</th>
                        <th>Kategori</th>
                        <th>Stok Tersedia</th>
                        <th>Kondisi</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($barangs as $barang)
                        @php
                            $bisaDipinjam = $barang->status === 'Tersedia' && $barang->jumlah > 0;
                            $statusBadge = match ($barang->status) {
                                'Tersedia' => 'sp-badge-green',
                                'Dalam Penguasaan' => 'sp-badge-blue',
                                'Sedang Diajukan' => 'sp-badge-yellow',
                                default => 'sp-badge-red',
                            };
                        @endphp
                        <tr>
                            <td><strong>{{ $barang->kode_barang }}</strong></td>
                            <td>
                                <div class="sp-item-name">{{ $barang->nama_barang }}</div>
                                <div class="sp-item-code">{{ $barang->deskripsi ?: ($barang->nomor_seri ? 'SN: ' . $barang->nomor_seri : '-') }}</div>
                            </td>
                            <td>{{ $barang->kategori }}</td>
                            <td>{{ $barang->jumlah }} unit</td>
                            <td>{{ $barang->kondisi }}</td>
                            <td><span class="sp-badge {{ $statusBadge }}">{{ $barang->status }}</span></td>
                            <td>
                                @if ($bisaDipinjam)
                                    <a href="{{ route('formulir-peminjaman.index', ['barang_id' => $barang->id]) }}" class="sp-btn sp-btn-primary sp-btn-sm">
                                        Pinjam
                                    </a>
                                @else
                                    <span class="sp-small sp-muted">Tidak tersedia</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-4 sp-muted">
                                Tidak ada barang yang sesuai dengan pencarian.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($barangs->hasPages())
            <div class="mt-3">
                {{ $barangs->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
