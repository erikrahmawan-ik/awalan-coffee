<?php

declare(strict_types=1);

$kode = $_GET['kode'] ?? '';
$pesananKasir = is_string($kode) && $kode !== '' && strlen($kode) <= 32
    ? ambilBuktiPesanan($conn, $kode, $outletId)
    : null;
$infoKasir = null;
$catatanPembatalan = null;

if ($pesananKasir === null) {
    http_response_code(404);
} elseif ($ruteKasir === 'kasir/struk') {
    if (!bolehCetakStruk($pesananKasir)) {
        http_response_code(409);
        $pesanKasir = 'Struk tersedia untuk pesanan lunas yang masih berlaku.';
    }
} else {
    if ($pesananKasir['status'] === 'dibatalkan') {
        $catatanPembatalan = ambilCatatanPembatalanKasir($conn, $outletId, $pesananKasir['id']);
    }
    $infoPesanan = $_SESSION['info_pesanan_kasir'] ?? null;
    if (($infoPesanan['kode'] ?? null) === $pesananKasir['kode']) {
        $infoKasir = $infoPesanan['pesan'];
        unset($_SESSION['info_pesanan_kasir']);
    }

    if ($postKasir) {
        if (!$tokenSahKasir) {
            http_response_code(403);
            $pesanKasir = 'Permintaan tidak valid. Muat ulang halaman dan coba lagi.';
        } else {
            try {
                $aksi = $_POST['aksi'] ?? null;
                $alasan = $_POST['alasan'] ?? '';
                $pesananId = $pesananKasir['id'];
                $stafId = $kasir['staf_id'];
                $pesan = match ($aksi) {
                    'konfirmasi_bayar' => konfirmasiPembayaranKasir($conn, $pesananId, $stafId)
                        ? 'Pembayaran sudah dikonfirmasi.'
                        : 'Pembayaran sudah tercatat lunas.',
                    'diproses', 'selesai' => ubahStatusPesananKasir($conn, $pesananId, $stafId, $aksi)
                        ? 'Pesanan sekarang ' . ucfirst($aksi) . '.'
                        : 'Pesanan sudah berstatus ' . ucfirst($aksi) . '.',
                    'batalkan' => batalkanPesananKasir($conn, $pesananId, $stafId, is_string($alasan) ? $alasan : '')
                        ? 'Pesanan dibatalkan.'
                        : 'Pesanan sudah dibatalkan.',
                    default => throw new DomainException('Tindakan pesanan tidak dikenal.'),
                };

                $_SESSION['info_pesanan_kasir'] = ['kode' => $pesananKasir['kode'], 'pesan' => $pesan];
                header('Location: ?r=kasir/detail&kode=' . rawurlencode($pesananKasir['kode']), true, 303);
                exit;
            } catch (DomainException $kesalahan) {
                http_response_code(422);
                $pesanKasir = $kesalahan->getMessage();
            }
        }
    }
}

if ($ruteKasir === 'kasir/struk') {
    return;
}

?>
<p class="navigasi-kembali"><a class="tautan-kembali" href="?r=kasir/pesanan" aria-label="Kembali ke antrean pesanan">Antrean pesanan</a></p>
<?php if ($pesananKasir === null): ?>
    <h2>Pesanan tidak ditemukan.</h2>
