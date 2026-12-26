@extends('Layout.navbar-admin')

@section('navbar')
@include('Layout.sepak-style')

<div class="sepak-page">

    <div class="sp-page-head">
        <div>
            <div class="sp-eyebrow">Dashboard Admin / Pengembalian</div>
            <h1 class="sp-title">Pengembalian Barang</h1>
            <p class="sp-subtitle">Pantau informasi barang yang telah dikembalikan, hasil inspeksi kondisi, dan proses pengembalian aset aktif.</p>
        </div>

        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('dashboard') }}" class="sp-btn sp-btn-outline">← Kembali ke Dashboard</a>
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
            <div class="sp-stat-icon">↩</div>
            <div>
                <div class="sp-stat-label">Telah Dikembalikan</div>
                <div class="sp-stat-value">{{ number_format($stats['total_dikembalikan'] ?? 0, 0, ',', '.') }}</div>
                <div class="sp-stat-foot">Total transaksi pengembalian</div>
            </div>
        </div>

        <div class="sp-card sp-stat">
            <div class="sp-stat-icon">✓</div>
            <div>
                <div class="sp-stat-label">Kondisi Baik</div>
                <div class="sp-stat-value">{{ number_format($stats['kondisi_baik'] ?? 0, 0, ',', '.') }}</div>
                <div class="sp-stat-foot">Aset kembali tanpa kendala</div>
            </div>
        </div>

        <div class="sp-card sp-stat">
            <div class="sp-stat-icon">!</div>
            <div>
                <div class="sp-stat-label">Perlu Tindak Lanjut</div>
                <div class="sp-stat-value">{{ number_format($stats['perlu_perhatian'] ?? 0, 0, ',', '.') }}</div>
                <div class="sp-stat-foot">Rusak, hilang, atau aksesoris kurang</div>
            </div>
        </div>

        <div class="sp-card sp-stat">
            <div class="sp-stat-icon">◷</div>
            <div>
                <div class="sp-stat-label">Sedang Dipinjam</div>
                <div class="sp-stat-value">{{ number_format($stats['sedang_dipinjam'] ?? 0, 0, ',', '.') }}</div>
                <div class="sp-stat-foot">Menunggu pengembalian</div>
            </div>
        </div>
    </div>

    <div class="sp-card sp-card-pad mb-4">
        <div class="sp-toolbar">
            <div>
                <h2 class="sp-card-title">Daftar Barang yang Telah Dikembalikan</h2>
                <p class="sp-card-note">Riwayat lengkap barang kembali beserta waktu pengembalian, kondisi fisik, BAST, dan petugas verifikator.</p>
            </div>
        </div>

        <form method="GET" action="{{ route('pengembalian-barang.index') }}" class="sp-toolbar-group mb-3">
            <input
                class="sp-input sp-search"
                type="search"
                name="search"
                value="{{ request('search') }}"
                placeholder="Cari kode, BAST, peminjam, atau barang...">

            <select class="sp-select" name="kondisi" style="width:170px">
                <option value="">Semua Kondisi</option>
                @foreach (['Baik', 'Rusak Ringan', 'Rusak Berat', 'Hilang'] as $kondisi)
                    <option value="{{ $kondisi }}" @selected(request('kondisi') === $kondisi)>{{ $kondisi }}</option>
                @endforeach
            </select>

            <select class="sp-select" name="aksesoris" style="width:170px">
                <option value="">Semua Aksesoris</option>
                <option value="lengkap" @selected(request('aksesoris') === 'lengkap')>Aksesoris Lengkap</option>
                <option value="tidak_lengkap" @selected(request('aksesoris') === 'tidak_lengkap')>Aksesoris Kurang</option>
            </select>

            <input
                type="date"
                name="dari_tanggal"
                class="sp-input"
                style="width:150px"
                value="{{ request('dari_tanggal') }}"
                title="Dari tanggal kembali">

            <input
                type="date"
                name="sampai_tanggal"
                class="sp-input"
                style="width:150px"
                value="{{ request('sampai_tanggal') }}"
                title="Sampai tanggal kembali">

            <button type="submit" class="sp-btn sp-btn-primary">Filter</button>
            <a href="{{ route('pengembalian-barang.index') }}" class="sp-btn sp-btn-outline">Reset</a>
        </form>

        <div class="sp-table-wrap">
            <table class="sp-table">
                <thead>
                    <tr>
                        <th>Kode &amp; BAST</th>
                        <th>Barang</th>
                        <th>Peminjam</th>
                        <th>Waktu Peminjaman &amp; Kembali</th>
                        <th>Kondisi &amp; Aksesoris</th>
                        <th>Verifikator &amp; Catatan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($pengembalians as $pengembalian)
                        @php
                            $peminjaman = $pengembalian->peminjaman;
                            $barang = $peminjaman?->barang;
                            $peminjam = $peminjaman?->user;
                            $verifikator = $pengembalian->verifikator;

                            $rencana = $peminjaman?->tanggal_kembali_rencana?->copy()->endOfDay();
                            $aktual = $pengembalian->tanggal_kembali_aktual;
                            $terlambatHari = ($rencana && $aktual && $aktual->gt($rencana))
                                ? (int) $rencana->copy()->startOfDay()->diffInDays($aktual->copy()->startOfDay())
                                : 0;

                            $kondisiBadge = match ($pengembalian->kondisi_fisik) {
                                'Baik' => 'sp-badge-green',
                                'Rusak Ringan' => 'sp-badge-yellow',
                                default => 'sp-badge-red',
                            };
                        @endphp
                        <tr>
                            <td>
                                <strong>{{ $peminjaman?->kode_peminjaman ?? '-' }}</strong>
                                <div class="sp-item-code">BAST: {{ $pengembalian->nomor_bast ?: '-' }}</div>
                            </td>
                            <td>
                                <div class="sp-item-name">{{ $barang?->nama_barang ?? '-' }}</div>
                                <div class="sp-item-code">
                                    {{ $barang?->kode_barang ?? '-' }}
                                    · {{ $peminjaman?->jumlah ?? 1 }} unit
                                    @if ($barang?->nomor_seri)
                                        · SN: {{ $barang->nomor_seri }}
                                    @endif
                                </div>
                            </td>
                            <td>
                                <div class="sp-item-name">{{ $peminjam?->name ?? '-' }}</div>
                                <div class="sp-item-code">
                                    {{ $peminjam?->departemen ?: '-' }}
                                    @if ($peminjam?->nip)
                                        · {{ $peminjam->nip }}
                                    @endif
                                </div>
                            </td>
                            <td>
                                <div class="sp-item-name">
                                    Kembali: {{ $aktual ? $aktual->format('d M Y, H:i') : '-' }}
                                </div>
                                <div class="sp-item-code">
                                    Pinjam: {{ $peminjaman?->tanggal_pinjam?->format('d M Y') ?? '-' }}
                                    · Rencana: {{ $peminjaman?->tanggal_kembali_rencana?->format('d M Y') ?? '-' }}
                                </div>
                                <div class="mt-1">
                                    @if ($terlambatHari > 0)
                                        <span class="sp-badge sp-badge-red">Terlambat {{ $terlambatHari }} hari</span>
                                    @else
                                        <span class="sp-badge sp-badge-blue">Tepat Waktu</span>
                                    @endif
                                </div>
                            </td>
                            <td>
                                <span class="sp-badge {{ $kondisiBadge }}">{{ $pengembalian->kondisi_fisik }}</span>
                                <div class="mt-1">
                                    <span class="sp-badge {{ $pengembalian->aksesoris_lengkap ? 'sp-badge-green' : 'sp-badge-yellow' }}">
                                        {{ $pengembalian->aksesoris_lengkap ? 'Aksesoris Lengkap' : 'Aksesoris Kurang' }}
                                    </span>
                                </div>
                            </td>
                            <td>
                                <div class="sp-item-name">{{ $verifikator?->name ?? '-' }}</div>
                                <div class="sp-item-code">
                                    {{ $pengembalian->catatan_inspeksi ?: 'Tidak ada catatan inspeksi.' }}
                                </div>
                                <div class="mt-2">
                                    <a href="{{ route('pengembalian-barang.bast', $pengembalian) }}"
                                       target="_blank"
                                       class="sp-btn sp-btn-outline sp-btn-sm">
                                        🖨 Cetak BAST
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-4 sp-muted">
                                Belum ada data barang yang telah dikembalikan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($pengembalians->hasPages())
            <div class="mt-3">
                {{ $pengembalians->links() }}
            </div>
        @endif
    </div>

    <div class="sp-card sp-card-pad">
        <div class="sp-toolbar">
            <div>
                <h2 class="sp-card-title">Peminjaman Aktif Menunggu Pengembalian</h2>
                <p class="sp-card-note">Catat verifikasi barang yang dikembalikan oleh peminjam untuk memperbarui stok inventaris.</p>
            </div>
        </div>

        <div class="sp-table-wrap">
            <table class="sp-table">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Barang</th>
                        <th>Peminjam</th>
                        <th>Jumlah</th>
                        <th>Rencana Kembali</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($peminjamanAktif as $item)
                        @php
                            $statusBadge = match ($item->status) {
                                'Terlambat' => 'sp-badge-red',
                                'Dipinjam' => 'sp-badge-blue',
                                default => 'sp-badge-green',
                            };
                        @endphp
                        <tr>
                            <td><strong>{{ $item->kode_peminjaman }}</strong></td>
                            <td>
                                <div class="sp-item-name">{{ $item->barang?->nama_barang ?? '-' }}</div>
                                <div class="sp-item-code">{{ $item->barang?->kode_barang ?? '-' }}</div>
                            </td>
                            <td>
                                <div class="sp-item-name">{{ $item->user?->name ?? '-' }}</div>
                                <div class="sp-item-code">{{ $item->user?->departemen ?: '-' }}</div>
                            </td>
                            <td>{{ $item->jumlah }} unit</td>
                            <td>
                                <div class="sp-item-name">{{ $item->tanggal_kembali_rencana?->format('d M Y') ?? '-' }}</div>
                                <div class="sp-item-code">Pinjam: {{ $item->tanggal_pinjam?->format('d M Y') ?? '-' }}</div>
                            </td>
                            <td><span class="sp-badge {{ $statusBadge }}">{{ $item->status }}</span></td>
                            <td>
                                <button
                                    type="button"
                                    class="sp-btn sp-btn-primary sp-btn-sm"
                                    data-bs-toggle="modal"
                                    data-bs-target="#modalPengembalian{{ $item->id }}">
                                    Verifikasi Kembali
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-4 sp-muted">
                                Tidak ada peminjaman aktif yang sedang menunggu pengembalian.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>

