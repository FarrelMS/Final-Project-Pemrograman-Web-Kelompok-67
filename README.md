# SIMHS — Sistem Informasi Manajemen Mahasiswa

## Identitas Kelompok

| No | Nama | NRP |
|----|------|-----|
| 1 | Farrel Marvelino Sugianto | 5025251018 |
| 2 | Bayu Setyo Nugroho | 5025251061 |
| 3 | Yudhistira Eka Pratama | 5025251136 |

## Tentang Website
SIMHS adalah portal akademik untuk mengelola data mahasiswa, KRS, nilai, tagihan UKT, dan layanan kampus. Terdapat dua peran, yaitu **Admin** dan **Mahasiswa**, dengan total 27 halaman.

**Teknologi:** PHP Native, MySQL (PDO), Bootstrap 5, Chart.js, CSS, dan JavaScript.

## Fitur

### Halaman Publik (4)
| Halaman | Fungsi |
|---------|--------|
| Login | Masuk dengan NIM, username, atau email. Peran dikenali otomatis. |
| Registrasi | Mendaftar akun mahasiswa baru. Tagihan UKT awal dibuat otomatis. |
| Lupa Password | Membuat kode OTP 6 digit berdasarkan email (simulasi, tampil di layar). |
| Reset Password | Membuat password baru menggunakan OTP (berlaku 10 menit). |

### Halaman Admin (14)
| Halaman | Fungsi |
|---------|--------|
| Dashboard | Ringkasan data, grafik mahasiswa per prodi, aktivitas, dan pengumuman terbaru. |
| Data Mahasiswa | Mencari, memfilter, dan menghapus data mahasiswa. |
| Form Mahasiswa | Menambah dan mengubah data mahasiswa (password awal: `mhs123`). |
| Detail Mahasiswa | Melihat informasi lengkap seorang mahasiswa. |
| Program Studi | Menambah, mengubah, dan menghapus program studi. |
| Mata Kuliah | Menambah dan menghapus mata kuliah. |
| Tahun Akademik | Menambah tahun akademik dan menentukan yang aktif. |
| Kelas & Jadwal | Menambah dan menghapus kelas beserta dosen, jadwal, ruang, dan kuota. |
| Persetujuan KRS | Menyetujui atau menolak KRS mahasiswa. |
| Input Nilai | Memasukkan nilai angka yang otomatis dikonversi ke huruf dan bobot. |
| Tagihan UKT | Membuat tagihan dan mengubah status pembayaran. |
| Pengajuan Layanan | Memperbarui status pengajuan layanan mahasiswa. |
| Pengumuman | Mempublikasikan dan menghapus pengumuman. |
| Pengguna | Menambah akun serta mengaktifkan atau menonaktifkannya. |

### Halaman Mahasiswa (9)
| Halaman | Fungsi |
|---------|--------|
| Dashboard | Ringkasan IPK, KRS, UKT, grafik IPS, dan pengumuman. |
| Profil | Memperbarui data kontak, wali, alamat, dan password. |
| KRS | Memilih kelas (maksimal 24 SKS), menyimpan draft, mengajukan, dan mencetak. |
| Jadwal | Melihat jadwal kuliah semester aktif. |
| KHS | Melihat dan mencetak hasil studi per semester. |
| Transkrip | Melihat seluruh nilai dan IPK, mencari mata kuliah, dan mencetak. |
| Tagihan UKT | Melihat tagihan dan melakukan simulasi pembayaran. |
| Pengajuan Layanan | Mengirim pengajuan layanan dan memantau statusnya. |
| Notifikasi | Melihat notifikasi dan menandainya sudah dibaca. |

## Cara Menjalankan (XAMPP)
1. Salin folder `simhs` ke `C:\xampp\htdocs\`.
2. Jalankan **Apache** dan **MySQL** di XAMPP Control Panel.
3. Buka `http://localhost/phpmyadmin`, lalu impor `database/simhs_db.sql` (database `simhs_db` dibuat otomatis).
4. Buka `http://localhost/simhs/`.

Jika MySQL tidak memakai port default 3306, ubah `DB_HOST` di `config/database.php`, misalnya `127.0.0.1;port=3307`.

## Membuka Lewat Google Slides (Alternatif)
URL : https://sites.google.com/d/1fEzSm4iPCFoGpgZVosdU-xCrYzjzP_QB/p/1-9UyX0oC7RgkiJtt-oKYth3I2RYK5lNd/edit?pli=1

## Akun Demo
| Peran | Username | Password |
|-------|----------|----------|
| Admin | `admin` | `admin123` |
| Mahasiswa | `5025241001` | `mhs123` |

## Struktur Folder
```
simhs/
├── admin/          halaman admin
├── mahasiswa/      halaman mahasiswa
├── assets/         CSS dan JavaScript
├── config/         koneksi database
├── database/       file SQL
├── includes/       autentikasi dan layout
├── login.php
├── register.php
├── forgot_password.php
└── reset_password.php
```
