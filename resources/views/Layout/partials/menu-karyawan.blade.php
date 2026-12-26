<a href="{{ route('dashboard.karyawan') }}" class="d-flex flex-column gap-1 mb-2 text-white text-decoration-none px-1">
    <div class="d-flex align-items-center justify-content-between">
        <span class="fs-4 fw-bold tracking-tight">SEPAK</span>
        <span class="brand-badge">Karyawan</span>
    </div>
    <small class="text-white-50" style="font-size: 11.5px;">Portal Peminjaman Barang</small>
</a>

<hr class="my-2 border-light opacity-25">

<ul class="nav nav-pills flex-column mb-auto gap-1">

    <li class="nav-section-label">Beranda</li>

    <li class="nav-item">
        <a href="{{ route('dashboard.karyawan') }}" class="nav-link {{ request()->is('dashboard-karyawan*') ? 'active' : '' }}">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                <polyline points="9 22 9 12 15 12 15 22"></polyline>
            </svg>
            <span>Dashboard Saya</span>
        </a>
    </li>

    <li class="nav-item">
        <a href="{{ route('katalog-barang.index') }}" class="nav-link {{ request()->is('katalog-barang*') ? 'active' : '' }}">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path>
                <polyline points="3.27 6.96 12 12.01 20.73 6.96"></polyline>
                <line x1="12" y1="22.08" x2="12" y2="12"></line>
            </svg>
            <span>Katalog Barang</span>
        </a>
    </li>

    <li class="nav-section-label mt-1">Peminjaman</li>

    <li class="nav-item">
        <a href="{{ route('formulir-peminjaman.index') }}" class="nav-link {{ request()->is('formulir-peminjaman*') ? 'active' : '' }}">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <line x1="12" y1="5" x2="12" y2="19"></line>
                <line x1="5" y1="12" x2="19" y2="12"></line>
            </svg>
            <span>Ajukan Peminjaman</span>
        </a>
    </li>

    <li class="nav-item">
        <a href="{{ route('permohonan.index') }}" class="nav-link {{ request()->is('permohonan*') ? 'active' : '' }}">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"></path>
                <rect x="8" y="2" width="8" height="4" rx="1" ry="1"></rect>
            </svg>
            <span>Permohonan Saya</span>
        </a>
    </li>

    <li class="nav-item">
        <a href="{{ route('jadwal-pengembalian.index') }}" class="nav-link {{ request()->is('jadwal-pengembalian*') ? 'active' : '' }}">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="12" cy="12" r="10"></circle>
                <polyline points="12 6 12 12 16 14"></polyline>
            </svg>
            <span>Jadwal Pengembalian</span>
        </a>
    </li>

    <li class="nav-section-label mt-1">Arsip &amp; Informasi</li>

    <li class="nav-item">
        <a href="{{ route('riwayat-peminjaman.index') }}" class="nav-link {{ request()->is('riwayat-peminjaman*') ? 'active' : '' }}">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <polyline points="12 8 12 12 14 14"></polyline>
                <path d="M3.05 11a9 9 0 1 1 .5 4m-.5 5v-5h5"></path>
            </svg>
            <span>Riwayat Peminjaman</span>
        </a>
    </li>

    <li class="nav-item">
        <a href="{{ route('profil.edit') }}" class="nav-link {{ request()->is('profil*') ? 'active' : '' }}">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                <circle cx="12" cy="7" r="4"></circle>
            </svg>
            <span>Profil Saya</span>
        </a>
    </li>

    <li class="nav-item">
        <a href="{{ route('tentang-kami') }}" class="nav-link {{ request()->is('tentang-kami*') ? 'active' : '' }}">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="12" cy="12" r="10"></circle>
                <line x1="12" y1="16" x2="12" y2="12"></line>
                <line x1="12" y1="8" x2="12.01" y2="8"></line>
            </svg>
            <span>Tentang Kami</span>
        </a>
    </li>

</ul>

<hr class="my-3 border-light opacity-25">

@auth
    <div class="user-box mb-2">
        <div class="small text-white-50" style="font-size: 11px;">
            Karyawan{{ Auth::user()->departemen ? ' · ' . Auth::user()->departemen : '' }}
        </div>
        <div class="fw-semibold text-white text-truncate" style="font-size: 13px;">{{ Auth::user()->name }}</div>
    </div>
    <form action="{{ route('logout') }}" method="POST" class="mb-2">
        @csrf
        <button type="submit" class="btn btn-outline-light btn-sm w-100">
            Keluar
        </button>
    </form>
@endauth

<div class="text-white-50 px-1">
    <small style="font-size: 11px;">© 2026 SEPAK · Portal Karyawan</small>
</div>
