-- Jalankan setelah 11_kedaluwarsa_pesanan.sql.
CREATE TABLE struk_email (
    pesanan_id INT UNSIGNED NOT NULL,
    status_kirim VARCHAR(12) NOT NULL DEFAULT 'menunggu',
    diproses_pada DATETIME NULL,
    terkirim_pada DATETIME NULL,
    PRIMARY KEY (pesanan_id),
    INDEX idx_struk_email_antrean (status_kirim, pesanan_id),
    CONSTRAINT chk_struk_email_status
        CHECK (status_kirim IN ('menunggu', 'mengirim', 'terkirim', 'gagal', 'dilewati')),
    CONSTRAINT fk_struk_email_pesanan FOREIGN KEY (pesanan_id) REFERENCES pesanan (pesanan_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
