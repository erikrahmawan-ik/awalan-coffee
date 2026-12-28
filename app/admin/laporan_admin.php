<?php

declare(strict_types=1);

$hariIniOutlet = (new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta')))->format('Y-m-d');
$tanggalMulai = $_GET['mulai'] ?? $hariIniOutlet;
$tanggalAkhir = $_GET['akhir'] ?? $hariIniOutlet;
$tanggalMulai = is_string($tanggalMulai) ? $tanggalMulai : '';
$tanggalAkhir = is_string($tanggalAkhir) ? $tanggalAkhir : '';
$ukuranHalamanLaporan = 25;
$halamanLaporan = filter_var($_GET['halaman'] ?? 1, FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1, 'max_range' => intdiv(PHP_INT_MAX, $ukuranHalamanLaporan)],
]);
$ringkasanPenjualan = null;
$detailRiwayat = null;
$catatanBatalLaporan = null;
$namaKasirLaporan = null;

if ($aksesAdmin['post']) {
    http_response_code(405);
    header('Allow: GET, HEAD');
    $aksesAdmin['pesan'] = 'Buka laporan melalui dasbor admin.';
} elseif (!tanggalLaporanValid($tanggalMulai) || !tanggalLaporanValid($tanggalAkhir) || $tanggalMulai > $tanggalAkhir) {
    http_response_code(422);
    $aksesAdmin['pesan'] = 'Isi rentang tanggal yang valid. Tanggal akhir harus sama dengan atau setelah tanggal mulai.';
} elseif ($halamanLaporan === false) {
    http_response_code(404);
    $aksesAdmin['pesan'] = 'Halaman laporan tidak ditemukan.';
} else {
    $urlLaporan = '?r=admin/laporan&' . http_build_query(['mulai' => $tanggalMulai, 'akhir' => $tanggalAkhir]);
    $urlHalamanLaporan = $urlLaporan . '&halaman=' . $halamanLaporan;
    if (isset($_GET['kode'])) {
        $kodeLaporan = $_GET['kode'];
        $detailRiwayat = is_string($kodeLaporan) && $kodeLaporan !== '' && strlen($kodeLaporan) <= 32
            ? ambilBuktiPesanan($conn, $kodeLaporan, $outletId) : null;

        if ($detailRiwayat === null) {
            http_response_code(404);
            $aksesAdmin['pesan'] = 'Transaksi tidak ditemukan.';
        } elseif ($detailRiwayat['status'] === 'dibatalkan') {
            $catatanBatalLaporan = ambilCatatanPembatalanKasir($conn, $outletId, $detailRiwayat['id']);
        }
        if ($detailRiwayat !== null && $detailRiwayat['status_bayar'] === 'lunas') {
            $namaKasirLaporan = ambilKasirTransaksiLaporan($conn, $outletId, $detailRiwayat['id']);
        }
    } else {
        $awalLaporan = $tanggalMulai . ' 00:00:00';
        $akhirLaporan = $tanggalAkhir . ' 23:59:59';
        $ringkasanPenjualan = ambilRingkasanPenjualan($conn, $outletId, $awalLaporan, $akhirLaporan);
        $riwayatTransaksi = ambilRiwayatTransaksi(
            $conn, $outletId, $awalLaporan, $akhirLaporan, $ukuranHalamanLaporan + 1,
            ($halamanLaporan - 1) * $ukuranHalamanLaporan
        );
        $adaHalamanBerikut = count($riwayatTransaksi) > $ukuranHalamanLaporan;
        if ($adaHalamanBerikut) {
            array_pop($riwayatTransaksi);
        }
    }
}

