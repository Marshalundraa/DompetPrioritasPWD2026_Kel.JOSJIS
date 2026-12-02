# MILESTONE 1 - DompetPrioritas
### Sistem Manajemen Keuangan Personal Berbasis Prioritas

---

## 1. Arsitektur Sistem (*System Architecture*)

<div align="justify">

Sistem ini menggunakan arsitektur *Client-Server* dengan pembagian komponen sebagai berikut:

- **Client / Frontend:** Antarmuka pengguna (*User Interface*) berbasis Web atau Mobile (dapat disesuaikan, misalnya menggunakan HTML/CSS/JS, React, atau Flutter). *Client* bertugas menerima input dari pengguna dan menampilkannya.
- **Server / Backend:** Memproses logika bisnis, otentikasi (*login/register*), dan melayani *request* dari *Client* menggunakan RESTful API (dapat menggunakan Node.js, PHP/Laravel, atau Python/Django).
- **Database:** Menggunakan *Relational Database Management System* (RDBMS) seperti MySQL atau PostgreSQL untuk menyimpan data secara terstruktur sesuai dengan ERD yang telah dirancang.

</div>

---

## 2. Deskripsi Aktor (*Use Case Actors*)

<div align="justify">

Terdapat 2 (dua) aktor utama dalam sistem ini:

- **User (Pengguna Biasa):** Pemilik akun yang mencatat dan mengelola keuangan pribadinya. Setiap *User* hanya memiliki akses ke datanya sendiri (privasi terjamin).
- **Admin:** Administrator sistem yang bertugas mengawasi platform, mengelola status akun *User*, dan melihat analitik umum aplikasi tanpa bisa mengakses rincian transaksi pribadi *User*.

</div>

---

## 3. Kebutuhan Fungsional (*Functional Requirements*)

<div align="justify">

Rincian fitur yang dapat dilakukan oleh sistem berdasarkan aktor:

</div>

### A. Fungsionalitas untuk User

<div align="justify">

- **Manajemen Akun:** Mendaftar (*Register*), masuk (*Login*), dan mengedit profil.
- **Manajemen Kebutuhan (Prioritas):** Menambahkan, melihat, mengubah, dan menandai selesai daftar kebutuhan berdasarkan skala prioritas (**Mendesak**, **Penting**, **Biasa**).
- **Manajemen Transaksi Keuangan:** Mencatat arus kas Pemasukan (*In*) dan Pengeluaran (*Out*).
  - **Fitur Khusus:** Pengeluaran dapat ditautkan langsung ke data **"Kebutuhan"** atau **"Target Tabungan"**.
- **Manajemen Target Tabungan:** Membuat target tabungan baru, memperbarui saldo terkumpul, dan melacak persentase progres.
- **Pengaturan Pengingat:** Menyetel waktu alarm harian untuk pengingat mencatat keuangan.

</div>

### B. Fungsionalitas untuk Admin

<div align="justify">

- **Otentikasi:** Masuk (*Login*) sebagai Admin.
- **Manajemen Pengguna:** Melihat daftar semua *User* yang terdaftar.
- **Kontrol Akses:** Menonaktifkan (blokir) akun *User* yang melanggar aturan atau mengaktifkannya kembali.
- **Dashboard Statistik:** Melihat ringkasan total pengguna aktif dan statistik penggunaan aplikasi.

</div>

---

## 4. Alur Kerja Utama (*Main Business Flow*)

### Contoh Alur Mencatat Pengeluaran Prioritas

<div align="justify">

1. *User* masuk ke aplikasi (*Login*).
2. *User* membuka menu **Daftar Kebutuhan** dan melihat item dengan prioritas **"Mendesak"**.
3. *User* menekan tombol **"Bayar"** pada item tersebut.
4. Sistem akan mengarahkan *User* ke form **Transaksi Keuangan (Pengeluaran)**, di mana form secara otomatis terisi keterangan kebutuhan dan nominal biayanya.
5. *User* menekan tombol **"Simpan"**.
6. Sistem menyimpan data ke tabel transaksi, mengubah status kebutuhan menjadi selesai, lalu memperbarui total saldo *User*.

</div>

---

## 5. Kebutuhan Non-Fungsional (*Non-Functional Requirements*)

<div align="justify">

- **Keamanan:** Password pengguna harus dienkripsi (*hashing*) di dalam database.
- **Performa:** Sistem harus merespons input transaksi baru dalam waktu kurang dari 2 detik.
- **Antarmuka:** Desain antarmuka (UI) harus responsif dan mudah digunakan (*User-Friendly*) dengan warna tema yang tidak melelahkan mata.

</div>

---

## 6. Entity Relationship Diagram (ERD)

<div align="center">

![ERD DompetPrioritas](../img/ERD.webp)

*Gambar 1. ERD DompetPrioritas*

</div>
