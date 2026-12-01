@extends('Layout.navbar')

@php
    $db = \Illuminate\Support\Facades\DB::class;
    $uid = auth()->id();

    $stats = [
        'total' => $db::table('peminjaman')->where('user_id', $uid)->count(),
        'menunggu' => $db::table('peminjaman')->where('user_id', $uid)->where('status', 'Menunggu')->count(),
        'disetujui' => $db::table('peminjaman')->where('user_id', $uid)->whereIn('status', ['Disetujui', 'Dipinjam'])->count(),
        'selesai' => $db::table('peminjaman')->where('user_id', $uid)->where('status', 'Selesai')->count(),
    ];

    $query = $db::table('peminjaman as p')
        ->join('barangs as b', 'b.id', '=', 'p.barang_id')
        ->where('p.user_id', $uid)
        ->select('p.*', 'b.nama_barang', 'b.kode_barang', 'b.kategori');

    if (request('search')) {
        $search = request('search');

        $query->where(function ($q) use ($search) {
            $q->where('p.kode_peminjaman', 'like', "%{$search}%")
              ->orWhere('b.nama_barang', 'like', "%{$search}%");
        });
    }

    if (request('status')) {
        $query->where('p.status', request('status'));
    }

    $peminjamans = $query->orderByDesc('p.created_at')
        ->paginate(8)
        ->withQueryString();
@endphp

@section('navbar')
@include('Layout.sepak-style')

<div class="sepak-page">

    <div class="sp-page-head">
        <div>
            <div class="sp-eyebrow">Peminjaman / Permohonan</div>
            <h1 class="sp-title">Permohonan Peminjaman</h1>
            <p class="sp-subtitle">Pantau status semua pengajuan peminjaman Anda.</p>
        </div>

        <a href="{{ url('/formulir-peminjaman') }}" class="sp-btn sp-btn-primary">
            + Buat Permohonan
        </a>
    </div>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <div class="sp-stat-grid">
        @foreach([
            ['Menunggu Persetujuan', $stats['menunggu']],
            ['Disetujui / Dipinjam', $stats['disetujui']],
            ['Selesai', $stats['selesai']],
            ['Total Permohonan', $stats['total']],
        ] as $item)
            <div class="sp-card sp-stat">
                <div>
                    <div class="sp-stat-label">{{ $item[0] }}</div>
                    <div class="sp-stat-value">{{ $item[1] }}</div>
                    <div class="sp-stat-foot">Berdasarkan database</div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="sp-card sp-card-pad">

        <form method="GET" action="{{ route('peminjaman.permohonan') }}"
              class="sp-toolbar-group mb-3">

            <input
                type="search"
                name="search"
                class="sp-input sp-search"
                placeholder="Cari nomor atau nama barang..."
                value="{{ request('search') }}">

            <select name="status" class="sp-select" onchange="this.form.submit()">
                <option value="">Semua Status</option>
                @foreach(['Menunggu', 'Disetujui', 'Dipinjam', 'Ditolak', 'Selesai', 'Terlambat'] as $status)
                    <option value="{{ $status }}" @selected(request('status') == $status)>
                        {{ $status }}
                    </option>
                @endforeach
            </select>

            <button class="sp-btn sp-btn-primary">Cari</button>
            <a href="{{ route('peminjaman.permohonan') }}" class="sp-btn sp-btn-outline">Reset</a>
        </form>

        <div class="sp-table-wrap">
            <table class="sp-table">
                <thead>
                    <tr>
                        <th>Kode Permohonan</th>
                        <th>Nama Barang</th>
                        <th>Jumlah</th>
                        <th>Tanggal Pinjam</th>
                        <th>Tanggal Kembali</th>
                        <th>Keperluan</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($peminjamans as $p)
                        @php
                            $badge = match($p->status) {
                                'Disetujui', 'Dipinjam', 'Selesai' => 'sp-badge-green',
                                'Menunggu' => 'sp-badge-yellow',
                                'Terlambat', 'Ditolak' => 'sp-badge-red',
                                default => 'sp-badge-gray',
                            };
                        @endphp

                        <tr>
                            <td><strong>{{ $p->kode_peminjaman }}</strong></td>
                            <td>
                                <div class="sp-item-name">{{ $p->nama_barang }}</div>
                                <div class="sp-item-code">{{ $p->kode_barang }} · {{ $p->kategori }}</div>
                            </td>
                            <td>{{ $p->jumlah }} unit</td>
                            <td>{{ \Carbon\Carbon::parse($p->tanggal_pinjam)->format('d-m-Y') }}</td>
                            <td>{{ \Carbon\Carbon::parse($p->tanggal_kembali_rencana)->format('d-m-Y') }}</td>
                            <td>{{ \Illuminate\Support\Str::limit($p->keperluan, 45) }}</td>
                            <td><span class="sp-badge {{ $badge }}">{{ $p->status }}</span></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-4 sp-muted">
                                Belum ada permohonan peminjaman.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-3">
            {{ $peminjamans->links() }}
        </div>

    </div>
</div>
@endsection