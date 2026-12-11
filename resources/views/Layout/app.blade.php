<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'SEPAK') — Sistem Peminjaman Barang Online</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    @include('layouts.sepak-style')
</head>
<body>
@php
    $currentUser = auth()->user();
    $isAdmin = $currentUser?->isAdmin() ?? false;
    $initials = collect(explode(' ', trim((string) ($currentUser?->name ?? 'U'))))
        ->filter()
        ->take(2)
        ->map(fn (string $part): string => strtoupper(mb_substr($part, 0, 1)))
        ->implode('');
@endphp

<div class="sp-shell">
    {{-- Sidebar Desktop --}}
    <aside class="sp-sidebar">
        @include('layouts.sidebar-nav', ['isAdmin' => $isAdmin])
    </aside>

    {{-- Offcanvas Sidebar Mobile --}}
    <div class="offcanvas offcanvas-start text-white" tabindex="-1" id="mobileSidebar"
         style="width: 270px; background: linear-gradient(180deg, #1d3478 0%, #264191 100%);">
        <div class="offcanvas-header pb-0">
            <span class="fw-bold">Menu SEPAK</span>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Tutup"></button>
        </div>
        <div class="offcanvas-body d-flex flex-column pt-2">
            @include('layouts.sidebar-nav', ['isAdmin' => $isAdmin])
        </div>
    </div>

    <div class="sp-main-col">
        {{-- Top Header --}}
        <header class="sp-topbar">
            <div class="sp-topbar-left">
                <button type="button" class="sp-menu-toggle" data-bs-toggle="offcanvas" data-bs-target="#mobileSidebar" aria-label="Buka menu">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <line x1="3" y1="6" x2="21" y2="6"></line>
                        <line x1="3" y1="12" x2="21" y2="12"></line>
                        <line x1="3" y1="18" x2="21" y2="18"></line>
                    </svg>
                </button>
                <span class="fw-semibold text-truncate d-none d-sm-inline" style="font-size: 13px; color: var(--sp-muted);">
                    Portal Peminjaman &amp; Inventaris Barang Online
                </span>
            </div>

            <div class="sp-topbar-user">
                <a href="{{ route('profil.edit') }}" class="d-flex align-items-center gap-2 text-decoration-none">
                    <div class="sp-user-meta">
                        <div class="sp-user-name">{{ $currentUser->name }}</div>
                        <div class="sp-user-role">
                            {{ $isAdmin ? 'Administrator' : 'Karyawan' }}
                            @if($currentUser->departemen)
                                · {{ $currentUser->departemen }}
                            @endif
                        </div>
                    </div>
                    <div class="sp-avatar">{{ $initials ?: 'U' }}</div>
                </a>

                <form method="POST" action="{{ route('logout') }}" class="m-0">
                    @csrf
                    <button type="submit" class="sp-btn sp-btn-outline sp-btn-sm" title="Keluar dari akun">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                            <polyline points="16 17 21 12 16 7"></polyline>
                            <line x1="21" y1="12" x2="9" y2="12"></line>
                        </svg>
                        <span>Keluar</span>
                    </button>
                </form>
            </div>
        </header>

        {{-- Main Content --}}
        <main class="sp-content">
            @yield('content')
        </main>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
@stack('scripts')
</body>
</html>
