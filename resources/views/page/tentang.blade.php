@extends('layouts.app')

@section('title', 'Tentang SEPAK')

@section('content')
<div class="sepak-page">
    <div class="sp-page-head">
        <div>
            <div class="sp-eyebrow">Sistem / Tentang Kami</div>
            <h1 class="sp-title">Tentang SEPAK</h1>
            <p class="sp-subtitle">Sistem Elektronik Peminjaman Aset &amp; Inventaris Kantor Berbasis Web.</p>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="sp-card sp-card-pad mb-4">
                <h2 class="sp-card-title mb-2">Mengenai Aplikasi</h2>
                <p class="sp-muted mb-3" style="line-height: 1.65;">
                    <strong>SEPAK</strong> adalah aplikasi peminjaman barang online berbasis web yang dirancang untuk
                    mempermudah pengelolaan inventaris, pengajuan peminjaman, verifikasi persetujuan, pemantauan tenggat
                    pengembalian, serta pelaporan Berita Acara Serah Terima (BAST) secara terpusat dan transparan.
                </p>

                <h3 class="sp-card-title mt-4 mb-2">Alur Peminjaman Standar</h3>
                <ol class="sp-muted ps-3 mb-0" style="line-height: 1.8;">
                    <li><strong>Cek Status Barang:</strong> Karyawan memeriksa ketersediaan unit, kondisi aset, dan estimasi kembali melalui menu Status.</li>
                    <li><strong>Ajukan Peminjaman:</strong> Isi formulir peminjaman dengan jumlah unit, tanggal pinjam, rencana kembali, dan keperluan.</li>
                    <li><strong>Persetujuan &amp; Serah Terima:</strong> Admin meninjau pengajuan, menyetujui/menolak dengan catatan, lalu mencatat serah terima unit.</li>
                    <li><strong>Pengembalian &amp; Inspeksi:</strong> Saat barang dikembalikan, admin memeriksa kondisi fisik, kelengkapan aksesoris, dan mencatat nomor BAST.</li>
                </ol>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="sp-card sp-card-pad">
                <h2 class="sp-card-title mb-3">Hak Akses &amp; Keamanan</h2>
                <div class="sp-info-row">
                    <span>Peran Administrator</span>
                    <strong>Inventaris, Pengguna, Persetujuan, Inspeksi, Ekspor CSV</strong>
                </div>
                <div class="sp-info-row">
                    <span>Peran Karyawan</span>
                    <strong>Dashboard Pengguna, Peminjaman, Status Barang, Jadwal &amp; Riwayat</strong>
                </div>
                <div class="sp-info-row">
                    <span>Proteksi Transaksi</span>
                    <strong>Validasi Stok &amp; Kuota Otomatis</strong>
                </div>
                <div class="sp-info-row">
                    <span>Zona Waktu Sistem</span>
                    <strong>{{ config('app.timezone') }}</strong>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
