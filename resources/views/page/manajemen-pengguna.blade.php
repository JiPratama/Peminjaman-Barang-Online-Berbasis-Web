@extends('Layout.navbar-admin')

@section('navbar')
@include('Layout.sepak-style')

<div class="sepak-page">
    <div class="sp-page-head">
        <div>
            <div class="sp-eyebrow">Master Data / Pengguna</div>
            <h1 class="sp-title">Manajemen Pengguna</h1>
            <p class="sp-subtitle">Kelola akun admin dan karyawan, departemen, kuota pinjam, serta status aktif pengguna.</p>
        </div>
    </div>

    @if (session('success'))
        <div class="alert alert-success mb-3">{{ session('success') }}</div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger mb-3">{{ session('error') }}</div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger mb-3">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="sp-stat-grid">
        <div class="sp-card sp-stat">
            <div class="sp-stat-icon">☰</div>
            <div>
                <div class="sp-stat-label">Total Pengguna</div>
                <div class="sp-stat-value">{{ $stats['total'] ?? 0 }}</div>
                <div class="sp-stat-foot">Terdaftar di sistem</div>
            </div>
        </div>
        <div class="sp-card sp-stat">
            <div class="sp-stat-icon">★</div>
            <div>
                <div class="sp-stat-label">Administrator</div>
                <div class="sp-stat-value">{{ $stats['admin'] ?? 0 }}</div>
                <div class="sp-stat-foot">Akses penuh sistem</div>
            </div>
        </div>
        <div class="sp-card sp-stat">
            <div class="sp-stat-icon">☺</div>
            <div>
                <div class="sp-stat-label">Karyawan</div>
                <div class="sp-stat-value">{{ $stats['karyawan'] ?? 0 }}</div>
                <div class="sp-stat-foot">Peminjam aset</div>
            </div>
        </div>
        <div class="sp-card sp-stat">
            <div class="sp-stat-icon">!</div>
            <div>
                <div class="sp-stat-label">Akun Nonaktif</div>
                <div class="sp-stat-value">{{ $stats['nonaktif'] ?? 0 }}</div>
                <div class="sp-stat-foot">Tidak dapat login</div>
            </div>
        </div>
    </div>

    <div class="sp-card sp-card-pad mb-4">
        <h2 class="sp-card-title mb-3">Tambah Pengguna Baru</h2>
        <form action="{{ route('manajemen-pengguna.store') }}" method="POST" class="row g-3">
            @csrf
            <div class="col-md-3">
                <label class="form-label sp-small">NIP</label>
                <input type="text" name="nip" value="{{ old('nip') }}" class="sp-input" placeholder="Opsional">
            </div>
            <div class="col-md-4">
                <label class="form-label sp-small">Nama Lengkap *</label>
                <input type="text" name="name" value="{{ old('name') }}" class="sp-input" required>
            </div>
            <div class="col-md-5">
                <label class="form-label sp-small">Email *</label>
                <input type="email" name="email" value="{{ old('email') }}" class="sp-input" required>
            </div>

            <div class="col-md-3">
                <label class="form-label sp-small">Peran (Role) *</label>
                <select name="role" class="sp-select" required>
                    <option value="karyawan" @selected(old('role', 'karyawan') === 'karyawan')>Karyawan</option>
                    <option value="admin" @selected(old('role') === 'admin')>Admin</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label sp-small">Departemen</label>
                <input type="text" name="departemen" value="{{ old('departemen') }}" class="sp-input" placeholder="Contoh: Divisi IT">
            </div>
            <div class="col-md-3">
                <label class="form-label sp-small">No. Telepon</label>
                <input type="text" name="no_telepon" value="{{ old('no_telepon') }}" class="sp-input" placeholder="08xxxxxxxxxx">
            </div>
            <div class="col-md-1">
                <label class="form-label sp-small">Kuota *</label>
                <input type="number" name="kuota_pinjam" value="{{ old('kuota_pinjam', 3) }}" min="1" max="50" class="sp-input" required>
            </div>
            <div class="col-md-2">
                <label class="form-label sp-small">Status *</label>
                <select name="is_active" class="sp-select" required>
                    <option value="1" @selected(old('is_active', '1') === '1')>Aktif</option>
                    <option value="0" @selected(old('is_active') === '0')>Nonaktif</option>
                </select>
            </div>

            <div class="col-md-3">
                <label class="form-label sp-small">Password *</label>
                <input type="password" name="password" class="sp-input" required>
            </div>
            <div class="col-md-3">
                <label class="form-label sp-small">Konfirmasi Password *</label>
                <input type="password" name="password_confirmation" class="sp-input" required>
            </div>
            <div class="col-md-6 d-flex align-items-end justify-content-end">
                <button type="submit" class="sp-btn sp-btn-primary">Simpan Pengguna</button>
            </div>
        </form>
    </div>

    <div class="sp-card sp-card-pad">
        <div class="sp-toolbar">
            <div>
                <h2 class="sp-card-title">Daftar Pengguna</h2>
                <p class="sp-card-note">Kelola informasi akun dan hak akses pengguna SEPAK.</p>
            </div>

            <form method="GET" action="{{ route('manajemen-pengguna.index') }}" class="sp-toolbar-group">
                <input
                    type="search"
                    name="search"
                    class="sp-input sp-search"
                    placeholder="Cari nama, email, NIP, departemen..."
                    value="{{ request()->query('search') }}">

                <select name="role" class="sp-select" style="width: 150px;" onchange="this.form.submit()">
                    <option value="">Semua Role</option>
                    <option value="admin" @selected(request()->query('role') === 'admin')>Admin</option>
                    <option value="karyawan" @selected(request()->query('role') === 'karyawan')>Karyawan</option>
                </select>

                <button type="submit" class="sp-btn sp-btn-primary">Cari</button>
                <a href="{{ route('manajemen-pengguna.index') }}" class="sp-btn sp-btn-outline">Reset</a>
            </form>
        </div>

        <div class="sp-table-wrap">
            <table class="sp-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Pengguna</th>
                        <th>Role</th>
                        <th>Departemen &amp; Kontak</th>
                        <th>Kuota</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($users ?? [] as $index => $user)
                        <tr>
                            <td>{{ $index + 1 }}</td>
                            <td>
                                <div class="sp-item-name">{{ $user->name }}</div>
                                <div class="sp-item-code">
                                    {{ $user->email }}
                                    @if ($user->nip)
                                        · NIP: {{ $user->nip }}
                                    @endif
                                </div>
                            </td>
                            <td>
                                <span class="sp-badge {{ $user->role === 'admin' ? 'sp-badge-blue' : 'sp-badge-gray' }}">
                                    {{ ucfirst($user->role) }}
                                </span>
                            </td>
                            <td>
                                <div>{{ $user->departemen ?: '-' }}</div>
                                <div class="sp-item-code">{{ $user->no_telepon ?: '-' }}</div>
                            </td>
                            <td>{{ $user->kuota_pinjam }} unit</td>
                            <td>
                                <span class="sp-badge {{ $user->is_active ? 'sp-badge-green' : 'sp-badge-red' }}">
                                    {{ $user->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td>
                                <button type="button"
                                    class="sp-btn sp-btn-outline sp-btn-sm"
                                    data-bs-toggle="modal"
                                    data-bs-target="#editUserModal{{ $user->id }}">
                                    Edit
                                </button>

                                @if (Auth::id() !== $user->id)
                                    <form action="{{ route('manajemen-pengguna.destroy', $user) }}"
                                        method="POST"
                                        class="d-inline"
                                        onsubmit="return confirm('Yakin ingin menghapus pengguna ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="sp-btn sp-btn-danger sp-btn-sm">Hapus</button>
                                    </form>
                                @endif
                            </td>
                        </tr>

                        <div class="modal fade" id="editUserModal{{ $user->id }}" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-lg">
                                <div class="modal-content">
                                    <form action="{{ route('manajemen-pengguna.update', $user) }}" method="POST">
                                        @csrf
                                        @method('PUT')
                                        <div class="modal-header">
                                            <h5 class="modal-title">Edit Pengguna: {{ $user->name }}</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body">
                                            <div class="row g-3">
                                                <div class="col-md-4">
                                                    <label class="form-label">NIP</label>
                                                    <input type="text" name="nip" value="{{ $user->nip }}" class="form-control">
                                                </div>
                                                <div class="col-md-4">
                                                    <label class="form-label">Nama Lengkap *</label>
                                                    <input type="text" name="name" value="{{ $user->name }}" class="form-control" required>
                                                </div>
                                                <div class="col-md-4">
                                                    <label class="form-label">Email *</label>
                                                    <input type="email" name="email" value="{{ $user->email }}" class="form-control" required>
                                                </div>
                                                <div class="col-md-3">
                                                    <label class="form-label">Role *</label>
                                                    <select name="role" class="form-select" required>
                                                        <option value="karyawan" @selected($user->role === 'karyawan')>Karyawan</option>
                                                        <option value="admin" @selected($user->role === 'admin')>Admin</option>
                                                    </select>
                                                </div>
                                                <div class="col-md-3">
                                                    <label class="form-label">Departemen</label>
                                                    <input type="text" name="departemen" value="{{ $user->departemen }}" class="form-control">
                                                </div>
                                                <div class="col-md-3">
                                                    <label class="form-label">No. Telepon</label>
                                                    <input type="text" name="no_telepon" value="{{ $user->no_telepon }}" class="form-control">
                                                </div>
                                                <div class="col-md-3">
                                                    <label class="form-label">Kuota Pinjam *</label>
                                                    <input type="number" name="kuota_pinjam" value="{{ $user->kuota_pinjam }}" min="1" max="50" class="form-control" required>
                                                </div>
                                                <div class="col-md-4">
                                                    <label class="form-label">Status Akun *</label>
                                                    <select name="is_active" class="form-select" required>
                                                        <option value="1" @selected($user->is_active)>Aktif</option>
                                                        <option value="0" @selected(!$user->is_active)>Nonaktif</option>
                                                    </select>
                                                </div>
                                                <div class="col-md-4">
                                                    <label class="form-label">Password Baru (Opsional)</label>
                                                    <input type="password" name="password" class="form-control">
                                                </div>
                                                <div class="col-md-4">
                                                    <label class="form-label">Konfirmasi Password Baru</label>
                                                    <input type="password" name="password_confirmation" class="form-control">
                                                </div>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                            <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-4 sp-muted">
                                Belum ada data pengguna.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
