-- Opsional. Impor pada database khusus penilaian setelah data contoh.
-- Akun dummy hanya untuk instalasi penilaian.
-- Akun yang sudah ada dibiarkan utuh.

INSERT INTO akun_staf (outlet_id, nama_staf, username, password_hash, peran)
SELECT outlet_tunggal.id, dummy.nama_staf, dummy.username, dummy.password_hash, dummy.peran
FROM (SELECT MIN(outlet_id) AS id FROM outlet HAVING COUNT(*) = 1) outlet_tunggal
CROSS JOIN (
    SELECT 'Admin Penilaian' AS nama_staf, 'admin_dummy' AS username,
           '$2y$10$u5yzhCvg/HTaCpNXkDpNGuuoKNo6hJwalyV7dm6O6Lq3bf28/3Jm6' AS password_hash, 'admin' AS peran
    UNION ALL
    SELECT 'Kasir Penilaian' AS nama_staf, 'kasir_dummy' AS username,
           '$2y$10$Dh5I2Q8uZLNpkqJZCRQnpOp9h4mSQKGYdhwwghRcJMmv2sBeFavii' AS password_hash, 'kasir' AS peran
) dummy
WHERE NOT EXISTS (SELECT 1 FROM akun_staf);
