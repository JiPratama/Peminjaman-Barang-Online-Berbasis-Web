@extends('Layout.navbar')

@section('navbar')
@include('Layout.sepak-style')

<div class="sepak-page">

    <div class="sp-page-head">
        <div>
            <div class="sp-eyebrow">Inventaris / Manajemen Barang</div>
            <h1 class="sp-title">Manajemen Barang</h1>
            <p class="sp-subtitle">Kelola data inventaris, jumlah, kondisi fisik, dan ketersediaan aset kantor.</p>
        </div>

        <div class="d-flex flex-wrap gap-2">
            <button type="button" class="sp-btn sp-btn-outline">⇩ Export Data</button>
            <button type="button" class="sp-btn sp-btn-primary" onclick="openTambahBarangModal()">＋ Tambah Barang</button>
        </div>
    </div>

    @if (session('success'))
        <div class="alert alert-success mb-3">{{ session('success') }}</div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger mb-3">
            <strong>Gagal menyimpan data barang:</strong>
            <ul class="mb-0 mt-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Statistik -->
    <div class="sp-stat-grid">
        <div class="sp-card sp-stat">
            <div class="sp-stat-icon">▣</div>
            <div>
                <div class="sp-stat-label">Total Barang</div>
                <div class="sp-stat-value">{{ number_format($stats['total'] ?? 0, 0, ',', '.') }}</div>
                <div class="sp-stat-foot">Seluruh aset terdaftar</div>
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

    <!-- Tabel Inventaris -->
    <div class="sp-card sp-card-pad">

        <div class="sp-toolbar">
            <div>
                <h2 class="sp-card-title">Daftar Inventaris</h2>
                <p class="sp-card-note">Data aset kantor beserta kode, kategori, kuantitas, dan statusnya.</p>
            </div>

            <form method="GET" action="{{ route('manajemen-barang.index') }}" class="sp-toolbar-group">
                <input
                    class="sp-input sp-search"
                    type="search"
                    name="search"
                    value="{{ request('search') }}"
                    placeholder="⌕ Cari nama, kode, atau nomor seri...">

                <select class="sp-select" name="kategori" style="width:150px" onchange="this.form.submit()">
                    <option value="">Semua Kategori</option>
                    <option value="Peralatan IT" @selected(request('kategori') === 'Peralatan IT')>Peralatan IT</option>
                    <option value="Elektronik" @selected(request('kategori') === 'Elektronik')>Elektronik</option>
                    <option value="Furnitur" @selected(request('kategori') === 'Furnitur')>Furnitur</option>
                </select>

                <select class="sp-select" name="status" style="width:145px" onchange="this.form.submit()">
                    <option value="">Semua Status</option>
                    <option value="Tersedia" @selected(request('status') === 'Tersedia')>Tersedia</option>
                    <option value="Tidak Tersedia" @selected(request('status') === 'Tidak Tersedia')>Tidak Tersedia</option>
                    <option value="Dalam Penguasaan" @selected(request('status') === 'Dalam Penguasaan')>Dalam Penguasaan</option>
                    <option value="Sedang Diajukan" @selected(request('status') === 'Sedang Diajukan')>Sedang Diajukan</option>
                </select>
            </form>
        </div>

        <div class="sp-table-wrap">
            <table class="sp-table">
                <thead>
                    <tr>
                        <th>Kode / Nomor Seri</th>
                        <th>Nama Barang</th>
                        <th>Kategori</th>
                        <th>Jumlah</th>
                        <th>Kondisi</th>
                        <th>Status Ketersediaan</th>
                        <th>Tanggal Terdaftar</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($barangs as $barang)
                        <tr>
                            <td>
                                <strong>{{ $barang->kode_barang }}</strong>
                                <div class="sp-item-code">SN: {{ $barang->nomor_seri ?: '-' }}</div>
                            </td>
                            <td>
                                <div class="sp-item-name">{{ $barang->nama_barang }}</div>
                                <div class="sp-item-code">{{ $barang->deskripsi ?: '-' }}</div>
                            </td>
                            <td>{{ $barang->kategori }}</td>
                            <td>{{ $barang->jumlah }} Unit</td>
                            <td>
                                <span class="sp-badge {{ $barang->kondisi === 'Baik' ? 'sp-badge-green' : 'sp-badge-yellow' }}">
                                    ● {{ $barang->kondisi }}
                                </span>
                            </td>
                            <td>
                                @php
                                    $badgeClass = match ($barang->status) {
                                        'Tersedia' => 'sp-badge-green',
                                        'Dalam Penguasaan' => 'sp-badge-blue',
                                        'Sedang Diajukan' => 'sp-badge-yellow',
                                        default => 'sp-badge-red',
                                    };
                                @endphp
                                <span class="sp-badge {{ $badgeClass }}">{{ $barang->status }}</span>
                            </td>
                            <td>{{ $barang->created_at?->format('d M Y') ?? '-' }}</td>
                            <td class="text-nowrap">
                                <button
                                    type="button"
                                    class="sp-btn sp-btn-outline sp-btn-sm"
                                    data-barang='@json($barang)'
                                    onclick="openDetailBarangModal(this)">
                                    Detail / Edit
                                </button>

                                <form method="POST"
                                      action="{{ route('manajemen-barang.destroy', $barang) }}"
                                      class="d-inline"
                                      onsubmit="return confirm('Yakin ingin menghapus barang {{ $barang->nama_barang }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="sp-btn sp-btn-outline sp-btn-sm">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-4 sp-muted">
                                Belum ada data barang yang cocok atau tersimpan di database.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3">
            <span class="sp-small sp-muted">
                Menampilkan {{ $barangs->count() }} dari {{ number_format($stats['total'] ?? 0, 0, ',', '.') }} barang
            </span>

            @if ($barangs->hasPages())
                <div>
                    {{ $barangs->links() }}
                </div>
            @endif
        </div>
    </div>

