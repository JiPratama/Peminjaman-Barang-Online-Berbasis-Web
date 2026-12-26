@extends('Layout.navbar')

@section('navbar')
@include('Layout.sepak-style')
<div class="sepak-page">
    <div class="sp-page-head">
        <div>
            <div class="sp-eyebrow">Sistem / Profil &amp; Keamanan</div>
            <h1 class="sp-title">Profil Saya</h1>
            <p class="sp-subtitle">Perbarui informasi kontak Anda dan jaga keamanan akun dengan password yang kuat.</p>
        </div>
    </div>

    @if (session('success'))
        <div class="alert alert-success mb-3">{{ session('success') }}</div>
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

    <div class="row g-4">
        <div class="col-lg-6">
            <div class="sp-card sp-card-pad">
                <h2 class="sp-card-title">Informasi Akun</h2>
                <p class="sp-card-note mb-3">Email, NIP, peran, dan kuota pinjam dikelola oleh administrator.</p>

                <form method="POST" action="{{ route('profil.update') }}">
                    @csrf
                    @method('PUT')

                    <div class="sp-field">
                        <label class="sp-label">Email</label>
                        <input class="sp-input" value="{{ $user->email }}" readonly>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="sp-label">NIP</label>
                            <input class="sp-input" value="{{ $user->nip ?: '-' }}" readonly>
                        </div>
                        <div class="col-md-6">
                            <label class="sp-label">Peran &amp; Kuota</label>
                            <input class="sp-input" value="{{ ucfirst($user->role) }} (Kuota {{ $user->kuota_pinjam }} unit)" readonly>
                        </div>
                    </div>

                    <div class="sp-field">
                        <label class="sp-label" for="name">Nama Lengkap *</label>
                        <input id="name" name="name" class="sp-input" value="{{ old('name', $user->name) }}" required>
                    </div>

                    <div class="sp-field">
                        <label class="sp-label" for="departemen">Departemen</label>
                        <input id="departemen" name="departemen" class="sp-input" value="{{ old('departemen', $user->departemen) }}">
                    </div>

                    <div class="sp-field">
                        <label class="sp-label" for="no_telepon">Nomor Telepon</label>
                        <input id="no_telepon" name="no_telepon" class="sp-input" value="{{ old('no_telepon', $user->no_telepon) }}">
                    </div>

                    <button type="submit" class="sp-btn sp-btn-primary">Simpan Perubahan Profil</button>
                </form>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="sp-card sp-card-pad">
                <h2 class="sp-card-title">Ubah Password</h2>
                <p class="sp-card-note mb-3">Gunakan minimal 8 karakter kombinasi huruf dan angka.</p>

                <form method="POST" action="{{ route('profil.password') }}">
                    @csrf
                    @method('PUT')

                    <div class="sp-field">
                        <label class="sp-label" for="current_password">Password Saat Ini *</label>
                        <input id="current_password" type="password" name="current_password" class="sp-input" autocomplete="current-password" required>
                    </div>

                    <div class="sp-field">
                        <label class="sp-label" for="password">Password Baru *</label>
                        <input id="password" type="password" name="password" class="sp-input" minlength="8" autocomplete="new-password" required>
                    </div>

                    <div class="sp-field">
                        <label class="sp-label" for="password_confirmation">Konfirmasi Password Baru *</label>
                        <input id="password_confirmation" type="password" name="password_confirmation" class="sp-input" minlength="8" autocomplete="new-password" required>
                    </div>

                    <button type="submit" class="sp-btn sp-btn-primary">Perbarui Password</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
