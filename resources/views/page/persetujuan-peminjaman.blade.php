@extends('Layout.navbar')

@section('navbar')
@include('Layout.sepak-style')

<div class="sepak-page">

    <div class="sp-page-head">
        <div>
            <div class="sp-eyebrow">Transaksi / Persetujuan</div>
            <h1 class="sp-title">Persetujuan Peminjaman</h1>
            <p class="sp-subtitle">Tinjau pengajuan pinjam barang, setujui atau tolak, dan pantau ketersediaan stok.</p>
        </div>
    </div>

    @if (session('success'))
        <div class="alert alert-success mb-3">{{ session('success') }}</div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger mb-3">
            <strong>Gagal memproses persetujuan:</strong>
            <ul class="mb-0 mt-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="sp-stat-grid">
        <div class="sp-card sp-stat">
            <div class="sp-stat-icon">⏳</div>
            <div>
                <div class="sp-stat-label">Menunggu Persetujuan</div>
                <div class="sp-stat-value">{{ number_format($stats['menunggu'] ?? 0, 0, ',', '.') }}</div>
                <div class="sp-stat-foot">Perlu tindakan admin</div>
            </div>
        </div>

        <div class="sp-card sp-stat">
            <div class="sp-stat-icon">✓</div>
            <div>
                <div class="sp-stat-label">Disetujui</div>
                <div class="sp-stat-value">{{ number_format($stats['disetujui'] ?? 0, 0, ',', '.') }}</div>
                <div class="sp-stat-foot">Stok sudah terpotong</div>
            </div>
        </div>

        <div class="sp-card sp-stat">
            <div class="sp-stat-icon">✕</div>
            <div>
                <div class="sp-stat-label">Ditolak</div>
                <div class="sp-stat-value">{{ number_format($stats['ditolak'] ?? 0, 0, ',', '.') }}</div>
                <div class="sp-stat-foot">Tidak diproses pinjam</div>
            </div>
        </div>

        <div class="sp-card sp-stat">
            <div class="sp-stat-icon">↩</div>
            <div>
                <div class="sp-stat-label">Dikembalikan</div>
                <div class="sp-stat-value">{{ number_format($stats['dikembalikan'] ?? 0, 0, ',', '.') }}</div>
                <div class="sp-stat-foot">Sudah selesai</div>
            </div>
        </div>
    </div>

    <div class="sp-card sp-card-pad">
        <div class="sp-toolbar">
            <div>
                <h2 class="sp-card-title">Daftar Pengajuan untuk Ditinjau</h2>
                <p class="sp-card-note">Cari berdasarkan kode, peminjam, atau nama barang dan filter berdasarkan status.</p>
            </div>

            <form method="GET" action="{{ route('persetujuan-peminjaman.index') }}" class="sp-toolbar-group">
                <input
                    class="sp-input sp-search"
                    type="search"
                    name="search"
                    value="{{ request('search') }}"
                    placeholder="⌕ Cari kode, peminjam, atau barang...">

                <select class="sp-select" name="status" style="width:190px" onchange="this.form.submit()">
                    <option value="">Semua Status</option>
                    <option value="Menunggu Persetujuan" @selected(request('status') === 'Menunggu Persetujuan')>Menunggu Persetujuan</option>
                    <option value="Disetujui" @selected(request('status') === 'Disetujui')>Disetujui</option>
                    <option value="Ditolak" @selected(request('status') === 'Ditolak')>Ditolak</option>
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
                        <th>Barang & Stok</th>
                        <th>Jumlah</th>
                        <th>Jadwal</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($peminjamans as $item)
                        <tr>
                            <td><strong>{{ $item->kode_peminjaman }}</strong></td>
                            <td>
                                <div class="sp-item-name">{{ $item->nama_peminjam }}</div>
                                <div class="sp-item-code">{{ $item->divisi ?: '-' }} {{ $item->kontak ? '• ' . $item->kontak : '' }}</div>
                            </td>
                            <td>
                                <div class="sp-item-name">{{ $item->barang?->nama_barang ?? '-' }}</div>
                                <div class="sp-item-code">Stok saat ini: {{ $item->barang?->jumlah ?? 0 }} Unit</div>
                            </td>
                            <td>{{ $item->jumlah_pinjam }} Unit</td>
                            <td>
                                <div class="sp-item-name">{{ $item->tanggal_pinjam?->format('d M Y') ?? '-' }}</div>
                                <div class="sp-item-code">Kembali: {{ $item->tanggal_kembali_rencana?->format('d M Y') ?? '-' }}</div>
                            </td>
                            <td>
                                @php
                                    $badgeClass = match ($item->status) {
                                        'Disetujui' => 'sp-badge-green',
                                        'Menunggu Persetujuan' => 'sp-badge-yellow',
                                        'Dikembalikan' => 'sp-badge-blue',
                                        default => 'sp-badge-red',
                                    };
                                @endphp
                                <span class="sp-badge {{ $badgeClass }}">{{ $item->status }}</span>
                                @if ($item->catatan_admin)
                                    <div class="sp-item-code mt-1">Catatan: {{ $item->catatan_admin }}</div>
                                @endif
                            </td>
                            <td>
                                @if ($item->status === 'Menunggu Persetujuan')
                                    <div class="d-flex flex-column gap-1">
                                        <form method="POST" action="{{ route('persetujuan-peminjaman.setujui', $item) }}" class="d-flex gap-1">
                                            @csrf
                                            <input type="text" name="catatan_admin" class="sp-input" style="width:130px;padding:4px 8px;font-size:12px" placeholder="Catatan...">
                                            <button type="submit" class="sp-btn sp-btn-primary" style="padding:4px 10px;font-size:12px">Setujui</button>
                                        </form>

                                        <form method="POST" action="{{ route('persetujuan-peminjaman.tolak', $item) }}" class="d-flex gap-1">
                                            @csrf
                                            <input type="text" name="catatan_admin" class="sp-input" style="width:130px;padding:4px 8px;font-size:12px" placeholder="Alasan tolak...">
                                            <button type="submit" class="sp-btn sp-btn-outline" style="padding:4px 10px;font-size:12px">Tolak</button>
                                        </form>
                                    </div>
                                @else
                                    <span class="sp-muted sp-small">Sudah diproses</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-4 sp-muted">
                                Belum ada data pengajuan peminjaman.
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