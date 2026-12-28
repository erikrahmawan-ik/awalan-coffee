<?php

declare(strict_types=1);

if ($ruteKasir === null) {
    return;
}

require __DIR__ . '/kasir.php';
require __DIR__ . '/pembayaran.php';

$aksesKasir = siapkanAksesStaf($conn, $outletId, 'kasir', $ruteKasir, [
    'masuk' => 'masuk',
    'keluar' => 'keluar',
    'dasbor' => 'kasir/pesanan',
]);
$kasir = $aksesKasir['akun'];
$postKasir = $aksesKasir['post'];
$tokenKasir = $aksesKasir['token'];
$tokenSahKasir = $aksesKasir['token_sah'];
$pesanKasir = $aksesKasir['pesan'];
$usernameKasir = $aksesKasir['username'];

if (in_array($ruteKasir, ['kasir/pesanan', 'kasir/detail', 'kasir/struk'], true) && $kasir === null) {
    header('Location: ?r=masuk', true, 303);
    exit;
}

$tabKasir = $_GET['tab'] ?? 'kerja';
if (!in_array($tabKasir, ['kerja', 'pembayaran', 'riwayat'], true)) {
    $tabKasir = 'kerja';
}

if ($ruteKasir === 'kasir/antrean') {
    header('Content-Type: application/json; charset=UTF-8');

    if ($kasir === null) {
        http_response_code(401);
        echo json_encode(['pesan' => 'Sesi kasir berakhir.']);
        exit;
    }

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
        http_response_code(405);
        header('Allow: GET');
        echo json_encode(['pesan' => 'Metode permintaan tidak sesuai.']);
        exit;
    }

    session_write_close();
    echo json_encode(buatSnapshotAntrean($conn, $outletId, $tabKasir), JSON_THROW_ON_ERROR);
    exit;
}

if ($ruteKasir === 'kasir/pesanan') {
    $snapshotAntrean = buatSnapshotAntrean($conn, $outletId, $tabKasir);
}

ob_start();
if (in_array($ruteKasir, ['kasir/detail', 'kasir/struk'], true)) {
    require __DIR__ . '/detail_pesanan.php';
} else {
    ?>
    <?php if ($ruteKasir === 'kasir/pesanan'): ?>
        <section class="kepala-dasbor" aria-labelledby="judul-kasir">
            <div>
                <h2 id="judul-kasir">Dasbor kasir</h2>
                <p><?= htmlspecialchars($kasir['nama'], ENT_QUOTES, 'UTF-8') ?></p>
            </div>
            <form class="form-keranjang form-keluar-staf" method="post" action="?r=keluar">
                <input type="hidden" name="token" value="<?= $tokenKasir ?>">
                <button type="submit">Keluar</button>
            </form>
        </section>

        <section aria-labelledby="judul-antrean-kasir">
            <div class="kepala-antrean-kasir">
                <div>
                    <h3 id="judul-antrean-kasir">Antrean pesanan</h3>
                    <p>Pesanan siap diproses diurutkan dari waktu lunas paling awal.</p>
                </div>
                <div class="pemberitahuan-kasir">
                    <button type="button" id="suara-pesanan">Aktifkan suara</button>
                </div>
            </div>
            <div class="pesan-antrean-kasir">
                <p class="search-status" id="status-suara-kasir" role="status"></p>
                <p class="search-status" id="notifikasi-kasir" role="status"></p>
                <a id="masuk-ulang-kasir" href="?r=masuk" hidden>Masuk kembali</a>
            </div>
            <div class="pencarian-antrean-kasir" role="search" hidden>
                <label for="cari-pesanan-kasir">Cari pesanan</label>
                <input id="cari-pesanan-kasir" type="search" placeholder="Nama, Order ID, atau Meja 1" autocomplete="off">
                <p id="hasil-cari-kasir" class="search-status" role="status" hidden></p>
            </div>
            <div id="antrean-kasir" data-versi="<?= $snapshotAntrean['versi'] ?>">
                <?= $snapshotAntrean['html'] ?>
            </div>
        </section>
    <?php elseif ($ruteKasir === 'masuk'): ?>
        <section aria-labelledby="judul-masuk">
            <h2 id="judul-masuk">Masuk kasir</h2>
            <form class="form-keranjang" method="post" action="?r=masuk">
                <input type="hidden" name="token" value="<?= $tokenKasir ?>">
                <div class="isian-keranjang">
                    <label for="username-kasir">Username</label>
                    <input id="username-kasir" name="username" maxlength="50" autocomplete="username" required
                        value="<?= htmlspecialchars($usernameKasir, ENT_QUOTES, 'UTF-8') ?>">
                    <label for="kata-sandi-kasir">Kata sandi</label>
                    <input id="kata-sandi-kasir" type="password" name="kata_sandi" autocomplete="current-password" required>
                </div>
                <button type="submit">Masuk</button>
            </form>
        </section>
    <?php else: ?>
        <p><a href="?r=kasir/pesanan">Kembali ke dasbor kasir</a></p>
    <?php endif; ?>
    <?php
}
$isiHalamanKasir = ob_get_clean();

