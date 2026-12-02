# Laporan Review Milestone 2 (M02: Backend API) — DompetPrioritas

## 1. Ringkasan Eksekutif

Proyek **DompetPrioritas** (Laravel 13 + MySQL/MariaDB) telah mengimplementasikan seluruh komponen utama yang dipersyaratkan pada **Milestone 2: Backend API (35%)**, mencakup REST API CRUD untuk entitas utama berdasarkan ERD, autentikasi **JWT (HS256)** dan **RBAC 2 peran (`Admin` & `User`)**, penggunaan **prepared statement** (Eloquent ORM / PDO) beserta **validasi input**, serta **koleksi Postman** lengkap dengan skenario sukses (`2xx`) dan error (`4xx`/`5xx`).

> [!NOTE]
> Pengujian runtime (`php artisan serve`, koneksi MySQL XAMPP, dan eksekusi Postman) perlu dijalankan langsung di lingkungan lokal Anda karena binary PHP tidak tersedia di `PATH` sandbox saat peninjauan.

---

## 2. Evaluasi Terhadap Kriteria Rubrik M02

| No | Kriteria | Bobot | Status | Bukti Implementasi |
| :---: | --- | :---: | :---: | --- |
| 1 | **CRUD + status HTTP** | 30 | **Terpenuhi** | Endpoint REST JSON di [api.php](file:///c:/xampp/htdocs/PWD/DompetPrioritas/routes/api.php) dengan kode status eksplisit (`200`, `201`, `401`, `403`, `404`, `409`, `422`, `500`) |
| 2 | **JWT / RBAC (2 peran)** | 25 | **Terpenuhi** | [JwtService.php](file:///c:/xampp/htdocs/PWD/DompetPrioritas/app/Services/JwtService.php), [JwtAuthMiddleware.php](file:///c:/xampp/htdocs/PWD/DompetPrioritas/app/Http/Middleware/JwtAuthMiddleware.php), [RoleMiddleware.php](file:///c:/xampp/htdocs/PWD/DompetPrioritas/app/Http/Middleware/RoleMiddleware.php), [AuthController.php](file:///c:/xampp/htdocs/PWD/DompetPrioritas/app/Http/Controllers/Api/AuthController.php) |
| 3 | **Prepared statement + validasi** | 25 | **Terpenuhi** | Seluruh query memakai Eloquent ORM (PDO prepared statement) + `$request->validate(...)` di setiap controller API |
| 4 | **Postman (termasuk 4xx/5xx)** | 20 | **Terpenuhi** | [DompetPrioritas_API.postman_collection.json](file:///c:/xampp/htdocs/PWD/DompetPrioritas/DompetPrioritas_API.postman_collection.json) |
| | **Total** | **100** | **Lengkap** | Siap diuji & dikumpulkan |

---

## 3. Rincian Implementasi per Komponen

### A. Basis Data & Model (Sesuai ERD)
Skema database didefinisikan di [dompet_prioritas.sql](file:///c:/xampp/htdocs/PWD/DompetPrioritas/database/dompet_prioritas.sql) dan [DatabaseSeeder.php](file:///c:/xampp/htdocs/PWD/DompetPrioritas/database/seeders/DatabaseSeeder.php), terhubung melalui [.env](file:///c:/xampp/htdocs/PWD/DompetPrioritas/.env) (`DB_CONNECTION=mysql`, `DB_DATABASE=dompet_prioritas`):
- [Pengguna.php](file:///c:/xampp/htdocs/PWD/DompetPrioritas/app/Models/Pengguna.php) (`pengguna`)
- [Kategori.php](file:///c:/xampp/htdocs/PWD/DompetPrioritas/app/Models/Kategori.php) (`kategori`)
- [Transaksi.php](file:///c:/xampp/htdocs/PWD/DompetPrioritas/app/Models/Transaksi.php) (`transaksi`)
- [Anggaran.php](file:///c:/xampp/htdocs/PWD/DompetPrioritas/app/Models/Anggaran.php) (`anggaran`)
- [TargetTabungan.php](file:///c:/xampp/htdocs/PWD/DompetPrioritas/app/Models/TargetTabungan.php) (`target_tabungan`)
- [TransaksiTabungan.php](file:///c:/xampp/htdocs/PWD/DompetPrioritas/app/Models/TransaksiTabungan.php) (`transaksi_tabungan`)
- [LogAktivitas.php](file:///c:/xampp/htdocs/PWD/DompetPrioritas/app/Models/LogAktivitas.php) (`log_aktivitas`)

### B. Autentikasi JWT & RBAC (2 Peran: `Admin` dan `User`)
- **JWT HS256:** [JwtService.php](file:///c:/xampp/htdocs/PWD/DompetPrioritas/app/Services/JwtService.php) menandatangani dan memverifikasi token menggunakan `JWT_SECRET` dan masa berlaku `JWT_TTL` (`3600` detik).
- **Middleware `jwt.auth`:** [JwtAuthMiddleware.php](file:///c:/xampp/htdocs/PWD/DompetPrioritas/app/Http/Middleware/JwtAuthMiddleware.php) memvalidasi header `Authorization: Bearer <token>`, mengecek keberadaan pengguna dan status `aktif` (`401` / `403`).
- **Middleware `role`:** [RoleMiddleware.php](file:///c:/xampp/htdocs/PWD/DompetPrioritas/app/Http/Middleware/RoleMiddleware.php) membatasi akses berdasarkan kolom `peran` (`Admin` / `User`) dengan response `403 Forbidden` jika peran tidak diizinkan.
- **Isolasi Kepemilikan Data:** [ApiHelperTrait.php](file:///c:/xampp/htdocs/PWD/DompetPrioritas/app/Http/Controllers/Api/ApiHelperTrait.php) memastikan peran `User` hanya dapat melihat/mengubah/menghapus data miliknya sendiri (`403` jika mengakses milik pengguna lain), sedangkan `Admin` memiliki akses penuh.

### C. Daftar Endpoint API & Status HTTP
Terdaftar di [api.php](file:///c:/xampp/htdocs/PWD/DompetPrioritas/routes/api.php) dan [app.php](file:///c:/xampp/htdocs/PWD/DompetPrioritas/bootstrap/app.php):

| Kelompok | Method & Endpoint | Akses | Status HTTP |
| --- | --- | --- | --- |
| **Health & Simulasi** | `GET /api/health`, `GET /api/simulate-500` | Publik | `200`, `500` |
| **Auth** | `POST /api/register`, `POST /api/login` | Publik | `201`, `200`, `401`, `403`, `422` |
| **Profil** | `GET /api/me` | `Admin`, `User` | `200`, `401` |
| **Admin** | `GET /api/admin/users`, `GET /api/admin/logs` | `Admin` | `200`, `401`, `403` |
| **Kategori** | `GET /api/kategori`, `GET /api/kategori/{id}` | `Admin`, `User` | `200`, `404` |
| **Kategori (Tulis)** | `POST`, `PUT`, `DELETE /api/kategori` | `Admin` | `201`, `200`, `403`, `404`, `409`, `422` |
| **Transaksi** | `GET`, `POST`, `PUT`, `DELETE /api/transaksi` | `Admin`, `User` | `200`, `201`, `403`, `404`, `422` |
| **Anggaran** | `GET`, `POST`, `PUT`, `DELETE /api/anggaran` | `Admin`, `User` | `200`, `201`, `403`, `404`, `422` |
| **Target Tabungan** | `GET`, `POST`, `PUT`, `DELETE /api/target-tabungan` | `Admin`, `User` | `200`, `201`, `403`, `404`, `422` |

### D. Koleksi Postman
File [DompetPrioritas_API.postman_collection.json](file:///c:/xampp/htdocs/PWD/DompetPrioritas/DompetPrioritas_API.postman_collection.json) dibagi menjadi 5 folder:
1. **1. Auth & JWT** — Register (`201`), Login Admin (`200`), Login User (`200`), dan `/me` (`200`) dengan script otomatis penyimpan `admin_token` & `user_token`.
2. **2. RBAC (Admin vs User)** — Pembuktian akses `Admin` (`200`/`201`) dan penolakan `User` (`403`).
3. **3. CRUD Transaksi** — List, Create, Detail, Update, Delete.
4. **4. Kategori, Anggaran & Target Tabungan** — Pengujian entitas pendukung.
5. **5. Skenario Error 4xx & 5xx** — Pengujian `401` (tanpa token & token salah), `403`, `404`, `422`, dan `500`.

### E. Antarmuka Web Pendukung (Bonus)
Selain Backend API, aplikasi juga memiliki antarmuka web dasar untuk login/register dan CRUD transaksi:
- [WebAuthController.php](file:///c:/xampp/htdocs/PWD/DompetPrioritas/app/Http/Controllers/WebAuthController.php), [login.blade.php](file:///c:/xampp/htdocs/PWD/DompetPrioritas/resources/views/auth/login.blade.php), [register.blade.php](file:///c:/xampp/htdocs/PWD/DompetPrioritas/resources/views/auth/register.blade.php)
- [TransactionController.php](file:///c:/xampp/htdocs/PWD/DompetPrioritas/app/Http/Controllers/TransactionController.php) dan view di `resources/views/transactions/`

---
