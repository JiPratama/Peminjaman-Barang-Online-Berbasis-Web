<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>SEPAK — Portal Karyawan</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .sidebar-karyawan {
            background: linear-gradient(180deg, #264191 0%, #1c538e 100%);
            width: 260px;
        }

        .sidebar-karyawan .brand-badge {
            display: inline-block;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 0.6px;
            text-transform: uppercase;
            padding: 3px 8px;
            border-radius: 999px;
            background-color: rgba(255, 255, 255, 0.18);
            color: #e6f2ff;
        }

        .sidebar-karyawan .nav-section-label {
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.7px;
            color: rgba(255, 255, 255, 0.55);
            padding: 8px 14px 4px;
        }

        .sidebar-karyawan .nav-link {
            color: rgba(255, 255, 255, 0.92);
            border-radius: 8px;
            padding: 9px 14px;
            font-size: 13.5px;
            display: flex;
            align-items: center;
            gap: 10px;
            transition: all 0.2s ease-in-out;
        }

        .sidebar-karyawan .nav-link svg {
            width: 17px;
            height: 17px;
            flex-shrink: 0;
            opacity: 0.9;
        }

        .sidebar-karyawan .nav-link:hover {
            background-color: #ffffff;
            color: #264191 !important;
        }

        .sidebar-karyawan .nav-link.active {
            background-color: rgba(255, 255, 255, 0.22);
            color: #ffffff;
            font-weight: 600;
        }

        .sidebar-karyawan .nav-link.active:hover {
            background-color: #ffffff;
            color: #264191 !important;
        }

        .sidebar-karyawan .user-box {
            background-color: rgba(0, 0, 0, 0.16);
            border-radius: 10px;
            padding: 10px 12px;
        }

        .mobile-bar-karyawan {
            background: #264191;
            color: #ffffff;
        }
    </style>
</head>

<body>

    <div class="d-flex d-lg-none align-items-center justify-content-between px-3 py-2 mobile-bar-karyawan">
        <div class="d-flex align-items-center gap-2">
            <span class="fw-bold fs-5">SEPAK</span>
            <span class="badge bg-light text-primary" style="font-size: 10px;">Karyawan</span>
        </div>
        <button class="btn btn-outline-light btn-sm" type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileSidebarKaryawan" aria-label="Buka menu">
            ☰ Menu
        </button>
    </div>

    <div class="offcanvas offcanvas-start sidebar-karyawan text-white d-lg-none" tabindex="-1" id="mobileSidebarKaryawan">
        <div class="offcanvas-header pb-0">
            <span class="fw-bold">Menu Karyawan</span>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Tutup"></button>
        </div>
        <div class="offcanvas-body d-flex flex-column pt-2">
            @include('Layout.partials.menu-karyawan')
        </div>
    </div>

    <div class="d-flex">

        <aside class="sidebar-karyawan d-none d-lg-flex flex-column flex-shrink-0 p-3 text-white min-vh-100">
            @include('Layout.partials.menu-karyawan')
        </aside>

        <main class="flex-grow-1 p-4">
            @yield('navbar')
        </main>

    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