?>
<?php if ($detailRiwayat !== null): ?>
    <p class="navigasi-kembali"><a class="tautan-kembali" href="<?= htmlspecialchars($urlHalamanLaporan, ENT_QUOTES, 'UTF-8') ?>">Riwayat transaksi</a></p>
    <?php
    $statusPesananLaporan = htmlspecialchars($detailRiwayat['status'], ENT_QUOTES, 'UTF-8');
    $lunas = $detailRiwayat['status_bayar'] === 'lunas';
    $bayarDiKasir = $detailRiwayat['metode_bayar'] === 'bayar_di_kasir';
    $kasirTidakAda = !$bayarDiKasir && $detailRiwayat['status'] === 'baru' ? 'Belum diproses' : 'Belum tercatat';
    ?>
    <section class="checkout-bagian kepala-detail-laporan" aria-labelledby="judul-detail-transaksi">
        <div>
            <h2 id="judul-detail-transaksi">Detail transaksi</h2>
            <p><small>Order ID</small> <strong><?= htmlspecialchars($detailRiwayat['kode'], ENT_QUOTES, 'UTF-8') ?></strong></p>
        </div>
        <dl class="identitas-detail-laporan">
            <div>
                <dt>Pemesan</dt>
                <dd><?= htmlspecialchars($detailRiwayat['nama'], ENT_QUOTES, 'UTF-8') ?></dd>
            </div>
            <div>
                <dt>Layanan</dt>
                <dd><?= labelLayananLaporan($detailRiwayat) ?></dd>
            </div>
            <div>
                <dt>Waktu pesan</dt>
                <dd><?= htmlspecialchars($detailRiwayat['waktu'], ENT_QUOTES, 'UTF-8') ?> WIB</dd>
            </div>
            <div>
                <dt>Status pesanan</dt>
                <dd><span class="status-staf" data-status="<?= $statusPesananLaporan ?>"><?= ucfirst($statusPesananLaporan) ?></span></dd>
            </div>
        </dl>
    </section>

    <div class="susunan-detail-laporan">
        <section class="checkout-bagian" aria-labelledby="judul-item-laporan">
            <h3 id="judul-item-laporan">Rincian menu</h3>
            <ul class="item-detail-laporan">
                <?php foreach ($detailRiwayat['item'] as $item): ?>
                    <?php $fotoItem = cariMenuKatalog($katalog, $item['menu_id'])['foto'] ?? null; ?>
                    <li>
                        <?php if ($fotoItem !== null && $fotoItem !== ''): ?>
                            <img src="./<?= htmlspecialchars($fotoItem, ENT_QUOTES, 'UTF-8') ?>" alt=""
                                width="56" height="56" loading="lazy">
                        <?php endif; ?>
                        <div class="nama-item-detail-laporan">
                            <strong><?= (int) $item['kuantitas'] ?> &times; <?= htmlspecialchars($item['nama'], ENT_QUOTES, 'UTF-8') ?></strong>
                            <?php if ($item['pilihan'] !== []): ?>
                                <small><?= htmlspecialchars(implode(', ', $item['pilihan']), ENT_QUOTES, 'UTF-8') ?></small>
                            <?php endif; ?>
                            <?php if ($item['catatan'] !== null && $item['catatan'] !== ''): ?>
                                <small>Catatan: <?= htmlspecialchars($item['catatan'], ENT_QUOTES, 'UTF-8') ?></small>
                            <?php endif; ?>
                        </div>
                        <strong><?= formatHargaKeranjang($item['harga_satuan_sen'] * $item['kuantitas']) ?></strong>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>

        <section class="checkout-bagian bayar-detail-laporan" aria-labelledby="judul-bayar-laporan">
            <h3 id="judul-bayar-laporan">Pembayaran</h3>
            <p class="metode-detail-laporan">
                <span><?= labelMetodePembayaran($detailRiwayat['metode_bayar']) ?></span>
                <span class="status-staf" data-status="<?= warnaStatusBayarLaporan($detailRiwayat) ?>">
                    <?= labelPembayaranPesanan($detailRiwayat['status_bayar'], $detailRiwayat['status']) ?>
                </span>
            </p>
            <?php if ($lunas): ?>
                <dl class="info-bayar-laporan">
                    <div>
                        <dt><?= $bayarDiKasir ? 'Kasir yang mengonfirmasi pembayaran' : 'Kasir yang memproses pesanan' ?></dt>
                        <dd><?= htmlspecialchars($namaKasirLaporan ?? $kasirTidakAda, ENT_QUOTES, 'UTF-8') ?></dd>
                    </div>
                    <?php if (!$bayarDiKasir): ?>
                        <div><dt>Verifikasi</dt><dd>Midtrans</dd></div>
                    <?php endif; ?>
                    <?php if ($detailRiwayat['lunas_pada'] !== null): ?>
                        <div>
                            <dt>Waktu lunas</dt>
                            <dd><?= htmlspecialchars($detailRiwayat['lunas_pada'], ENT_QUOTES, 'UTF-8') ?> WIB</dd>
                        </div>
                    <?php endif; ?>
                </dl>
            <?php endif; ?>
            <dl class="checkout-tagihan">
                <dt>Subtotal menu</dt><dd><?= formatHargaKeranjang($detailRiwayat['subtotal_sen']) ?></dd>
                <dt>Pajak <?= $detailRiwayat['pajak_persen'] ?>%</dt><dd><?= formatHargaKeranjang($detailRiwayat['pajak_sen']) ?></dd>
            </dl>
            <p class="total-detail-laporan">Total tagihan <strong><?= formatHargaKeranjang($detailRiwayat['total_sen']) ?></strong></p>
        </section>
    </div>
    <?php if ($catatanBatalLaporan !== null): ?>
        <section class="checkout-bagian" aria-labelledby="judul-catatan-batal-laporan">
            <h3 id="judul-catatan-batal-laporan">Catatan pembatalan</h3>
            <p><?= htmlspecialchars($catatanBatalLaporan['alasan'], ENT_QUOTES, 'UTF-8') ?></p>
            <p><?= htmlspecialchars($catatanBatalLaporan['staf'], ENT_QUOTES, 'UTF-8') ?> &middot;
                <?= htmlspecialchars($catatanBatalLaporan['waktu'], ENT_QUOTES, 'UTF-8') ?> WIB</p>
        </section>
    <?php endif; ?>
