# Sistem Inventaris Barang

## Deskripsi Proyek

Sistem Inventaris Barang merupakan aplikasi berbasis web yang dibuat untuk membantu pengguna mengelola data barang dan memantau persediaan stok.

Aplikasi ini dikembangkan menggunakan PHP Native, MySQL, HTML, dan CSS.

## Fitur Aplikasi

1. Registrasi akun pengguna.
2. Login dan Logout.
3. Dashboard informasi inventaris.
4. Pengelolaan kategori barang (CRUD).
5. Pengelolaan data barang (CRUD).
6. Upload foto barang.
7. Pencarian dan filter data barang.
8. Pencatatan stok masuk.
9. Pencatatan stok keluar.
10. Riwayat transaksi stok.
11. Validasi stok agar tidak menjadi negatif.
12. Perlindungan login dan pembatasan percobaan login gagal.

## Teknologi yang Digunakan

- PHP Native
- MySQL / MariaDB
- HTML
- CSS Native
- JavaScript
- XAMPP
- phpMyAdmin

## Struktur Folder

- assets/ : File CSS dan foto barang.
- auth/ : Halaman registrasi, login, dan logout.
- config/ : Konfigurasi koneksi database.
- pages/ : Halaman pengelolaan inventaris.
- index.php : Halaman awal aplikasi.
- database.sql : Struktur database dan data contoh inventaris.

## Cara Instalasi

1. Instal dan jalankan XAMPP.
2. Aktifkan Apache dan MySQL.
3. Salin folder inventaris-barang ke direktori htdocs.
4. Buka http://localhost/phpmyadmin/.
5. Buat database dengan nama db_inventaris.
6. Pilih database tersebut, kemudian buka menu Import.
7. Impor file database.sql.
8. Periksa konfigurasi database pada config/koneksi.php.
9. Buka http://localhost/inventaris-barang/.
10. Daftarkan akun baru melalui halaman Register.
11. Login menggunakan akun yang telah didaftarkan.

## Akun Demo Admin

Akun demo yang dapat digunakan untuk mengakses aplikasi setelah database diimpor:

- **Username:** `admin_demo`
- **Password:** `DemoInventaris26!`

Akun ini disediakan khusus untuk pengujian dan demonstrasi proyek. Pengguna juga dapat membuat akun baru melalui halaman Register.

## Cara Penggunaan

1. Login menggunakan akun terdaftar.
2. Tambahkan kategori barang.
3. Tambahkan data barang sesuai kategori.
4. Gunakan menu Stok Masuk untuk menambah persediaan.
5. Gunakan menu Stok Keluar untuk mencatat pengurangan persediaan.
6. Pantau jumlah stok dan aktivitas terbaru melalui Dashboard.
7. Gunakan fitur pencarian dan filter untuk mencari barang.

## Database

Database yang digunakan bernama db_inventaris.

Tabel yang tersedia:

1. users
2. kategori
3. barang
4. transaksi_stok
5. login_attempts

File database.sql berisi struktur database beserta data contoh berupa 2 kategori, 7 barang inventaris, dan 1 akun demo admin. Data akun pribadi serta riwayat transaksi stok tidak disertakan. Akun demo dapat digunakan untuk login setelah proses instalasi selesai.

## Catatan

Aplikasi dijalankan menggunakan server lokal XAMPP.

Pastikan konfigurasi koneksi database sesuai dengan pengaturan MySQL pada komputer yang digunakan.