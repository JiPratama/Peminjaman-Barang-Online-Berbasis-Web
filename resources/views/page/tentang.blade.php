@extends('Layout.navbar')

@php
    $anggotaTim = [
        ['label' => 'Anggota 1', 'nama' => 'Muzhaffar Fakih Danda', 'nim' => '2450081005', 'peran' => '', 'foto' => null],
        ['label' => 'Anggota 2', 'nama' => 'Hanif Ibrahim', 'nim' => '2450081017', 'peran' => '', 'foto' => null],
        ['label' => 'Anggota 3', 'nama' => 'Muhamad Aji Pratama', 'nim' => '2450081024', 'peran' => '', 'foto' => null],
        ['label' => 'Anggota 4', 'nama' => 'Rofid Kamaludin', 'nim' => '2450081040', 'peran' => '', 'foto' => null],
    ];
@endphp

@section('navbar')
@include('Layout.sepak-style')

<div class="sepak-page">
    <div class="sp-page-head">
        <div>
            <div class="sp-eyebrow">Sistem / Tentang Kami</div>
            <h1 class="sp-title">Tentang Kami &amp; SEPAK</h1>
            <p class="sp-subtitle">Profil tim pengembang dan informasi Sistem Elektronik Peminjaman Aset &amp; Inventaris Kantor.</p>
        </div>

        <a href="{{ route('dashboard') }}" class="sp-btn sp-btn-outline">← Kembali ke Dashboard</a>
    </div>

    <div class="sp-card sp-card-pad mb-4">
        <div class="sp-toolbar">
            <div>
                <h2 class="sp-card-title">Tim Pengembang</h2>
                <p class="sp-card-note">Daftar empat anggota pengembang aplikasi SEPAK.</p>
            </div>
            <span class="sp-badge sp-badge-blue">4 Anggota</span>
        </div>

        <div class="row g-3">
            @foreach ($anggotaTim as $anggota)
                <div class="col-12 col-sm-6 col-xl-3">
                    <div class="sp-card sp-card-pad h-100 d-flex flex-column text-center">
                        <div class="mb-3">
                            @if (!empty($anggota['foto']))
                                <img
                                    src="{{ asset($anggota['foto']) }}"
                                    alt="{{ $anggota['nama'] ?: $anggota['label'] }}"
                                    class="img-fluid rounded-3 border"
                                    style="width: 100%; height: 190px; object-fit: cover;">
                            @else
                                <div class="sp-photo-placeholder" style="min-height: 190px;">
                                    <div>
                                        <div class="fw-semibold mb-1">Foto {{ $anggota['label'] }}</div>
                                        <div class="sp-small">Belum diisi</div>
                                    </div>
                                </div>
                            @endif
                        </div>

                        <div class="sp-item-code mb-1">{{ $anggota['label'] }}</div>
                        <div class="sp-item-name fs-6 mb-1" style="min-height: 24px;">
                            {{ $anggota['nama'] !== '' ? $anggota['nama'] : '—' }}
                        </div>
                        <div class="sp-small sp-muted mb-1" style="min-height: 18px;">
                            {{ $anggota['nim'] !== '' ? 'NIM: ' . $anggota['nim'] : 'NIM / ID belum diisi' }}
                        </div>
                        @if ($anggota['peran'] !== '')
                            <div class="mt-auto pt-2">
                                <span class="sp-badge sp-badge-gray">
                                    {{ $anggota['peran'] }}
                                </span>
                            </div>
                        @endif
                    </div>
                </div>
            @endforeach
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
