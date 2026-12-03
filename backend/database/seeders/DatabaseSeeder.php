<?php

namespace Database\Seeders;

use App\Models\Anggaran;
use App\Models\Kategori;
use App\Models\LogAktivitas;
use App\Models\PembayaranUtangPiutang;
use App\Models\PengaturanAplikasi;
use App\Models\Pengguna;
use App\Models\TargetTabungan;
use App\Models\Transaksi;
use App\Models\TransaksiTabungan;
use App\Models\UtangPiutang;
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
                ['nama' => $category['nama'], 'jenis' => $category['jenis'], 'apakah_bawaan' => true],
                ['id_pengguna' => null, 'apakah_bawaan' => true]
            );
        }

        $defaultSettings = [
            [
                'kunci' => 'app_name',
                'nilai' => 'DompetPrioritas',
                'grup' => 'umum',
                'label' => 'Nama Aplikasi',
                'tipe' => 'text',
                'deskripsi' => 'Nama aplikasi yang tampil di header dan halaman autentikasi.',
            ],
            [
                'kunci' => 'app_tagline',
                'nilai' => 'Manajemen Keuangan Personal Berbasis Prioritas',
                'grup' => 'umum',
                'label' => 'Tagline Aplikasi',
                'tipe' => 'text',
                'deskripsi' => 'Deskripsi singkat aplikasi pada halaman masuk.',
            ],
            [
                'kunci' => 'admin_panel_label',
                'nilai' => 'DOMPETPRIORITAS – ADMIN PANEL',
                'grup' => 'umum',
                'label' => 'Label Panel Admin',
                'tipe' => 'text',
                'deskripsi' => 'Label identitas khusus yang ditampilkan pada sidebar admin.',
            ],
            [
                'kunci' => 'app_version',
                'nilai' => '1.0.0',
                'grup' => 'umum',
                'label' => 'Versi Aplikasi',
                'tipe' => 'text',
                'deskripsi' => 'Versi rilis aplikasi saat ini.',
            ],
            [
                'kunci' => 'support_email',
                'nilai' => 'support@dompetprioritas.local',
                'grup' => 'kontak',
                'label' => 'Email Dukungan',
                'tipe' => 'email',
                'deskripsi' => 'Alamat email kontak resmi untuk bantuan pengguna.',
            ],
            [
                'kunci' => 'currency_code',
                'nilai' => 'IDR',
                'grup' => 'umum',
                'label' => 'Mata Uang Default',
                'tipe' => 'text',
                'deskripsi' => 'Kode mata uang utama yang digunakan aplikasi.',
            ],
            [
                'kunci' => 'allow_registration',
                'nilai' => 'true',
                'grup' => 'keamanan',
                'label' => 'Izinkan Registrasi Publik',
                'tipe' => 'boolean',
                'deskripsi' => 'Aktifkan atau nonaktifkan pendaftaran akun user baru.',
            ],
            [
                'kunci' => 'maintenance_mode',
                'nilai' => 'false',
                'grup' => 'sistem',
                'label' => 'Mode Pemeliharaan',
                'tipe' => 'boolean',
                'deskripsi' => 'Jika aktif, pengguna biasa akan melihat pemberitahuan pemeliharaan.',
            ],
            [
                'kunci' => 'maintenance_message',
                'nilai' => 'Sistem sedang dalam pemeliharaan berkala. Silakan coba beberapa saat lagi.',
                'grup' => 'sistem',
                'label' => 'Pesan Pemeliharaan',
                'tipe' => 'textarea',
                'deskripsi' => 'Pesan yang ditampilkan saat mode pemeliharaan aktif.',
            ],
            [
                'kunci' => 'max_custom_categories',
                'nilai' => '20',
                'grup' => 'batasan',
                'label' => 'Maksimal Kategori Kustom per User',
                'tipe' => 'number',
                'deskripsi' => 'Batas jumlah kategori pribadi yang dapat dibuat oleh setiap user.',
            ],
        ];

        foreach ($defaultSettings as $setting) {
            PengaturanAplikasi::firstOrCreate(
                ['kunci' => $setting['kunci']],
                $setting
            );
        }

        $mainUser = Pengguna::where('email', 'user@dompetprioritas.local')->first();
        $adminUser = Pengguna::where('email', 'admin@dompetprioritas.local')->first();

        if ($mainUser && Transaksi::where('id_pengguna', $mainUser->id)->count() === 0) {
            $gaji = Kategori::where('nama', 'Gaji')->first();
            $freelance = Kategori::where('nama', 'Usaha / Freelance')->first();
            $makan = Kategori::where('nama', 'Makan & Minum')->first();
            $transport = Kategori::where('nama', 'Transportasi')->first();
            $tagihan = Kategori::where('nama', 'Tagihan & Utilitas')->first();
            $hiburan = Kategori::where('nama', 'Hiburan')->first();

            $now = now();
            $bulan = (int) $now->format('n');
            $tahun = (int) $now->format('Y');

            if ($gaji && $freelance && $makan && $transport && $tagihan && $hiburan) {
                Transaksi::create([
                    'id_pengguna' => $mainUser->id,
                    'id_kategori' => $gaji->id,
                    'jenis' => 'Pemasukan',
                    'nominal' => 6500000,
                    'deskripsi' => 'Gaji bulanan',
                    'tanggal_transaksi' => $now->copy()->startOfMonth()->toDateString(),
                ]);
                Transaksi::create([
                    'id_pengguna' => $mainUser->id,
                    'id_kategori' => $freelance->id,
                    'jenis' => 'Pemasukan',
                    'nominal' => 1500000,
                    'deskripsi' => 'Proyek desain web',
                    'tanggal_transaksi' => $now->copy()->startOfMonth()->addDays(4)->toDateString(),
                ]);
                Transaksi::create([
                    'id_pengguna' => $mainUser->id,
                    'id_kategori' => $makan->id,
                    'jenis' => 'Pengeluaran',
                    'nominal' => 850000,
                    'deskripsi' => 'Belanja makan mingguan & kopi',
                    'tanggal_transaksi' => $now->copy()->startOfMonth()->addDays(2)->toDateString(),
                ]);
                Transaksi::create([
                    'id_pengguna' => $mainUser->id,
                    'id_kategori' => $transport->id,
                    'jenis' => 'Pengeluaran',
                    'nominal' => 350000,
                    'deskripsi' => 'BBM dan transportasi harian',
                    'tanggal_transaksi' => $now->copy()->startOfMonth()->addDays(5)->toDateString(),
                ]);
                Transaksi::create([
                    'id_pengguna' => $mainUser->id,
                    'id_kategori' => $tagihan->id,
                    'jenis' => 'Pengeluaran',
                    'nominal' => 750000,
                    'deskripsi' => 'Listrik, internet, dan air',
                    'tanggal_transaksi' => $now->copy()->startOfMonth()->addDays(6)->toDateString(),
                ]);
                Transaksi::create([
                    'id_pengguna' => $mainUser->id,
                    'id_kategori' => $hiburan->id,
                    'jenis' => 'Pengeluaran',
                    'nominal' => 250000,
                    'deskripsi' => 'Langganan streaming & bioskop',
                    'tanggal_transaksi' => $now->copy()->startOfMonth()->addDays(7)->toDateString(),
                ]);

                Anggaran::firstOrCreate(
                    [
                        'id_pengguna' => $mainUser->id,
                        'id_kategori' => $makan->id,
                        'bulan' => $bulan,
                        'tahun' => $tahun,
                    ],
                    ['nominal' => 1500000]
                );
                Anggaran::firstOrCreate(
                    [
                        'id_pengguna' => $mainUser->id,
                        'id_kategori' => $transport->id,
                        'bulan' => $bulan,
                        'tahun' => $tahun,
                    ],
                    ['nominal' => 500000]
                );
                Anggaran::firstOrCreate(
                    [
                        'id_pengguna' => $mainUser->id,
                        'id_kategori' => $tagihan->id,
                        'bulan' => $bulan,
                        'tahun' => $tahun,
                    ],
                    ['nominal' => 900000]
                );
            }

            $danaDarurat = TargetTabungan::create([
                'id_pengguna' => $mainUser->id,
                'nama_target' => 'Dana Darurat',
                'jumlah_target' => 15000000,
                'jumlah_terkumpul' => 4500000,
                'tanggal_target' => $now->copy()->addMonths(8)->toDateString(),
            ]);

            TransaksiTabungan::create([
                'id_target_tabungan' => $danaDarurat->id,
                'jenis' => 'Setor',
                'nominal' => 4500000,
                'deskripsi' => 'Setoran awal dana darurat',
                'tanggal_transaksi' => $now->copy()->startOfMonth()->toDateString(),
            ]);

            $laptop = TargetTabungan::create([
                'id_pengguna' => $mainUser->id,
                'nama_target' => 'Upgrade Laptop Kerja',
                'jumlah_target' => 10000000,
                'jumlah_terkumpul' => 2500000,
                'tanggal_target' => $now->copy()->addMonths(5)->toDateString(),
            ]);

            TransaksiTabungan::create([
                'id_target_tabungan' => $laptop->id,
                'jenis' => 'Setor',
                'nominal' => 2500000,
                'deskripsi' => 'Sisihan bonus proyek',
                'tanggal_transaksi' => $now->copy()->startOfMonth()->addDays(4)->toDateString(),
            ]);

            $utang = UtangPiutang::create([
                'id_pengguna' => $mainUser->id,
                'jenis' => 'Utang',
                'pihak' => 'Budi Santoso',
                'nominal' => 1000000,
                'jumlah_terbayar' => 400000,
                'tanggal_mulai' => $now->copy()->subDays(15)->toDateString(),
                'tanggal_jatuh_tempo' => $now->copy()->addDays(15)->toDateString(),
                'status' => 'Sebagian',
                'deskripsi' => 'Pinjaman dana talangan pembelian perangkat',
            ]);

            PembayaranUtangPiutang::create([
                'id_utang_piutang' => $utang->id,
                'nominal' => 400000,
                'tanggal_bayar' => $now->copy()->subDays(3)->toDateString(),
                'catatan' => 'Cicilan tahap 1',
            ]);

            UtangPiutang::create([
                'id_pengguna' => $mainUser->id,
                'jenis' => 'Piutang',
                'pihak' => 'Siti Rahma',
                'nominal' => 500000,
                'jumlah_terbayar' => 0,
                'tanggal_mulai' => $now->copy()->subDays(5)->toDateString(),
                'tanggal_jatuh_tempo' => $now->copy()->addDays(20)->toDateString(),
                'status' => 'Belum Lunas',
                'deskripsi' => 'Patungan acara kampus',
            ]);
        }

        if ($adminUser && LogAktivitas::count() === 0) {
            LogAktivitas::create([
                'id_pengguna' => $adminUser->id,
                'aksi' => 'SYSTEM_INIT',
                'deskripsi' => 'Inisialisasi data awal sistem DompetPrioritas.',
            ]);
        }
    }
}
