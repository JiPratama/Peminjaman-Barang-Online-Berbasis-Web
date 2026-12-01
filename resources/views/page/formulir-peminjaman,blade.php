@extends('Layout.navbar')

@php
    $db = \Illuminate\Support\Facades\DB::class;

    $barangs = $db::table('barangs')
        ->where('kondisi', 'Baik')
        ->where('status', '!=', 'Tidak Tersedia')
        ->orderBy('nama_barang')
        ->get()
        ->map(function ($barang) use ($db) {
            $terpakai = $db::table('peminjaman')
                ->where('barang_id', $barang->id)
                ->whereIn('status', ['Menunggu', 'Disetujui', 'Dipinjam', 'Terlambat'])
                ->sum('jumlah');

            $barang->stok_tersedia = max(0, $barang->jumlah - $terpakai);

            return $barang;
        })
        ->filter(fn ($barang) => $barang->stok_tersedia > 0)
        ->values();

    $user = auth()->user();
@endphp

@section('navbar')
@include('Layout.sepak-style')

<div class="sepak-page">

    <div class="sp-page-head">
        <div>
            <div class="sp-eyebrow">Peminjaman / Formulir</div>
            <h1 class="sp-title">Formulir Peminjaman Barang</h1>
            <p class="sp-subtitle">Pilih barang dari inventaris yang tersedia.</p>
        </div>
        <span class="sp-badge sp-badge-blue">Pengajuan Baru</span>
    </div>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger">
            @foreach($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <div class="sp-two-col">

        <div class="sp-card sp-card-pad">

            <h2 class="sp-card-title">Form Pengajuan</h2>
            <p class="sp-card-note mb-3">Lengkapi seluruh informasi peminjaman.</p>

            <form action="{{ route('peminjaman.store') }}" method="POST">
                @csrf

                <div class="sp-field">
                    <label class="sp-label">Nama Karyawan</label>
                    <input class="sp-input" value="{{ $user->name }}" readonly>
                </div>

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="sp-label">NIP</label>
                        <input class="sp-input" value="{{ $user->nip ?: '-' }}" readonly>
                    </div>

                    <div class="col-md-6">
                        <label class="sp-label">Departemen</label>
                        <input class="sp-input" value="{{ $user->departemen ?: '-' }}" readonly>
                    </div>
                </div>

                <hr class="sp-divider">

                <div class="sp-field">
                    <label class="sp-label">Pilih Barang</label>
                    <select name="barang_id" class="sp-select w-100" required>
                        <option value="">-- Pilih Barang --</option>

                        @foreach($barangs as $barang)
                            <option value="{{ $barang->id }}"
                                @selected(old('barang_id') == $barang->id)>
                                {{ $barang->nama_barang }}
                                ({{ $barang->kode_barang }})
                                - Stok tersedia: {{ $barang->stok_tersedia }}
                            </option>
                        @endforeach
                    </select>
                </div>

                @if($barangs->isEmpty())
                    <div class="alert alert-warning">
                        Saat ini tidak ada barang yang tersedia untuk dipinjam.
                    </div>
                @endif

                <div class="sp-field">
                    <label class="sp-label">Jumlah Barang</label>
                    <input
                        type="number"
                        name="jumlah"
                        class="sp-input"
                        min="1"
                        value="{{ old('jumlah', 1) }}"
                        required>
                </div>

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="sp-label">Tanggal Peminjaman</label>
                        <input
                            type="date"
                            name="tanggal_pinjam"
                            class="sp-input"
                            min="{{ now()->format('Y-m-d') }}"
                            value="{{ old('tanggal_pinjam') }}"
                            required>
                    </div>

                    <div class="col-md-6">
                        <label class="sp-label">Tanggal Pengembalian</label>
                        <input
                            type="date"
                            name="tanggal_kembali_rencana"
                            class="sp-input"
                            min="{{ now()->format('Y-m-d') }}"
                            value="{{ old('tanggal_kembali_rencana') }}"
                            required>
                    </div>
                </div>

                <div class="sp-field mt-3">
                    <label class="sp-label">Keperluan Peminjaman</label>
                    <textarea
                        name="keperluan"
                        class="sp-input w-100"
                        rows="4"
                        required
                        placeholder="Jelaskan tujuan penggunaan barang...">{{ old('keperluan') }}</textarea>
                </div>

                <button
                    type="submit"
                    class="sp-btn sp-btn-primary w-100"
                    @disabled($barangs->isEmpty())>
                    Kirim Pengajuan
                </button>

            </form>
        </div>

        <div class="sp-card sp-card-pad">
            <h2 class="sp-card-title">Informasi Peminjaman</h2>

            <div class="sp-info-row">
                <span>Nama Karyawan</span>
                <strong>{{ $user->name }}</strong>
            </div>

            <div class="sp-info-row">
                <span>Departemen</span>
                <strong>{{ $user->departemen ?: '-' }}</strong>
            </div>

            <div class="sp-info-row">
                <span>Kuota Maksimal</span>
                <strong>{{ $user->kuota_pinjam }} unit</strong>
            </div>

            <div class="sp-info-row">
                <span>Jenis Barang Tersedia</span>
                <strong>{{ $barangs->count() }}</strong>
            </div>

            <hr class="sp-divider">

            <h3 class="sp-card-title">Ketentuan</h3>
            <p class="sp-small sp-muted">
                1. Pastikan jumlah barang sesuai kebutuhan.
            </p>
            <p class="sp-small sp-muted">
                2. Isi tanggal peminjaman dan pengembalian dengan benar.
            </p>
            <p class="sp-small sp-muted">
                3. Pengajuan menunggu persetujuan petugas.
            </p>
            <p class="sp-small sp-muted">
                4. Barang harus dikembalikan sesuai jadwal.
            </p>
        </div>

    </div>
</div>
@endsection