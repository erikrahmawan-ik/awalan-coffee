-- Jalankan setelah 13_foto_kategori.sql.
ALTER TABLE menu
    ADD COLUMN diskon_persen TINYINT UNSIGNED NOT NULL DEFAULT 0,
    ADD CONSTRAINT chk_menu_diskon CHECK (diskon_persen BETWEEN 0 AND 100);
