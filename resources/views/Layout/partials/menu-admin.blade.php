<a href="{{ route('dashboard') }}" class="d-flex flex-column gap-1 mb-2 text-white text-decoration-none px-1">
    <div class="d-flex align-items-center justify-content-between">
        <span class="fs-4 fw-bold tracking-tight">SEPAK</span>
        <span class="brand-badge">Admin</span>
    </div>
    <small class="text-white-50" style="font-size: 11.5px;">Manajemen Aset &amp; Inventaris</small>
</a>

<hr class="my-2 border-light opacity-25">

<ul class="nav nav-pills flex-column mb-auto gap-1">

    <li class="nav-section-label">Utama</li>

    <li class="nav-item">
        <a href="{{ route('dashboard') }}" class="nav-link {{ request()->is('dashboard') ? 'active' : '' }}">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <rect x="3" y="3" width="7" height="7" rx="1"></rect>
                <rect x="14" y="3" width="7" height="7" rx="1"></rect>
                <rect x="14" y="14" width="7" height="7" rx="1"></rect>
                <rect x="3" y="14" width="7" height="7" rx="1"></rect>
            </svg>
            <span>Dashboard Admin</span>
        </a>
    </li>

    <li class="nav-section-label mt-1">Master Data</li>

    <li class="nav-item">
        <a href="{{ route('manajemen-barang.index') }}" class="nav-link {{ request()->is('manajemen-barang*') ? 'active' : '' }}">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path>
                <polyline points="3.27 6.96 12 12.01 20.73 6.96"></polyline>
                <line x1="12" y1="22.08" x2="12" y2="12"></line>
            </svg>
            <span>Manajemen Barang</span>
        </a>
    </li>

    <li class="nav-item">
        <a href="{{ route('manajemen-pengguna.index') }}" class="nav-link {{ request()->is('manajemen-pengguna*') ? 'active' : '' }}">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                <circle cx="9" cy="7" r="4"></circle>
                <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
            </svg>
            <span>Manajemen Pengguna</span>
        </a>
    </li>

    <li class="nav-section-label mt-1">Transaksi &amp; Verifikasi</li>

    <li class="nav-item">
        <a href="{{ route('persetujuan-peminjaman.index') }}" class="nav-link {{ request()->is('persetujuan-peminjaman*') ? 'active' : '' }}">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M9 11l3 3L22 4"></path>
                <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path>
            </svg>
            <span>Persetujuan Peminjaman</span>
            @if (($adminPendingCount ?? 0) > 0)
                <span class="badge rounded-pill bg-warning text-dark ms-auto">{{ $adminPendingCount }}</span>
            @endif
        </a>
    </li>

    <li class="nav-item">
        <a href="{{ route('pengembalian-barang.index') }}" class="nav-link {{ request()->is('pengembalian-barang*') ? 'active' : '' }}">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <polyline points="1 4 1 10 7 10"></polyline>
                <path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"></path>
            </svg>
            <span>Pengembalian Barang</span>
            @if (($adminOverdueCount ?? 0) > 0)
                <span class="badge rounded-pill bg-danger ms-auto">{{ $adminOverdueCount }}</span>
            @endif
        </a>
    </li>

    <li class="nav-item">
        <a href="{{ route('jadwal-pengembalian.index') }}" class="nav-link {{ request()->is('jadwal-pengembalian*') ? 'active' : '' }}">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                <line x1="16" y1="2" x2="16" y2="6"></line>
                <line x1="8" y1="2" x2="8" y2="6"></line>
                <line x1="3" y1="10" x2="21" y2="10"></line>
            </svg>
            <span>Jadwal Pengembalian</span>
        </a>
    </li>

    <li class="nav-section-label mt-1">Laporan &amp; Sistem</li>

    <li class="nav-item">
        <a href="{{ route('riwayat-peminjaman.index') }}" class="nav-link {{ request()->is('riwayat-peminjaman*') ? 'active' : '' }}">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                <polyline points="14 2 14 8 20 8"></polyline>
                <line x1="16" y1="13" x2="8" y2="13"></line>
                <line x1="16" y1="17" x2="8" y2="17"></line>
            </svg>
            <span>Laporan Peminjaman</span>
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
        <div class="small text-white-50" style="font-size: 11px;">Administrator</div>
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
    <small style="font-size: 11px;">© 2026 SEPAK · Panel Admin</small>
</div>
