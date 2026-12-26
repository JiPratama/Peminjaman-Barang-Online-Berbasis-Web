@extends('Layout.navbar')

@section('navbar')
@include('Layout.sepak-style')

<div class="sepak-page">

    <div class="sp-page-head">
        <div>
            <div class="sp-eyebrow">Peminjaman / Laporan</div>
            <h1 class="sp-title">Riwayat Peminjaman</h1>
            <p class="sp-subtitle">Riwayat transaksi peminjaman yang sudah selesai atau ditolak.</p>
        </div>

        <a href="{{ route('riwayat-peminjaman.export', request()->query()) }}" class="sp-btn sp-btn-outline">
            ⬇ Export CSV
        </a>
    </div>

    <div class="sp-stat-grid">
        @foreach ([
            ['Total Riwayat', $stats['total'] ?? 0],
            ['Selesai', $stats['selesai'] ?? 0],
            ['Ditolak', $stats['ditolak'] ?? 0],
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

        <form method="GET" action="{{ route('riwayat-peminjaman.index') }}" class="sp-toolbar-group mb-3">
            <input
                type="search"
                name="search"
                class="sp-input sp-search"
                placeholder="Cari kode, nama barang, atau peminjam..."
                value="{{ request()->query('search') }}">

            <select name="status" class="sp-select" style="width: 190px;" onchange="this.form.submit()">
                <option value="">Semua Riwayat</option>
                <option value="Selesai" @selected(request()->query('status') === 'Selesai')>Selesai</option>
                <option value="Ditolak" @selected(request()->query('status') === 'Ditolak')>Ditolak</option>
            </select>

            <button type="submit" class="sp-btn sp-btn-primary">Cari</button>
            <a href="{{ route('riwayat-peminjaman.index') }}" class="sp-btn sp-btn-outline">Reset</a>
        </form>

        <div class="sp-table-wrap">
            <table class="sp-table">
                <thead>
                    <tr>
                        <th>Kode Peminjaman</th>
                        @if ($isAdmin)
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
                    @forelse ($riwayats as $r)
                        @php
                            $pengembalian = $r->pengembalian;
                        @endphp
                        <tr>
                            <td><strong>{{ $r->kode_peminjaman }}</strong></td>

                            @if ($isAdmin)
                                <td>{{ $r->nama_peminjam ?: ($r->user?->name ?? '-') }}</td>
                            @endif

                            <td>
                                <div class="sp-item-name">{{ $r->barang?->nama_barang ?? '-' }}</div>
                                <div class="sp-item-code">{{ $r->barang?->kode_barang ?? '-' }} · {{ $r->barang?->kategori ?? '-' }}</div>
                            </td>

                            <td>{{ $r->tanggal_pinjam?->format('d-m-Y') ?? '-' }}</td>

                            <td>{{ $r->tanggal_kembali_rencana?->format('d-m-Y') ?? '-' }}</td>

                            <td>
                                {{ $pengembalian?->tanggal_kembali_aktual?->format('d-m-Y H:i') ?? '-' }}
                            </td>

                            <td>{{ $pengembalian?->kondisi_fisik ?: '-' }}</td>

                            <td>{{ $pengembalian?->verifikator?->name ?: '-' }}</td>

                            <td>
                                <span class="sp-badge {{ $r->status === 'Selesai' ? 'sp-badge-green' : 'sp-badge-red' }}">
                                    {{ $r->status }}
                                </span>
                            </td>
                        </tr>

                        @if ($pengembalian?->catatan_inspeksi)
                            <tr>
                                <td colspan="{{ $isAdmin ? 9 : 8 }}">
                                    <span class="sp-small sp-muted">
                                        Catatan inspeksi: {{ $pengembalian->catatan_inspeksi }}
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

        @if ($riwayats->hasPages())
            <div class="mt-3">
                {{ $riwayats->links() }}
            </div>
        @endif

    </div>
</div>
@endsection
