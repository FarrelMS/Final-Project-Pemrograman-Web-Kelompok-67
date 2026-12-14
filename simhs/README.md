# SIMHS — Sistem Informasi Manajemen Mahasiswa (Final Project Pemrograman Web)

Aplikasi manajemen data mahasiswa berbasis **PHP Native + MySQL (PDO Prepared Statements) + Bootstrap 5 + CSS & JavaScript Terpisah**, mencakup seluruh **27 halaman** (4 Publik, 14 Admin, 9 Mahasiswa) dengan tema institusional Navy–Teal–Amber ala ITS Admission.

## Cara Instalasi di XAMPP
1. Ekstrak folder `simhs/` ke dalam `C:\xampp\htdocs\simhs\`.
2. Jalankan **Apache** dan **MySQL** di XAMPP Control Panel.
3. Buka `http://localhost/phpmyadmin`, buat database baru bernama `simhs_db` (atau langsung impor file `database/simhs_db.sql`).
4. Akses aplikasi di browser melalui `http://localhost/simhs/`.

## Akun Demo (Bcrypt `password_hash`)
- **Admin**: `admin` / `admin123`
- **Mahasiswa**: `5025241001` / `mhs123`

## Struktur Folder
- `config/database.php` — Koneksi PDO MySQL
- `includes/auth.php` — Session guard, CSRF, `password_verify()`, helper IPK/nilai
- `includes/layout.php` — Template Header, Sidebar responsif, Modal konfirmasi hapus
- `assets/css/style.css` — Stylesheet terpisah (Navy `#0F2942`, Teal `#0D9488`, Amber `#D97706`)
- `assets/js/app.js` — JavaScript terpisah (validasi form, modal hapus, counter SKS, mobile drawer)
- `database/simhs_db.sql` — Skema 11 tabel ternormalisasi + foreign key + seed data
- `login.php`, `register.php`, `forgot_password.php`, `reset_password.php` — 4 halaman Publik
- `admin/*.php` — 14 halaman Admin
- `mahasiswa/*.php` — 9 halaman Mahasiswa
