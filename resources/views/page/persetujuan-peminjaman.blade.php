@extends('Layout.navbar')

@php
    $db = \Illuminate\Support\Facades\DB::class;

    $stats = [
        'menunggu' => $db::table('peminjaman')->where('status', 'Menunggu')->count(),
        'disetujui' => $db::table('peminjaman')->whereIn('status', ['Disetujui', 'Dipinjam'])->count(),
        'ditolak' => $db::table('peminjaman')->where('status', 'Ditolak')->count(),
        'total' => $db::table('peminjaman')->count(),
    ];

    $query = $db::table('peminjaman as p')
        ->join('users as u', 'u.id', '=', 'p.user_id')
        ->join('barangs as b', 'b.id', '=', 'p.barang_id')
        ->select(
            'p.*',
            'u.name as nama_peminjam',
            'u.nip',
            'u.departemen',
            'b.nama_barang',
            'b.kode_barang',
            'b.kategori'
        );

    if (request('search')) {
        $search = request('search');

        $query->where(function ($q) use ($search) {
            $q->where('p.kode_peminjaman', 'like', "%{$search}%")
              ->orWhere('u.name', 'like', "%{$search}%")
              ->orWhere('b.nama_barang', 'like', "%{$search}%");
        });
    }

    if (request('status')) {
        $query->where('p.status', request('status'));
    }

    $peminjamans = $query->orderByDesc('p.created_at')
        ->paginate(10)
        ->withQueryString();
@endphp

@section('navbar')
@include('Layout.sepak-style')

<div class="sepak-page">

    <div class="sp-page-head">
        <div>
            <div class="sp-eyebrow">Peminjaman / Verifikasi Admin</div>
            <h1 class="sp-title">Persetujuan Peminjaman</h1>
            <p class="sp-subtitle">Periksa dan proses pengajuan karyawan.</p>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif

    <div class="sp-stat-grid">
        @foreach([
            ['Menunggu Persetujuan', $stats['menunggu']],
            ['Disetujui', $stats['disetujui']],
            ['Ditolak', $stats['ditolak']],
            ['Total Permohonan', $stats['total']],
        ] as $item)
            <div class="sp-card sp-stat">
                <div>
                    <div class="sp-stat-label">{{ $item[0] }}</div>
                    <div class="sp-stat-value">{{ $item[1] }}</div>
                    <div class="sp-stat-foot">Data transaksi database</div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="sp-card sp-card-pad">

        <form method="GET" action="{{ route('peminjaman.persetujuan') }}"
              class="sp-toolbar-group mb-3">

            <input
                type="search"
                name="search"
                class="sp-input sp-search"
                value="{{ request('search') }}"
                placeholder="Cari kode, nama karyawan, atau barang...">

            <select name="status" class="sp-select" onchange="this.form.submit()">
                <option value="">Semua Status</option>
                @foreach(['Menunggu', 'Disetujui', 'Ditolak', 'Dipinjam', 'Selesai', 'Terlambat'] as $status)
                    <option value="{{ $status }}" @selected(request('status') == $status)>
                        {{ $status }}
                    </option>
                @endforeach
            </select>

            <button class="sp-btn sp-btn-primary">Cari</button>
            <a href="{{ route('peminjaman.persetujuan') }}" class="sp-btn sp-btn-outline">Reset</a>
        </form>

        <div class="sp-table-wrap">
            <table class="sp-table">
                <thead>
                    <tr>
                        <th>Kode Pengajuan</th>
                        <th>Peminjam</th>
                        <th>Barang</th>
                        <th>Jumlah</th>
                        <th>Periode</th>
                        <th>Keperluan</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($peminjamans as $p)
                        <tr>
                            <td><strong>{{ $p->kode_peminjaman }}</strong></td>

                            <td>
                                <div class="sp-item-name">{{ $p->nama_peminjam }}</div>
                                <div class="sp-item-code">{{ $p->nip ?: '-' }}</div>
                                <div class="sp-item-code">{{ $p->departemen ?: '-' }}</div>
                            </td>

                            <td>
                                <div class="sp-item-name">{{ $p->nama_barang }}</div>
                                <div class="sp-item-code">{{ $p->kode_barang }}</div>
                            </td>

                            <td>{{ $p->jumlah }} unit</td>

                            <td>
                                {{ \Carbon\Carbon::parse($p->tanggal_pinjam)->format('d-m-Y') }}
                                <div class="sp-item-code">
                                    s.d. {{ \Carbon\Carbon::parse($p->tanggal_kembali_rencana)->format('d-m-Y') }}
                                </div>
                            </td>

                            <td>{{ \Illuminate\Support\Str::limit($p->keperluan, 50) }}</td>

                            <td>
                                <span class="sp-badge {{ $p->status == 'Menunggu' ? 'sp-badge-yellow' : ($p->status == 'Ditolak' ? 'sp-badge-red' : 'sp-badge-green') }}">
                                    {{ $p->status }}
                                </span>
                            </td>

                            <td>
                                @if($p->status == 'Menunggu')
                                    <form action="{{ route('peminjaman.approve', $p->id) }}"
                                          method="POST" class="mb-1">
                                        @csrf
                                        @method('PUT')
                                        <input type="hidden" name="status" value="Disetujui">
                                        <button class="sp-btn sp-btn-success sp-btn-sm w-100" type="submit">
                                            Setujui
                                        </button>
                                    </form>

                                    <form action="{{ route('peminjaman.approve', $p->id) }}"
                                          method="POST">
                                        @csrf
                                        @method('PUT')
                                        <input type="hidden" name="status" value="Ditolak">
                                        <button class="sp-btn sp-btn-danger sp-btn-sm w-100" type="submit">
                                            Tolak
                                        </button>
                                    </form>
                                @else
                                    <span class="sp-small sp-muted">Sudah diproses</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-4 sp-muted">
                                Belum ada data permohonan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $peminjamans->links() }}

    </div>
</div>
@endsection