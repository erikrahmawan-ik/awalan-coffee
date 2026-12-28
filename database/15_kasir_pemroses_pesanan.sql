-- Jalankan setelah 14_diskon_menu.sql.
ALTER TABLE pesanan
    ADD COLUMN diproses_oleh INT UNSIGNED NULL,
    ADD CONSTRAINT fk_pesanan_kasir_pemroses FOREIGN KEY (diproses_oleh) REFERENCES akun_staf (staf_id);
