@extends('layouts.app')

@section('title', 'Manajemen Pengguna')

@section('content')
<div class="sepak-page">
    <div class="sp-page-head">
        <div>
            <div class="sp-eyebrow">Sistem / Manajemen Pengguna</div>
            <h1 class="sp-title">Manajemen Pengguna</h1>
            <p class="sp-subtitle">Kelola akun administrator, karyawan, batas kuota pinjam, dan status aktif akun.</p>
        </div>

        <button type="button" class="sp-btn sp-btn-primary" data-bs-toggle="modal" data-bs-target="#modalTambahUser">
            + Tambah Pengguna
        </button>
    </div>

    @include('layouts.flash')

    <div class="sp-stat-grid">
        @foreach([
            ['Total Akun', $stats['total'], 'Seluruh akun terdaftar'],
            ['Administrator', $stats['admin'], 'Pengelola sarpras & persetujuan'],
            ['Karyawan', $stats['karyawan'], 'Pemohon peminjaman'],
            ['Akun Nonaktif', $stats['nonaktif'], 'Tidak dapat login'],
        ] as $item)
            <div class="sp-card sp-stat">
                <div>
                    <div class="sp-stat-label">{{ $item[0] }}</div>
                    <div class="sp-stat-value">{{ $item[1] }}</div>
                    <div class="sp-stat-foot">{{ $item[2] }}</div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="sp-card sp-card-pad">
        <form method="GET" action="{{ route('pengguna.index') }}" class="sp-toolbar-group mb-3">
            <input
                type="search"
                name="search"
                class="sp-input sp-search"
                value="{{ request('search') }}"
                placeholder="Cari nama, email, NIP, atau departemen...">

            <select name="role" class="sp-select" onchange="this.form.submit()">
                <option value="">Semua Peran</option>
                <option value="admin" @selected(request('role') === 'admin')>Admin</option>
                <option value="karyawan" @selected(request('role') === 'karyawan')>Karyawan</option>
            </select>

            <select name="status" class="sp-select" onchange="this.form.submit()">
                <option value="">Semua Status</option>
                <option value="aktif" @selected(request('status') === 'aktif')>Aktif</option>
                <option value="nonaktif" @selected(request('status') === 'nonaktif')>Nonaktif</option>
            </select>

            <button type="submit" class="sp-btn sp-btn-primary">Cari</button>
            <a href="{{ route('pengguna.index') }}" class="sp-btn sp-btn-outline">Reset</a>
        </form>

        <div class="sp-table-wrap">
            <table class="sp-table">
                <thead>
                    <tr>
                        <th>Pengguna</th>
                        <th>NIP &amp; Departemen</th>
                        <th>Peran</th>
                        <th>Kuota (Aktif / Maks)</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($users as $u)
                        @php
                            $isSelf = $u->id === auth()->id();
                            $userPayload = [
                                'update_url' => route('pengguna.update', $u),
                                'nip' => $u->nip,
                                'name' => $u->name,
                                'email' => $u->email,
                                'role' => $u->role,
                                'departemen' => $u->departemen,
                                'no_telepon' => $u->no_telepon,
                                'kuota_pinjam' => $u->kuota_pinjam,
                                'is_active' => $u->is_active ? '1' : '0',
                            ];
                        @endphp
                        <tr>
                            <td>
                                <div class="sp-item-name">
                                    {{ $u->name }}
                                    @if($isSelf)
                                        <span class="sp-badge sp-badge-blue ms-1">Anda</span>
                                    @endif
                                </div>
                                <div class="sp-item-code">{{ $u->email }}</div>
                            </td>
                            <td>
                                <div>{{ $u->nip ?: '-' }}</div>
                                <div class="sp-item-code">{{ $u->departemen ?: '-' }}</div>
                            </td>
                            <td>
                                <span class="sp-badge {{ $u->isAdmin() ? 'sp-badge-blue' : 'sp-badge-gray' }}">
                                    {{ $u->isAdmin() ? 'Admin' : 'Karyawan' }}
                                </span>
                            </td>
                            <td>
                                <strong>{{ (int) ($u->pinjaman_aktif ?? 0) }}</strong>
                                <span class="sp-small sp-muted">/ {{ $u->kuota_pinjam }} unit</span>
                            </td>
                            <td>
                                <span class="sp-badge {{ $u->is_active ? 'sp-badge-green' : 'sp-badge-red' }}">
                                    {{ $u->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td>
                                <div class="d-flex gap-1">
                                    <button
                                        type="button"
                                        class="sp-btn sp-btn-outline sp-btn-sm"
                                        data-user="{{ json_encode($userPayload) }}"
                                        onclick="openEditUserModal(this)">
                                        Edit
                                    </button>

                                    @if(! $isSelf)
                                        <form method="POST"
                                              action="{{ route('pengguna.toggle-active', $u) }}"
                                              onsubmit="return confirm('{{ $u->is_active ? 'Nonaktifkan' : 'Aktifkan' }} akun {{ addslashes($u->name) }}?')">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="sp-btn {{ $u->is_active ? 'sp-btn-danger' : 'sp-btn-success' }} sp-btn-sm">
                                                {{ $u->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-4 sp-muted">Data pengguna tidak ditemukan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-3">
            {{ $users->links() }}
        </div>
    </div>
</div>

{{-- Modal Tambah Pengguna --}}
<div class="modal fade" id="modalTambahUser" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius: 14px; border: 1px solid var(--sp-border);">
            <form method="POST" action="{{ route('pengguna.store') }}">
                @csrf
                <input type="hidden" name="_form_type" value="tambah_user">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Tambah Pengguna Baru</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-2 mb-2">
                        <div class="col-md-6">
                            <label class="sp-label">Nama Lengkap *</label>
                            <input class="sp-input" name="name" value="{{ old('_form_type') === 'tambah_user' ? old('name') : '' }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="sp-label">NIP</label>
                            <input class="sp-input" name="nip" value="{{ old('_form_type') === 'tambah_user' ? old('nip') : '' }}">
                        </div>
                    </div>

                    <div class="mb-2">
                        <label class="sp-label">Alamat Email *</label>
                        <input type="email" class="sp-input" name="email" value="{{ old('_form_type') === 'tambah_user' ? old('email') : '' }}" required>
                    </div>

                    <div class="row g-2 mb-2">
                        <div class="col-md-6">
                            <label class="sp-label">Departemen</label>
                            <input class="sp-input" name="departemen" value="{{ old('_form_type') === 'tambah_user' ? old('departemen') : '' }}">
                        </div>
                        <div class="col-md-6">
                            <label class="sp-label">No. Telepon</label>
                            <input class="sp-input" name="no_telepon" value="{{ old('_form_type') === 'tambah_user' ? old('no_telepon') : '' }}">
                        </div>
                    </div>

                    <div class="row g-2 mb-2">
                        <div class="col-md-4">
                            <label class="sp-label">Peran *</label>
                            <select class="sp-select" name="role" required>
                                <option value="karyawan">Karyawan</option>
                                <option value="admin">Admin</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="sp-label">Kuota Pinjam *</label>
                            <input type="number" class="sp-input" name="kuota_pinjam" min="1" max="20" value="3" required>
                        </div>
                        <div class="col-md-4">
                            <label class="sp-label">Status *</label>
                            <select class="sp-select" name="is_active" required>
                                <option value="1">Aktif</option>
                                <option value="0">Nonaktif</option>
                            </select>
                        </div>
                    </div>

                    <div class="row g-2">
                        <div class="col-md-6">
                            <label class="sp-label">Password * (min. 8)</label>
                            <input type="password" class="sp-input" name="password" minlength="8" required>
                        </div>
                        <div class="col-md-6">
                            <label class="sp-label">Konfirmasi Password *</label>
                            <input type="password" class="sp-input" name="password_confirmation" minlength="8" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="sp-btn sp-btn-outline" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="sp-btn sp-btn-primary">Simpan Pengguna</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Modal Edit Pengguna --}}
<div class="modal fade" id="modalEditUser" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius: 14px; border: 1px solid var(--sp-border);">
            <form id="formEditUser" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Edit Data Pengguna</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-2 mb-2">
                        <div class="col-md-6">
                            <label class="sp-label">Nama Lengkap *</label>
                            <input id="eu_name" class="sp-input" name="name" required>
                        </div>
                        <div class="col-md-6">
                            <label class="sp-label">NIP</label>
                            <input id="eu_nip" class="sp-input" name="nip">
                        </div>
                    </div>

                    <div class="mb-2">
                        <label class="sp-label">Alamat Email *</label>
                        <input id="eu_email" type="email" class="sp-input" name="email" required>
                    </div>

                    <div class="row g-2 mb-2">
                        <div class="col-md-6">
                            <label class="sp-label">Departemen</label>
                            <input id="eu_departemen" class="sp-input" name="departemen">
                        </div>
                        <div class="col-md-6">
                            <label class="sp-label">No. Telepon</label>
                            <input id="eu_telepon" class="sp-input" name="no_telepon">
                        </div>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-md-4">
                            <label class="sp-label">Peran *</label>
                            <select id="eu_role" class="sp-select" name="role" required>
                                <option value="karyawan">Karyawan</option>
                                <option value="admin">Admin</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="sp-label">Kuota Pinjam *</label>
                            <input id="eu_kuota" type="number" class="sp-input" name="kuota_pinjam" min="1" max="20" required>
                        </div>
                        <div class="col-md-4">
                            <label class="sp-label">Status *</label>
                            <select id="eu_active" class="sp-select" name="is_active" required>
                                <option value="1">Aktif</option>
                                <option value="0">Nonaktif</option>
                            </select>
                        </div>
                    </div>

                    <hr class="sp-divider">
                    <p class="sp-small sp-muted mb-2">Kosongkan kolom password jika tidak ingin mereset password pengguna.</p>
                    <div class="row g-2">
                        <div class="col-md-6">
                            <label class="sp-label">Password Baru</label>
                            <input id="eu_pass" type="password" class="sp-input" name="password" minlength="8">
                        </div>
                        <div class="col-md-6">
                            <label class="sp-label">Konfirmasi Password Baru</label>
                            <input id="eu_pass_conf" type="password" class="sp-input" name="password_confirmation" minlength="8">
                        </div>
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
@endsection

@push('scripts')
<script>
    function openEditUserModal(button) {
        const user = JSON.parse(button.dataset.user);
        document.getElementById('formEditUser').action = user.update_url;
        document.getElementById('eu_name').value = user.name ?? '';
        document.getElementById('eu_nip').value = user.nip ?? '';
        document.getElementById('eu_email').value = user.email ?? '';
        document.getElementById('eu_departemen').value = user.departemen ?? '';
        document.getElementById('eu_telepon').value = user.no_telepon ?? '';
        document.getElementById('eu_role').value = user.role ?? 'karyawan';
        document.getElementById('eu_kuota').value = user.kuota_pinjam ?? 3;
        document.getElementById('eu_active').value = user.is_active ?? '1';
        document.getElementById('eu_pass').value = '';
        document.getElementById('eu_pass_conf').value = '';

        new bootstrap.Modal(document.getElementById('modalEditUser')).show();
    }

    @if($errors->any() && old('_form_type') === 'tambah_user')
        document.addEventListener('DOMContentLoaded', () => {
            new bootstrap.Modal(document.getElementById('modalTambahUser')).show();
        });
    @endif
</script>
@endpush