<?php else: ?>
    <p class="navigasi-kembali"><a class="tautan-kembali" href="?r=admin" aria-label="Kembali ke dasbor admin">Dasbor admin</a></p>
    <h2 class="judul-kelola-admin">Laporan Penjualan</h2>
    <?php if (isset($_GET['kode'])): ?>
        <p class="detail-kembali"><a href="<?= htmlspecialchars($urlHalamanLaporan ?? '?r=admin/laporan', ENT_QUOTES, 'UTF-8') ?>">Kembali ke riwayat transaksi</a></p>
    <?php else: ?>
        <form class="form-keranjang checkout-bagian filter-laporan-admin" method="get" aria-label="Filter tanggal laporan">
            <input type="hidden" name="r" value="admin/laporan">
            <div class="isian-keranjang">
                <label for="mulai-laporan">Tanggal mulai</label>
                <input id="mulai-laporan" type="date" name="mulai" required
                    value="<?= htmlspecialchars($tanggalMulai, ENT_QUOTES, 'UTF-8') ?>">
            </div>
            <div class="isian-keranjang">
                <label for="akhir-laporan">Tanggal akhir</label>
                <input id="akhir-laporan" type="date" name="akhir" required
                    value="<?= htmlspecialchars($tanggalAkhir, ENT_QUOTES, 'UTF-8') ?>">
            </div>
            <div class="aksi-filter-laporan">
                <button type="submit">Tampilkan laporan</button>
                <a class="tautan-staf" href="?r=admin/laporan">Hari ini</a>
            </div>
        </form>
    <?php endif; ?>

    <?php if ($ringkasanPenjualan !== null): ?>
        <section aria-labelledby="judul-ringkasan-penjualan">
            <h3 id="judul-ringkasan-penjualan">Ringkasan penjualan</h3>
            <p class="waktu-laporan-admin">Berdasarkan tanggal pelunasan (WIB). Pesanan batal dikecualikan.</p>
            <dl class="ringkasan-laporan-admin">
                <div class="total-laporan-admin">
                    <dt>Total penjualan</dt><dd><?= formatHargaKeranjang($ringkasanPenjualan['total_sen']) ?></dd>
                </div>
                <div><dt>Transaksi lunas</dt><dd><?= $ringkasanPenjualan['jumlah'] ?></dd></div>
                <div><dt>Subtotal menu</dt><dd><?= formatHargaKeranjang($ringkasanPenjualan['subtotal_sen']) ?></dd></div>
                <div><dt>Pajak</dt><dd><?= formatHargaKeranjang($ringkasanPenjualan['pajak_sen']) ?></dd></div>
            </dl>
        </section>

        <section aria-labelledby="judul-riwayat-laporan">
            <h3 id="judul-riwayat-laporan">Riwayat transaksi</h3>
            <p class="waktu-laporan-admin">Berdasarkan tanggal pesanan dibuat (WIB).</p>
            <?php if ($riwayatTransaksi === []): ?>
                <p class="checkout-bagian">Tidak ada transaksi pada halaman ini.</p>
            <?php else: ?>
                <div class="daftar-keranjang">
                    <?php foreach ($riwayatTransaksi as $transaksi): ?>
                        <?php
                        $statusLaporan = htmlspecialchars($transaksi['status'], ENT_QUOTES, 'UTF-8');
                        $statusBayarLaporan = warnaStatusBayarLaporan($transaksi);
                        ?>
                        <article class="menu-card kartu-transaksi-admin">
                            <div>
                                <h4><?= htmlspecialchars($transaksi['kode'], ENT_QUOTES, 'UTF-8') ?></h4>
                                <p><?= labelLayananLaporan($transaksi) ?> &middot; <?= htmlspecialchars($transaksi['dibuat'], ENT_QUOTES, 'UTF-8') ?></p>
                                <?php if ($transaksi['lunas_pada'] !== null): ?>
                                    <p>Pelunasan <?= htmlspecialchars($transaksi['lunas_pada'], ENT_QUOTES, 'UTF-8') ?></p>
                                <?php endif; ?>
                            </div>
                            <div class="status-transaksi-admin">
                                <span class="status-staf" data-status="<?= $statusLaporan ?>"><?= ucfirst($statusLaporan) ?></span>
                                <span class="status-staf" data-status="<?= $statusBayarLaporan ?>"><?= labelPembayaranPesanan($transaksi['status_bayar'], $transaksi['status']) ?></span>
                            </div>
                            <div class="aksi-transaksi-admin">
                                <strong class="menu-price"><?= formatHargaKeranjang($transaksi['total_sen']) ?></strong>
                                <a class="tautan-staf" href="<?= htmlspecialchars($urlHalamanLaporan, ENT_QUOTES, 'UTF-8') ?>&amp;kode=<?= rawurlencode($transaksi['kode']) ?>"
                                    aria-label="Lihat detail <?= htmlspecialchars($transaksi['kode'], ENT_QUOTES, 'UTF-8') ?>">Lihat detail</a>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
        <?php if ($halamanLaporan > 1 || $adaHalamanBerikut): ?>
            <?php $urlLaporanHtml = htmlspecialchars($urlLaporan, ENT_QUOTES, 'UTF-8'); ?>
            <nav class="category-nav halaman-laporan-admin" aria-label="Halaman riwayat transaksi">
                <ul>
                    <?php if ($halamanLaporan > 1): ?>
                        <li><a href="<?= $urlLaporanHtml ?>&amp;halaman=<?= $halamanLaporan - 1 ?>">Sebelumnya</a></li>
                    <?php endif; ?>
                    <?php if ($adaHalamanBerikut): ?>
                        <li><a href="<?= $urlLaporanHtml ?>&amp;halaman=<?= $halamanLaporan + 1 ?>">Berikutnya</a></li>
                    <?php endif; ?>
                </ul>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
