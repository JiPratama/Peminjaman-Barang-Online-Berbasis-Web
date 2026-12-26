@extends('Layout.navbar-karyawan')

@section('navbar')
@include('Layout.sepak-style')

<div class="sepak-page">

    <div class="sp-page-head">
        <div>
            <div class="sp-eyebrow">Peminjaman / Permohonan</div>
            <h1 class="sp-title">Permohonan Saya</h1>
            <p class="sp-subtitle">Daftar pengajuan peminjaman Anda beserta status persetujuannya.</p>
        </div>

        <a href="{{ route('formulir-peminjaman.index') }}" class="sp-btn sp-btn-primary">
            + Ajukan Peminjaman
        </a>
    </div>

    @if (session('success'))
        <div class="alert alert-success mb-3">{{ session('success') }}</div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger mb-3">{{ session('error') }}</div>
    @endif

    <div class="sp-stat-grid">
        @foreach ([
            ['Menunggu Persetujuan', $stats['menunggu'] ?? 0],
            ['Disetujui / Dipinjam', $stats['disetujui'] ?? 0],
            ['Selesai', $stats['selesai'] ?? 0],
            ['Total Permohonan', $stats['total'] ?? 0],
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

        <form method="GET" action="{{ route('permohonan.index') }}" class="sp-toolbar-group mb-3">
            <input
                type="search"
                name="search"
                class="sp-input sp-search"
                placeholder="Cari kode, peminjam, atau nama barang..."
                value="{{ request()->query('search') }}">

            <select name="status" class="sp-select" style="width: 190px;" onchange="this.form.submit()">
                <option value="">Semua Status</option>
                @foreach (['Menunggu', 'Disetujui', 'Dipinjam', 'Ditolak', 'Selesai', 'Terlambat'] as $status)
                    <option value="{{ $status }}" @selected(request()->query('status') === $status)>
                        {{ $status }}
                    </option>
                @endforeach
            </select>

            <button type="submit" class="sp-btn sp-btn-primary">Cari</button>
            <a href="{{ route('permohonan.index') }}" class="sp-btn sp-btn-outline">Reset</a>
        </form>

        <div class="sp-table-wrap">
            <table class="sp-table">
                <thead>
                    <tr>
                        <th>Kode Permohonan</th>
                        <th>Peminjam</th>
                        <th>Nama Barang</th>
                        <th>Jumlah</th>
                        <th>Tanggal Pinjam</th>
                        <th>Rencana Kembali</th>
                        <th>Keperluan</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($peminjamans as $p)
                        @php
                            $badge = match ($p->status) {
                                'Disetujui', 'Dipinjam' => 'sp-badge-green',
                                'Selesai' => 'sp-badge-blue',
                                'Menunggu' => 'sp-badge-yellow',
                                'Terlambat', 'Ditolak' => 'sp-badge-red',
                                default => 'sp-badge-gray',
                            };
                        @endphp

                        <tr>
                            <td><strong>{{ $p->kode_peminjaman }}</strong></td>
                            <td>
                                <div class="sp-item-name">{{ $p->nama_peminjam ?: (auth()->user()?->name ?? '-') }}</div>
                                <div class="sp-item-code">
                                    {{ $p->departemen ?: (auth()->user()?->departemen ?: '-') }}
                                    @if (!empty($p->kontak))
                                        · {{ $p->kontak }}
                                    @endif
                                </div>
                            </td>
                            <td>
                                <div class="sp-item-name">{{ $p->barang?->nama_barang ?? '-' }}</div>
                                <div class="sp-item-code">{{ $p->barang?->kode_barang ?? '-' }} · {{ $p->barang?->kategori ?? '-' }}</div>
                            </td>
                            <td>{{ $p->jumlah }} unit</td>
                            <td>{{ $p->tanggal_pinjam?->format('d M Y') ?? '-' }}</td>
                            <td>{{ $p->tanggal_kembali_rencana?->format('d M Y') ?? '-' }}</td>
                            <td>
                                <div>{{ \Illuminate\Support\Str::limit($p->keperluan, 45) }}</div>
                                @if (!empty($p->catatan_admin))
                                    <div class="sp-item-code">Catatan: {{ $p->catatan_admin }}</div>
                                @endif
                            </td>
                            <td><span class="sp-badge {{ $badge }}">{{ $p->status }}</span></td>
                            <td>
                                @if ($p->status === 'Menunggu')
                                    <form method="POST"
                                          action="{{ route('permohonan.batalkan', $p) }}"
                                          onsubmit="return confirm('Yakin ingin membatalkan permohonan {{ $p->kode_peminjaman }}?')">
                                        @csrf
                                        <button type="submit" class="sp-btn sp-btn-danger sp-btn-sm">
                                            Batalkan
                                        </button>
                                    </form>
                                @else
                                    <span class="sp-small sp-muted">-</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center py-4 sp-muted">
                                Belum ada permohonan peminjaman.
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
