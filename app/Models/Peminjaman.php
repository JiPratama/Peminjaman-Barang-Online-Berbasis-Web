<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Peminjaman extends Model
{
    protected $table = 'peminjaman';
    protected $fillable = [
        'kode_peminjaman', 
        'user_id', 
        'barang_id', 
        'jumlah',
        'tanggal_pinjam', 
        'tanggal_kembali_rencana', 
        'keperluan',
        'status', 'approved_by', 'approved_at', 'catatan_admin',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function pengembalian()
    {
        return $this->hasOne(Pengembalian::class);
    }
}