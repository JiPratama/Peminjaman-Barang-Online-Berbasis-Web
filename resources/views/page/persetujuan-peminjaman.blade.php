@extends('Layout.navbar-admin')

@section('navbar')
@include('Layout.sepak-style')

<div class="sepak-page">

    <div class="sp-page-head">
        <div>
            <div class="sp-eyebrow">Transaksi / Persetujuan</div>
            <h1 class="sp-title">Persetujuan Peminjaman</h1>
            <p class="sp-subtitle">Tinjau pengajuan pinjam barang, setujui atau tolak, serta kelola data pengajuan (tambah, lihat detail, ubah, dan hapus).</p>
        </div>

        <button
            type="button"
            class="sp-btn sp-btn-primary"
            data-bs-toggle="modal"
            data-bs-target="#modalTambah">
            + Tambah Pengajuan
        </button>
    </div>

    @if (session('success'))
        <div class="alert alert-success mb-3">{{ session('success') }}</div>
    @endif

    @if ($errors->any() && !in_array(old('_form'), ['tambah', 'edit'], true))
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
                <div class="sp-stat-label">Disetujui / Dipinjam</div>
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
                <div class="sp-stat-label">Selesai</div>
                <div class="sp-stat-value">{{ number_format($stats['selesai'] ?? 0, 0, ',', '.') }}</div>
                <div class="sp-stat-foot">Sudah dikembalikan</div>
            </div>
        </div>
    </div>

    <div class="sp-card sp-card-pad">
        <div class="sp-toolbar">
            <div>
                <h2 class="sp-card-title">Daftar Pengajuan untuk Ditinjau</h2>
                <p class="sp-card-note">Cari berdasarkan kode, peminjam, keperluan, atau nama barang dan saring berdasarkan status.</p>
            </div>

            <form method="GET" action="{{ route('persetujuan-peminjaman.index') }}" class="sp-toolbar-group">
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

                <button type="submit" class="sp-btn sp-btn-primary">Cari</button>
                <a href="{{ route('persetujuan-peminjaman.index') }}" class="sp-btn sp-btn-outline">Reset</a>
            </form>
        </div>

        <div class="sp-table-wrap">
            <table class="sp-table">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Peminjam</th>
                        <th>Barang &amp; Stok</th>
                        <th>Jumlah</th>
                        <th>Jadwal</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($peminjamans as $item)
                        @php
                            $badgeClass = match ($item->status) {
                                'Disetujui', 'Dipinjam' => 'sp-badge-green',
                                'Menunggu' => 'sp-badge-yellow',
                                'Selesai' => 'sp-badge-blue',
                                default => 'sp-badge-red',
                            };

                            $detailPayload = [
                                'id' => $item->id,
                                'kode_peminjaman' => $item->kode_peminjaman,
                                'user_id' => $item->user_id,
                                'peminjam' => $item->nama_peminjam ?: ($item->user?->name ?? '-'),
                                'nip' => $item->user?->nip ?: '-',
                                'departemen' => $item->departemen ?: ($item->user?->departemen ?: '-'),
                                'kontak' => $item->kontak ?: ($item->user?->no_telepon ?: ($item->user?->email ?? '-')),
                                'barang_id' => $item->barang_id,
                                'nama_barang' => $item->barang?->nama_barang ?? '-',
                                'kode_barang' => $item->barang?->kode_barang ?? '-',
                                'stok_barang' => $item->barang?->jumlah ?? 0,
                                'jumlah' => $item->jumlah,
                                'tanggal_pinjam' => $item->tanggal_pinjam?->format('Y-m-d'),
                                'tanggal_pinjam_label' => $item->tanggal_pinjam?->format('d M Y') ?? '-',
                                'tanggal_kembali_rencana' => $item->tanggal_kembali_rencana?->format('Y-m-d'),
                                'tanggal_kembali_label' => $item->tanggal_kembali_rencana?->format('d M Y') ?? '-',
                                'keperluan' => $item->keperluan,
                                'status' => $item->status,
                                'catatan_admin' => $item->catatan_admin ?? '',
                                'approver' => $item->approver?->name ?? '-',
                                'approved_at' => $item->approved_at?->format('d M Y, H:i') ?? '-',
                            ];
                        @endphp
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
                                <div class="sp-item-code">Stok saat ini: {{ $item->barang?->jumlah ?? 0 }} Unit</div>
                            </td>
                            <td>{{ $item->jumlah }} Unit</td>
                            <td>
                                <div class="sp-item-name">{{ $item->tanggal_pinjam?->format('d M Y') ?? '-' }}</div>
                                <div class="sp-item-code">Kembali: {{ $item->tanggal_kembali_rencana?->format('d M Y') ?? '-' }}</div>
                            </td>
                            <td>
                                <span class="sp-badge {{ $badgeClass }}">{{ $item->status }}</span>
                                @if ($item->catatan_admin)
                                    <div class="sp-item-code mt-1">Catatan: {{ $item->catatan_admin }}</div>
                                @endif
                            </td>
                            <td>
                                <div class="d-flex flex-column gap-2">
                                    @if ($item->status === 'Menunggu')
                                        <form method="POST" action="{{ route('persetujuan-peminjaman.setujui', $item) }}" class="d-flex gap-1">
                                            @csrf
                                            <input type="text" name="catatan_admin" class="sp-input" style="width:125px;padding:4px 8px;font-size:11px" placeholder="Catatan...">
                                            <button type="submit" class="sp-btn sp-btn-success sp-btn-sm">Setujui</button>
                                        </form>

                                        <form method="POST" action="{{ route('persetujuan-peminjaman.tolak', $item) }}" class="d-flex gap-1">
                                            @csrf
                                            <input type="text" name="catatan_admin" class="sp-input" style="width:125px;padding:4px 8px;font-size:11px" placeholder="Alasan tolak...">
                                            <button type="submit" class="sp-btn sp-btn-outline sp-btn-sm">Tolak</button>
                                        </form>
                                    @endif

                                    <div class="d-flex flex-wrap gap-1">
                                        <button
                                            type="button"
                                            class="sp-btn sp-btn-outline sp-btn-sm"
                                            data-peminjaman='@json($detailPayload)'
                                            onclick="openDetailModal(this)">
                                            Detail
                                        </button>

                                        <button
                                            type="button"
                                            class="sp-btn sp-btn-outline sp-btn-sm"
                                            data-peminjaman='@json($detailPayload)'
                                            onclick="openEditModal(this)">
                                            Edit
                                        </button>

                                        <form
                                            method="POST"
                                            action="{{ route('persetujuan-peminjaman.destroy', $item) }}"
                                            class="d-inline"
                                            onsubmit="return confirm('Hapus pengajuan {{ $item->kode_peminjaman }}?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="sp-btn sp-btn-danger sp-btn-sm">Hapus</button>
                                        </form>
                                    </div>
                                </div>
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

