@extends('Layout.navbar')

@section('navbar')
@include('Layout.sepak-style')

<div class="sepak-page">

    <div class="sp-page-head">
        <div>
            <div class="sp-eyebrow">Beranda / Dashboard</div>
            <h1 class="sp-title">Dashboard SEPAK</h1>
            <p class="sp-subtitle">Ringkasan inventaris, peminjaman aktif, pengembalian, dan aktivitas pengguna dari database.</p>
        </div>

        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('manajemen-barang.index') }}" class="sp-btn sp-btn-primary">Kelola Barang</a>
            <a href="{{ route('pengembalian-barang.index') }}" class="sp-btn sp-btn-outline">Lihat Pengembalian Barang</a>
        </div>
    </div>

    <div class="sp-stat-grid">
        <div class="sp-card sp-stat">
            <div class="sp-stat-icon">▣</div>
            <div>
                <div class="sp-stat-label">Total Unit Aset</div>
                <div class="sp-stat-value">{{ number_format($stats['total_unit'], 0, ',', '.') }}</div>
                <div class="sp-stat-foot">Dari {{ number_format($stats['total_jenis'], 0, ',', '.') }} jenis barang</div>
            </div>
        </div>

        <div class="sp-card sp-stat">
            <div class="sp-stat-icon">✓</div>
            <div>
                <div class="sp-stat-label">Unit Tersedia</div>
                <div class="sp-stat-value">{{ number_format($stats['tersedia'], 0, ',', '.') }}</div>
                <div class="sp-stat-foot">Siap untuk dipinjam</div>
            </div>
        </div>

        <div class="sp-card sp-stat">
            <div class="sp-stat-icon">↗</div>
            <div>
                <div class="sp-stat-label">Sedang Dipinjam</div>
                <div class="sp-stat-value">{{ number_format($stats['dipinjam'], 0, ',', '.') }}</div>
                <div class="sp-stat-foot">{{ number_format($stats['selesai'], 0, ',', '.') }} transaksi telah kembali</div>
            </div>
        </div>

        <div class="sp-card sp-stat">
            <div class="sp-stat-icon">!</div>
            <div>
                <div class="sp-stat-label">Perlu Tindakan</div>
                <div class="sp-stat-value">{{ number_format($stats['menunggu'] + $stats['terlambat'], 0, ',', '.') }}</div>
                <div class="sp-stat-foot">{{ $stats['menunggu'] }} menunggu · {{ $stats['terlambat'] }} terlambat</div>
            </div>
        </div>
    </div>

    <div class="sp-two-col">

        <div class="d-flex flex-column gap-3">
            <div class="sp-card sp-card-pad">
                <div class="sp-toolbar">
                    <div>
                        <h2 class="sp-card-title">Peminjaman Aktif &amp; Jatuh Tempo</h2>
                        <p class="sp-card-note">Transaksi peminjaman yang sedang berlangsung dari tabel peminjaman.</p>
                    </div>
                    <a href="{{ route('jadwal-pengembalian.index') }}" class="sp-btn sp-btn-outline sp-btn-sm">Lihat Jadwal</a>
                </div>

                <div class="sp-table-wrap">
                    <table class="sp-table">
                        <thead>
                            <tr>
                                <th>Kode</th>
                                <th>Peminjam</th>
                                <th>Barang</th>
                                <th>Jumlah</th>
                                <th>Rencana Kembali</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($peminjamanAktif as $pinjam)
                                @php
                                    $lewatJadwal = $pinjam->tanggal_kembali_rencana
                                        && $pinjam->tanggal_kembali_rencana->lt(now()->startOfDay());
                                    $badgeClass = ($pinjam->status === 'Terlambat' || $lewatJadwal)
                                        ? 'sp-badge-red'
                                        : ($pinjam->status === 'Dipinjam' ? 'sp-badge-blue' : 'sp-badge-green');
                                @endphp
                                <tr>
                                    <td><strong>{{ $pinjam->kode_peminjaman }}</strong></td>
                                    <td>
                                        <div class="sp-item-name">{{ $pinjam->user?->name ?? '-' }}</div>
                                        <div class="sp-item-code">{{ $pinjam->user?->departemen ?: '-' }}</div>
                                    </td>
                                    <td>
                                        <div class="sp-item-name">{{ $pinjam->barang?->nama_barang ?? '-' }}</div>
                                        <div class="sp-item-code">{{ $pinjam->barang?->kode_barang ?? '-' }}</div>
                                    </td>
                                    <td>{{ $pinjam->jumlah }} unit</td>
                                    <td>{{ $pinjam->tanggal_kembali_rencana?->format('d M Y') ?? '-' }}</td>
                                    <td>
                                        <span class="sp-badge {{ $badgeClass }}">
                                            {{ $lewatJadwal && $pinjam->status !== 'Terlambat' ? 'Terlambat' : $pinjam->status }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center py-4 sp-muted">
                                        Tidak ada peminjaman aktif saat ini.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="sp-card sp-card-pad">
                <div class="sp-toolbar">
                    <div>
                        <h2 class="sp-card-title">Barang Terbaru Terdaftar</h2>
                        <p class="sp-card-note">Lima aset terakhir yang masuk ke tabel barangs.</p>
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
                                <th>Kondisi</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($recentBarangs as $barang)
                                @php
                                    $barangBadge = match ($barang->status) {
                                        'Tersedia' => 'sp-badge-green',
                                        'Dalam Penguasaan' => 'sp-badge-blue',
                                        'Sedang Diajukan' => 'sp-badge-yellow',
                                        default => 'sp-badge-red',
                                    };
                                @endphp
                                <tr>
                                    <td><strong>{{ $barang->kode_barang }}</strong></td>
                                    <td>{{ $barang->nama_barang }}</td>
                                    <td>{{ $barang->kategori }}</td>
                                    <td>{{ $barang->jumlah }} unit</td>
                                    <td>{{ $barang->kondisi }}</td>
                                    <td><span class="sp-badge {{ $barangBadge }}">{{ $barang->status }}</span></td>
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

        <div class="d-flex flex-column gap-3">
            <div class="sp-card sp-card-pad">
                <div class="sp-toolbar">
                    <div>
                        <h2 class="sp-card-title">Menunggu Persetujuan</h2>
                        <p class="sp-card-note">Pengajuan terbaru yang perlu ditinjau.</p>
                    </div>
                    <span class="sp-badge sp-badge-yellow">{{ $stats['menunggu'] }}</span>
                </div>

                @forelse ($permohonanMenunggu as $permohonan)
                    <div class="sp-list-row py-2">
                        <div>
                            <div class="sp-item-name">{{ $permohonan->barang?->nama_barang ?? '-' }}</div>
                            <div class="sp-item-code">
                                {{ $permohonan->kode_peminjaman }} · {{ $permohonan->user?->name ?? '-' }} ({{ $permohonan->jumlah }} unit)
                            </div>
                        </div>
                        <span class="sp-badge sp-badge-yellow">{{ $permohonan->status }}</span>
                    </div>
                    <hr class="sp-divider my-2">
                @empty
                    <p class="sp-muted text-center py-3 mb-2">Tidak ada permohonan yang menunggu persetujuan.</p>
                @endforelse

                <a href="{{ route('persetujuan-peminjaman.index') }}" class="sp-btn sp-btn-outline sp-btn-sm w-100 mt-2">
                    Kelola Persetujuan
                </a>
            </div>

            <div class="sp-card sp-card-pad">
                <div class="sp-toolbar">
                    <div>
                        <h2 class="sp-card-title">Pengembalian Terbaru</h2>
                        <p class="sp-card-note">Data verifikasi pengembalian dari tabel pengembalian.</p>
                    </div>
                    <span class="sp-badge sp-badge-blue">{{ $stats['selesai'] }}</span>
                </div>

                @forelse ($pengembalianTerbaru as $kembali)
                    @php
                        $kondisiBadge = match ($kembali->kondisi_fisik) {
                            'Baik' => 'sp-badge-green',
                            'Rusak Ringan' => 'sp-badge-yellow',
                            default => 'sp-badge-red',
                        };
                    @endphp
                    <div class="sp-list-row py-2">
                        <div>
                            <div class="sp-item-name">{{ $kembali->peminjaman?->barang?->nama_barang ?? '-' }}</div>
                            <div class="sp-item-code">
                                {{ $kembali->peminjaman?->kode_peminjaman ?? '-' }}
                                @if ($kembali->nomor_bast)
                                    · {{ $kembali->nomor_bast }}
                                @endif
                                · {{ $kembali->tanggal_kembali_aktual?->format('d M Y') ?? '-' }}
                            </div>
                        </div>
                        <span class="sp-badge {{ $kondisiBadge }}">{{ $kembali->kondisi_fisik }}</span>
                    </div>
                    <hr class="sp-divider my-2">
                @empty
                    <p class="sp-muted text-center py-3 mb-2">Belum ada transaksi pengembalian tercatat.</p>
                @endforelse

                <a href="{{ route('pengembalian-barang.index') }}" class="sp-btn sp-btn-outline sp-btn-sm w-100 mt-2">
                    Lihat Data Pengembalian
                </a>
            </div>

            <div class="sp-card sp-card-pad">
                <h2 class="sp-card-title">Ringkasan Kategori &amp; Pengguna</h2>
                <p class="sp-card-note mb-3">Sebaran unit aset dan akun aktif terdaftar.</p>

                @forelse ($ringkasanKategori as $kat)
                    <div class="sp-info-row">
                        <span>{{ $kat->kategori }} ({{ $kat->total_jenis }} jenis)</span>
                        <strong>{{ number_format($kat->total_unit, 0, ',', '.') }} unit</strong>
                    </div>
                @empty
                    <div class="sp-info-row">
                        <span>Kategori Aset</span>
                        <strong>0 unit</strong>
                    </div>
                @endforelse

                <div class="sp-info-row">
                    <span>Pengguna Aktif (Admin / Karyawan)</span>
                    <strong>{{ $ringkasanPengguna['total'] }} ({{ $ringkasanPengguna['admin'] }} / {{ $ringkasanPengguna['karyawan'] }})</strong>
                </div>
                <div class="sp-info-row">
                    <span>Unit Perlu Pemeriksaan</span>
                    <strong>{{ number_format($stats['perlu_cek'], 0, ',', '.') }} unit</strong>
                </div>
            </div>
        </div>

    </div>

</div>
@endsection
