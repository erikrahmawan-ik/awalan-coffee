<?php

declare(strict_types=1);

$kodeBukti = $_GET['kode'] ?? '';
$buktiPesanan = is_string($kodeBukti) && in_array($kodeBukti, $_SESSION['bukti_checkout'] ?? [], true)
    ? ambilBuktiPesanan($conn, $kodeBukti)
    : null;

$pesanSnap = $buktiPesanan === null ? null : ($_SESSION['pesan_snap'][$kodeBukti] ?? null);
if ($buktiPesanan !== null) {
    unset($_SESSION['pesan_snap'][$kodeBukti]);
}
$aksiSnap = $_POST['aksi'] ?? null;
$bisaBukaSnap = $buktiPesanan !== null
    && $buktiPesanan['status_bayar'] === 'menunggu_digital'
    && $buktiPesanan['status'] === 'baru';
$tokenSnapEmbed = $bisaBukaSnap ? ($_SESSION['token_snap'][$kodeBukti] ?? null) : null;
$clientKeySnapEmbed = $tokenSnapEmbed !== null ? clientKeySandbox() : null;
if ($buktiPesanan === null) {
    http_response_code(404);
} elseif ($post) {
    if (!$tokenSah) {
        http_response_code(403);
        $pesanSnap = 'Permintaan tidak valid. Muat ulang halaman dan coba lagi.';
    } elseif (!$bisaBukaSnap || !in_array($aksiSnap, ['bayar_digital', 'cek_bayar_digital'], true)) {
        http_response_code(422);
        $pesanSnap = 'Pembayaran digital tidak tersedia untuk pesanan ini.';
    } else {
        try {
            $serverKey = serverKeySandbox();
            validasiMetodePembayaran($buktiPesanan['metode_bayar'], $buktiPesanan['total_sen'], $serverKey !== null);
            if ($aksiSnap === 'cek_bayar_digital') {
                cekStatusMidtransSandbox($conn, $buktiPesanan, $serverKey);
                header('Location: ' . tautanBuktiPesanan($kodeBukti), true, 303);
                exit;
            }

            siapkanTokenSnapSandbox($buktiPesanan);
            header('Location: ' . tautanBuktiPesanan($kodeBukti), true, 303);
            exit;
        } catch (mysqli_sql_exception $kesalahan) {
            error_log('Pembaruan pembayaran Midtrans gagal, kode MySQL ' . $kesalahan->getCode());
            http_response_code(500);
            $pesanSnap = 'Status pembayaran belum bisa disimpan. Silakan coba lagi.';
        } catch (InvalidArgumentException | RuntimeException $kesalahan) {
            http_response_code(422);
            $pesanSnap = $kesalahan->getMessage();
        }
    }
}

?>
<p class="navigasi-kembali"><a class="tautan-kembali" href="./" aria-label="Kembali ke katalog">Katalog</a></p>

<?php if ($buktiPesanan === null): ?>
    <h2 class="judul-checkout">Bukti pesanan tidak ditemukan.</h2>
