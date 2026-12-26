@extends('Layout.navbar-admin')

@section('navbar')
@include('Layout.sepak-style')

<div class="sepak-page">

    <div class="sp-page-head">
        <div>
            <div class="sp-eyebrow">Inventaris / Manajemen Barang</div>
            <h1 class="sp-title">Manajemen Barang</h1>
            <p class="sp-subtitle">Data inventaris yang tersimpan dalam database.</p>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif

    @if($errors->any() && !in_array(old('_form'), ['tambah', 'edit'], true))
        <div class="alert alert-danger">
            @foreach($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <div class="sp-stat-grid">
        @foreach([
            ['Total Barang', $stats['total']],
            ['Barang Tersedia', $stats['tersedia']],
            ['Dalam Penguasaan', $stats['penguasaan']],
            ['Perlu Pemeriksaan', $stats['perlu_cek']],
        ] as $item)
            <div class="sp-card sp-stat">
                <div>
                    <div class="sp-stat-label">{{ $item[0] }}</div>
                    <div class="sp-stat-value">{{ number_format($item[1], 0, ',', '.') }}</div>
                    <div class="sp-stat-foot">Data inventaris database</div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="sp-card sp-card-pad">

        <div class="sp-toolbar">
            <div>
                <h2 class="sp-card-title">Daftar Inventaris</h2>
                <p class="sp-card-note">Cari dan filter barang berdasarkan kategori atau status.</p>
            </div>

            <button type="button" class="sp-btn sp-btn-primary" onclick="openTambahBarangModal()">
                + Tambah Barang
            </button>
        </div>

        <form method="GET" action="{{ route('manajemen-barang.index') }}" class="sp-toolbar-group mb-3">
            <input
                class="sp-input sp-search"
                type="search"
                name="search"
                value="{{ request('search') }}"
                placeholder="Cari nama, kode, atau nomor seri...">

            <select class="sp-select" name="kategori" onchange="this.form.submit()">
                <option value="">Semua Kategori</option>
                @foreach($kategoriList as $kategori)
                    <option value="{{ $kategori }}" @selected(request('kategori') == $kategori)>
                        {{ $kategori }}
                    </option>
                @endforeach
            </select>

            <select class="sp-select" name="status" onchange="this.form.submit()">
                <option value="">Semua Status</option>
                @foreach(['Tersedia', 'Dalam Penguasaan', 'Sedang Diajukan', 'Tidak Tersedia'] as $status)
                    <option value="{{ $status }}" @selected(request('status') == $status)>
                        {{ $status }}
                    </option>
                @endforeach
            </select>

            <button class="sp-btn sp-btn-primary" type="submit">Cari</button>
            <a href="{{ route('manajemen-barang.index') }}" class="sp-btn sp-btn-outline">Reset</a>
        </form>

        <div class="sp-table-wrap">
            <table class="sp-table">
                <thead>
                    <tr>
                        <th>Kode / Nomor Seri</th>
                        <th>Nama Barang</th>
                        <th>Kategori</th>
                        <th>Jumlah</th>
                        <th>Kondisi</th>
                        <th>Status</th>
                        <th>Tanggal Terdaftar</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($barangs as $barang)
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
                            <td>{{ $barang->jumlah }} unit</td>
                            <td>{{ $barang->kondisi }}</td>

                            <td>
                                @php
                                    $badge = match($barang->status) {
                                        'Tersedia' => 'sp-badge-green',
                                        'Dalam Penguasaan' => 'sp-badge-blue',
                                        'Sedang Diajukan' => 'sp-badge-yellow',
                                        default => 'sp-badge-red',
                                    };
                                @endphp
                                <span class="sp-badge {{ $badge }}">{{ $barang->status }}</span>
                            </td>

                            <td>{{ \Carbon\Carbon::parse($barang->created_at)->format('d-m-Y') }}</td>

                            <td>
                                <button
                                    type="button"
                                    class="sp-btn sp-btn-outline sp-btn-sm"
                                    data-barang='@json($barang)'
                                    onclick="editBarang(this)">
                                    Edit
                                </button>

                                <form action="{{ route('manajemen-barang.destroy', $barang->id) }}"
                                      method="POST"
                                      class="d-inline"
                                      onsubmit="return confirm('Hapus barang ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="sp-btn sp-btn-danger sp-btn-sm" type="submit">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-4 sp-muted">
                                Data barang tidak ditemukan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-3">
            {{ $barangs->links() }}
        </div>
    </div>

</div>

<!-- Modal Tambah -->
<div id="modalTambah" onclick="if (event.target === this) closeTambahBarangModal()" style="display:none;position:fixed;inset:0;background:#0008;z-index:9999;align-items:center;justify-content:center;padding:15px">
    <div class="sp-card sp-card-pad" style="width:100%;max-width:550px;max-height:90vh;overflow:auto">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h2 class="sp-card-title mb-0">Tambah Barang</h2>
            <button type="button" class="btn-close" aria-label="Tutup" onclick="closeTambahBarangModal()"></button>
        </div>

        @if($errors->any() && old('_form') === 'tambah')
            <div class="alert alert-danger py-2 px-3 small">
                @foreach($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('manajemen-barang.store') }}">
            @csrf
            <input type="hidden" name="_form" value="tambah">

            <label class="sp-label" for="t_kode">Kode Barang</label>
            <input id="t_kode" class="sp-input w-100 mb-2" name="kode_barang" value="{{ old('_form') === 'tambah' ? old('kode_barang') : '' }}" placeholder="Contoh: MBP-15-018" required>

            <label class="sp-label" for="t_seri">Nomor Seri</label>
            <input id="t_seri" class="sp-input w-100 mb-2" name="nomor_seri" value="{{ old('_form') === 'tambah' ? old('nomor_seri') : '' }}" placeholder="Opsional">

            <label class="sp-label" for="t_nama">Nama Barang</label>
            <input id="t_nama" class="sp-input w-100 mb-2" name="nama_barang" value="{{ old('_form') === 'tambah' ? old('nama_barang') : '' }}" placeholder="Contoh: Laptop Dell Latitude 5430" required>

            <label class="sp-label" for="t_deskripsi">Deskripsi</label>
            <input id="t_deskripsi" class="sp-input w-100 mb-2" name="deskripsi" value="{{ old('_form') === 'tambah' ? old('deskripsi') : '' }}" placeholder="Spesifikasi singkat atau keterangan">

            <label class="sp-label" for="t_kategori">Kategori</label>
            <select id="t_kategori" class="sp-select w-100 mb-2" name="kategori" required>
                <option value="">-- Pilih Kategori --</option>
                @foreach($kategoriList as $kategori)
                    <option value="{{ $kategori }}" @selected(old('_form') === 'tambah' && old('kategori') === $kategori)>
                        {{ $kategori }}
                    </option>
                @endforeach
            </select>

            <label class="sp-label" for="t_jumlah">Jumlah</label>
            <input id="t_jumlah" class="sp-input w-100 mb-2" type="number" name="jumlah" min="0" value="{{ old('_form') === 'tambah' ? old('jumlah', 1) : 1 }}" required>

            <label class="sp-label" for="t_kondisi">Kondisi</label>
            <select id="t_kondisi" class="sp-select w-100 mb-2" name="kondisi" required>
                @foreach(['Baik', 'Perlu Cek', 'Rusak'] as $kondisi)
                    <option value="{{ $kondisi }}" @selected((old('_form') === 'tambah' ? old('kondisi', 'Baik') : 'Baik') === $kondisi)>
                        {{ $kondisi }}
                    </option>
                @endforeach
            </select>

            <label class="sp-label" for="t_status">Status</label>
            <select id="t_status" class="sp-select w-100 mb-3" name="status" required>
                @foreach(['Tersedia', 'Dalam Penguasaan', 'Sedang Diajukan', 'Tidak Tersedia'] as $status)
                    <option value="{{ $status }}" @selected((old('_form') === 'tambah' ? old('status', 'Tersedia') : 'Tersedia') === $status)>
                        {{ $status }}
                    </option>
                @endforeach
            </select>

            <div class="d-flex justify-content-end gap-2">
                <button type="button" class="sp-btn sp-btn-outline" onclick="closeTambahBarangModal()">Batal</button>
                <button type="submit" class="sp-btn sp-btn-primary">Simpan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit -->
