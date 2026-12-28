<?php

declare(strict_types=1);

// Dipanggil di transaksi yang mencatat pelunasan.
function antrekanStrukEmail(mysqli $conn, int $pesananId): void
{
    $sql = "INSERT INTO struk_email (pesanan_id)
            SELECT pesanan_id FROM pesanan
            WHERE pesanan_id = ? AND email_pemesan IS NOT NULL AND email_pemesan <> ''
            ON DUPLICATE KEY UPDATE status_kirim = struk_email.status_kirim";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'i', $pesananId);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
}

function labelPenyampaianStruk(bool $punyaEmail, ?string $statusKirim): string
{
    if (!$punyaEmail) {
        return 'Cetak struk';
    }

    return match ($statusKirim) {
        'menunggu', 'mengirim' => 'Email dalam antrean',
        'terkirim' => 'Email diserahkan ke server',
        'gagal' => 'Email gagal dikirim',
        default => 'Struk email tidak dijadwalkan',
    };
}

function isiStrukEmail(array $pesanan, array $config): string
{
    $baris = [$config['app_name']];
    foreach (['alamat_outlet', 'telepon_outlet'] as $identitas) {
        if (($config[$identitas] ?? '') !== '') {
            $baris[] = $config[$identitas];
        }
    }

    $baris[] = '';
    $baris[] = 'Order ID ' . $pesanan['kode'];
    $baris[] = 'Pemesan: ' . $pesanan['nama'];
    $baris[] = 'Layanan: ' . ($pesanan['meja'] === null ? 'Takeaway' : 'Dine-in, Meja ' . $pesanan['meja']);
    $baris[] = 'Lunas: ' . labelMetodePembayaran($pesanan['metode_bayar']) . ' | ' . $pesanan['lunas_pada'] . ' WIB';
    $baris[] = '';

    foreach ($pesanan['item'] as $item) {
        $baris[] = $item['kuantitas'] . ' x ' . $item['nama'] . ' | '
            . formatHargaKeranjang($item['harga_satuan_sen'] * $item['kuantitas']);
        if ($item['pilihan'] !== []) {
            $baris[] = '    ' . implode(', ', $item['pilihan']);
        }
    }

    $baris[] = '';
    $baris[] = 'Subtotal: ' . formatHargaKeranjang($pesanan['subtotal_sen']);
    $baris[] = 'Pajak ' . $pesanan['pajak_persen'] . '%: ' . formatHargaKeranjang($pesanan['pajak_sen']);
    $baris[] = 'Total: ' . formatHargaKeranjang($pesanan['total_sen']);
    $baris[] = '';
    $baris[] = 'Terima kasih sudah berkunjung!';

    return implode("\r\n", $baris);
}