<?php else: ?>
    <?php
    $statusBayar = $buktiPesanan['status_bayar'];
    $statusPesanan = $buktiPesanan['status'];
    $metodeBayar = labelMetodePembayaran($buktiPesanan['metode_bayar']);
    ?>
    <div class="susunan-bukti<?= $bisaBukaSnap ? ' dengan-pembayaran-digital' : '' ?>">
        <section class="checkout-bagian kartu-bukti" aria-labelledby="judul-bukti">
            <header class="kepala-bukti">
                <h2 id="judul-bukti">Bukti pesanan</h2>
                <p>
                    <span>Order ID</span>
                    <strong><?= htmlspecialchars($buktiPesanan['kode'], ENT_QUOTES, 'UTF-8') ?></strong>
                </p>
            </header>
            <dl class="data-bukti">
                <div>
                    <dt>Nama pemesan</dt>
                    <dd><?= htmlspecialchars($buktiPesanan['nama'], ENT_QUOTES, 'UTF-8') ?></dd>
                </div>
                <div>
                    <dt>Jenis layanan</dt>
                    <dd>
                        <?php if ($buktiPesanan['meja'] !== null): ?>
                            Dine-in &middot; Meja <?= (int) $buktiPesanan['meja'] ?>
                        <?php else: ?>
                            Takeaway
                        <?php endif; ?>
                    </dd>
                </div>
                <div>
                    <dt>Status pesanan</dt>
                    <dd><span class="status-staf" data-status="<?= htmlspecialchars($statusPesanan, ENT_QUOTES, 'UTF-8') ?>">
                        <?= htmlspecialchars(ucfirst($statusPesanan), ENT_QUOTES, 'UTF-8') ?>
                    </span></dd>
                </div>
                <div>
                    <dt>Pembayaran &middot; <?= $metodeBayar ?></dt>
                    <dd><span class="status-staf" data-status="<?= htmlspecialchars($statusBayar, ENT_QUOTES, 'UTF-8') ?>">
                        <?= labelPembayaranPesanan($statusBayar, $statusPesanan) ?>
                    </span></dd>
                </div>
            </dl>
            <?php if ($statusBayar === 'menunggu_kasir' && $statusPesanan === 'baru'): ?>
                <p class="petunjuk-bukti">Tunjukkan Order ID ini kepada kasir. Bayar dalam <?= BATAS_BAYAR_DI_KASIR_MENIT ?> menit sejak pesanan dibuat.</p>
            <?php elseif ($statusPesanan === 'kedaluwarsa'): ?>
                <p class="petunjuk-bukti">Waktu pembayaran di kasir telah habis. Silakan pesan ulang dari katalog.</p>
            <?php endif; ?>
        </section>

        <?php if ($bisaBukaSnap): ?>
            <section class="checkout-bagian pembayaran-snap" aria-labelledby="judul-pembayaran-snap">
                <div class="kepala-pembayaran-bukti">
                    <h3 id="judul-pembayaran-snap">Bayar dengan <?= $metodeBayar ?></h3>
                    <p class="mode-sandbox">Midtrans Sandbox. Jangan gunakan saldo asli.</p>
                    <?php if ($pesanSnap !== null): ?>
                        <p class="pesan-checkout" role="alert"><?= htmlspecialchars($pesanSnap, ENT_QUOTES, 'UTF-8') ?></p>
                    <?php endif; ?>
                    <p id="pesan-snap-embed" role="status"></p>
                    <form class="form-keranjang" method="post" action="?r=bukti-pesanan&amp;kode=<?= rawurlencode($kodeBukti) ?>">
                        <input type="hidden" name="token" value="<?= $tokenKeranjang ?>">
                        <button id="coba-lagi-snap" type="submit" name="aksi" value="bayar_digital"<?= $clientKeySnapEmbed !== null ? ' hidden' : '' ?>>Coba lagi</button>
                        <button type="submit" name="aksi" value="cek_bayar_digital">Cek status pembayaran</button>
                    </form>
                </div>
                <?php if ($clientKeySnapEmbed !== null): ?>
                    <div id="snap-di-halaman" data-token="<?= htmlspecialchars($tokenSnapEmbed, ENT_QUOTES, 'UTF-8') ?>" hidden></div>
                    <noscript>Aktifkan JavaScript untuk menampilkan pembayaran.</noscript>
                <?php endif; ?>
            </section>
        <?php endif; ?>

        <section class="checkout-bagian ringkasan-checkout" aria-labelledby="judul-rincian-bukti">
            <h3 id="judul-rincian-bukti">Rincian pesanan</h3>
            <ul class="daftar-menu-checkout">
                <?php foreach ($buktiPesanan['item'] as $item): ?>
                    <?php $fotoMenu = cariMenuKatalog($katalog, $item['menu_id'])['foto'] ?? null; ?>
                    <li>
                        <div class="isi-item-keranjang">
                            <?php if ($fotoMenu !== null && $fotoMenu !== ''): ?>
                                <img class="foto-item-keranjang" src="./<?= htmlspecialchars($fotoMenu, ENT_QUOTES, 'UTF-8') ?>"
                                    alt="" width="96" height="96" loading="lazy" decoding="async">
                            <?php endif; ?>
                            <div class="rincian-item-keranjang">
                                <strong><?= (int) $item['kuantitas'] ?> &times; <?= htmlspecialchars($item['nama'], ENT_QUOTES, 'UTF-8') ?></strong>
                                <?php if ($item['pilihan'] !== []): ?>
                                    <small><?= htmlspecialchars(implode(', ', $item['pilihan']), ENT_QUOTES, 'UTF-8') ?></small>
                                <?php endif; ?>
                                <?php if ($item['catatan'] !== null): ?>
                                    <small>Catatan: <?= htmlspecialchars($item['catatan'], ENT_QUOTES, 'UTF-8') ?></small>
                                <?php endif; ?>
                            </div>
                        </div>
                        <strong><?= formatHargaKeranjang($item['harga_satuan_sen'] * $item['kuantitas']) ?></strong>
                    </li>
                <?php endforeach; ?>
            </ul>
            <dl class="checkout-tagihan">
                <dt>Subtotal menu</dt>
                <dd><?= formatHargaKeranjang($buktiPesanan['subtotal_sen']) ?></dd>
                <dt>Pajak <?= $buktiPesanan['pajak_persen'] ?>%</dt>
                <dd><?= formatHargaKeranjang($buktiPesanan['pajak_sen']) ?></dd>
                <dt><strong>Total tagihan</strong></dt>
                <dd><strong><?= formatHargaKeranjang($buktiPesanan['total_sen']) ?></strong></dd>
            </dl>
        </section>
    </div>
<?php endif; ?>