<?php else: ?>
    <?php
    $statusPesanan = $pesananKasir['status'];
    $statusBayar = $pesananKasir['status_bayar'];
    $kodeDetail = rawurlencode($pesananKasir['kode']);
    $tindakan = match ([$statusPesanan, $statusBayar]) {
        ['baru', 'menunggu_kasir'] => ['konfirmasi_bayar', 'Konfirmasi pembayaran'],
        ['baru', 'lunas'] => ['diproses', 'Proses pesanan'],
        ['diproses', 'lunas'] => ['selesai', 'Selesaikan pesanan'],
        default => null,
    };
    $bisaCetak = bolehCetakStruk($pesananKasir);
    $warnaStatusBayar = match (true) {
        $statusBayar === 'lunas' => 'lunas',
        in_array($statusPesanan, ['dibatalkan', 'kedaluwarsa'], true)
            || in_array($statusBayar, ['gagal', 'kedaluwarsa'], true) => 'dibatalkan',
        default => 'menunggu',
    };
    ?>
    <?php if ($infoKasir !== null): ?>
        <p class="pesan-detail-kasir" role="status"><?= htmlspecialchars($infoKasir, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>

    <section class="checkout-bagian identitas-detail-kasir" aria-labelledby="judul-detail-kasir">
        <div>
            <h2 id="judul-detail-kasir">Detail pesanan</h2>
            <p class="id-detail-kasir"><span>Order ID</span> <strong><?= htmlspecialchars($pesananKasir['kode'], ENT_QUOTES, 'UTF-8') ?></strong></p>
        </div>
        <dl>
            <div>
                <dt>Nama pemesan</dt>
                <dd><?= htmlspecialchars($pesananKasir['nama'], ENT_QUOTES, 'UTF-8') ?></dd>
            </div>
            <div>
                <dt>Jenis layanan</dt>
                <dd><?= $pesananKasir['meja'] === null ? 'Takeaway' : 'Dine-in &middot; Meja ' . (int) $pesananKasir['meja'] ?></dd>
            </div>
            <div>
                <dt>Status pesanan</dt>
                <dd><span class="status-staf" data-status="<?= htmlspecialchars($statusPesanan, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars(ucfirst($statusPesanan), ENT_QUOTES, 'UTF-8') ?></span></dd>
            </div>
        </dl>
    </section>

    <div class="susunan-detail-kasir">
        <section class="checkout-bagian" aria-labelledby="judul-menu-detail-kasir">
            <h3 id="judul-menu-detail-kasir">Rincian menu</h3>
            <ul class="daftar-menu-detail-kasir">
                <?php foreach ($pesananKasir['item'] as $item): ?>
                    <?php $fotoItem = cariMenuKatalog($katalog, $item['menu_id'])['foto'] ?? null; ?>
                    <li>
                        <?php if ($fotoItem !== null && $fotoItem !== ''): ?>
                            <img src="./<?= htmlspecialchars($fotoItem, ENT_QUOTES, 'UTF-8') ?>" alt=""
                                width="64" height="64" loading="lazy" decoding="async">
                        <?php endif; ?>
                        <div class="isi-menu-detail-kasir">
                            <strong><?= (int) $item['kuantitas'] ?> &times; <?= htmlspecialchars($item['nama'], ENT_QUOTES, 'UTF-8') ?></strong>
                            <?php if ($item['pilihan'] !== []): ?>
                                <small><?= htmlspecialchars(implode(', ', $item['pilihan']), ENT_QUOTES, 'UTF-8') ?></small>
                            <?php endif; ?>
                            <?php if ($item['catatan'] !== null): ?>
                                <small>Catatan: <?= htmlspecialchars($item['catatan'], ENT_QUOTES, 'UTF-8') ?></small>
                            <?php endif; ?>
                        </div>
                        <strong class="nominal-menu-detail-kasir"><?= formatHargaKeranjang($item['harga_satuan_sen'] * $item['kuantitas']) ?></strong>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>

        <div class="sisi-detail-kasir">
            <section class="checkout-bagian pembayaran-detail-kasir" aria-labelledby="judul-bayar-detail-kasir">
                <h3 id="judul-bayar-detail-kasir">Pembayaran</h3>
                <p class="metode-detail-kasir">
                    <span><?= labelMetodePembayaran($pesananKasir['metode_bayar']) ?></span>
                    <span class="status-staf" data-status="<?= $warnaStatusBayar ?>"><?= labelPembayaranPesanan($statusBayar, $statusPesanan) ?></span>
                </p>
                <dl class="checkout-tagihan">
                    <dt>Subtotal menu</dt>
                    <dd><?= formatHargaKeranjang($pesananKasir['subtotal_sen']) ?></dd>
                    <dt>Pajak <?= $pesananKasir['pajak_persen'] ?>%</dt>
                    <dd><?= formatHargaKeranjang($pesananKasir['pajak_sen']) ?></dd>
                </dl>
                <p class="total-detail-kasir">Total tagihan <strong><?= formatHargaKeranjang($pesananKasir['total_sen']) ?></strong></p>

                <?php if ($bisaCetak): ?>
                    <p class="penyampaian-struk-kasir">
                        <strong><?= labelPenyampaianStruk($pesananKasir['punya_email'], $pesananKasir['status_struk']) ?></strong>
                        <?php if (!$pesananKasir['punya_email']): ?>
                            <small>Serahkan struk saat pesanan diantar.</small>
                        <?php endif; ?>
                    </p>
                <?php endif; ?>

                <?php if ($tindakan !== null || $bisaCetak): ?>
                    <div class="aksi-pesanan-kasir">
                        <?php if ($tindakan !== null): ?>
                            <form class="form-keranjang" method="post" action="?r=kasir/detail&amp;kode=<?= $kodeDetail ?>">
                                <input type="hidden" name="token" value="<?= $tokenKasir ?>">
                                <button type="submit" name="aksi" value="<?= $tindakan[0] ?>"><?= $tindakan[1] ?></button>
                            </form>
                        <?php endif; ?>
                        <?php if ($bisaCetak): ?>
                            <a class="tautan-staf" href="?r=kasir/struk&amp;kode=<?= $kodeDetail ?>">Cetak struk</a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
                <?php if ($statusBayar === 'menunggu_digital'): ?>
                    <p class="pesan-detail-kasir">Tunggu hasil pembayaran digital sebelum memproses atau membatalkan pesanan.</p>
                <?php endif; ?>
            </section>

            <?php if ($statusBayar !== 'menunggu_digital' && in_array($statusPesanan, ['baru', 'diproses'], true)): ?>
                <?php
                $bukaPembatalan = $postKasir && ($_POST['aksi'] ?? null) === 'batalkan';
                $alasanLama = $bukaPembatalan && is_string($_POST['alasan'] ?? null) ? $_POST['alasan'] : '';
                ?>
                <details class="checkout-bagian pembatalan-detail-kasir"<?= $bukaPembatalan ? ' open' : '' ?>>
                    <summary>Batalkan pesanan</summary>
                    <?php if ($statusBayar === 'lunas'): ?>
                        <p>Riwayat pembayaran Lunas tetap tercatat setelah pembatalan.</p>
                    <?php endif; ?>
                    <form class="form-keranjang" method="post" action="?r=kasir/detail&amp;kode=<?= $kodeDetail ?>">
                        <input type="hidden" name="token" value="<?= $tokenKasir ?>">
                        <div class="isian-keranjang">
                            <label for="alasan-pembatalan">Alasan pembatalan</label>
                            <textarea id="alasan-pembatalan" name="alasan" rows="2" required><?= htmlspecialchars($alasanLama, ENT_QUOTES, 'UTF-8') ?></textarea>
                        </div>
                        <button type="submit" name="aksi" value="batalkan">Konfirmasi pembatalan</button>
                    </form>
                </details>
            <?php elseif ($catatanPembatalan !== null): ?>
                <section class="checkout-bagian" aria-labelledby="judul-catatan-batal">
                    <h3 id="judul-catatan-batal">Catatan pembatalan</h3>
                    <p><?= htmlspecialchars($catatanPembatalan['alasan'], ENT_QUOTES, 'UTF-8') ?></p>
                    <p><?= htmlspecialchars($catatanPembatalan['staf'], ENT_QUOTES, 'UTF-8') ?> &middot; <?= htmlspecialchars($catatanPembatalan['waktu'], ENT_QUOTES, 'UTF-8') ?></p>
                </section>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>
