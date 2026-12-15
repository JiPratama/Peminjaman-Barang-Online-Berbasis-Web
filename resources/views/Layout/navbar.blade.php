<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>SEPAK</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .sidebar {
            background-color: #264191;
        }

        .sidebar .nav-link {
            color: white;
            border-radius: 8px;
            padding: 10px 16px;
            transition: all 0.2s ease-in-out;
        }

        .sidebar .nav-link:hover {
            background-color: white;
            color: #264191 !important;
        }

        .sidebar .nav-link.active {
            background-color: rgba(255, 255, 255, 0.18);
            color: white;
            font-weight: 600;
        }

        .sidebar .nav-link.active:hover {
            background-color: white;
            color: #264191 !important;
        }
    </style>
</head>

<body>

    <div class="d-flex">

        <aside class="sidebar d-flex flex-column flex-shrink-0 p-3 text-white min-vh-100" style="width: 250px;">

            <a href="{{ url('/dashboard') }}" class="d-flex align-items-center mb-4 text-white text-decoration-none">
                <span class="fs-4 fw-bold">SEPAK</span>
            </a>

            <hr>

            <ul class="nav nav-pills flex-column mb-auto gap-2">

                <li class="nav-item">
                    <a href="{{ url('/dashboard') }}" class="nav-link {{ request()->is('dashboard') ? 'active' : '' }}">
                        Dashboard
                    </a>
                </li>

                <li>
                    <a href="{{ route('manajemen-barang.index') }}" class="nav-link {{ request()->is('manajemen-barang*') ? 'active' : '' }}">
                        Manajemen Barang
                    </a>
                </li>

                <li>
                    <a href="{{ route('manajemen-pengguna.index') }}" class="nav-link {{ request()->is('manajemen-pengguna*') ? 'active' : '' }}">
                        Manajemen Pengguna
                    </a>
                </li>

                <li>
                    <a href="{{ url('/formulir-peminjaman') }}" class="nav-link {{ request()->is('formulir-peminjaman*') ? 'active' : '' }}">
                        Peminjaman
                    </a>
                </li>

                <li>
                    <a href="{{ url('/persetujuan-peminjaman') }}" class="nav-link {{ request()->is('persetujuan-peminjaman*') ? 'active' : '' }}">
                        Persetujuan
                    </a>
                </li>

                <li>
                    <a href="{{ route('pengembalian-barang.index') }}" class="nav-link {{ request()->is('pengembalian-barang*') ? 'active' : '' }}">
                        Pengembalian
                    </a>
                </li>

                <li>
                    <a href="{{ url('/riwayat-peminjaman') }}" class="nav-link {{ request()->is('riwayat-peminjaman*') ? 'active' : '' }}">
                        Laporan
                    </a>
                </li>

                <li>
                    <a href="{{ route('tentang-kami') }}" class="nav-link {{ request()->is('tentang-kami*') ? 'active' : '' }}">
                        Tentang Kami
                    </a>
                </li>

            </ul>

            <hr>

            @auth
                <div class="mb-2 small text-white-50">
                    Login sebagai: <strong class="text-white">{{ Auth::user()->name }}</strong>
                </div>
                <form action="{{ route('logout') }}" method="POST" class="mb-3">
                    @csrf
                    <button type="submit" class="btn btn-outline-light btn-sm w-100">
                        Keluar
                    </button>
                </form>
            @endauth

            <div class="text-white">
                <small>© 2026 SEPAK</small>
            </div>

        </aside>

        <main class="flex-grow-1 p-4">
            @yield('navbar')
        </main>

    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>