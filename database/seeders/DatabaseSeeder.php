<?php

namespace Database\Seeders;

use App\Models\Bahan;
use App\Models\Layanan;
use App\Models\Pelanggan;
use App\Models\StokToko;
use App\Models\Toko;
use App\Models\TokoLayanan;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Seed 13 Toko (contoh koordinat sekitar Jakarta / Bandung)
        $daftarToko = [
            ['nama_toko' => 'Camank Laundry Cabang 01', 'alamat' => 'Jl. Merdeka No. 10', 'nomor_telepon' => '081200000101', 'jam_buka' => '07:00:00', 'jam_tutup' => '21:00:00', 'latitude' => -6.9147440, 'longitude' => 107.6098100],
            ['nama_toko' => 'Camank Laundry Cabang 02', 'alamat' => 'Jl. Buah Batu No. 45', 'nomor_telepon' => '081200000102', 'jam_buka' => '07:00:00', 'jam_tutup' => '21:00:00', 'latitude' => -6.9325000, 'longitude' => 107.6253000],
            ['nama_toko' => 'Camank Laundry Cabang 03', 'alamat' => 'Jl. Dago No. 88', 'nomor_telepon' => '081200000103', 'jam_buka' => '08:00:00', 'jam_tutup' => '20:00:00', 'latitude' => -6.8856000, 'longitude' => 107.6134000],
            ['nama_toko' => 'Camank Laundry Cabang 04', 'alamat' => 'Jl. Setiabudi No. 120', 'nomor_telepon' => '081200000104', 'jam_buka' => '07:30:00', 'jam_tutup' => '21:00:00', 'latitude' => -6.8662000, 'longitude' => 107.5941000],
            ['nama_toko' => 'Camank Laundry Cabang 05', 'alamat' => 'Jl. Gatot Subroto No. 31', 'nomor_telepon' => '081200000105', 'jam_buka' => '07:00:00', 'jam_tutup' => '21:00:00', 'latitude' => -6.9258000, 'longitude' => 107.6369000],
            ['nama_toko' => 'Camank Laundry Cabang 06', 'alamat' => 'Jl. Riau No. 64', 'nomor_telepon' => '081200000106', 'jam_buka' => '08:00:00', 'jam_tutup' => '20:30:00', 'latitude' => -6.9064000, 'longitude' => 107.6182000],
            ['nama_toko' => 'Camank Laundry Cabang 07', 'alamat' => 'Jl. Cihampelas No. 99', 'nomor_telepon' => '081200000107', 'jam_buka' => '07:00:00', 'jam_tutup' => '22:00:00', 'latitude' => -6.8935000, 'longitude' => 107.6051000],
            ['nama_toko' => 'Camank Laundry Cabang 08', 'alamat' => 'Jl. Sukajadi No. 152', 'nomor_telepon' => '081200000108', 'jam_buka' => '07:30:00', 'jam_tutup' => '21:00:00', 'latitude' => -6.8794000, 'longitude' => 107.5938000],
            ['nama_toko' => 'Camank Laundry Cabang 09', 'alamat' => 'Jl. Kopo No. 210', 'nomor_telepon' => '081200000109', 'jam_buka' => '07:00:00', 'jam_tutup' => '20:00:00', 'latitude' => -6.9472000, 'longitude' => 107.5886000],
            ['nama_toko' => 'Camank Laundry Cabang 10', 'alamat' => 'Jl. Antapani No. 55', 'nomor_telepon' => '081200000110', 'jam_buka' => '07:00:00', 'jam_tutup' => '21:00:00', 'latitude' => -6.9121000, 'longitude' => 107.6615000],
            ['nama_toko' => 'Camank Laundry Cabang 11', 'alamat' => 'Jl. Soekarno Hatta No. 300', 'nomor_telepon' => '081200000111', 'jam_buka' => '07:00:00', 'jam_tutup' => '21:00:00', 'latitude' => -6.9398000, 'longitude' => 107.6682000],
            ['nama_toko' => 'Camank Laundry Cabang 12', 'alamat' => 'Jl. Pasteur No. 77', 'nomor_telepon' => '081200000112', 'jam_buka' => '07:30:00', 'jam_tutup' => '21:00:00', 'latitude' => -6.8989000, 'longitude' => 107.5964000],
            ['nama_toko' => 'Camank Laundry Cabang 13', 'alamat' => 'Jl. Cicendo No. 19', 'nomor_telepon' => '081200000113', 'jam_buka' => '08:00:00', 'jam_tutup' => '20:00:00', 'latitude' => -6.9112000, 'longitude' => 107.6019000],
        ];

        $tokoModels = collect($daftarToko)->map(fn ($item) => Toko::create($item));

        // 2. Seed Users (1 Pemilik + beberapa Staf)
        User::create([
            'toko_id' => null,
            'nama' => 'Pemilik Camank',
            'email' => 'pemilik@camanklaundry.test',
            'password' => 'password123',
            'role' => 'pemilik',
        ]);

        User::create([
            'toko_id' => $tokoModels[0]->id,
            'nama' => 'Staf Cabang 01',
            'email' => 'staf1@camanklaundry.test',
            'password' => 'password123',
            'role' => 'staf',
        ]);

        User::create([
            'toko_id' => $tokoModels[1]->id,
            'nama' => 'Staf Cabang 02',
            'email' => 'staf2@camanklaundry.test',
            'password' => 'password123',
            'role' => 'staf',
        ]);

        User::create([
            'toko_id' => $tokoModels[2]->id,
            'nama' => 'Staf Cabang 03',
            'email' => 'staf3@camanklaundry.test',
            'password' => 'password123',
            'role' => 'staf',
        ]);

        // 3. Seed Layanan & Tarif per Toko (toko_layanan)
        $daftarLayanan = [
            ['nama_layanan' => 'Cuci Kering Lipat', 'satuan' => 'kg', 'deskripsi' => 'Layanan kiloan cuci, kering, dan lipat rapi.', 'harga_dasar' => 7000],
            ['nama_layanan' => 'Cuci Setrika Lengkap', 'satuan' => 'kg', 'deskripsi' => 'Layanan kiloan cuci, kering, setrika uap, dan lipat.', 'harga_dasar' => 10000],
            ['nama_layanan' => 'Setrika Saja', 'satuan' => 'kg', 'deskripsi' => 'Layanan setrika uap kiloan untuk pakaian bersih.', 'harga_dasar' => 6000],
            ['nama_layanan' => 'Bed Cover / Selimut', 'satuan' => 'pcs', 'deskripsi' => 'Layanan satuan pencucian bed cover atau selimut tebal.', 'harga_dasar' => 25000],
            ['nama_layanan' => 'Jas / Blazer', 'satuan' => 'pcs', 'deskripsi' => 'Layanan satuan perawatan jas atau blazer.', 'harga_dasar' => 30000],
        ];

        foreach ($daftarLayanan as $itemLayanan) {
            $layanan = Layanan::create([
                'nama_layanan' => $itemLayanan['nama_layanan'],
                'satuan' => $itemLayanan['satuan'],
                'deskripsi' => $itemLayanan['deskripsi'],
            ]);

            foreach ($tokoModels as $index => $toko) {
                $selisihCabang = ($index % 3) * 500;
                TokoLayanan::create([
                    'toko_id' => $toko->id,
                    'layanan_id' => $layanan->id,
                    'harga' => $itemLayanan['harga_dasar'] + $selisihCabang,
                ]);
            }
        }

        // 4. Seed Bahan & Stok Awal per Toko (stok_toko)
        $daftarBahan = [
            ['nama_bahan' => 'Deterjen Cair', 'satuan' => 'liter', 'stok_awal' => 25],
            ['nama_bahan' => 'Pewangi & Pelembut', 'satuan' => 'liter', 'stok_awal' => 20],
            ['nama_bahan' => 'Plastik Kemasan', 'satuan' => 'pack', 'stok_awal' => 15],
            ['nama_bahan' => 'Penghilang Noda', 'satuan' => 'botol', 'stok_awal' => 8],
        ];

        foreach ($daftarBahan as $itemBahan) {
            $bahan = Bahan::create([
                'nama_bahan' => $itemBahan['nama_bahan'],
                'satuan' => $itemBahan['satuan'],
            ]);

            foreach ($tokoModels as $index => $toko) {
                StokToko::create([
                    'toko_id' => $toko->id,
                    'bahan_id' => $bahan->id,
                    'jumlah_stok' => max(2, $itemBahan['stok_awal'] - ($index % 4) * 3),
                ]);
            }
        }

        // 5. Seed Pelanggan Contoh
        $daftarPelanggan = [
            ['nama' => 'Budi Santoso', 'nomor_telepon' => '081311112221', 'alamat' => 'Jl. Merdeka No. 15'],
            ['nama' => 'Siti Rahmawati', 'nomor_telepon' => '081311112222', 'alamat' => 'Jl. Buah Batu No. 50'],
            ['nama' => 'Rizky Pratama', 'nomor_telepon' => '081311112223', 'alamat' => 'Jl. Dago No. 92'],
            ['nama' => 'Nadia Putri', 'nomor_telepon' => '081311112224', 'alamat' => 'Jl. Riau No. 70'],
            ['nama_toko_pelanggan' => 'Hendra Wijaya', 'nomor_telepon' => '081311112225', 'alamat' => 'Jl. Cihampelas No. 105'],
        ];

        foreach ($daftarPelanggan as $itemPelanggan) {
            Pelanggan::create([
                'nama' => $itemPelanggan['nama'] ?? $itemPelanggan['nama_toko_pelanggan'],
                'nomor_telepon' => $itemPelanggan['nomor_telepon'],
                'alamat' => $itemPelanggan['alamat'],
            ]);
        }
    }
}
