# RuangDaftar — Pendaftaran Siswa Baru

Aplikasi PHP native dan MySQL untuk latihan CRUD pendaftaran siswa. Aplikasi dibuat dari awal berdasarkan studi kasus [tutorial PHP dan MySQL Petani Kode](https://www.petanikode.com/tutorial-php-mysql/), dengan prepared statements, validasi input, escaping output, CSRF token, dan penghapusan melalui POST.

## Fitur

- Melihat daftar pendaftar dan jumlah seluruh data.
- Mencari nama siswa atau sekolah asal.
- Menambahkan, mengubah, dan menghapus data pendaftar.
- Validasi di server dan tampilan responsif.

## Menjalankan di Arch Linux dengan XAMPP

### 1. Nyalakan XAMPP

Jalankan Apache dan MySQL XAMPP:

```bash
sudo xampp start
```

Apache dipakai untuk phpMyAdmin. MySQL menyimpan data aplikasi.

### 2. Impor database

1. Buka `http://localhost/phpmyadmin`.
2. Pilih tab **Import** di menu bagian atas.
3. Klik **Choose File / Pilih File**, lalu pilih `database.sql` yang ada di folder proyek ini.
4. Gulir ke bawah dan klik **Import / Go / Kirim**.
5. Pastikan database `pendaftaran_siswa` muncul di daftar sebelah kiri.

File `database.sql` akan membuat database dan tabel `calon_siswa`.

### 3. Jalankan aplikasi menggunakan PHP XAMPP

PHP bawaan Arch bisa tidak memiliki ekstensi `pdo_mysql`. Karena itu, gunakan PHP yang disertakan XAMPP untuk menjalankan server aplikasi.

Buka terminal, masuk ke folder proyek, lalu jalankan:

```bash
cd "/home/flaze/Projects/PWeb/Web-Programming-Week-9-Backend---PHP"
/opt/lampp/bin/php -S localhost:8000
```

Biarkan terminal tetap terbuka selama aplikasi digunakan. Jika server PHP lama masih berjalan, hentikan dengan `Ctrl+C` sebelum menjalankan perintah di atas.

### 4. Buka aplikasi

Buka `http://localhost:8000` di browser. Alamat `http://localhost/phpmyadmin` adalah untuk mengelola database; alamat `http://localhost:8000` adalah untuk aplikasi RuangDaftar.

## Konfigurasi database

Konfigurasi bawaan XAMPP umumnya menggunakan `root` tanpa password. Nilainya ada di `config.php`:

```php
const DB_HOST = '127.0.0.1';
const DB_NAME = 'pendaftaran_siswa';
const DB_USER = 'root';
const DB_PASS = '';
```

Jika konfigurasi MySQL XAMPP-mu berbeda, sesuaikan nilai tersebut.

## Struktur proyek

```text
├── assets/style.css   # Tampilan responsif
├── config.php         # Koneksi PDO MySQL
├── database.sql       # Database dan tabel calon_siswa
├── index.php          # Daftar, formulir, dan operasi CRUD
└── README.md
```
