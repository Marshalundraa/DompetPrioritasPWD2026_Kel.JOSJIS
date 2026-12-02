<?php

namespace Database\Seeders;

use App\Models\Kategori;
use App\Models\Pengguna;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $dummyUsers = [
            [
                'nama' => 'Pengguna Utama',
                'email' => 'user@dompetprioritas.local',
                'peran' => 'User',
                'status' => 'aktif',
            ],
            [
                'nama' => 'Admin Dummy',
                'email' => 'admin@dompetprioritas.local',
                'peran' => 'Admin',
                'status' => 'aktif',
            ],
            [
                'nama' => 'Budi Santoso',
                'email' => 'budi@dompetprioritas.local',
                'peran' => 'User',
                'status' => 'aktif',
            ],
            [
                'nama' => 'Siti Rahma',
                'email' => 'siti@dompetprioritas.local',
                'peran' => 'User',
                'status' => 'aktif',
            ],
        ];

        foreach ($dummyUsers as $user) {
            Pengguna::firstOrCreate(
                ['email' => $user['email']],
                [
                    'nama' => $user['nama'],
                    'kata_sandi' => Hash::make('password'),
                    'peran' => $user['peran'],
                    'status' => $user['status'],
                ]
            );
        }

        $defaultCategories = [
            ['nama' => 'Gaji', 'jenis' => 'Pemasukan'],
            ['nama' => 'Bonus', 'jenis' => 'Pemasukan'],
            ['nama' => 'Usaha / Freelance', 'jenis' => 'Pemasukan'],
            ['nama' => 'Investasi / Dividen', 'jenis' => 'Pemasukan'],
            ['nama' => 'Hadiah / Pemberian', 'jenis' => 'Pemasukan'],
            ['nama' => 'Pemasukan Lainnya', 'jenis' => 'Pemasukan'],
            ['nama' => 'Makan & Minum', 'jenis' => 'Pengeluaran'],
            ['nama' => 'Transportasi', 'jenis' => 'Pengeluaran'],
            ['nama' => 'Tagihan & Utilitas', 'jenis' => 'Pengeluaran'],
            ['nama' => 'Belanja Kebutuhan', 'jenis' => 'Pengeluaran'],
            ['nama' => 'Kesehatan', 'jenis' => 'Pengeluaran'],
            ['nama' => 'Pendidikan', 'jenis' => 'Pengeluaran'],
            ['nama' => 'Hiburan', 'jenis' => 'Pengeluaran'],
            ['nama' => 'Tabungan & Investasi', 'jenis' => 'Pengeluaran'],
            ['nama' => 'Kebutuhan Lainnya', 'jenis' => 'Pengeluaran'],
        ];

        foreach ($defaultCategories as $category) {
            Kategori::firstOrCreate(
                ['nama' => $category['nama'], 'jenis' => $category['jenis']],
                ['id_pengguna' => null, 'apakah_bawaan' => true]
            );
        }
    }
}
