<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pengembalian extends Model
{
    protected $table = 'pengembalian';

    protected $fillable = [
        'peminjaman_id',
        'verified_by',
        'tanggal_kembali_aktual',
        'kondisi_fisik',
        'aksesoris_lengkap',
        'nomor_bast',
        'catatan_inspeksi',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_kembali_aktual' => 'datetime',
            'aksesoris_lengkap' => 'boolean',
        ];
    }

    public function peminjaman(): BelongsTo
    {
        return $this->belongsTo(Peminjaman::class);
    }

    public function verifikator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}