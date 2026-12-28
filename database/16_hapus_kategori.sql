-- Jalankan sekali setelah 15_kasir_pemroses_pesanan.sql.
-- Nama tetap unik untuk kategori yang tampil. Kategori yang dihapus dapat memiliki nama yang sama.
ALTER TABLE kategori
    ADD COLUMN dihapus_pada DATETIME NULL,
    ADD COLUMN penanda_nama_aktif TINYINT GENERATED ALWAYS AS (IF(dihapus_pada IS NULL, 1, NULL)) STORED,
    ADD CONSTRAINT uq_kategori_outlet_nama_aktif UNIQUE (outlet_id, nama_kategori, penanda_nama_aktif),
    DROP INDEX uq_kategori_outlet_nama;