<?php endif; ?>

<?php

function tanggalLaporanValid(string $tanggal): bool
{
    return preg_match('/\A([1-9][0-9]{3})-([0-9]{2})-([0-9]{2})\z/', $tanggal, $bagian) === 1
        && checkdate((int) $bagian[2], (int) $bagian[3], (int) $bagian[1]);
}

function ambilRingkasanPenjualan(mysqli $conn, int $outletId, string $awal, string $akhir): array
{
    // Pembayaran lunas yang kemudian dibatalkan tetap ada di riwayat, tetapi tidak menambah penjualan.
    $sql = "SELECT COUNT(*), COALESCE(SUM(p.subtotal), 0.00),
                   COALESCE(SUM(p.pajak), 0.00), COALESCE(SUM(p.total_tagihan), 0.00)
            FROM pembayaran b
            JOIN pesanan p ON p.pesanan_id = b.pesanan_id
            WHERE p.outlet_id = ? AND b.status_pembayaran = 'lunas'
              AND p.status_pesanan <> 'dibatalkan'
              AND b.lunas_pada BETWEEN ? AND ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'iss', $outletId, $awal, $akhir);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_bind_result($stmt, $jumlah, $subtotal, $pajak, $total);
    mysqli_stmt_fetch($stmt);
    mysqli_stmt_close($stmt);

    return [
        'jumlah' => (int) $jumlah,
        'subtotal_sen' => hargaDalamSen($subtotal),
        'pajak_sen' => hargaDalamSen($pajak),
        'total_sen' => hargaDalamSen($total),
    ];
}

