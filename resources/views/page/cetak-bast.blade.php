<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BAST {{ $pengembalian->nomor_bast ?: $pengembalian->peminjaman?->kode_peminjaman }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: #f5f7fc;
            color: #1d2939;
            font-family: Inter, system-ui, sans-serif;
        }
        .bast-sheet {
            max-width: 820px;
            margin: 32px auto;
            background: #fff;
            border: 1px solid #e7ebf3;
            border-radius: 12px;
            padding: 36px 40px;
        }
        @media print {
            body {
                background: #fff;
            }
            .bast-sheet {
                margin: 0;
                border: 0;
                padding: 0;
                max-width: 100%;
            }
            .no-print {
                display: none !important;
            }
        }
    </style>
</head>
<body>
@php
    $peminjaman = $pengembalian->peminjaman;
    $peminjam = $peminjaman?->user;
    $barang = $peminjaman?->barang;
@endphp

<div class="bast-sheet">
    <div class="d-flex justify-content-between align-items-center mb-4 no-print">
        <a href="{{ route('pengembalian-barang.index') }}" class="btn btn-outline-secondary btn-sm">← Kembali</a>
        <button type="button" onclick="window.print()" class="btn btn-primary btn-sm">🖨 Cetak / Simpan PDF</button>
    </div>

    <div class="text-center border-bottom pb-3 mb-4">
        <div class="text-uppercase fw-bold text-primary" style="letter-spacing: 1px; font-size: 13px;">SEPAK — Sistem Elektronik Peminjaman Aset</div>
        <h1 class="h4 fw-bold mt-1 mb-1">BERITA ACARA SERAH TERIMA PENGEMBALIAN BARANG</h1>
        <div class="text-muted small">Nomor BAST: <strong>{{ $pengembalian->nomor_bast ?: '-' }}</strong></div>
    </div>

    <p class="mb-3" style="font-size: 14px; line-height: 1.6;">
        Pada hari ini, tanggal <strong>{{ $pengembalian->tanggal_kembali_aktual?->format('d F Y, H:i') ?? '-' }}</strong>,
        telah dilakukan serah terima pengembalian barang inventaris kantor dengan rincian sebagai berikut:
    </p>

    <table class="table table-bordered table-sm mb-4" style="font-size: 13.5px;">
        <tbody>
            <tr>
                <th style="width: 34%;" class="bg-light">Kode Peminjaman</th>
                <td>{{ $peminjaman?->kode_peminjaman ?? '-' }}</td>
            </tr>
            <tr>
                <th class="bg-light">Nama Peminjam</th>
                <td>{{ $peminjaman?->nama_peminjam ?: ($peminjam?->name ?? '-') }}</td>
            </tr>
            <tr>
                <th class="bg-light">NIP / Departemen</th>
                <td>{{ $peminjam?->nip ?: '-' }} / {{ $peminjaman?->departemen ?: ($peminjam?->departemen ?: '-') }}</td>
            </tr>
            <tr>
                <th class="bg-light">Kode &amp; Nama Barang</th>
                <td>{{ $barang?->kode_barang ?? '-' }} — {{ $barang?->nama_barang ?? '-' }}</td>
            </tr>
            <tr>
                <th class="bg-light">Nomor Seri &amp; Jumlah</th>
                <td>{{ $barang?->nomor_seri ?: '-' }} ({{ $peminjaman?->jumlah ?? 1 }} unit)</td>
            </tr>
            <tr>
                <th class="bg-light">Tanggal Pinjam / Rencana Kembali</th>
                <td>{{ $peminjaman?->tanggal_pinjam?->format('d-m-Y') ?? '-' }} s.d. {{ $peminjaman?->tanggal_kembali_rencana?->format('d-m-Y') ?? '-' }}</td>
            </tr>
            <tr>
                <th class="bg-light">Kondisi Fisik Saat Kembali</th>
                <td><strong>{{ $pengembalian->kondisi_fisik }}</strong></td>
            </tr>
            <tr>
                <th class="bg-light">Kelengkapan Aksesoris</th>
                <td>{{ $pengembalian->aksesoris_lengkap ? 'Lengkap' : 'Tidak Lengkap' }}</td>
            </tr>
            <tr>
                <th class="bg-light">Catatan Inspeksi</th>
                <td>{{ $pengembalian->catatan_inspeksi ?: '-' }}</td>
            </tr>
        </tbody>
    </table>

    <div class="row text-center mt-5 pt-3" style="font-size: 13.5px;">
        <div class="col-6">
            <div class="mb-5 pb-3">Pihak yang Mengembalikan,</div>
            <div class="fw-bold text-decoration-underline">{{ $peminjaman?->nama_peminjam ?: ($peminjam?->name ?? '-') }}</div>
            <div class="text-muted small">Peminjam</div>
        </div>
        <div class="col-6">
            <div class="mb-5 pb-3">Petugas Verifikator,</div>
            <div class="fw-bold text-decoration-underline">{{ $pengembalian->verifikator?->name ?? 'Administrator' }}</div>
            <div class="text-muted small">Administrator Inventaris</div>
        </div>
    </div>
</div>
</body>
</html>