<div id="modalEdit" onclick="if (event.target === this) closeEditBarangModal()" style="display:none;position:fixed;inset:0;background:#0008;z-index:9999;align-items:center;justify-content:center;padding:15px">
    <div class="sp-card sp-card-pad" style="width:100%;max-width:550px;max-height:90vh;overflow:auto">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h2 class="sp-card-title mb-0">Edit Barang</h2>
            <button type="button" class="btn-close" aria-label="Tutup" onclick="closeEditBarangModal()"></button>
        </div>

        @if($errors->any() && old('_form') === 'edit')
            <div class="alert alert-danger py-2 px-3 small">
                @foreach($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        <form id="formEdit" method="POST">
            @csrf
            @method('PUT')
            <input type="hidden" name="_form" value="edit">
            <input type="hidden" name="_edit_id" id="e_id" value="{{ old('_form') === 'edit' ? old('_edit_id') : '' }}">

            <label class="sp-label" for="e_kode">Kode Barang</label>
            <input id="e_kode" class="sp-input w-100 mb-2" name="kode_barang" value="{{ old('_form') === 'edit' ? old('kode_barang') : '' }}" required>

            <label class="sp-label" for="e_seri">Nomor Seri</label>
            <input id="e_seri" class="sp-input w-100 mb-2" name="nomor_seri" value="{{ old('_form') === 'edit' ? old('nomor_seri') : '' }}">

            <label class="sp-label" for="e_nama">Nama Barang</label>
            <input id="e_nama" class="sp-input w-100 mb-2" name="nama_barang" value="{{ old('_form') === 'edit' ? old('nama_barang') : '' }}" required>

            <label class="sp-label" for="e_deskripsi">Deskripsi</label>
            <input id="e_deskripsi" class="sp-input w-100 mb-2" name="deskripsi" value="{{ old('_form') === 'edit' ? old('deskripsi') : '' }}">

            <label class="sp-label" for="e_kategori">Kategori</label>
            <select id="e_kategori" class="sp-select w-100 mb-2" name="kategori" required>
                @foreach($kategoriList as $kategori)
                    <option value="{{ $kategori }}" @selected(old('_form') === 'edit' && old('kategori') === $kategori)>
                        {{ $kategori }}
                    </option>
                @endforeach
            </select>

            <label class="sp-label" for="e_jumlah">Jumlah</label>
            <input id="e_jumlah" class="sp-input w-100 mb-2" type="number" name="jumlah" min="0" value="{{ old('_form') === 'edit' ? old('jumlah') : '' }}" required>

            <label class="sp-label" for="e_kondisi">Kondisi</label>
            <select id="e_kondisi" class="sp-select w-100 mb-2" name="kondisi" required>
                @foreach(['Baik', 'Perlu Cek', 'Rusak'] as $kondisi)
                    <option value="{{ $kondisi }}" @selected(old('_form') === 'edit' && old('kondisi') === $kondisi)>
                        {{ $kondisi }}
                    </option>
                @endforeach
            </select>

            <label class="sp-label" for="e_status">Status</label>
            <select id="e_status" class="sp-select w-100 mb-3" name="status" required>
                @foreach(['Tersedia', 'Dalam Penguasaan', 'Sedang Diajukan', 'Tidak Tersedia'] as $status)
                    <option value="{{ $status }}" @selected(old('_form') === 'edit' && old('status') === $status)>
                        {{ $status }}
                    </option>
                @endforeach
            </select>

            <div class="d-flex justify-content-end gap-2">
                <button type="button" class="sp-btn sp-btn-outline" onclick="closeEditBarangModal()">Batal</button>
                <button type="submit" class="sp-btn sp-btn-primary">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<script>
    function openTambahBarangModal() {
        document.getElementById('modalTambah').style.display = 'flex';
    }

    function closeTambahBarangModal() {
        document.getElementById('modalTambah').style.display = 'none';
    }

    function closeEditBarangModal() {
        document.getElementById('modalEdit').style.display = 'none';
    }

    function editBarang(button) {
        const barang = JSON.parse(button.dataset.barang);

        document.getElementById('formEdit').action = `/manajemen-barang/${barang.id}`;
        document.getElementById('e_id').value = barang.id ?? '';
        document.getElementById('e_kode').value = barang.kode_barang ?? '';
        document.getElementById('e_seri').value = barang.nomor_seri ?? '';
        document.getElementById('e_nama').value = barang.nama_barang ?? '';
        document.getElementById('e_deskripsi').value = barang.deskripsi ?? '';
        document.getElementById('e_kategori').value = barang.kategori ?? '';
        document.getElementById('e_jumlah').value = barang.jumlah ?? 0;
        document.getElementById('e_kondisi').value = barang.kondisi ?? 'Baik';
        document.getElementById('e_status').value = barang.status ?? 'Tersedia';

        document.getElementById('modalEdit').style.display = 'flex';
    }

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            closeTambahBarangModal();
            closeEditBarangModal();
        }
    });

    @if($errors->any())
        document.addEventListener('DOMContentLoaded', function () {
            @if(old('_form') === 'edit' && old('_edit_id'))
                document.getElementById('formEdit').action = '/manajemen-barang/' + @json(old('_edit_id'));
                document.getElementById('modalEdit').style.display = 'flex';
            @else
                openTambahBarangModal();
            @endif
        });
    @endif
</script>
@endsection