</div>

<!-- Modal Tambah Barang -->
<div id="tambahBarangModal" style="display:none; position:fixed; inset:0; background:rgba(15,23,42,.5); z-index:1050; align-items:center; justify-content:center; padding:16px;">
    <div class="sp-card sp-card-pad" style="width:100%; max-width:540px; max-height:90vh; overflow-y:auto;">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <h2 class="sp-card-title mb-0">Tambah Barang Baru</h2>
                <p class="sp-card-note mb-0">Isi detail aset untuk menyimpannya ke database inventaris.</p>
            </div>
            <button type="button" class="sp-btn sp-btn-outline sp-btn-sm" onclick="closeTambahBarangModal()">✕</button>
        </div>

        <form method="POST" action="{{ route('manajemen-barang.store') }}">
            @csrf

            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label sp-small">Kode Barang *</label>
                    <input type="text" name="kode_barang" class="sp-input w-100" value="{{ old('kode_barang') }}" placeholder="Contoh: AST-00130" required>
                </div>

                <div class="col-md-6">
                    <label class="form-label sp-small">Nomor Seri</label>
                    <input type="text" name="nomor_seri" class="sp-input w-100" value="{{ old('nomor_seri') }}" placeholder="Contoh: SN-998877">
                </div>

                <div class="col-12">
                    <label class="form-label sp-small">Nama Barang *</label>
                    <input type="text" name="nama_barang" class="sp-input w-100" value="{{ old('nama_barang') }}" placeholder="Contoh: Monitor Dell 24 Inch" required>
                </div>

                <div class="col-12">
                    <label class="form-label sp-small">Deskripsi / Spesifikasi</label>
                    <input type="text" name="deskripsi" class="sp-input w-100" value="{{ old('deskripsi') }}" placeholder="Contoh: IPS Full HD · HDMI & DisplayPort">
                </div>

                <div class="col-md-6">
                    <label class="form-label sp-small">Kategori *</label>
                    <select name="kategori" class="sp-select w-100" required>
                        <option value="Peralatan IT" @selected(old('kategori') === 'Peralatan IT')>Peralatan IT</option>
                        <option value="Elektronik" @selected(old('kategori') === 'Elektronik')>Elektronik</option>
                        <option value="Furnitur" @selected(old('kategori') === 'Furnitur')>Furnitur</option>
                    </select>
                </div>

                <div class="col-md-6">
                    <label class="form-label sp-small">Jumlah (Unit) *</label>
                    <input type="number" name="jumlah" class="sp-input w-100" value="{{ old('jumlah', 1) }}" min="0" required>
                </div>

                <div class="col-md-6">
                    <label class="form-label sp-small">Kondisi *</label>
                    <select name="kondisi" class="sp-select w-100" required>
                        <option value="Baik" @selected(old('kondisi', 'Baik') === 'Baik')>Baik</option>
                        <option value="Perlu Cek" @selected(old('kondisi') === 'Perlu Cek')>Perlu Cek</option>
                        <option value="Rusak" @selected(old('kondisi') === 'Rusak')>Rusak</option>
                    </select>
                </div>

                <div class="col-md-6">
                    <label class="form-label sp-small">Status Ketersediaan *</label>
                    <select name="status" class="sp-select w-100" required>
                        <option value="Tersedia" @selected(old('status', 'Tersedia') === 'Tersedia')>Tersedia</option>
                        <option value="Dalam Penguasaan" @selected(old('status') === 'Dalam Penguasaan')>Dalam Penguasaan</option>
                        <option value="Sedang Diajukan" @selected(old('status') === 'Sedang Diajukan')>Sedang Diajukan</option>
                        <option value="Tidak Tersedia" @selected(old('status') === 'Tidak Tersedia')>Tidak Tersedia</option>
                    </select>
                </div>
            </div>

            <div class="d-flex justify-content-end gap-2 mt-4">
                <button type="button" class="sp-btn sp-btn-outline" onclick="closeTambahBarangModal()">Batal</button>
                <button type="submit" class="sp-btn sp-btn-primary">Simpan Barang</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Detail / Edit Barang -->