function buatSnapshotAntrean(mysqli $conn, int $outletId, string $tabKasir): array
{
    $daftarPesananKasir = ambilDaftarPesananKasir($conn, $outletId);
    $siapDiproses = $sedangDiproses = $menungguKasir = $menungguDigital = $riwayat = [];

    foreach ($daftarPesananKasir as $pesanan) {
        if ($pesanan['siap_diproses']) {
            $siapDiproses[] = $pesanan;
        } elseif ($pesanan['status'] === 'diproses') {
            $sedangDiproses[] = $pesanan;
        } elseif ($pesanan['status'] === 'baru' && $pesanan['status_bayar'] === 'menunggu_kasir') {
            $menungguKasir[] = $pesanan;
        } elseif ($pesanan['status'] === 'baru' && $pesanan['status_bayar'] === 'menunggu_digital') {
            $menungguDigital[] = $pesanan;
        } else {
            $riwayat[] = $pesanan;
        }
    }

    $pertama = $siapDiproses[0] ?? null;
    $berikutnya = $pertama !== null
        ? ambilBuktiPesanan($conn, $pertama['kode'], $outletId)
        : null;

    ob_start();
    ?>
    <dl class="ringkasan-antrean-kasir" aria-label="Ringkasan antrean">
        <div><dt>Siap diproses</dt><dd><?= count($siapDiproses) ?></dd></div>
        <div><dt>Menunggu kasir</dt><dd><?= count($menungguKasir) ?></dd></div>
        <div><dt>Sedang diproses</dt><dd><?= count($sedangDiproses) ?></dd></div>
    </dl>
    <nav class="navigasi-antrean-kasir" aria-label="Tampilan antrean">
        <?php foreach ([
            'kerja' => ['Antrean kerja', count($siapDiproses) + count($sedangDiproses)],
            'pembayaran' => ['Menunggu pembayaran', count($menungguKasir) + count($menungguDigital)],
            'riwayat' => ['Riwayat', null],
        ] as $tab => [$namaTab, $jumlah]): ?>
            <a href="?r=kasir/pesanan&amp;tab=<?= $tab ?>" data-tampilan-antrean="<?= $tab ?>"
                aria-controls="panel-kasir-<?= $tab ?>"<?= $tabKasir === $tab ? ' aria-current="page"' : '' ?>>
                <?= $namaTab ?>
                <span data-jumlah-asli="<?= $jumlah ?>"<?= $jumlah === null ? ' hidden' : '' ?>><?= $jumlah ?></span>
            </a>
        <?php endforeach; ?>
    </nav>
    <section id="panel-kasir-kerja" class="panel-antrean-kasir" aria-label="Antrean kerja"<?= $tabKasir !== 'kerja' ? ' hidden' : '' ?>>
        <div class="susunan-antrean-kasir">
            <aside class="pesanan-berikutnya" aria-labelledby="judul-pesanan-berikutnya">
                <h4 id="judul-pesanan-berikutnya">Pesanan berikutnya</h4>
                <?php if ($berikutnya !== null && $berikutnya['status'] === 'baru' && $berikutnya['status_bayar'] === 'lunas'): ?>
                    <span class="status-staf" data-status="lunas">Lunas</span>
                    <p class="identitas-pesanan-berikutnya">
                        <strong><?= $berikutnya['meja'] === null ? 'Takeaway' : 'Meja ' . (int) $berikutnya['meja'] ?></strong>
                        <span><?= htmlspecialchars($berikutnya['nama'], ENT_QUOTES, 'UTF-8') ?></span>
                        <span><?= htmlspecialchars($berikutnya['kode'], ENT_QUOTES, 'UTF-8') ?></span>
                    </p>
                    <?php if ($berikutnya['item'] !== []): ?>
                        <ul class="item-pesanan-berikutnya">
                            <?php foreach ($berikutnya['item'] as $item): ?>
                                <li>
                                    <?= (int) $item['kuantitas'] ?> &times; <?= htmlspecialchars($item['nama'], ENT_QUOTES, 'UTF-8') ?>
                                    <?php if ($item['pilihan'] !== []): ?>
                                        <small><?= htmlspecialchars(implode(', ', $item['pilihan']), ENT_QUOTES, 'UTF-8') ?></small>
                                    <?php endif; ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                    <p class="total-pesanan-berikutnya">Total <strong><?= formatHargaKeranjang($berikutnya['total_sen']) ?></strong></p>
                    <a class="tautan-checkout" href="?r=kasir/detail&amp;kode=<?= rawurlencode($berikutnya['kode']) ?>#judul-detail-kasir">Buka detail pesanan</a>
                <?php else: ?>
                    <p>Belum ada pesanan lunas yang siap diproses.</p>
                <?php endif; ?>
            </aside>
            <div class="kelompok-kerja-kasir">
                <section class="kelompok-antrean-kasir" aria-labelledby="judul-siap-kasir">
                    <h4 id="judul-siap-kasir">Siap diproses <span><?= count($siapDiproses) ?></span></h4>
                    <?php tampilkanKartuAntreanKasir($siapDiproses, 'Belum ada pesanan siap diproses.'); ?>
                </section>
                <section class="kelompok-antrean-kasir" aria-labelledby="judul-diproses-kasir">
                    <h4 id="judul-diproses-kasir">Sedang diproses <span><?= count($sedangDiproses) ?></span></h4>
                    <?php tampilkanKartuAntreanKasir($sedangDiproses, 'Belum ada pesanan yang sedang diproses.'); ?>
                </section>
            </div>
        </div>
    </section>
    <section id="panel-kasir-pembayaran" class="panel-antrean-kasir" aria-label="Menunggu pembayaran"<?= $tabKasir !== 'pembayaran' ? ' hidden' : '' ?>>
        <section class="kelompok-antrean-kasir" aria-labelledby="judul-bayar-di-kasir">
            <h4 id="judul-bayar-di-kasir">Bayar di kasir <span><?= count($menungguKasir) ?></span></h4>
            <?php tampilkanKartuAntreanKasir($menungguKasir, 'Tidak ada pesanan yang menunggu pembayaran di kasir.'); ?>
        </section>
        <section class="kelompok-antrean-kasir" aria-labelledby="judul-bayar-digital-kasir">
            <h4 id="judul-bayar-digital-kasir">QRIS / VA <span><?= count($menungguDigital) ?></span></h4>
            <?php tampilkanKartuAntreanKasir($menungguDigital, 'Tidak ada pembayaran digital yang tertunda.'); ?>
        </section>
    </section>
    <section id="panel-kasir-riwayat" class="panel-antrean-kasir" aria-label="Riwayat pesanan"<?= $tabKasir !== 'riwayat' ? ' hidden' : '' ?>>
        <?php tampilkanKartuAntreanKasir($riwayat, 'Belum ada pesanan di riwayat.'); ?>
    </section>
    <?php
    $html = ob_get_clean();

    return [
        'html' => $html,
        'versi' => hash('sha256', $html),
    ];
}

