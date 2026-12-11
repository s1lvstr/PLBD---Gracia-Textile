# Gracia Textile — PHP Native + PDO

Website toko tekstil sederhana dengan halaman publik dan panel admin.

## Persiapan

1. Jalankan MySQL melalui Laragon/XAMPP.
2. Untuk pemasangan baru, import `database/db_toko_tekstil.sql` melalui phpMyAdmin. File ini membuat database, seluruh tabel, dan data contoh termasuk kolom gambar.
3. Letakkan folder `toko-tekstil` di `C:\laragon\www\` (atau document root server lokal).
4. Sesuaikan host, nama database, username, dan password pada `config/database.php`.
5. Buka `http://localhost/toko-tekstil/`.

> Jangan import file database lengkap ke database yang sudah berisi data. Untuk database lama, jalankan `database/add_image_columns.sql` satu kali untuk menambahkan kolom gambar saja.

## Login admin

- URL: `http://localhost/toko-tekstil/admin/login.php`
- Email: `admin@tokotekstil.com`
- Password: `admin123`

Login mendukung hash MD5 dari data dummy yang diberikan. Setelah admin berhasil login pertama kali, password MD5 akan otomatis diubah menjadi `password_hash()` yang lebih aman.

## Fitur

- Publik: homepage, kategori, katalog, pencarian, detail produk, tautan WhatsApp.
- Admin: dashboard, CRUD kategori, CRUD produk, CRUD varian/stok, pembaruan status pesanan.
- Semua query database menggunakan PDO prepared statements untuk input pengguna.

## Catatan

- Gambar produk dan kategori dapat diunggah dalam format JPG, PNG, atau WebP dengan ukuran maksimal 5 MB. File disimpan di `uploads/`, sedangkan database menyimpan path file.
- Folder `uploads/` perlu dapat ditulisi oleh web server agar unggahan gambar berhasil.
- Produk/kategori tanpa gambar tetap memakai tampilan ilustrasi kain.
- Fitur checkout, keranjang aktif, pembayaran, dan integrasi kurir belum dibuat pada versi awal ini.
- Nomor WhatsApp toko pada `detail.php` dan `includes/footer.php` masih contoh; ganti dengan nomor toko sebenarnya.
