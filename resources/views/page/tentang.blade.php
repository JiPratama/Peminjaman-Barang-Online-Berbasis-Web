@extends('Layout.navbar')

@section('navbar')
@include('Layout.sepak-style')

<div class="sepak-page">
    <div class="sp-page-head">
        <div>
            <div class="sp-eyebrow">Sistem / Tentang Kami</div>
            <h1 class="sp-title">Tentang Kami &amp; SEPAK</h1>
            <p class="sp-subtitle">Profil tim pengembang dan informasi Sistem Elektronik Peminjaman Aset &amp; Inventaris Kantor.</p>
        </div>

        <a href="{{ auth()->user()?->isAdmin() ? route('dashboard') : route('dashboard.karyawan') }}" class="sp-btn sp-btn-outline">← Kembali ke Dashboard</a>
    </div>

    <div class="sp-card sp-card-pad mb-4">
        <div class="text-center mb-4">
            <p class="sp-card-note">Daftar anggota tim pengembang aplikasi SEPAK.</p>
        </div>

        <div class="row g-3 justify-content-center">
            <div class="col-12 col-sm-6 col-xl-3">
                <div class="sp-card sp-card-pad h-100 d-flex flex-column justify-content-center align-items-center text-center py-4" style="min-height: 135px;">
                    <div class="sp-item-code mt-0 mb-1">Anggota 1</div>
                    <div class="sp-item-name fs-6 mb-1">Muzhaffar Fakih Danda</div>
                    <div class="sp-small sp-muted">NIM: 2450081005</div>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-xl-3">
                <div class="sp-card sp-card-pad h-100 d-flex flex-column justify-content-center align-items-center text-center py-4" style="min-height: 135px;">
                    <div class="sp-item-code mt-0 mb-1">Anggota 2</div>
                    <div class="sp-item-name fs-6 mb-1">Hanif Ibrahim</div>
                    <div class="sp-small sp-muted">NIM: 2450081017</div>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-xl-3">
                <div class="sp-card sp-card-pad h-100 d-flex flex-column justify-content-center align-items-center text-center py-4" style="min-height: 135px;">
                    <div class="sp-item-code mt-0 mb-1">Anggota 3</div>
                    <div class="sp-item-name fs-6 mb-1">Muhamad Aji Pratama</div>
                    <div class="sp-small sp-muted">NIM: 2450081024</div>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-xl-3">
                <div class="sp-card sp-card-pad h-100 d-flex flex-column justify-content-center align-items-center text-center py-4" style="min-height: 135px;">
                    <div class="sp-item-code mt-0 mb-1">Anggota 4</div>
                    <div class="sp-item-name fs-6 mb-1">Rofid Kamaludin</div>
                    <div class="sp-small sp-muted">NIM: 2450081040</div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-12">
            <div class="sp-card sp-card-pad h-100">
                <h2 class="sp-card-title mb-2">Mengenai Aplikasi</h2>
                <p class="sp-muted mb-3" style="line-height: 1.65;">
                    <strong>SEPAK</strong> adalah aplikasi peminjaman barang online berbasis web yang dirancang untuk
                    mempermudah pengelolaan inventaris, pengajuan peminjaman, verifikasi persetujuan, pemantauan tenggat
                    pengembalian, serta pelaporan Berita Acara Serah Terima (BAST) secara terpusat dan transparan.
                </p>

                <h3 class="sp-card-title mt-4 mb-2">Alur Peminjaman Standar</h3>
                <ol class="sp-muted ps-3 mb-0" style="line-height: 1.8;">
                    <li><strong>Cek Status Barang:</strong> Karyawan memeriksa ketersediaan unit dan kondisi aset yang tersedia.</li>
                    <li><strong>Ajukan Peminjaman:</strong> Isi formulir peminjaman dengan jumlah unit, tanggal pinjam, rencana kembali, dan keperluan.</li>
                    <li><strong>Persetujuan &amp; Serah Terima:</strong> Admin meninjau pengajuan, menyetujui/menolak dengan catatan, lalu mencatat serah terima unit.</li>
                    <li><strong>Pengembalian &amp; Inspeksi:</strong> Saat barang dikembalikan, admin memeriksa kondisi fisik, kelengkapan aksesoris, dan mencatat nomor BAST.</li>
                </ol>
            </div>
        </div>
    </div>
</div>
@endsection
