<?php

declare(strict_types=1);

// Jalankan lewat penjadwal hosting, di luar document root publik.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$akar = dirname(__DIR__, 2);
$lokasiKonfigurasi = $akar . '/config/app.local.php';
$konfigurasiLokal = is_file($lokasiKonfigurasi) ? require $lokasiKonfigurasi : [];
$pengirim = $konfigurasiLokal['struk_email_pengirim'] ?? null;
if (!is_string($pengirim) || filter_var($pengirim, FILTER_VALIDATE_EMAIL) === false) {
    fwrite(STDERR, "Alamat pengirim struk belum dikonfigurasi. Antrean tetap tersimpan.\n");
    exit(1);
}

if (!function_exists('mail')) {
    fwrite(STDERR, "Fungsi pengiriman email tidak tersedia. Antrean tetap tersimpan.\n");
    exit(1);
}

require_once $akar . '/app/bersama/harga.php';
require_once $akar . '/app/bersama/pesanan.php';

$config = require $akar . '/config/app.php';
$conn = require $akar . '/config/database.php';
$antrean = $conn->query("SELECT e.pesanan_id, p.kode_pesanan, p.email_pemesan
    FROM struk_email e JOIN pesanan p ON p.pesanan_id = e.pesanan_id
    WHERE e.status_kirim = 'menunggu'
    ORDER BY e.pesanan_id LIMIT 25");
$ambil = $conn->prepare("UPDATE struk_email SET status_kirim = 'mengirim', diproses_pada = CURRENT_TIMESTAMP
    WHERE pesanan_id = ? AND status_kirim = 'menunggu'");
$catat = $conn->prepare("UPDATE struk_email SET status_kirim = ?,
    terkirim_pada = CASE WHEN ? = 'terkirim' THEN CURRENT_TIMESTAMP ELSE NULL END
    WHERE pesanan_id = ? AND status_kirim = 'mengirim'");

foreach ($antrean as $baris) {
    $pesananId = (int) $baris['pesanan_id'];
    $ambil->bind_param('i', $pesananId);
    $ambil->execute();
    if ($ambil->affected_rows !== 1) {
        continue;
    }

    $pesanan = ambilBuktiPesanan($conn, $baris['kode_pesanan']);
    $penerima = $baris['email_pemesan'];
    $status = 'dilewati';
    if ($pesanan !== null && $pesanan['status_bayar'] === 'lunas' && $pesanan['status'] !== 'dibatalkan') {
        $status = 'gagal';
        if (is_string($penerima) && filter_var($penerima, FILTER_VALIDATE_EMAIL) !== false) {
            $dikirim = @mail($penerima, 'Struk Awalan Coffee ' . $pesanan['kode'], isiStrukEmail($pesanan, $config), [
                'From' => $pengirim,
                'MIME-Version' => '1.0',
                'Content-Type' => 'text/plain; charset=UTF-8',
            ]);
            if ($dikirim) {
                $status = 'terkirim';
            }
        }
    }

    // Status "mengirim" yang tertinggal setelah proses terputus perlu diperiksa sebelum dikirim ulang.
    $catat->bind_param('ssi', $status, $status, $pesananId);
    $catat->execute();
}
