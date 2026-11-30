@extends('Layout.navbar')

@section('navbar')
@include('Layout.sepak-style')

<div class="sepak-page">

    <div class="sp-page-head">
        <div>
            <div class="sp-eyebrow">Transaksi / Pengembalian</div>
            <h1 class="sp-title">Pengembalian Barang</h1>
            <p class="sp-subtitle">Catat pengembalian aset yang sedang dipinjam, periksa kondisi barang, dan kembalikan stok.</p>
        </div>
    </div>

    @if (session('success'))
        <div class="alert alert-success mb-3">{{ session('success') }}</div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger mb-3">
            <strong>Gagal memproses pengembalian:</strong>
            <ul class="mb-0 mt-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="sp-stat-grid">
        <div class="sp-card sp-stat">
            <div class="sp-stat-icon">📦</div>
            <div>
                <div class="sp-stat-label">Sedang Dipinjam</div>
                <div class="sp-stat-value">{{ number_format($stats['aktif'] ?? 0, 0, ',', '.') }}</div>
                <div class="sp-stat-foot">Menunggu dikembalikan</div>
            </div>
        </div>

        <div class="sp-card sp-stat">
            <div class="sp-stat-icon">⚠</div>
            <div>
                <div class="sp-stat-label">Lewat Rencana Kembali</div>
                <div class="sp-stat-value">{{ number_format($stats['jatuh_tempo'] ?? 0, 0, ',', '.') }}</div>
                <div class="sp-stat-foot">Perlu segera ditagih</div>
            </div>
        </div>

        <div class="sp-card sp-stat">
            <div class="sp-stat-icon">↩</div>
            <div>
                <div class="sp-stat-label">Sudah Dikembalikan</div>
                <div class="sp-stat-value">{{ number_format($stats['dikembalikan'] ?? 0, 0, ',', '.') }}</div>
                <div class="sp-stat-foot">Stok sudah kembali</div>
            </div>
        </div>

        <div class="sp-card sp-stat">
            <div class="sp-stat-icon">#</div>
            <div>
                <div class="sp-stat-label">Total Unit Aktif</div>
                <div class="sp-stat-value">{{ number_format($stats['unit_dipinjam'] ?? 0, 0, ',', '.') }}</div>
                <div class="sp-stat-foot">Unit sedang di luar</div>
            </div>
        </div>
    </div>

    <div class="sp-card sp-card-pad">
        <div class="sp-toolbar">
            <div>
                <h2 class="sp-card-title">Daftar Peminjaman Aktif & Riwayat Kembali</h2>
                <p class="sp-card-note">Proses pengembalian untuk item berstatus Disetujui atau saring berdasarkan status.</p>
            </div>

            <form method="GET" action="{{ route('pengembalian-barang.index') }}" class="sp-toolbar-group">
                <input
                    class="sp-input sp-search"
                    type="search"
                    name="search"
                    value="{{ request('search') }}"
                    placeholder="⌕ Cari kode, peminjam, atau barang...">

                <select class="sp-select" name="status" style="width:185px" onchange="this.form.submit()">
                    <option value="">Semua (Aktif & Kembali)</option>
                    <option value="Disetujui" @selected(request('status') === 'Disetujui')>Disetujui (Dipinjam)</option>
                    <option value="Dikembalikan" @selected(request('status') === 'Dikembalikan')>Dikembalikan</option>
                </select>
            </form>
        </div>

        <div class="sp-table-wrap">
            <table class="sp-table">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Peminjam</th>
                        <th>Barang</th>
                        <th>Jumlah</th>
                        <th>Rencana / Aktual Kembali</th>
                        <th>Status & Kondisi</th>
                        <th>Aksi Pengembalian</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($peminjamans as $item)
                        <tr>
                            <td><strong>{{ $item->kode_peminjaman }}</strong></td>
                            <td>
                                <div class="sp-item-name">{{ $item->nama_peminjam }}</div>
                                <div class="sp-item-code">{{ $item->divisi ?: '-' }}</div>
                            </td>
                            <td>
                                <div class="sp-item-name">{{ $item->barang?->nama_barang ?? '-' }}</div>
                                <div class="sp-item-code">Stok barang kini: {{ $item->barang?->jumlah ?? 0 }} Unit</div>
                            </td>
                            <td>{{ $item->jumlah_pinjam }} Unit</td>
                            <td>
                                <div class="sp-item-name">Rencana: {{ $item->tanggal_kembali_rencana?->format('d M Y') ?? '-' }}</div>
                                <div class="sp-item-code">
                                    Aktual: {{ $item->tanggal_kembali_aktual?->format('d M Y') ?? 'Belum kembali' }}
                                </div>
                            </td>
                            <td>
                                @php
                                    $badgeClass = $item->status === 'Dikembalikan' ? 'sp-badge-blue' : 'sp-badge-green';
                                @endphp
                                <span class="sp-badge {{ $badgeClass }}">{{ $item->status }}</span>
                                @if ($item->kondisi_kembali)
                                    <div class="sp-item-code mt-1">Kondisi: {{ $item->kondisi_kembali }}</div>
                                @endif
                                @if ($item->catatan_admin)
                                    <div class="sp-item-code">Catatan: {{ $item->catatan_admin }}</div>
                                @endif
                            </td>
                            <td>
                                @if ($item->status === 'Disetujui')
                                    <form method="POST" action="{{ route('pengembalian-barang.kembalikan', $item) }}" class="d-flex flex-column gap-1">
                                        @csrf
                                        <div class="d-flex gap-1">
                                            <input type="date" name="tanggal_kembali_aktual" class="sp-input" style="width:135px;padding:4px 8px;font-size:12px" value="{{ date('Y-m-d') }}" required>
                                            <select name="kondisi_kembali" class="sp-select" style="width:115px;padding:4px 8px;font-size:12px" required>
                                                <option value="Baik">Baik</option>
                                                <option value="Rusak Ringan">Rusak Ringan</option>
                                                <option value="Rusak Berat">Rusak Berat</option>
                                            </select>
                                        </div>
                                        <div class="d-flex gap-1">
                                            <input type="text" name="catatan_admin" class="sp-input" style="width:150px;padding:4px 8px;font-size:12px" placeholder="Catatan kembali...">
                                            <button type="submit" class="sp-btn sp-btn-primary" style="padding:4px 10px;font-size:12px">Kembalikan</button>
                                        </div>
                                    </form>
                                @else
                                    <span class="sp-muted sp-small">Selesai</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-4 sp-muted">
                                Belum ada peminjaman aktif maupun riwayat pengembalian.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($peminjamans->hasPages())
            <div class="mt-3">
                {{ $peminjamans->links() }}
            </div>
        @endif
    </div>

</div>
@endsection