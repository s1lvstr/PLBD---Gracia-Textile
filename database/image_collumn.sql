ALTER TABLE kategori
    ADD COLUMN gambar VARCHAR(255) NULL AFTER nama_kategori;

ALTER TABLE produk
    ADD COLUMN gambar VARCHAR(255) NULL AFTER nama_produk;