function ambilRiwayatTransaksi(mysqli $conn, int $outletId, string $awal, string $akhir, int $batas, int $offset): array
{
    $sql = 'SELECT p.kode_pesanan, p.jenis_layanan, m.nomor_meja, p.total_tagihan,
                   p.dibuat_pada, p.status_pesanan, b.status_pembayaran, b.lunas_pada
            FROM pesanan p
            JOIN pembayaran b ON b.pesanan_id = p.pesanan_id
            LEFT JOIN meja m ON m.meja_id = p.meja_id
            WHERE p.outlet_id = ? AND p.dibuat_pada BETWEEN ? AND ?
            ORDER BY p.dibuat_pada DESC, p.pesanan_id DESC
            LIMIT ? OFFSET ?';
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'issii', $outletId, $awal, $akhir, $batas, $offset);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_bind_result($stmt, $kode, $layanan, $meja, $total, $dibuat, $status, $bayar, $lunasPada);
    $riwayat = [];

    while (mysqli_stmt_fetch($stmt)) {
        $riwayat[] = [
            'kode' => $kode, 'layanan' => $layanan, 'meja' => $meja,
            'total_sen' => hargaDalamSen($total), 'dibuat' => $dibuat,
            'status' => $status, 'status_bayar' => $bayar, 'lunas_pada' => $lunasPada,
        ];
    }

    mysqli_stmt_close($stmt);
    return $riwayat;
}

function labelLayananLaporan(array $pesanan): string
{
    if ($pesanan['layanan'] === 'takeaway') {
        return 'Takeaway';
    }
    return $pesanan['meja'] === null ? 'Dine-in' : 'Dine-in &middot; Meja ' . (int) $pesanan['meja'];
}

function ambilKasirTransaksiLaporan(mysqli $conn, int $outletId, int $pesananId): ?string
{
    $stmt = mysqli_prepare($conn, "SELECT s.nama_staf
        FROM pembayaran b
        JOIN pesanan p ON p.pesanan_id = b.pesanan_id
        JOIN akun_staf s ON s.outlet_id = p.outlet_id
          AND s.staf_id = CASE
              WHEN b.metode_pembayaran = 'bayar_di_kasir' THEN b.dikonfirmasi_oleh
              ELSE p.diproses_oleh
          END
        WHERE b.pesanan_id = ? AND p.outlet_id = ?
          AND b.status_pembayaran = 'lunas' AND s.peran = 'kasir'");
    mysqli_stmt_bind_param($stmt, 'ii', $pesananId, $outletId);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_bind_result($stmt, $nama);
    $hasil = mysqli_stmt_fetch($stmt) ? $nama : null;
    mysqli_stmt_close($stmt);
    return $hasil;
}

function warnaStatusBayarLaporan(array $pesanan): string
{
    return match (true) {
        $pesanan['status_bayar'] === 'lunas' => 'lunas',
        in_array($pesanan['status'], ['dibatalkan', 'kedaluwarsa'], true)
            || in_array($pesanan['status_bayar'], ['gagal', 'kedaluwarsa'], true) => 'dibatalkan',
        default => 'menunggu',
    };
}
