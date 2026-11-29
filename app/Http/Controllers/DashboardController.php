<?php

namespace App\Http\Controllers;

use App\Models\Barang;

class DashboardController extends Controller
{
    public function index()
    {
        $stats = [
            'total' => Barang::sum('jumlah'),
            'tersedia' => Barang::where('status', 'Tersedia')->sum('jumlah'),
            'penguasaan' => Barang::where('status', 'Dalam Penguasaan')->sum('jumlah'),
            'perlu_cek' => Barang::where(function ($q) {
                $q->whereIn('status', ['Tidak Tersedia', 'Sedang Diajukan'])
                  ->orWhere('kondisi', 'Perlu Cek');
            })->sum('jumlah'),
        ];

        $recentBarangs = Barang::latest()->take(5)->get();

        return view('page.dashboard', compact('stats', 'recentBarangs'));
    }
}