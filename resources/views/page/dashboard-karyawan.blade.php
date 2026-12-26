@php
    $db = \Illuminate\Support\Facades\DB::class;
    $userId = auth()->id();

    $aktifQuery = $db::table('peminjaman')
        ->where('user_id', $userId)
        ->whereIn('status', ['Disetujui', 'Dipinjam', 'Terlambat']);

    $stats = [
        'aktif' => (clone $aktifQuery)->sum('jumlah'),
        'menunggu' => $db::table('peminjaman')
            ->where('user_id', $userId)
            ->where('status', 'Menunggu')->count(),
        'jatuh_tempo' => $db::table('peminjaman')
            ->where('user_id', $userId)
            ->whereIn('status', ['Disetujui', 'Dipinjam', 'Terlambat'])
            ->whereBetween('tanggal_kembali_rencana', [now()->toDateString(), now()->addDays(3)->toDateString()])
            ->count(),
        'selesai' => $db::table('peminjaman')
            ->where('user_id', $userId)
            ->where('status', 'Selesai')->count(),
    ];

    $user = auth()->user();
    $kuota = (int) ($user->kuota_pinjam ?? 3);
    $sisaKuota = max(0, $kuota - $stats['aktif']);
    $persenKuota = $kuota > 0 ? min(100, ($stats['aktif'] / $kuota) * 100) : 0;

    $barangAktif = $db::table('peminjaman as p')
        ->join('barangs as b', 'b.id', '=', 'p.barang_id')
        ->where('p.user_id', $userId)
        ->whereIn('p.status', ['Disetujui', 'Dipinjam', 'Terlambat'])
        ->select('p.*', 'b.nama_barang', 'b.kode_barang', 'b.nomor_seri')
        ->orderBy('p.tanggal_kembali_rencana')
        ->get();

    $permohonanTerbaru = $db::table('peminjaman as p')
        ->join('barangs as b', 'b.id', '=', 'p.barang_id')
        ->where('p.user_id', $userId)
        ->select('p.*', 'b.nama_barang', 'b.kode_barang')
        ->orderByDesc('p.created_at')
        ->limit(5)
        ->get();
@endphp

@extends('Layout.navbar-karyawan')

@section('navbar')
@include('Layout.sepak-style')

<div class="sepak-page">

    <div class="sp-page-head">
        <div>
            <div class="sp-eyebrow">Dashboard / Karyawan</div>
            <h1 class="sp-title">Selamat Datang, {{ $user->name }} 👋</h1>
            <p class="sp-subtitle">Pantau peminjaman dan jadwal pengembalian Anda.</p>
        </div>

        <a href="{{ route('formulir-peminjaman.index') }}" class="sp-btn sp-btn-primary">
            + Ajukan Peminjaman
        </a>
    </div>

    <div class="sp-stat-grid">
        <div class="sp-card sp-stat">
            <div class="sp-stat-icon">▣</div>
            <div>
                <div class="sp-stat-label">Barang Sedang Dipinjam</div>
                <div class="sp-stat-value">{{ $stats['aktif'] }} <span class="sp-small">unit</span></div>
                <div class="sp-stat-foot">Dari kuota {{ $kuota }} unit</div>
            </div>
        </div>

        <div class="sp-card sp-stat">
            <div class="sp-stat-icon">◷</div>
            <div>
                <div class="sp-stat-label">Menunggu Persetujuan</div>
                <div class="sp-stat-value">{{ $stats['menunggu'] }}</div>
                <div class="sp-stat-foot">Permohonan sedang ditinjau</div>
            </div>
        </div>

        <div class="sp-card sp-stat">
            <div class="sp-stat-icon">!</div>
            <div>
                <div class="sp-stat-label">Jatuh Tempo Mendekat</div>
                <div class="sp-stat-value">{{ $stats['jatuh_tempo'] }}</div>
                <div class="sp-stat-foot">Dalam 3 hari ke depan</div>
            </div>
        </div>

        <div class="sp-card sp-stat">
            <div class="sp-stat-icon">✓</div>
            <div>
                <div class="sp-stat-label">Riwayat Selesai</div>
                <div class="sp-stat-value">{{ $stats['selesai'] }}</div>
                <div class="sp-stat-foot">Peminjaman telah dikembalikan</div>
            </div>
        </div>
    </div>

    <div class="sp-two-col">

        <div class="sp-card sp-card-pad">
            <h2 class="sp-card-title">Barang yang Sedang Anda Gunakan</h2>
            <p class="sp-card-note mb-3">Daftar barang aktif berdasarkan transaksi database.</p>

            @forelse($barangAktif as $barang)
                <div class="d-flex justify-content-between align-items-center gap-3 py-3">
                    <div>
                        <div class="sp-item-name">{{ $barang->nama_barang }}</div>
                        <div class="sp-item-code">
                            {{ $barang->kode_barang }} · SN: {{ $barang->nomor_seri ?: '-' }}
                        </div>
                        <div class="sp-small sp-muted mt-1">
                            Pinjam: {{ \Carbon\Carbon::parse($barang->tanggal_pinjam)->format('d-m-Y') }}
                            |
                            Kembali: {{ \Carbon\Carbon::parse($barang->tanggal_kembali_rencana)->format('d-m-Y') }}
                        </div>
                    </div>

                    <span class="sp-badge {{ $barang->status == 'Terlambat' ? 'sp-badge-red' : 'sp-badge-green' }}">
                        {{ $barang->status }}
                    </span>
                </div>
                <hr class="sp-divider">
            @empty
                <div class="text-center py-4 sp-muted">
                    Anda belum memiliki barang yang sedang dipinjam.
                </div>
            @endforelse

            <a href="{{ route('jadwal-pengembalian.index') }}" class="sp-btn sp-btn-outline sp-btn-sm mt-2">
                Lihat Jadwal Pengembalian
            </a>
        </div>

        <div class="d-flex flex-column gap-3">

            <div class="sp-card sp-card-pad">
                <h2 class="sp-card-title">Kuota Peminjaman</h2>
                <p class="sp-card-note">Batas maksimal barang aktif yang dapat dipinjam.</p>

                <div class="sp-stat-value mt-3">
                    {{ $stats['aktif'] }} <span class="sp-small sp-muted">/ {{ $kuota }} unit</span>
                </div>

                <div class="sp-progress mt-3">
                    <span style="width:{{ $persenKuota }}%"></span>
                </div>

                <p class="sp-small sp-muted mt-2">
                    Sisa kuota: {{ $sisaKuota }} unit
                </p>
            </div>

            <div class="sp-card sp-card-pad">
                <h2 class="sp-card-title">Permohonan Terbaru</h2>

                @forelse($permohonanTerbaru as $p)
                    <div class="py-2">
                        <div class="sp-item-name">{{ $p->nama_barang }}</div>
                        <div class="sp-item-code">{{ $p->kode_peminjaman }}</div>
                        <span class="sp-badge
                            {{ $p->status == 'Disetujui' ? 'sp-badge-green' : ($p->status == 'Ditolak' ? 'sp-badge-red' : 'sp-badge-yellow') }}">
                            {{ $p->status }}
                        </span>
                    </div>
                    <hr class="sp-divider">
                @empty
                    <p class="sp-muted text-center py-3">Belum ada permohonan peminjaman.</p>
                @endforelse

                <a href="{{ route('permohonan.index') }}" class="sp-btn sp-btn-outline sp-btn-sm w-100">
                    Lihat Semua Permohonan
                </a>
            </div>

        </div>
    </div>
</div>
@endsection