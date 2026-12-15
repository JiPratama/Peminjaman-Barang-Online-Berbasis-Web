@extends('Layout.navbar')

@section('navbar')
@include('Layout.sepak-style')

<div class="sepak-page">

    <div class="sp-page-head">
        <div>
            <div class="sp-eyebrow">Transaksi / Peminjaman</div>
            <h1 class="sp-title">Formulir Peminjaman</h1>
            <p class="sp-subtitle">Ajukan peminjaman aset inventaris dan pantau status pengajuan yang masuk.</p>
        </div>
    </div>

    @if (session('success'))
        <div class="alert alert-success mb-3">{{ session('success') }}</div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger mb-3">
            <strong>Gagal mengajukan peminjaman:</strong>
            <ul class="mb-0 mt-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Statistik Peminjaman -->
    <div class="sp-stat-grid">
        <div class="sp-card sp-stat">
            <div class="sp-stat-icon">☰</div>
            <div>
                <div class="sp-stat-label">Total Pengajuan</div>
                <div class="sp-stat-value">{{ number_format($stats['total'] ?? 0, 0, ',', '.') }}</div>
                <div class="sp-stat-foot">Seluruh riwayat pengajuan</div>
            </div>
        </div>

        <div class="sp-card sp-stat">
            <div class="sp-stat-icon">⏳</div>
            <div>
                <div class="sp-stat-label">Menunggu Persetujuan</div>
                <div class="sp-stat-value">{{ number_format($stats['menunggu'] ?? 0, 0, ',', '.') }}</div>
                <div class="sp-stat-foot">Perlu tinjauan admin</div>
            </div>
        </div>

        <div class="sp-card sp-stat">
            <div class="sp-stat-icon">✓</div>
            <div>
                <div class="sp-stat-label">Disetujui / Dipinjam</div>
                <div class="sp-stat-value">{{ number_format($stats['disetujui'] ?? 0, 0, ',', '.') }}</div>
                <div class="sp-stat-foot">Sedang dipinjam / aktif</div>
            </div>
        </div>

        <div class="sp-card sp-stat">
            <div class="sp-stat-icon">↩</div>
            <div>
                <div class="sp-stat-label">Selesai</div>
                <div class="sp-stat-value">{{ number_format($stats['selesai'] ?? 0, 0, ',', '.') }}</div>
                <div class="sp-stat-foot">Sudah selesai diproses</div>
            </div>
        </div>
    </div>

    <!-- Form Pengajuan Peminjaman -->
    <div class="sp-card sp-card-pad mb-4">
        <div class="mb-3">
            <h2 class="sp-card-title mb-0">Form Pengajuan Pinjam Barang</h2>
            <p class="sp-card-note mb-0">Pilih barang yang tersedia, tentukan jumlah dan jadwal peminjaman, lalu isi keperluan.</p>
        </div>

        @if ($barangs->isEmpty())
            <div class="alert alert-warning mb-3">
                Saat ini belum ada barang berstatus <strong>Tersedia</strong> dengan stok lebih dari 0. Silakan tambahkan atau perbarui stok di halaman <a href="{{ route('manajemen-barang.index') }}" class="alert-link">Manajemen Barang</a>.
            </div>
        @endif

        <form method="POST" action="{{ route('formulir-peminjaman.store') }}">
            @csrf

            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label sp-small" for="nama_peminjam">Nama Peminjam *</label>
                    <input
                        id="nama_peminjam"
                        type="text"
                        name="nama_peminjam"
                        class="sp-input w-100"
                        value="{{ old('nama_peminjam', auth()->user()?->name) }}"
                        placeholder="Masukkan nama peminjam"
                        required>
                </div>

                <div class="col-md-4">
                    <label class="form-label sp-small" for="departemen">Departemen / Unit</label>
                    <input
                        id="departemen"
                        type="text"
                        name="departemen"
                        class="sp-input w-100"
                        value="{{ old('departemen', auth()->user()?->departemen) }}"
                        placeholder="Contoh: Divisi IT / Operasional">
                </div>

                <div class="col-md-4">
                    <label class="form-label sp-small" for="kontak">Kontak</label>
                    <input
                        id="kontak"
                        type="text"
                        name="kontak"
                        class="sp-input w-100"
                        value="{{ old('kontak', auth()->user()?->no_telepon ?: auth()->user()?->email) }}"
                        placeholder="Nomor HP / Email">
                </div>

                <div class="col-md-6">
                    <label class="form-label sp-small" for="barang_id">Barang Tersedia *</label>
                    <select id="barang_id" name="barang_id" class="sp-select w-100" required>
                        <option value="">-- Pilih Barang --</option>
                        @foreach ($barangs as $barang)
                            <option value="{{ $barang->id }}" @selected(old('barang_id') == $barang->id)>
                                {{ $barang->kode_barang }} - {{ $barang->nama_barang }} (Stok: {{ $barang->jumlah }} Unit)
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-2">
                    <label class="form-label sp-small" for="jumlah">Jumlah (Unit) *</label>
                    <input id="jumlah" type="number" name="jumlah" class="sp-input w-100" value="{{ old('jumlah', 1) }}" min="1" required>
                </div>

                <div class="col-md-2">
                    <label class="form-label sp-small" for="tanggal_pinjam">Tanggal Pinjam *</label>
                    <input id="tanggal_pinjam" type="date" name="tanggal_pinjam" class="sp-input w-100" value="{{ old('tanggal_pinjam', date('Y-m-d')) }}" required>
                </div>

                <div class="col-md-2">
                    <label class="form-label sp-small" for="tanggal_kembali_rencana">Rencana Kembali *</label>
                    <input id="tanggal_kembali_rencana" type="date" name="tanggal_kembali_rencana" class="sp-input w-100" value="{{ old('tanggal_kembali_rencana', date('Y-m-d', strtotime('+1 day'))) }}" required>
                </div>

                <div class="col-12">
                    <label class="form-label sp-small" for="keperluan">Keperluan *</label>
                    <textarea id="keperluan" name="keperluan" rows="2" class="sp-input w-100" placeholder="Jelaskan keperluan peminjaman barang..." required>{{ old('keperluan') }}</textarea>
                </div>
            </div>

            <div class="d-flex justify-content-end gap-2 mt-4">
                <button type="reset" class="sp-btn sp-btn-outline">Reset</button>
                <button type="submit" class="sp-btn sp-btn-primary" @disabled($barangs->isEmpty())>Kirim Pengajuan</button>
            </div>
        </form>
    </div>

    <!-- Daftar Pengajuan Peminjaman -->
    <div class="sp-card sp-card-pad">
        <div class="sp-toolbar">
            <div>
                <h2 class="sp-card-title">Daftar Pengajuan Peminjaman</h2>
                <p class="sp-card-note">Pantau pengajuan yang sedang menunggu persetujuan maupun yang sudah diproses.</p>
            </div>

            <form method="GET" action="{{ route('formulir-peminjaman.index') }}" class="sp-toolbar-group">
                <input
                    class="sp-input sp-search"
                    type="search"
                    name="search"
                    value="{{ request('search') }}"
                    placeholder="Cari kode, peminjam, atau barang...">

                <select class="sp-select" name="status" style="width:185px" onchange="this.form.submit()">
                    <option value="">Semua Status</option>
                    @foreach (['Menunggu', 'Disetujui', 'Dipinjam', 'Selesai', 'Terlambat', 'Ditolak'] as $status)
                        <option value="{{ $status }}" @selected(request('status') === $status)>{{ $status }}</option>
                    @endforeach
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
                        <th>Tgl Pinjam</th>
                        <th>Rencana Kembali</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($peminjamans as $item)
                        <tr>
                            <td><strong>{{ $item->kode_peminjaman }}</strong></td>
                            <td>
                                <div class="sp-item-name">{{ $item->nama_peminjam ?: ($item->user?->name ?? '-') }}</div>
                                <div class="sp-item-code">
                                    {{ $item->departemen ?: ($item->user?->departemen ?: '-') }}
                                    @if ($item->kontak ?: $item->user?->no_telepon)
                                        · {{ $item->kontak ?: $item->user?->no_telepon }}
                                    @endif
                                </div>
                            </td>
                            <td>
                                <div class="sp-item-name">{{ $item->barang?->nama_barang ?? '-' }}</div>
                                <div class="sp-item-code">{{ $item->keperluan ?: '-' }}</div>
                            </td>
                            <td>{{ $item->jumlah }} Unit</td>
                            <td>{{ $item->tanggal_pinjam?->format('d M Y') ?? '-' }}</td>
                            <td>{{ $item->tanggal_kembali_rencana?->format('d M Y') ?? '-' }}</td>
                            <td>
                                @php
                                    $badgeClass = match ($item->status) {
                                        'Disetujui', 'Dipinjam' => 'sp-badge-green',
                                        'Menunggu' => 'sp-badge-yellow',
                                        'Selesai' => 'sp-badge-blue',
                                        default => 'sp-badge-red',
                                    };
                                @endphp
                                <span class="sp-badge {{ $badgeClass }}">{{ $item->status }}</span>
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
