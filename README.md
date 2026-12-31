# TugasPWDKelompok - DompetPrioritas

Tugas Pemrograman Web Dinamis / Rabu,14.15 - 16.10 <br>
Dosen Pengampu Supriyanto S.T., M.T

Kelompok Beranggotakan:

- Naufal Aliffauzi Zaniputra – 2400018116
- Enwa Wahyu Aditama – 2400018138
- Marshal Undra – 2400018164
- Fitrah Neonal – 2400018168

---

## Panduan Instalasi

### Prasyarat

- **PHP** >= 8.3 (disarankan menggunakan XAMPP / Laragon / Lerd)
- **Composer**
- **Node.js** & **npm**
- **MySQL / MariaDB** (misalnya melalui XAMPP)

### 1. Clone Repository

```bash
git clone <url-repository-github>
cd DompetPrioritas
```

### 2. Setup Backend (Laravel)

Masuk ke direktori `backend`, install dependensi PHP, dan buat file konfigurasi `.env`:

```bash
cd backend
composer install
copy .env.example .env
php artisan key:generate
```

_(Di Windows PowerShell, gunakan `copy .env.example .env` jika `cp` tidak tersedia.)_

### 3. Konfigurasi Database

1. Jalankan **MySQL** (via XAMPP Control Panel), lalu buat database baru bernama `dompet_prioritas` (melalui phpMyAdmin atau MySQL CLI).
2. Sesuaikan konfigurasi database di `backend/.env`:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=dompet_prioritas
   DB_USERNAME=root
   DB_PASSWORD=
   ```

### 4. Migrasi & Seed Database

Jalankan migrasi tabel dan seeder data awal (pengguna dummy, kategori bawaan, transaksi, anggaran, target tabungan, dan log aktivitas):

```bash
php artisan migrate
php artisan db:seed
```

Atau jalankan keduanya sekaligus (jika ingin reset database dari awal):

```bash
php artisan migrate:fresh --seed
```

### 5. Menjalankan Server Backend

```bash
php artisan serve
```

Server backend akan berjalan di `http://localhost:8000`.

### 6. Setup & Menjalankan Frontend (React + Vite)

Buka terminal baru di root proyek (`DompetPrioritas`), lalu masuk ke folder `frontend`:

```bash
cd frontend
npm install
npm run dev
```

---

## Akun Dummy (Hasil Seeder)

- **Admin:** `admin@dompetprioritas.local` | Password: `password`
- **User:** `user@dompetprioritas.local` | Password: `password`
