<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('barangs', function (Blueprint $table): void {
            $table->index(['status', 'kondisi']);
            $table->index('kategori');
        });

        Schema::table('peminjaman', function (Blueprint $table): void {
            $table->index(['user_id', 'status']);
            $table->index(['barang_id', 'status']);
            $table->index(['status', 'tanggal_kembali_rencana']);
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->index(['role', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::table('barangs', function (Blueprint $table): void {
            $table->dropIndex(['status', 'kondisi']);
            $table->dropIndex(['kategori']);
        });

        Schema::table('peminjaman', function (Blueprint $table): void {
            $table->dropIndex(['user_id', 'status']);
            $table->dropIndex(['barang_id', 'status']);
            $table->dropIndex(['status', 'tanggal_kembali_rencana']);
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropIndex(['role', 'is_active']);
        });
    }
};
