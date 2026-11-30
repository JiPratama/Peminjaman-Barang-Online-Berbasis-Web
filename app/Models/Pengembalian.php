<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pengembalian extends Model
{
    protected $table = 'pengembalian';
    protected $fillable = [
        'peminjaman_id', 
        'verified_by', 
        'tanggal_kembali_aktual',
        'kondisi_fisik', 'aksesoris_lengkap', 'nomor_bast', 'catatan_inspeksi',
    ];

    public function peminjaman()
    {
        return $this->belongsTo(Peminjaman::class);
    }

    public function verifikator()
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}