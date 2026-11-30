<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // ==========================================
        // 1. TABEL USERS
        // ==========================================
        $admin1Id = $this->insertSafe('users', [
            'nip' => 'ADM001',
            'name' => 'Admin Logistik SEPAK',
            'email' => 'admin@sepak.local',
            'email_verified_at' => now(),
            'password' => Hash::make('password'),
            'role' => 'admin',
            'departemen' => 'Sarana & Prasarana',
            'no_telepon' => '081234567890',
            'kuota_pinjam' => 5,
            'is_active' => true,
        ], 1);

        $admin2Id = $this->insertSafe('users', [
            'nip' => 'ADM002',
            'name' => 'Budi Santoso',
            'email' => 'budi.sarpras@sepak.local',
            'email_verified_at' => now(),
            'password' => Hash::make('password'),
            'role' => 'admin',
            'departemen' => 'Gudang Sarpras',
            'no_telepon' => '081234567891',
            'kuota_pinjam' => 5,
            'is_active' => true,
        ], 2);

        $karyawan1Id = $this->insertSafe('users', [
            'nip' => '199205142021021004',
            'name' => 'Bima Arya Perkasa',
            'email' => 'karyawan@sepak.local',
            'email_verified_at' => now(),
            'password' => Hash::make('password'),
            'role' => 'karyawan',
            'departemen' => 'Direktorat Sistem Informasi & Teknologi',
            'no_telepon' => '081298443321',
            'kuota_pinjam' => 3,
            'is_active' => true,
        ], 3);

        $karyawan2Id = $this->insertSafe('users', [
            'nip' => '199508202022032008',
            'name' => 'Anya Kirk',
            'email' => 'anya.legal@sepak.local',
            'email_verified_at' => now(),
            'password' => Hash::make('password'),
            'role' => 'karyawan',
            'departemen' => 'Divisi Legal',
            'no_telepon' => '081355667788',
            'kuota_pinjam' => 3,
            'is_active' => true,
        ], 4);

        $karyawan3Id = $this->insertSafe('users', [
            'nip' => '199403112020012002',
            'name' => 'Sarah Wijaya',
            'email' => 'sarah.keuangan@sepak.local',
            'email_verified_at' => now(),
            'password' => Hash::make('password'),
            'role' => 'karyawan',
            'departemen' => 'Divisi Keuangan',
            'no_telepon' => '081399001122',
            'kuota_pinjam' => 3,
            'is_active' => true,
        ], 5);

        // ==========================================
        // 2. TABEL KATEGORI
        // ==========================================
        $katITId = $this->insertSafe('kategori', [
            'nama_kategori' => 'Peralatan IT',
            'nama' => 'Peralatan IT',
            'deskripsi' => 'Laptop performa tinggi, workstation portabel, dan perangkat jaringan',
        ], 1);

        $katElektronikId = $this->insertSafe('kategori', [
            'nama_kategori' => 'Elektronik',
            'nama' => 'Elektronik',
            'deskripsi' => 'Proyektor ruang sidang, kamera dokumentasi, dan perangkat audio-visual',
        ], 2);

        $katFurniturId = $this->insertSafe('kategori', [
            'nama_kategori' => 'Furnitur',
            'nama' => 'Furnitur',
            'deskripsi' => 'Kursi eksekutif, meja rapat portabel, dan perlengkapan seminar',
        ], 3);

        // ==========================================
        // 3. TABEL BARANGS
        // ==========================================
        $macbookId = $this->insertSafe('barangs', [
            'kategori_id' => $katITId,
            'kategori' => 'Peralatan IT',
            'tipe_barang' => 'Laptop',
            'kode_barang' => 'MBP-15-017',
            'nomor_seri' => 'C02XG768JG5H',
            'nama_barang' => 'Apple MacBook Pro 15" Core i7',
            'spesifikasi' => 'Intel Core i7 2.6GHz, RAM 16GB, SSD 512GB Space Gray',
            'jumlah_total' => 4,
            'jumlah_tersedia' => 3,
            'kondisi' => 'Baik',
            'status' => 'Tersedia',
            'tanggal_terdaftar' => now()->subMonths(6)->toDateString(),
        ], 1);

        $proyektorId = $this->insertSafe('barangs', [
            'kategori_id' => $katElektronikId,
            'kategori' => 'Elektronik',
            'tipe_barang' => 'Proyektor',
            'kode_barang' => 'PRJ-EPS-001',
            'nomor_seri' => 'SN-EPS-44102',
            'nama_barang' => 'Proyektor Epson EB-E01',
            'spesifikasi' => '3300 Lumens XGA, HDMI/VGA, Tas Proyektor & Remote',
            'jumlah_total' => 3,
            'jumlah_tersedia' => 2,
            'kondisi' => 'Baik',
            'status' => 'Sedang Diajukan',
            'tanggal_terdaftar' => now()->subMonths(4)->toDateString(),
        ], 2);

        $kameraId = $this->insertSafe('barangs', [
            'kategori_id' => $katElektronikId,
            'kategori' => 'Elektronik',
            'tipe_barang' => 'Kamera',
            'kode_barang' => 'CAM-SNY-003',
            'nomor_seri' => 'SNY-CAM-0821',
            'nama_barang' => 'Sony Alpha A7 III + Lensa 24-70mm',
            'spesifikasi' => 'Full-Frame Mirrorless 24.2MP, Baterai 2x, Charger & Tas',
            'jumlah_total' => 2,
            'jumlah_tersedia' => 2,
            'kondisi' => 'Baik',
            'status' => 'Tersedia',
            'tanggal_terdaftar' => now()->subMonths(8)->toDateString(),
        ], 3);

        $thinkpadId = $this->insertSafe('barangs', [
            'kategori_id' => $katITId,
            'kategori' => 'Peralatan IT',
            'tipe_barang' => 'Laptop',
            'kode_barang' => 'LNV-TP-003',
            'nomor_seri' => 'PF3K9821LNV',
            'nama_barang' => 'Lenovo ThinkPad T14 Gen 3',
            'spesifikasi' => 'Core i7-1260P, RAM 16GB, SSD 512GB, Windows 11 Pro',
            'jumlah_total' => 2,
            'jumlah_tersedia' => 1,
            'kondisi' => 'Baik',
            'status' => 'Dalam Penguasaan',
            'tanggal_terdaftar' => now()->subMonths(5)->toDateString(),
        ], 4);

        $this->insertSafe('barangs', [
            'kategori_id' => $katFurniturId,
            'kategori' => 'Furnitur',
            'tipe_barang' => 'Kursi Kantor',
            'kode_barang' => 'FRN-KR-012',
            'nomor_seri' => 'CH-EX-9012',
            'nama_barang' => 'Kursi Eksekutif Kantor Ergonomis',
            'spesifikasi' => 'Mesh Backrest, Lumbar Support, Hydrolic Armrest',
            'jumlah_total' => 10,
            'jumlah_tersedia' => 10,
            'kondisi' => 'Baik',
            'status' => 'Tersedia',
            'tanggal_terdaftar' => now()->subMonths(2)->toDateString(),
        ], 5);

        // ==========================================
        // 4. TABEL PEMINJAMAN (Kode 9 karakter: REQ-05008)
        // ==========================================
        $this->insertSafe('peminjaman', [
            'kode_peminjaman' => 'REQ-05008',
            'user_id' => $karyawan1Id,
            'barang_id' => $macbookId,
            'jumlah' => 1,
            'tanggal_pinjam' => now()->subDays(3)->toDateString(),
            'tanggal_kembali_rencana' => now()->addDays(2)->toDateString(),
            'keperluan' => 'Presentasi Proyek Desain UI/UX & Pengujian Sistem SEPAK.',
            'status' => 'Dipinjam',
            'approved_by' => $admin1Id,
            'approved_at' => now()->subDays(3),
            'catatan_admin' => 'Unit & adaptor lengkap sudah diserahkan di Pos Sarpras.',
        ], 1);

        $this->insertSafe('peminjaman', [
            'kode_peminjaman' => 'REQ-05009',
            'user_id' => $karyawan2Id,
            'barang_id' => $proyektorId,
            'jumlah' => 1,
            'tanggal_pinjam' => now()->addDay()->toDateString(),
            'tanggal_kembali_rencana' => now()->addDays(4)->toDateString(),
            'keperluan' => 'Rapat evaluasi dokumen kontrak dan sosialisasi regulasi.',
            'status' => 'Menunggu',
            'approved_by' => null,
            'approved_at' => null,
            'catatan_admin' => null,
        ], 2);

        $this->insertSafe('peminjaman', [
            'kode_peminjaman' => 'REQ-05001',
            'user_id' => $karyawan3Id,
            'barang_id' => $thinkpadId,
            'jumlah' => 1,
            'tanggal_pinjam' => now()->subDays(9)->toDateString(),
            'tanggal_kembali_rencana' => now()->subDays(2)->toDateString(),
            'keperluan' => 'Audit laporan keuangan triwulan dan rekonsiliasi anggaran.',
            'status' => 'Terlambat',
            'approved_by' => $admin2Id,
            'approved_at' => now()->subDays(9),
            'catatan_admin' => 'Sudah dikirim notifikasi pengingat tenggat pengembalian.',
        ], 3);

        $pinjamSelesaiId = $this->insertSafe('peminjaman', [
            'kode_peminjaman' => 'REQ-04989',
            'user_id' => $karyawan1Id,
            'barang_id' => $kameraId,
            'jumlah' => 1,
            'tanggal_pinjam' => now()->subDays(20)->toDateString(),
            'tanggal_kembali_rencana' => now()->subDays(16)->toDateString(),
            'keperluan' => 'Dokumentasi kegiatan Rapat Kerja Tahunan Ditjen IT.',
            'status' => 'Selesai',
            'approved_by' => $admin2Id,
            'approved_at' => now()->subDays(20),
            'catatan_admin' => 'Disetujui sesuai jadwal acara.',
        ], 4);

        // ==========================================
        // 5. TABEL PENGEMBALIAN
        // ==========================================
        $this->insertSafe('pengembalian', [
            'peminjaman_id' => $pinjamSelesaiId,
            'verified_by' => $admin2Id,
            'tanggal_kembali_aktual' => now()->subDays(16)->setTime(16, 30),
            'kondisi_fisik' => 'Baik',
            'aksesoris_lengkap' => true,
            'nomor_bast' => 'BAST-015',
            'catatan_inspeksi' => 'Lensa bersih, 2 baterai & charger lengkap, tidak ada cacat fisik.',
        ], 1);
    }

    /**
     * Memasukkan data sesuai kolom & batas panjang karakter di database.
     */
    private function insertSafe(string $table, array $data, int $seq): int
    {
        $columns = Schema::getColumns($table);
        $payload = [];

        $data['created_at'] = $data['created_at'] ?? now();
        $data['updated_at'] = $data['updated_at'] ?? now();

        foreach ($columns as $col) {
            $name = $col['name'];

            if ($col['auto_increment'] ?? false) {
                continue;
            }

            $rawType = $col['type'] ?? '';
            $typeName = strtolower($col['type_name'] ?? 'varchar');

            if (array_key_exists($name, $data)) {
                $val = $data[$name];

                // Otomatis menyesuaikan panjang string jika kolom dibatasi varchar(N)/char(N)
                if (is_string($val) && preg_match('/^(?:var)?char\((\d+)\)/i', $rawType, $m)) {
                    $val = mb_substr($val, 0, (int) $m[1]);
                }

                $payload[$name] = $val;
            } elseif (!($col['nullable'] ?? true) && ($col['default'] ?? null) === null) {
                if ($typeName === 'enum' && preg_match("/^enum\('([^']+)'/", $rawType, $matches)) {
                    $payload[$name] = $matches[1];
                } else {
                    $defaultStr = 'Data-' . $seq;
                    if (preg_match('/^(?:var)?char\((\d+)\)/i', $rawType, $m)) {
                        $defaultStr = mb_substr($defaultStr, 0, (int) $m[1]);
                    }

                    $payload[$name] = match (true) {
                        str_contains($typeName, 'int') || str_contains($typeName, 'decimal') || str_contains($typeName, 'float') => 1,
                        str_contains($typeName, 'bool') => true,
                        $typeName === 'date' => now()->toDateString(),
                        str_contains($typeName, 'time') => now(),
                        default => $defaultStr,
                    };
                }
            }
        }

        return DB::table($table)->insertGetId($payload);
    }
}