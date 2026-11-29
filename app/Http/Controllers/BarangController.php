<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use Illuminate\Http\Request;

class BarangController extends Controller
{
    public function index(Request $request)
    {
        $query = Barang::query();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nama_barang', 'like', "%{$search}%")
                  ->orWhere('kode_barang', 'like', "%{$search}%")
                  ->orWhere('nomor_seri', 'like', "%{$search}%");
            });
        }

        if ($request->filled('kategori') && $request->kategori !== 'Semua Kategori') {
            $query->where('kategori', $request->kategori);
        }

        if ($request->filled('status') && $request->status !== 'Semua Status') {
            $query->where('status', $request->status);
        }

        $barangs = $query->latest()->paginate(10)->withQueryString();

        $stats = [
            'total' => Barang::sum('jumlah'),
            'tersedia' => Barang::where('status', 'Tersedia')->sum('jumlah'),
            'penguasaan' => Barang::where('status', 'Dalam Penguasaan')->sum('jumlah'),
            'perlu_cek' => Barang::where(function ($q) {
                $q->whereIn('status', ['Tidak Tersedia', 'Sedang Diajukan'])
                  ->orWhere('kondisi', 'Perlu Cek');
            })->sum('jumlah'),
        ];

        return view('page.manajemen-barang', compact('barangs', 'stats'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'kode_barang' => ['required', 'string', 'max:50', 'unique:barangs,kode_barang'],
            'nomor_seri' => ['nullable', 'string', 'max:100'],
            'nama_barang' => ['required', 'string', 'max:150'],
            'deskripsi' => ['nullable', 'string', 'max:255'],
            'kategori' => ['required', 'string', 'max:100'],
            'jumlah' => ['required', 'integer', 'min:0'],
            'kondisi' => ['required', 'string', 'max:50'],
            'status' => ['required', 'string', 'max:50'],
        ]);

        Barang::create($validated);

        return redirect()
            ->route('manajemen-barang.index')
            ->with('success', 'Barang berhasil ditambahkan.');
    }

    public function update(Request $request, Barang $barang)
    {
        $validated = $request->validate([
            'kode_barang' => ['required', 'string', 'max:50', 'unique:barangs,kode_barang,' . $barang->id],
            'nomor_seri' => ['nullable', 'string', 'max:100'],
            'nama_barang' => ['required', 'string', 'max:150'],
            'deskripsi' => ['nullable', 'string', 'max:255'],
            'kategori' => ['required', 'string', 'max:100'],
            'jumlah' => ['required', 'integer', 'min:0'],
            'kondisi' => ['required', 'string', 'max:50'],
            'status' => ['required', 'string', 'max:50'],
        ]);

        $barang->update($validated);

        return redirect()
            ->route('manajemen-barang.index')
            ->with('success', 'Data barang berhasil diperbarui.');
    }

    public function destroy(Barang $barang)
    {
        $barang->delete();

        return redirect()
            ->route('manajemen-barang.index')
            ->with('success', 'Barang berhasil dihapus.');
    }
}