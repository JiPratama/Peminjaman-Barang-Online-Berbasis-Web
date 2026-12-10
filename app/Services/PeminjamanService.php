<?php

namespace App\Services;

use App\Models\Barang;
use App\Models\Peminjaman;
use Illuminate\Support\Facades\DB;

class PeminjamanService
{
    public function escapeLike(string $value): string
    {
        return addcslashes($value, '\\%_');
    }

    public function sinkronkanTerlambat(): int
    {
        return Peminjaman::query()
            ->whereIn('status', ['Disetujui', 'Dipinjam'])
            ->whereDate('tanggal_kembali_rencana', '<', today()->toDateString())
            ->update([
                'status' => 'Terlambat',
                'updated_at' => now(),
            ]);
    }

    public function sinkronkanStatusBarang(int $barangId): void
    {
        $barang = Barang::query()
            ->whereKey($barangId)
            ->lockForUpdate()
            ->first();

        if ($barang === null) {
            return;
        }

        if ($barang->kondisi !== 'Baik' || $barang->jumlah <= 0) {
            $barang->update(['status' => 'Tidak Tersedia']);

            return;
        }

        $terpakaiBerjalan = (int) DB::table('peminjaman')
            ->where('barang_id', $barang->id)
            ->whereIn('status', Peminjaman::STATUS_BERJALAN)
            ->sum('jumlah');

        $menunggu = (int) DB::table('peminjaman')
            ->where('barang_id', $barang->id)
            ->where('status', 'Menunggu')
            ->sum('jumlah');

        $sisaBerjalan = $barang->jumlah - $terpakaiBerjalan;

        if ($sisaBerjalan <= 0) {
            $statusBaru = 'Dalam Penguasaan';
        } elseif ($menunggu > 0) {
            $statusBaru = 'Sedang Diajukan';
        } else {
            $statusBaru = 'Tersedia';
        }

        if ($barang->status !== $statusBaru) {
            $barang->update(['status' => $statusBaru]);
        }
    }

    public function generateKodePeminjaman(): string
    {
        do {
            $kode = 'REQ-'.str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        } while (Peminjaman::where('kode_peminjaman', $kode)->exists());

        return $kode;
    }

    public function sanitizeCsvCell(?string $value): string
    {
        $text = (string) ($value ?? '');

        if ($text !== '' && in_array($text[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$text;
        }

        return $text;
    }
}