<div id="detailBarangModal" style="display:none; position:fixed; inset:0; background:rgba(15,23,42,.5); z-index:1050; align-items:center; justify-content:center; padding:16px;">
    <div class="sp-card sp-card-pad" style="width:100%; max-width:540px; max-height:90vh; overflow-y:auto;">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <h2 class="sp-card-title mb-0">Detail & Edit Barang</h2>
                <p class="sp-card-note mb-0">Perbarui informasi inventaris lalu klik Simpan Perubahan.</p>
            </div>
            <button type="button" class="sp-btn sp-btn-outline sp-btn-sm" onclick="closeDetailBarangModal()">✕</button>
        </div>

        <form id="editBarangForm" method="POST" action="">
            @csrf
            @method('PUT')

            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label sp-small">Kode Barang *</label>
                    <input type="text" id="edit_kode_barang" name="kode_barang" class="sp-input w-100" required>
                </div>

                <div class="col-md-6">
                    <label class="form-label sp-small">Nomor Seri</label>
                    <input type="text" id="edit_nomor_seri" name="nomor_seri" class="sp-input w-100">
                </div>

                <div class="col-12">
                    <label class="form-label sp-small">Nama Barang *</label>
                    <input type="text" id="edit_nama_barang" name="nama_barang" class="sp-input w-100" required>
                </div>

                <div class="col-12">
                    <label class="form-label sp-small">Deskripsi / Spesifikasi</label>
                    <input type="text" id="edit_deskripsi" name="deskripsi" class="sp-input w-100">
                </div>

                <div class="col-md-6">
                    <label class="form-label sp-small">Kategori *</label>
                    <select id="edit_kategori" name="kategori" class="sp-select w-100" required>
                        <option value="Peralatan IT">Peralatan IT</option>
                        <option value="Elektronik">Elektronik</option>
                        <option value="Furnitur">Furnitur</option>
                    </select>
                </div>

                <div class="col-md-6">
                    <label class="form-label sp-small">Jumlah (Unit) *</label>
                    <input type="number" id="edit_jumlah" name="jumlah" class="sp-input w-100" min="0" required>
                </div>

                <div class="col-md-6">
                    <label class="form-label sp-small">Kondisi *</label>
                    <select id="edit_kondisi" name="kondisi" class="sp-select w-100" required>
                        <option value="Baik">Baik</option>
                        <option value="Perlu Cek">Perlu Cek</option>
                        <option value="Rusak">Rusak</option>
                    </select>
                </div>

                <div class="col-md-6">
                    <label class="form-label sp-small">Status Ketersediaan *</label>
                    <select id="edit_status" name="status" class="sp-select w-100" required>
                        <option value="Tersedia">Tersedia</option>
                        <option value="Dalam Penguasaan">Dalam Penguasaan</option>
                        <option value="Sedang Diajukan">Sedang Diajukan</option>
                        <option value="Tidak Tersedia">Tidak Tersedia</option>
                    </select>
                </div>
            </div>

            <div class="d-flex justify-content-end gap-2 mt-4">
                <button type="button" class="sp-btn sp-btn-outline" onclick="closeDetailBarangModal()">Batal</button>
                <button type="submit" class="sp-btn sp-btn-primary">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<script>
    function openTambahBarangModal() {
        const modal = document.getElementById('tambahBarangModal');
        if (modal) modal.style.display = 'flex';
    }

    function closeTambahBarangModal() {
        const modal = document.getElementById('tambahBarangModal');
        if (modal) modal.style.display = 'none';
    }

    function openDetailBarangModal(button) {
        const barang = JSON.parse(button.getAttribute('data-barang'));
        const form = document.getElementById('editBarangForm');
        const modal = document.getElementById('detailBarangModal');

        form.action = `/manajemen-barang/${barang.id}`;
        document.getElementById('edit_kode_barang').value = barang.kode_barang ?? '';
        document.getElementById('edit_nomor_seri').value = barang.nomor_seri ?? '';
        document.getElementById('edit_nama_barang').value = barang.nama_barang ?? '';
        document.getElementById('edit_deskripsi').value = barang.deskripsi ?? '';
        document.getElementById('edit_kategori').value = barang.kategori ?? 'Peralatan IT';
        document.getElementById('edit_jumlah').value = barang.jumlah ?? 0;
        document.getElementById('edit_kondisi').value = barang.kondisi ?? 'Baik';
        document.getElementById('edit_status').value = barang.status ?? 'Tersedia';

        if (modal) modal.style.display = 'flex';
    }

    function closeDetailBarangModal() {
        const modal = document.getElementById('detailBarangModal');
        if (modal) modal.style.display = 'none';
    }

    @if ($errors->any())
        document.addEventListener('DOMContentLoaded', () => openTambahBarangModal());
    @endif
</script>
@endsection