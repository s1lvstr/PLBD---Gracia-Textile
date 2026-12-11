CREATE DATABASE IF NOT EXISTS db_toko_tekstil
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE db_toko_tekstil;

CREATE TABLE kategori (
    id_kategori INT AUTO_INCREMENT PRIMARY KEY,
    nama_kategori VARCHAR(100) NOT NULL,
    gambar VARCHAR(255) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE pengguna (
    id_pengguna INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    no_hp VARCHAR(20) NOT NULL,
    role VARCHAR(30) NOT NULL DEFAULT 'pelanggan'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE produk (
    id_produk INT AUTO_INCREMENT PRIMARY KEY,
    id_kategori INT NOT NULL,
    nama_produk VARCHAR(150) NOT NULL,
    gambar VARCHAR(255) NULL,
    bahan VARCHAR(100) NOT NULL,
    lebar_cm INT NOT NULL,
    gramasi INT NOT NULL,
    satuan VARCHAR(30) NOT NULL,
    harga_per_satuan DECIMAL(12, 2) NOT NULL,
    min_order DECIMAL(10, 2) NOT NULL DEFAULT 1.00,
    CONSTRAINT fk_produk_kategori
        FOREIGN KEY (id_kategori) REFERENCES kategori(id_kategori)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE alamat (
    id_alamat INT AUTO_INCREMENT PRIMARY KEY,
    id_pengguna INT NOT NULL,
    penerima VARCHAR(100) NOT NULL,
    alamat_lengkap TEXT NOT NULL,
    kota VARCHAR(100) NOT NULL,
    kode_pos VARCHAR(10) NOT NULL,
    CONSTRAINT fk_alamat_pengguna
        FOREIGN KEY (id_pengguna) REFERENCES pengguna(id_pengguna)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE keranjang (
    id_keranjang INT AUTO_INCREMENT PRIMARY KEY,
    id_pengguna INT NOT NULL UNIQUE,
    CONSTRAINT fk_keranjang_pengguna
        FOREIGN KEY (id_pengguna) REFERENCES pengguna(id_pengguna)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE varian_produk (
    id_varian INT AUTO_INCREMENT PRIMARY KEY,
    id_produk INT NOT NULL,
    warna VARCHAR(50) NOT NULL,
    motif VARCHAR(100) NOT NULL,
    stok DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    sku VARCHAR(50) NOT NULL UNIQUE,
    CONSTRAINT fk_varian_produk
        FOREIGN KEY (id_produk) REFERENCES produk(id_produk)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE item_keranjang (
    id_item_keranjang INT AUTO_INCREMENT PRIMARY KEY,
    id_keranjang INT NOT NULL,
    id_varian INT NOT NULL,
    jumlah DECIMAL(10, 2) NOT NULL,
    CONSTRAINT fk_item_keranjang_keranjang
        FOREIGN KEY (id_keranjang) REFERENCES keranjang(id_keranjang)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_item_keranjang_varian
        FOREIGN KEY (id_varian) REFERENCES varian_produk(id_varian)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE ulasan (
    id_ulasan INT AUTO_INCREMENT PRIMARY KEY,
    id_pengguna INT NOT NULL,
    id_produk INT NOT NULL,
    rating TINYINT NOT NULL CHECK (rating BETWEEN 1 AND 5),
    komentar TEXT NULL,
    CONSTRAINT fk_ulasan_pengguna
        FOREIGN KEY (id_pengguna) REFERENCES pengguna(id_pengguna)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_ulasan_produk
        FOREIGN KEY (id_produk) REFERENCES produk(id_produk)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE pesanan (
    id_pesanan INT AUTO_INCREMENT PRIMARY KEY,
    id_pengguna INT NOT NULL,
    id_alamat INT NOT NULL,
    tanggal DATE NOT NULL,
    status VARCHAR(30) NOT NULL,
    total DECIMAL(12, 2) NOT NULL,
    CONSTRAINT fk_pesanan_pengguna
        FOREIGN KEY (id_pengguna) REFERENCES pengguna(id_pengguna)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_pesanan_alamat
        FOREIGN KEY (id_alamat) REFERENCES alamat(id_alamat)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE item_pesanan (
    id_item_pesanan INT AUTO_INCREMENT PRIMARY KEY,
    id_pesanan INT NOT NULL,
    id_varian INT NOT NULL,
    jumlah DECIMAL(10, 2) NOT NULL,
    harga_satuan DECIMAL(12, 2) NOT NULL,
    CONSTRAINT fk_item_pesanan_pesanan
        FOREIGN KEY (id_pesanan) REFERENCES pesanan(id_pesanan)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_item_pesanan_varian
        FOREIGN KEY (id_varian) REFERENCES varian_produk(id_varian)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE pembayaran (
    id_pembayaran INT AUTO_INCREMENT PRIMARY KEY,
    id_pesanan INT NOT NULL UNIQUE,
    metode VARCHAR(50) NOT NULL,
    jumlah_bayar DECIMAL(12, 2) NOT NULL,
    status VARCHAR(30) NOT NULL,
    waktu_bayar DATETIME NULL,
    CONSTRAINT fk_pembayaran_pesanan
        FOREIGN KEY (id_pesanan) REFERENCES pesanan(id_pesanan)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE pengiriman (
    id_pengiriman INT AUTO_INCREMENT PRIMARY KEY,
    id_pesanan INT NOT NULL UNIQUE,
    kurir VARCHAR(50) NOT NULL,
    no_resi VARCHAR(100) NULL,
    ongkir DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
    status VARCHAR(30) NOT NULL,
    CONSTRAINT fk_pengiriman_pesanan
        FOREIGN KEY (id_pesanan) REFERENCES pesanan(id_pesanan)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO kategori (nama_kategori) VALUES
    ('Kain Katun'),
    ('Kain Satin'),
    ('Kain Flanel');

INSERT INTO pengguna (nama, email, password_hash, no_hp, role) VALUES
    ('Jevon', 'jevon@gmail.com', MD5('jevon'), '081234567890', 'pelanggan'),
    ('Andi', 'andi@gmail.com', MD5('andi'), '081234567891', 'pelanggan'),
    ('Admin Toko', 'admin@tokotekstil.com', MD5('admin123'), '081234567892', 'admin');

INSERT INTO produk (
    id_kategori,
    nama_produk,
    bahan,
    lebar_cm,
    gramasi,
    satuan,
    harga_per_satuan,
    min_order
) VALUES
    (1, 'Kain Katun Premium', 'Katun', 150, 120, 'meter', 25000, 1),
    (2, 'Kain Satin Silk', 'Satin', 150, 90, 'meter', 30000, 2),
    (3, 'Kain Flanel Merah', 'Flanel', 100, 180, 'meter', 15000, 1);

INSERT INTO alamat (id_pengguna, penerima, alamat_lengkap, kota, kode_pos) VALUES
    (1, 'Jevon', 'Jl. Soekarno Hatta No. 10', 'Balikpapan', '76125'),
    (2, 'Andi', 'Jl. MT Haryono No. 15', 'Balikpapan', '76114'),
    (3, 'Admin Toko', 'Jl. Jenderal Sudirman No. 20', 'Balikpapan', '76113');

INSERT INTO keranjang (id_pengguna) VALUES
    (1),
    (2),
    (3);

INSERT INTO varian_produk (id_produk, warna, motif, stok, sku) VALUES
    (1, 'Putih', 'Polos', 100, 'KAT-PTH-001'),
    (2, 'Merah', 'Polos', 75, 'SAT-MRH-001'),
    (3, 'Biru', 'Polos', 50, 'FLN-BIR-001');

INSERT INTO item_keranjang (id_keranjang, id_varian, jumlah) VALUES
    (1, 1, 3),
    (1, 2, 2),
    (2, 3, 5);

INSERT INTO ulasan (id_pengguna, id_produk, rating, komentar) VALUES
    (1, 1, 5, 'Kualitas kain bagus dan sesuai deskripsi.'),
    (2, 2, 4, 'Bahan halus dan warna menarik.'),
    (1, 3, 5, 'Kain flanel bagus untuk kerajinan.');

INSERT INTO pesanan (id_pengguna, id_alamat, tanggal, status, total) VALUES
    (1, 1, '2026-12-01', 'diproses', 75000),
    (2, 2, '2026-12-02', 'dikirim', 75000),
    (1, 1, '2026-12-03', 'selesai', 60000);

INSERT INTO item_pesanan (id_pesanan, id_varian, jumlah, harga_satuan) VALUES
    (1, 1, 3, 25000),
    (2, 3, 5, 15000),
    (3, 2, 2, 30000);

INSERT INTO pembayaran (id_pesanan, metode, jumlah_bayar, status, waktu_bayar) VALUES
    (1, 'Transfer Bank', 75000, 'berhasil', '2026-12-01 10:30:00'),
    (2, 'QRIS', 75000, 'berhasil', '2026-12-02 14:20:00'),
    (3, 'COD', 60000, 'berhasil', '2026-12-03 16:00:00');

INSERT INTO pengiriman (id_pesanan, kurir, no_resi, ongkir, status) VALUES
    (1, 'JNE', 'JNE001234567', 10000, 'diproses'),
    (2, 'J&T', 'JT001234567', 12000, 'dikirim'),
    (3, 'SiCepat', 'SC001234567', 8000, 'selesai');
