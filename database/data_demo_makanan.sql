-- Data demo tambahan. Jalankan setelah skema dan data outlet Awalan Coffee tersedia.
-- Harga di sini hanya contoh pengujian. Impor ulang tidak mengubah item yang sudah ada.

START TRANSACTION;

-- Katalog aplikasi memakai satu outlet. Batasi data demo pada outlet Awalan Coffee.
SET @outlet_demo_makanan = (
    SELECT MIN(outlet_id)
    FROM outlet
    HAVING COUNT(*) = 1 AND MIN(nama_outlet) = 'Awalan Coffee'
);

INSERT INTO kategori (outlet_id, nama_kategori, urutan_tampil)
SELECT @outlet_demo_makanan, contoh.nama_kategori, contoh.urutan_tampil
FROM (
    SELECT 'Snack' AS nama_kategori, 3 AS urutan_tampil
    UNION ALL SELECT 'Makanan', 4
) contoh
WHERE @outlet_demo_makanan IS NOT NULL
  AND NOT EXISTS (
      SELECT 1 FROM kategori k
      WHERE k.outlet_id = @outlet_demo_makanan AND k.nama_kategori = contoh.nama_kategori AND k.dihapus_pada IS NULL
  );

INSERT INTO menu (kategori_id, nama_menu, deskripsi, harga, jalur_foto)
SELECT k.kategori_id, contoh.nama_menu, contoh.deskripsi, contoh.harga, contoh.jalur_foto
FROM (
    SELECT 'Snack' AS kategori, 'Kentang Goreng' AS nama_menu,
           'Kentang goreng renyah dengan saus tomat.' AS deskripsi, 18000.00 AS harga,
           'assets/img/menu/kentang-goreng.webp' AS jalur_foto
    UNION ALL SELECT 'Snack', 'Pisang Goreng',
           'Pisang goreng dengan balutan tepung renyah.', 16000.00, 'assets/img/menu/pisang-goreng.webp'
    UNION ALL SELECT 'Makanan', 'Nasi Goreng Ayam',
           'Nasi goreng ayam dengan telur mata sapi dan irisan mentimun.', 28000.00, 'assets/img/menu/nasi-goreng-ayam.webp'
    UNION ALL SELECT 'Makanan', 'Rice Bowl Ayam Sambal Matah',
           'Nasi putih dengan ayam renyah dan sambal matah.', 30000.00, 'assets/img/menu/ayam-sambal-matah.webp'
) contoh
JOIN kategori k ON k.outlet_id = @outlet_demo_makanan AND k.nama_kategori = contoh.kategori AND k.dihapus_pada IS NULL
WHERE NOT EXISTS (
    SELECT 1 FROM menu m
    WHERE m.kategori_id = k.kategori_id AND m.nama_menu = contoh.nama_menu
);

COMMIT;
