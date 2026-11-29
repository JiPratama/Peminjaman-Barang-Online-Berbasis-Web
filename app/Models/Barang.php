<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Barang extends Model
{
    protected $fillable = [
        'kode_barang',
        'nomor_seri',
        'nama_barang',
        'deskripsi',
        'kategori',
        'jumlah',
        'kondisi',
        'status',
    ];
}