@foreach ($peminjamanAktif as $item)
    <div class="modal fade" id="modalPengembalian{{ $item->id }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form method="POST" action="{{ route('pengembalian-barang.kembalikan', $item) }}">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title fw-bold">Verifikasi Pengembalian — {{ $item->kode_peminjaman }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3 p-2 rounded bg-light small">
                            <div><strong>Barang:</strong> {{ $item->barang?->nama_barang ?? '-' }} ({{ $item->jumlah }} unit)</div>
                            <div><strong>Peminjam:</strong> {{ $item->user?->name ?? '-' }}</div>
                        </div>

                        <div class="sp-field">
                            <label class="sp-label" for="tanggal_kembali_aktual_{{ $item->id }}">Tanggal &amp; Waktu Kembali Aktual</label>
                            <input
                                id="tanggal_kembali_aktual_{{ $item->id }}"
                                type="datetime-local"
                                name="tanggal_kembali_aktual"
                                class="sp-input"
                                value="{{ now()->format('Y-m-d\TH:i') }}"
                                required>
                        </div>

                        <div class="sp-field">
                            <label class="sp-label" for="kondisi_fisik_{{ $item->id }}">Kondisi Fisik Barang</label>
                            <select id="kondisi_fisik_{{ $item->id }}" name="kondisi_fisik" class="sp-select" required>
                                <option value="Baik">Baik</option>
                                <option value="Rusak Ringan">Rusak Ringan</option>
                                <option value="Rusak Berat">Rusak Berat</option>
                                <option value="Hilang">Hilang</option>
                            </select>
                        </div>

                        <div class="sp-field">
                            <label class="sp-label" for="aksesoris_lengkap_{{ $item->id }}">Kelengkapan Aksesoris</label>
                            <select id="aksesoris_lengkap_{{ $item->id }}" name="aksesoris_lengkap" class="sp-select" required>
                                <option value="1">Lengkap</option>
                                <option value="0">Tidak Lengkap</option>
                            </select>
                        </div>

                        <div class="sp-field">
                            <label class="sp-label" for="nomor_bast_{{ $item->id }}">Nomor BAST (Opsional)</label>
                            <input
                                id="nomor_bast_{{ $item->id }}"
                                type="text"
                                name="nomor_bast"
                                class="sp-input"
                                placeholder="Kosongkan untuk generate otomatis">
                        </div>

                        <div class="sp-field mb-0">
                            <label class="sp-label" for="catatan_inspeksi_{{ $item->id }}">Catatan Inspeksi</label>
                            <textarea
                                id="catatan_inspeksi_{{ $item->id }}"
                                name="catatan_inspeksi"
                                class="sp-textarea"
                                rows="3"
                                placeholder="Catat kondisi fisik atau kelengkapan saat barang diterima..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="sp-btn sp-btn-outline" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="sp-btn sp-btn-primary">Simpan Pengembalian</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endforeach
@endsection