<!-- Modal Tambah Pengajuan (Create) -->
<div class="modal fade" id="modalTambah" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="POST" action="{{ route('persetujuan-peminjaman.store') }}">
                @csrf
                <input type="hidden" name="_form" value="tambah">

                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Tambah Pengajuan Peminjaman</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>

                <div class="modal-body">
                    @if ($errors->any() && old('_form') === 'tambah')
                        <div class="alert alert-danger py-2 px-3 small">
                            @foreach ($errors->all() as $error)
                                <div>{{ $error }}</div>
                            @endforeach
                        </div>
                    @endif

                    <div class="sp-field">
                        <label class="sp-label" for="t_user_id">Peminjam *</label>
                        <select id="t_user_id" name="user_id" class="sp-select" required>
                            <option value="">-- Pilih Peminjam --</option>
                            @foreach ($users as $u)
                                <option value="{{ $u->id }}" @selected(old('_form') === 'tambah' && (string) old('user_id') === (string) $u->id)>
                                    {{ $u->name }} ({{ $u->departemen ?: $u->role }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="sp-field">
                        <label class="sp-label" for="t_barang_id">Barang *</label>
                        <select id="t_barang_id" name="barang_id" class="sp-select" required>
                            <option value="">-- Pilih Barang --</option>
                            @foreach ($barangs as $b)
                                <option value="{{ $b->id }}" @selected(old('_form') === 'tambah' && (string) old('barang_id') === (string) $b->id)>
                                    {{ $b->kode_barang }} - {{ $b->nama_barang }} (Stok: {{ $b->jumlah }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="row g-2">
                        <div class="col-4 sp-field">
                            <label class="sp-label" for="t_jumlah">Jumlah *</label>
                            <input id="t_jumlah" type="number" name="jumlah" class="sp-input" min="1" value="{{ old('_form') === 'tambah' ? old('jumlah', 1) : 1 }}" required>
                        </div>
                        <div class="col-4 sp-field">
                            <label class="sp-label" for="t_tgl_pinjam">Tgl Pinjam *</label>
                            <input id="t_tgl_pinjam" type="date" name="tanggal_pinjam" class="sp-input" value="{{ old('_form') === 'tambah' ? old('tanggal_pinjam', date('Y-m-d')) : date('Y-m-d') }}" required>
                        </div>
                        <div class="col-4 sp-field">
                            <label class="sp-label" for="t_tgl_kembali">Rencana Kembali *</label>
                            <input id="t_tgl_kembali" type="date" name="tanggal_kembali_rencana" class="sp-input" value="{{ old('_form') === 'tambah' ? old('tanggal_kembali_rencana', date('Y-m-d', strtotime('+1 day'))) : date('Y-m-d', strtotime('+1 day')) }}" required>
                        </div>
                    </div>

                    <div class="sp-field">
                        <label class="sp-label" for="t_status">Status Awal *</label>
                        <select id="t_status" name="status" class="sp-select" required>
                            @foreach (['Menunggu', 'Disetujui', 'Dipinjam', 'Ditolak'] as $st)
                                <option value="{{ $st }}" @selected((old('_form') === 'tambah' ? old('status', 'Menunggu') : 'Menunggu') === $st)>{{ $st }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="sp-field">
                        <label class="sp-label" for="t_keperluan">Keperluan *</label>
                        <textarea id="t_keperluan" name="keperluan" class="sp-textarea" rows="2" required>{{ old('_form') === 'tambah' ? old('keperluan') : '' }}</textarea>
                    </div>

                    <div class="sp-field mb-0">
                        <label class="sp-label" for="t_catatan">Catatan Admin</label>
                        <input id="t_catatan" type="text" name="catatan_admin" class="sp-input" value="{{ old('_form') === 'tambah' ? old('catatan_admin') : '' }}" placeholder="Opsional">
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="sp-btn sp-btn-outline" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="sp-btn sp-btn-primary">Simpan Pengajuan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Detail Pengajuan (Read) -->
<div class="modal fade" id="modalDetail" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Detail Pengajuan — <span id="d_kode">-</span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="sp-info-row"><span>Peminjam</span><strong id="d_peminjam">-</strong></div>
                <div class="sp-info-row"><span>NIP / Departemen</span><strong id="d_dept">-</strong></div>
                <div class="sp-info-row"><span>Kontak</span><strong id="d_kontak">-</strong></div>
                <div class="sp-info-row"><span>Barang</span><strong id="d_barang">-</strong></div>
                <div class="sp-info-row"><span>Jumlah</span><strong id="d_jumlah">-</strong></div>
                <div class="sp-info-row"><span>Tanggal Pinjam</span><strong id="d_tgl_pinjam">-</strong></div>
                <div class="sp-info-row"><span>Rencana Kembali</span><strong id="d_tgl_kembali">-</strong></div>
                <div class="sp-info-row"><span>Status</span><strong id="d_status">-</strong></div>
                <div class="sp-info-row"><span>Diproses Oleh</span><strong id="d_approver">-</strong></div>
                <div class="sp-info-row"><span>Waktu Diproses</span><strong id="d_approved_at">-</strong></div>
                <div class="mt-3">
                    <div class="sp-label">Keperluan</div>
                    <div id="d_keperluan" class="p-2 rounded bg-light small">-</div>
                </div>
                <div class="mt-2">
                    <div class="sp-label">Catatan Admin</div>
                    <div id="d_catatan" class="p-2 rounded bg-light small">-</div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="sp-btn sp-btn-outline" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Edit Pengajuan (Update) -->
<div class="modal fade" id="modalEdit" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form id="formEditPersetujuan" method="POST">
                @csrf
                @method('PUT')
                <input type="hidden" name="_form" value="edit">
                <input type="hidden" name="_edit_id" id="e_id" value="{{ old('_form') === 'edit' ? old('_edit_id') : '' }}">

                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Edit Pengajuan <span id="e_kode_label"></span></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>

                <div class="modal-body">
                    @if ($errors->any() && old('_form') === 'edit')
                        <div class="alert alert-danger py-2 px-3 small">
                            @foreach ($errors->all() as $error)
                                <div>{{ $error }}</div>
                            @endforeach
                        </div>
                    @endif

                    <div class="sp-field">
                        <label class="sp-label" for="e_user_id">Peminjam *</label>
                        <select id="e_user_id" name="user_id" class="sp-select" required>
                            @foreach ($users as $u)
                                <option value="{{ $u->id }}" @selected(old('_form') === 'edit' && (string) old('user_id') === (string) $u->id)>
                                    {{ $u->name }} ({{ $u->departemen ?: $u->role }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="sp-field">
                        <label class="sp-label" for="e_barang_id">Barang *</label>
                        <select id="e_barang_id" name="barang_id" class="sp-select" required>
                            @foreach ($barangs as $b)
                                <option value="{{ $b->id }}" @selected(old('_form') === 'edit' && (string) old('barang_id') === (string) $b->id)>
                                    {{ $b->kode_barang }} - {{ $b->nama_barang }} (Stok: {{ $b->jumlah }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="row g-2">
                        <div class="col-4 sp-field">
                            <label class="sp-label" for="e_jumlah">Jumlah *</label>
                            <input id="e_jumlah" type="number" name="jumlah" class="sp-input" min="1" value="{{ old('_form') === 'edit' ? old('jumlah') : 1 }}" required>
                        </div>
                        <div class="col-4 sp-field">
                            <label class="sp-label" for="e_tgl_pinjam">Tgl Pinjam *</label>
                            <input id="e_tgl_pinjam" type="date" name="tanggal_pinjam" class="sp-input" value="{{ old('_form') === 'edit' ? old('tanggal_pinjam') : '' }}" required>
                        </div>
                        <div class="col-4 sp-field">
                            <label class="sp-label" for="e_tgl_kembali">Rencana Kembali *</label>
                            <input id="e_tgl_kembali" type="date" name="tanggal_kembali_rencana" class="sp-input" value="{{ old('_form') === 'edit' ? old('tanggal_kembali_rencana') : '' }}" required>
                        </div>
                    </div>

                    <div class="sp-field">
                        <label class="sp-label" for="e_status">Status *</label>
                        <select id="e_status" name="status" class="sp-select" required>
                            @foreach (['Menunggu', 'Disetujui', 'Dipinjam', 'Terlambat', 'Ditolak', 'Selesai'] as $st)
                                <option value="{{ $st }}" @selected(old('_form') === 'edit' && old('status') === $st)>{{ $st }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="sp-field">
                        <label class="sp-label" for="e_keperluan">Keperluan *</label>
                        <textarea id="e_keperluan" name="keperluan" class="sp-textarea" rows="2" required>{{ old('_form') === 'edit' ? old('keperluan') : '' }}</textarea>
                    </div>

                    <div class="sp-field mb-0">
                        <label class="sp-label" for="e_catatan">Catatan Admin</label>
                        <input id="e_catatan" type="text" name="catatan_admin" class="sp-input" value="{{ old('_form') === 'edit' ? old('catatan_admin') : '' }}">
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="sp-btn sp-btn-outline" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="sp-btn sp-btn-primary">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    function openDetailModal(button) {
        const data = JSON.parse(button.dataset.peminjaman);

        document.getElementById('d_kode').textContent = data.kode_peminjaman || '-';
        document.getElementById('d_peminjam').textContent = data.peminjam || '-';
        document.getElementById('d_dept').textContent = `${data.nip || '-'} · ${data.departemen || '-'}`;
        document.getElementById('d_kontak').textContent = data.kontak || '-';
        document.getElementById('d_barang').textContent = `${data.kode_barang || '-'} - ${data.nama_barang || '-'} (Stok: ${data.stok_barang ?? 0})`;
        document.getElementById('d_jumlah').textContent = `${data.jumlah ?? 0} Unit`;
        document.getElementById('d_tgl_pinjam').textContent = data.tanggal_pinjam_label || '-';
        document.getElementById('d_tgl_kembali').textContent = data.tanggal_kembali_label || '-';
        document.getElementById('d_status').textContent = data.status || '-';
        document.getElementById('d_approver').textContent = data.approver || '-';
        document.getElementById('d_approved_at').textContent = data.approved_at || '-';
        document.getElementById('d_keperluan').textContent = data.keperluan || '-';
        document.getElementById('d_catatan').textContent = data.catatan_admin || '-';

        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalDetail')).show();
    }

    function openEditModal(button) {
        const data = JSON.parse(button.dataset.peminjaman);

        document.getElementById('formEditPersetujuan').action = `/persetujuan-peminjaman/${data.id}`;
        document.getElementById('e_id').value = data.id;
        document.getElementById('e_kode_label').textContent = `— ${data.kode_peminjaman}`;
        document.getElementById('e_user_id').value = data.user_id ?? '';
        document.getElementById('e_barang_id').value = data.barang_id ?? '';
        document.getElementById('e_jumlah').value = data.jumlah ?? 1;
        document.getElementById('e_tgl_pinjam').value = data.tanggal_pinjam ?? '';
        document.getElementById('e_tgl_kembali').value = data.tanggal_kembali_rencana ?? '';
        document.getElementById('e_status').value = data.status ?? 'Menunggu';
        document.getElementById('e_keperluan').value = data.keperluan ?? '';
        document.getElementById('e_catatan').value = data.catatan_admin ?? '';

        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalEdit')).show();
    }

    @if ($errors->any())
        document.addEventListener('DOMContentLoaded', function () {
            @if (old('_form') === 'tambah')
                bootstrap.Modal.getOrCreateInstance(document.getElementById('modalTambah')).show();
            @elseif (old('_form') === 'edit' && old('_edit_id'))
                document.getElementById('formEditPersetujuan').action = '/persetujuan-peminjaman/' + @json(old('_edit_id'));
                bootstrap.Modal.getOrCreateInstance(document.getElementById('modalEdit')).show();
            @endif
        });
    @endif
</script>
@endsection
