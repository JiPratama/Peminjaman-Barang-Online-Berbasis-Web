<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BarangController extends Controller
{
    public function index(Request $request): View
    {
        $query = Barang::query();

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));

            $query->where(function ($q) use ($search): void {
                $q->where('nama_barang', 'like', "%{$search}%")
                    ->orWhere('kode_barang', 'like', "%{$search}%")
                    ->orWhere('nomor_seri', 'like', "%{$search}%");
            });
        }

        if ($request->filled('kategori') && $request->input('kategori') !== 'Semua Kategori') {
            $query->where('kategori', $request->input('kategori'));
        }

        if ($request->filled('status') && $request->input('status') !== 'Semua Status') {
            $query->where('status', $request->input('status'));
        }

        $barangs = $query->orderByDesc('created_at')
            ->paginate(10)
            ->withQueryString();

        $kategoriList = $this->getKategoriList();

        $stats = [
            'total' => (int) Barang::sum('jumlah'),
            'tersedia' => (int) Barang::where('status', 'Tersedia')->sum('jumlah'),
            'penguasaan' => (int) Barang::where('status', 'Dalam Penguasaan')->sum('jumlah'),
            'perlu_cek' => (int) Barang::where(function ($q): void {
                $q->whereIn('status', ['Tidak Tersedia', 'Sedang Diajukan'])
                    ->orWhere('kondisi', 'Perlu Cek');
            })->sum('jumlah'),
        ];

        return view('page.manajemen-barang', compact('barangs', 'kategoriList', 'stats'));
    }

    public function katalog(Request $request): View
    {
        $query = Barang::query();

        if ($request->filled('search')) {
            $search = trim((string) $request->query('search'));

            $query->where(function ($q) use ($search): void {
                $q->where('nama_barang', 'like', "%{$search}%")
                    ->orWhere('kode_barang', 'like', "%{$search}%")
                    ->orWhere('deskripsi', 'like', "%{$search}%");
            });
        }

        if ($request->filled('kategori') && $request->query('kategori') !== 'Semua Kategori') {
            $query->where('kategori', (string) $request->query('kategori'));
        }

        if ($request->boolean('tersedia_saja')) {
            $query->where('status', 'Tersedia')->where('jumlah', '>', 0);
        }

        $barangs = $query->orderByRaw("CASE WHEN status = 'Tersedia' AND jumlah > 0 THEN 0 ELSE 1 END")
            ->orderBy('nama_barang')
            ->paginate(12)
            ->withQueryString();

        $kategoriList = $this->getKategoriList();

        $stats = [
            'total_jenis' => Barang::count(),
            'tersedia' => (int) Barang::where('status', 'Tersedia')->sum('jumlah'),
            'dipinjam' => (int) Barang::where('status', 'Dalam Penguasaan')->sum('jumlah'),
        ];

        return view('page.katalog-barang', compact('barangs', 'kategoriList', 'stats'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'kode_barang' => ['required', 'string', 'max:50', 'unique:barangs,kode_barang'],
            'nomor_seri' => ['nullable', 'string', 'max:100'],
            'nama_barang' => ['required', 'string', 'max:150'],
            'deskripsi' => ['nullable', 'string', 'max:255'],
            'kategori' => ['required', 'string', 'max:100'],
            'jumlah' => ['required', 'integer', 'min:0'],
            'kondisi' => ['required', Rule::in(['Baik', 'Perlu Cek', 'Rusak'])],
            'status' => ['required', Rule::in(['Tersedia', 'Dalam Penguasaan', 'Sedang Diajukan', 'Tidak Tersedia'])],
        ], [
            'kode_barang.required' => 'Kode barang wajib diisi.',
            'kode_barang.unique' => 'Kode barang sudah terdaftar, gunakan kode lain.',
            'nama_barang.required' => 'Nama barang wajib diisi.',
            'kategori.required' => 'Kategori wajib dipilih.',
            'jumlah.required' => 'Jumlah stok wajib diisi.',
            'jumlah.min' => 'Jumlah stok tidak boleh kurang dari 0.',
        ]);

        Barang::create($validated);

        return redirect()
            ->route('manajemen-barang.index')
            ->with('success', 'Barang berhasil ditambahkan.');
    }

    public function update(Request $request, Barang $barang): RedirectResponse
    {
        $validated = $request->validate([
            'kode_barang' => ['required', 'string', 'max:50', Rule::unique('barangs', 'kode_barang')->ignore($barang->id)],
            'nomor_seri' => ['nullable', 'string', 'max:100'],
            'nama_barang' => ['required', 'string', 'max:150'],
            'deskripsi' => ['nullable', 'string', 'max:255'],
            'kategori' => ['required', 'string', 'max:100'],
            'jumlah' => ['required', 'integer', 'min:0'],
            'kondisi' => ['required', Rule::in(['Baik', 'Perlu Cek', 'Rusak'])],
            'status' => ['required', Rule::in(['Tersedia', 'Dalam Penguasaan', 'Sedang Diajukan', 'Tidak Tersedia'])],
        ], [
            'kode_barang.required' => 'Kode barang wajib diisi.',
            'kode_barang.unique' => 'Kode barang sudah digunakan barang lain.',
            'nama_barang.required' => 'Nama barang wajib diisi.',
            'kategori.required' => 'Kategori wajib dipilih.',
            'jumlah.required' => 'Jumlah stok wajib diisi.',
            'jumlah.min' => 'Jumlah stok tidak boleh kurang dari 0.',
        ]);

        $barang->update($validated);

        return redirect()
            ->route('manajemen-barang.index')
            ->with('success', 'Data barang berhasil diperbarui.');
    }

    public function destroy(Barang $barang): RedirectResponse
    {
        $barang->delete();

        return redirect()
            ->route('manajemen-barang.index')
            ->with('success', 'Barang berhasil dihapus.');
    }

    /**
     * @return Collection<int, string>
     */
    private function getKategoriList(): Collection
    {
        return DB::table('kategori')
            ->pluck('nama_kategori')
            ->merge(Barang::query()->distinct()->pluck('kategori'))
            ->merge(['Peralatan IT', 'Elektronik', 'Furnitur', 'Perlengkapan Kantor'])
            ->filter()
            ->unique()
            ->values();
    }
}
