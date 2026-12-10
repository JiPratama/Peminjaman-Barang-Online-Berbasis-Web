@extends('layouts.app')

@section('title', 'Status Barang')

@section('content')
<div class="sepak-page">
    <div class="sp-page-head">
        <div>
            <div class="sp-eyebrow">Pengguna / Status Barang</div>
            <h1 class="sp-title">Status Barang &amp; Pengajuan</h1>
            <p class="sp-subtitle">Cek ketersediaan stok barang yang ingin dipinjam serta pantau progres permohonan Anda secara real-time.</p>
        </div>

        @if(auth()->user()->isKaryawan())
            <a href="{{ route('peminjaman.create') }}" class="sp-btn sp-btn-primary">+ Buka Form Peminjaman</a>
        @endif
    </div>

    @include('layouts.flash')

    <div class="sp-stat-grid">
        <div class="sp-card sp-stat">
            <div class="sp-stat-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path>
                </svg>
            </div>
            <div>
                <div class="sp-stat-label">Total Jenis Barang</div>
                <div class="sp-stat-value">{{ $barangStats['total_jenis'] }}</div>
                <div class="sp-stat-foot">Terdaftar di inventaris</div>
            </div>
        </div>

        <div class="sp-card sp-stat">
            <div class="sp-stat-icon green">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <polyline points="20 6 9 17 4 12"></polyline>
                </svg>
            </div>
            <div>
                <div class="sp-stat-label">Siap Dipinjam</div>
                <div class="sp-stat-value">{{ $barangStats['siap_pinjam'] }}</div>
                <div class="sp-stat-foot">Memiliki stok tersedia</div>
            </div>
        </div>

        <div class="sp-card sp-stat">
            <div class="sp-stat-icon yellow">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="12" cy="12" r="10"></circle>
                    <polyline points="12 6 12 12 16 14"></polyline>
                </svg>
            </div>
            <div>
                <div class="sp-stat-label">Sedang Dipinjam / Diajukan</div>
                <div class="sp-stat-value">{{ $barangStats['sedang_dipinjam'] }}</div>
                <div class="sp-stat-foot">Jenis barang sedang aktif</div>
            </div>
        </div>

        <div class="sp-card sp-stat">
            <div class="sp-stat-icon red">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="15" y1="9" x2="9" y2="15"></line>
                    <line x1="9" y1="9" x2="15" y2="15"></line>
                </svg>
            </div>
            <div>
                <div class="sp-stat-label">Stok Habis / Tidak Tersedia</div>
                <div class="sp-stat-value">{{ $barangStats['tidak_tersedia'] }}</div>
                <div class="sp-stat-foot">Belum bisa dipinjam saat ini</div>
            </div>
        </div>
    </div>

    {{-- Tab Switcher --}}
    <div class="d-flex flex-wrap gap-2 mb-3">
        <a href="{{ route('status-barang.index', array_merge(request()->except('tab', 'page'), ['tab' => 'barang'])) }}"
           class="sp-btn {{ $activeTab === 'barang' ? 'sp-btn-primary' : 'sp-btn-outline' }}">
            Status Barang Ingin Dipinjam ({{ $barangStats['total_jenis'] }})
        </a>
        @if(auth()->user()->isKaryawan())
            <a href="{{ route('status-barang.index', ['tab' => 'pengajuan']) }}"
               class="sp-btn {{ $activeTab === 'pengajuan' ? 'sp-btn-primary' : 'sp-btn-outline' }}">
                Status Pengajuan Saya ({{ $pengajuanSaya->count() }})
            </a>
        @endif
    </div>

    @if($activeTab === 'barang')
        <div class="sp-card sp-card-pad mb-4">
            <form method="GET" action="{{ route('status-barang.index') }}" class="sp-toolbar-group">
                <input
                    type="search"
                    name="search"
                    class="sp-input sp-search"
                    value="{{ request('search') }}"
                    placeholder="Cari nama barang, kode barang, atau spesifikasi...">

                <select name="kategori" class="sp-select" onchange="this.form.submit()">
                    <option value="">Semua Kategori</option>
                    @foreach($kategoriList as $kategori)
                        <option value="{{ $kategori }}" @selected(request('kategori') === $kategori)>{{ $kategori }}</option>
                    @endforeach
                </select>

                <select name="status" class="sp-select" onchange="this.form.submit()">
                    <option value="">Semua Status</option>
                    @foreach(\App\Models\Barang::STATUS_OPTIONS as $status)
                        <option value="{{ $status }}" @selected(request('status') === $status)>{{ $status }}</option>
                    @endforeach
                </select>

                <button type="submit" class="sp-btn sp-btn-primary">Cari</button>
                <a href="{{ route('status-barang.index') }}" class="sp-btn sp-btn-outline">Reset</a>
            </form>
        </div>

        <div class="sp-catalog-grid">
            @forelse($barangs as $barang)
                @php
                    $tersedia = $barang->stokTersedia();
                    $terpakai = $barang->jumlahTerpakai();
                    $statusBadge = match(true) {
                        $tersedia > 0 && $barang->status === 'Sedang Diajukan' => ['sp-badge-yellow', "Tersedia {$tersedia} · Ada Antrean"],
                        $tersedia > 0 => ['sp-badge-green', "Siap Dipinjam ({$tersedia} unit)"],
                        $barang->kondisi !== 'Baik' => ['sp-badge-red', "Tidak Layak ({$barang->kondisi})"],
                        $terpakai > 0 => ['sp-badge-blue', 'Sedang Dipinjam Penuh'],
                        default => ['sp-badge-red', 'Tidak Tersedia'],
                    };
                @endphp
                <div class="sp-card sp-card-pad d-flex flex-column justify-content-between gap-3">
                    <div>
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2 flex-wrap">
                            <span class="sp-badge sp-badge-gray">{{ $barang->kategori }}</span>
                            <span class="sp-badge {{ $statusBadge[0] }}">{{ $statusBadge[1] }}</span>
                        </div>

                        <h2 class="sp-card-title mb-1">{{ $barang->nama_barang }}</h2>
                        <div class="sp-item-code mb-2">
                            {{ $barang->kode_barang }} · SN: {{ $barang->nomor_seri ?: '-' }}
                        </div>
                        <p class="sp-small sp-muted mb-3">
                            {{ $barang->deskripsi ?: 'Tidak ada catatan spesifikasi tambahan.' }}
                        </p>

                        <div class="p-2 px-3 rounded-3" style="background: #f8f9fc; border: 1px solid var(--sp-border); font-size: 12px;">
                            <div class="d-flex justify-content-between mb-1">
                                <span class="sp-muted">Stok Tersedia</span>
                                <strong>{{ $tersedia }} / {{ $barang->jumlah }} unit</strong>
                            </div>
                            <div class="d-flex justify-content-between mb-1">
                                <span class="sp-muted">Kondisi Fisik</span>
                                <strong>{{ $barang->kondisi }}</strong>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span class="sp-muted">Status Inventaris</span>
                                <strong>{{ $barang->status }}</strong>
                            </div>
                            @if($tersedia === 0 && ! empty($barang->estimasi_kembali))
                                <div class="d-flex justify-content-between mt-1 pt-1" style="border-top: 1px dashed #dce2ef;">
                                    <span class="sp-muted">Estimasi Tersedia</span>
                                    <strong style="color: var(--sp-primary);">
                                        {{ \Carbon\Carbon::parse($barang->estimasi_kembali)->format('d-m-Y') }}
                                    </strong>
                                </div>
                            @endif
                        </div>
                    </div>

                    <div>
                        @if(auth()->user()->isKaryawan())
                            @if($tersedia > 0)
                                <a href="{{ route('peminjaman.create', ['barang_id' => $barang->id]) }}"
                                   class="sp-btn sp-btn-primary w-100">
                                    Pinjam Barang Ini
                                </a>
                            @else
                                <button type="button" class="sp-btn sp-btn-outline w-100" disabled>
                                    Belum Tersedia untuk Dipinjam
                                </button>
                            @endif
                        @endif
                    </div>
                </div>
            @empty
                <div class="sp-card sp-card-pad text-center sp-muted" style="grid-column: 1 / -1;">
                    Tidak ada barang yang cocok dengan filter pencarian Anda.
                </div>
            @endforelse
        </div>

        <div class="mt-4">
            {{ $barangs->links() }}
        </div>
    @else
        <div class="sp-card sp-card-pad">
            <div class="sp-toolbar">
                <div>
                    <h2 class="sp-card-title">Progres Pengajuan Barang Saya</h2>
                    <p class="sp-card-note">Pantau status setiap barang yang sudah Anda ajukan untuk dipinjam.</p>
                </div>
                <a href="{{ route('peminjaman.permohonan') }}" class="sp-btn sp-btn-outline sp-btn-sm">Lihat Tabel Lengkap</a>
            </div>

            <div class="d-flex flex-column gap-3">
                @forelse($pengajuanSaya as $p)
                    @php
                        $badge = match($p->status) {
                            'Disetujui', 'Dipinjam', 'Selesai' => 'sp-badge-green',
                            'Menunggu' => 'sp-badge-yellow',
                            'Ditolak', 'Terlambat' => 'sp-badge-red',
                            default => 'sp-badge-gray',
                        };
                        $stepLevel = match($p->status) {
                            'Menunggu' => 1,
                            'Disetujui' => 2,
                            'Dipinjam', 'Terlambat' => 3,
                            'Selesai' => 4,
                            default => 0,
                        };
                    @endphp
                    <div class="p-3 rounded-3" style="border: 1px solid var(--sp-border); background: #fff;">
                        <div class="d-flex justify-content-between align-items-start gap-2 flex-wrap">
                            <div>
                                <div class="sp-item-name">
                                    {{ $p->barang?->nama_barang }} ({{ $p->jumlah }} unit)
                                </div>
                                <div class="sp-item-code">
                                    {{ $p->kode_peminjaman }} · {{ $p->barang?->kode_barang }} ·
                                    Pinjam {{ $p->tanggal_pinjam?->format('d-m-Y') }} s.d. {{ $p->tanggal_kembali_rencana?->format('d-m-Y') }}
                                </div>
                            </div>

                            <div class="d-flex align-items-center gap-2">
                                <span class="sp-badge {{ $badge }}">{{ $p->status }}</span>
                                @if($p->status === 'Menunggu')
                                    <form method="POST"
                                          action="{{ route('peminjaman.batalkan', $p) }}"
                                          onsubmit="return confirm('Batalkan pengajuan {{ $p->kode_peminjaman }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="sp-btn sp-btn-danger sp-btn-sm">Batalkan</button>
                                    </form>
                                @endif
                            </div>
                        </div>

                        @if($stepLevel > 0)
                            <div class="d-grid gap-1 mt-3" style="grid-template-columns: repeat(4, 1fr);">
                                @foreach(['Diajukan', 'Disetujui', 'Dipinjam', 'Selesai'] as $idx => $label)
                                    @php $done = ($idx + 1) <= $stepLevel; @endphp
                                    <div>
                                        <div style="height: 6px; border-radius: 20px; background: {{ $done ? ($p->status === 'Terlambat' && $idx === 2 ? '#c03939' : '#264191') : '#e7ecf5' }};"></div>
                                        <div class="sp-item-code mt-1" style="font-weight: {{ $done ? '700' : '500' }}; color: {{ $done ? '#18243b' : '#98a2b3' }};">
                                            {{ $label }}
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        @if($p->catatan_admin)
                            <div class="sp-small mt-2 p-2 px-3 rounded-2" style="background: #f6f8fd; color: #264191;">
                                <strong>Catatan Admin:</strong> {{ $p->catatan_admin }}
                            </div>
                        @endif
                    </div>
                @empty
                    <div class="text-center py-4 sp-muted">
                        Anda belum pernah mengajukan peminjaman barang.
                        <div class="mt-2">
                            <a href="{{ route('peminjaman.create') }}" class="sp-btn sp-btn-primary sp-btn-sm">Ajukan Peminjaman Pertama</a>
                        </div>
                    </div>
                @endforelse
            </div>
        </div>
    @endif
</div>
@endsection