function tampilkanKartuAntreanKasir(array $daftarPesananKasir, string $pesanKosong): void
{
    ?>
    <?php if ($daftarPesananKasir === []): ?>
        <p class="checkout-bagian kosong-antrean-kasir"><?= $pesanKosong ?></p>
    <?php else: ?>
        <div class="grid-antrean-kasir">
            <?php foreach ($daftarPesananKasir as $pesanan): ?>
                <?php
                $kodeAntrean = htmlspecialchars($pesanan['kode'], ENT_QUOTES, 'UTF-8');
                $statusAntrean = htmlspecialchars($pesanan['status'], ENT_QUOTES, 'UTF-8');
                $statusBayarAntrean = $pesanan['status_bayar'] === 'lunas' ? 'lunas'
                    : ($pesanan['status'] === 'dibatalkan' ? 'dibatalkan' : 'menunggu');
                $labelDetail = match (true) {
                    $pesanan['status'] === 'baru' && $pesanan['status_bayar'] === 'menunggu_kasir' => 'Cek pembayaran',
                    $pesanan['siap_diproses'] || $pesanan['status'] === 'diproses' => 'Lihat pesanan',
                    default => 'Lihat detail',
                };
                ?>
                <article class="menu-card kartu-pesanan-kasir" data-kode-pesanan="<?= $kodeAntrean ?>" data-meja="<?= $pesanan['meja'] === null ? '' : (int) $pesanan['meja'] ?>"<?= $pesanan['siap_diproses'] ? ' data-siap-diproses' : '' ?>>
                    <div class="kepala-kartu-kasir">
                        <h4><?= $pesanan['meja'] === null ? 'Takeaway' : 'Meja ' . (int) $pesanan['meja'] ?></h4>
                        <span class="status-staf" data-status="<?= $statusAntrean ?>"><?= ucfirst($statusAntrean) ?></span>
                    </div>
                    <p class="nama-pemesan-kasir"><?= htmlspecialchars($pesanan['nama'], ENT_QUOTES, 'UTF-8') ?></p>
                    <p class="referensi-pesanan-kasir">
                        <span><?= $kodeAntrean ?></span>
                        <time><?= htmlspecialchars($pesanan['waktu'], ENT_QUOTES, 'UTF-8') ?></time>
                    </p>
                    <?php if ($pesanan['siap_diproses']): ?>
                        <p>Lunas pada <time><?= htmlspecialchars($pesanan['lunas_pada'], ENT_QUOTES, 'UTF-8') ?></time></p>
                    <?php endif; ?>
                    <span class="status-staf status-bayar-kasir" data-status="<?= $statusBayarAntrean ?>">
                        <?= labelPembayaranPesanan($pesanan['status_bayar'], $pesanan['status']) ?>
                    </span>
                    <?php if ($pesanan['status_bayar'] === 'lunas' && $pesanan['status'] !== 'dibatalkan'): ?>
                        <p class="penyampaian-struk-kasir"><strong><?= labelPenyampaianStruk($pesanan['punya_email'], $pesanan['status_struk']) ?></strong></p>
                    <?php endif; ?>
                    <div class="kaki-kartu-kasir">
                        <strong class="menu-price"><?= formatHargaKeranjang($pesanan['total_sen']) ?></strong>
                        <a class="tautan-staf" href="?r=kasir/detail&amp;kode=<?= rawurlencode($pesanan['kode']) ?>"
                            aria-label="<?= $labelDetail ?> &middot; <?= $kodeAntrean ?>"><?= $labelDetail ?></a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
    <?php
}
