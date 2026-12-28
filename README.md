# Awalan Coffee

Sistem pemesanan melalui QR meja untuk pelanggan, kasir, dan admin. Aplikasi menggunakan PHP Native, MySQL, HTML, CSS, dan JavaScript.

## Instalasi

1. Siapkan PHP 8.1 atau lebih baru, MySQL 8, dan Composer. Aktifkan ekstensi PHP mysqli dan mbstring. Aktifkan curl untuk pembayaran digital dan GD untuk pengolahan foto.
2. Jalankan `composer install --no-dev` dari folder repositori.
3. Buat database kosong lalu impor `database/01_*.sql` sampai `database/16_*.sql` secara berurutan. Lanjutkan dengan `database/data_dummy_lokal.sql` dan `database/data_demo_makanan.sql`.
4. Salin `config/database.example.php` menjadi `config/database.local.php`. Isi koneksi database sesuai lingkungan.
5. Arahkan document root ke folder `public/`. Untuk mencoba lewat terminal, jalankan `php -S 127.0.0.1:8000 -t public`.
6. Isi alamat dan telepon outlet pada `config/app.php` jika diperlukan untuk struk.

Untuk memperbarui instalasi yang sudah memakai migrasi 15, jalankan `database/16_hapus_kategori.sql` satu kali pada database yang sama.

## Akun penilaian

Pada instalasi khusus penilaian dengan database baru, impor `database/data_akun_dummy.sql` setelah data contoh. Skrip membuat akun jika tabel staf masih kosong. Gunakan akun dummy ini pada instalasi penilaian.

| Peran | Rute | Username dummy | Kata sandi dummy |
| --- | --- | --- | --- |
| Pelanggan | `/` | Akses langsung | - |
| Admin | `/?r=admin/masuk` | `admin_dummy` | `Admin12345` |
| Kasir | `/?r=masuk` | `kasir_dummy` | `Kasir12345` |

Untuk instalasi operasional, jalankan `php scripts/buat_staf.php admin "Nama Admin" username_admin` dan ketik kata sandi melalui terminal. Gunakan peran `kasir` untuk membuat akun kasir.

## Hosting

Gunakan HTTPS, matikan `display_errors`, dan aktifkan `log_errors` di konfigurasi PHP hosting. Letakkan `app/`, `config/`, `database/`, `scripts/`, dan `vendor/` di luar document root. Berikan izin tulis kepada PHP pada direktori unggahan yang digunakan aplikasi. Atur konfigurasi pembayaran digital di lingkungan hosting jika diperlukan. Simpan konfigurasi lokal dan kredensial layanan di server.
