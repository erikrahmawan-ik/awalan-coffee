<?php

declare(strict_types=1);

function konfirmasiPembayaranKasir(mysqli $conn, int $pesananId, int $stafId): bool
{
    mysqli_begin_transaction($conn);

    try {
        // Kunci baris pembayaran sampai waktu dan identitas kasir selesai dicatat.
        $sql = "SELECT b.pembayaran_id, b.status_pembayaran, p.status_pesanan
                FROM pembayaran b
                JOIN pesanan p ON p.pesanan_id = b.pesanan_id
                JOIN akun_staf s ON s.outlet_id = p.outlet_id
                WHERE p.pesanan_id = ? AND s.staf_id = ? AND s.is_aktif = TRUE
                  AND s.peran = 'kasir' AND b.metode_pembayaran = 'bayar_di_kasir'
                FOR UPDATE";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 'ii', $pesananId, $stafId);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_bind_result($stmt, $pembayaranId, $statusBayar, $statusPesanan);
        $ditemukan = mysqli_stmt_fetch($stmt);
        mysqli_stmt_close($stmt);

        if (!$ditemukan) {
            throw new DomainException('Pembayaran tidak ditemukan atau akun kasir tidak berwenang.');
        }

        if ($statusBayar === 'lunas') {
            mysqli_commit($conn);
            return false;
        }

        if ($statusPesanan !== 'baru' || $statusBayar !== 'menunggu_kasir') {
            throw new DomainException('Pembayaran pesanan ini sudah tidak bisa dikonfirmasi.');
        }

        $sql = "UPDATE pembayaran b
                JOIN pesanan p ON p.pesanan_id = b.pesanan_id
                SET b.status_pembayaran = 'lunas', b.lunas_pada = CURRENT_TIMESTAMP, b.dikonfirmasi_oleh = ?
                WHERE b.pembayaran_id = ?
                  AND p.dibuat_pada > CURRENT_TIMESTAMP - INTERVAL ? MINUTE";
        $stmt = mysqli_prepare($conn, $sql);
        $batas = BATAS_BAYAR_DI_KASIR_MENIT;
        mysqli_stmt_bind_param($stmt, 'iii', $stafId, $pembayaranId, $batas);
        mysqli_stmt_execute($stmt);
        $terkonfirmasi = mysqli_stmt_affected_rows($stmt) === 1;
        mysqli_stmt_close($stmt);

        if (!$terkonfirmasi) {
            throw new DomainException('Batas pembayaran di kasir sudah habis.');
        }

        antrekanStrukEmail($conn, $pesananId);
        mysqli_commit($conn);
        return true;
    } catch (Throwable $kesalahan) {
        mysqli_rollback($conn);
        throw $kesalahan;
    }
}
