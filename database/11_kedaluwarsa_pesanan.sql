-- Jalankan sekali setelah 10_nama_awalan_coffee.sql.
ALTER TABLE pesanan
    DROP CHECK chk_pesanan_status,
    ADD CONSTRAINT chk_pesanan_status
        CHECK (status_pesanan IN ('baru', 'diproses', 'selesai', 'dibatalkan', 'kedaluwarsa')),
    ADD INDEX idx_pesanan_outlet_status_waktu (outlet_id, status_pesanan, dibuat_pada);
