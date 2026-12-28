-- Jalankan setelah 09_pembayaran_digital.sql pada database yang sudah terisi.
UPDATE outlet
SET nama_outlet = 'Awalan Coffee'
WHERE nama_outlet IN ('Vion Coffee Karawang', 'Vion Coffee Karawang (Demo)');
