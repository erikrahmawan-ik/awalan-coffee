<?php

declare(strict_types=1);

$tampilkanRingkasan = $ruteKasir === null && $ruteAdmin === null && !$halamanKeranjang && !$halamanCheckout && !$halamanBukti && $ringkasanKeranjang['jumlah'] > 0;
$appName = htmlspecialchars($config['app_name'], ENT_QUOTES, 'UTF-8');
$gayaPeran = 'pelanggan';
if ($ruteAdmin !== null) {
    $gayaPeran = 'admin';
} elseif ($ruteKasir !== null) {
    $gayaPeran = 'kasir';
}

$gayaPakaiVersi = $halamanBukti || $ruteAdmin !== null || in_array($ruteKasir, ['kasir/pesanan', 'kasir/detail', 'kasir/struk'], true);
$versiGaya = $gayaPakaiVersi ? '?v=' . filemtime($akarProyek . '/public/assets/css/' . $gayaPeran . '.css') : '';

$halamanMasukStaf = $ruteKasir === 'masuk' || $ruteAdmin === 'admin/masuk';
$kelasHalaman = 'halaman-pelanggan';
if ($halamanMasukStaf) {
    $kelasHalaman = 'halaman-masuk-staf';
} elseif ($ruteKasir === 'kasir/struk') {
    $kelasHalaman = 'halaman-struk';
} elseif ($ruteAdmin !== null || $ruteKasir !== null) {
    $kelasHalaman = 'halaman-staf';
} elseif ($halamanCheckout) {
    $kelasHalaman .= ' halaman-checkout';
} elseif ($halamanBukti) {
    $kelasHalaman .= ' halaman-bukti';
} elseif (!$halamanKeranjang) {
    $kelasHalaman = $halamanDetail ? 'halaman-pelanggan halaman-katalog' : 'halaman-pelanggan halaman-katalog halaman-menu';
}
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $appName ?></title>
    <link rel="stylesheet" href="assets/css/bersama.css">
    <link rel="stylesheet" href="assets/css/<?= $gayaPeran ?>.css<?= $versiGaya ?>">
    <?php if (in_array($ruteAdmin, ['admin/menu', 'admin/kategori'], true)): ?>
        <script src="assets/js/menu-admin.js?v=<?= filemtime($akarProyek . '/public/assets/js/menu-admin.js') ?>" defer></script>
    <?php endif; ?>
    <?php if ($ruteKasir === 'kasir/struk'): ?>
        <script src="assets/js/struk.js" defer></script>
    <?php elseif ($ruteKasir === 'kasir/pesanan'): ?>
        <script src="assets/js/kasir.js?v=<?= filemtime($akarProyek . '/public/assets/js/kasir.js') ?>" defer></script>
    <?php else: ?>
        <?php if (isset($clientKeySnapEmbed)): ?>
            <script src="https://app.sandbox.midtrans.com/snap/snap.js"
                data-client-key="<?= htmlspecialchars($clientKeySnapEmbed, ENT_QUOTES, 'UTF-8') ?>" defer></script>
        <?php endif; ?>
        <script src="assets/js/katalog.js" defer></script>
    <?php endif; ?>
</head>
<body class="<?= $kelasHalaman ?><?= $ruteKasir === 'kasir/pesanan' || $ruteKasir === 'kasir/detail' ? ' halaman-kasir' : '' ?><?= $tampilkanRingkasan ? ' dengan-ringkasan-keranjang' : '' ?><?= in_array($ruteAdmin, ['admin', 'admin/menu', 'admin/kategori', 'admin/meja', 'admin/laporan'], true) ? ' halaman-kelola-admin' : '' ?>">
    <header class="outlet-header">
        <h1><?= $appName ?></h1>
        <?php if (!$halamanMasukStaf && $kelasHalaman !== 'halaman-staf'): ?>
            <?php if (($konteksPesanan['jenis_layanan'] ?? null) === 'dine_in'): ?>
                <p>Dine-in &middot; Meja <?= (int) $konteksPesanan['nomor_meja'] ?></p>
            <?php endif; ?>
            <?php if ($pesanMeja !== null): ?>
                <p><?= $pesanMeja ?></p>
            <?php endif; ?>
        <?php endif; ?>
        <?php if (!$halamanMasukStaf && $ruteAdmin !== 'admin'): ?>
            <p class="outlet-status">
                <strong><?= $katalog['menerima_pesanan'] ? 'Buka' : 'Tutup' ?></strong>
                <?php if ($kelasHalaman !== 'halaman-staf' && !$katalog['menerima_pesanan']): ?>
                    <span>Outlet sedang tidak menerima pesanan.</span>
                <?php endif; ?>
            </p>
        <?php endif; ?>
    </header>

    <main class="catalog">
        <?php if ($halamanMasukStaf): ?>
            <img class="foto-masuk-staf" src="assets/img/menu/americano.webp" alt="" width="768" height="768">
            <div class="panel-masuk-staf">
                <?php $pesanMasuk = $ruteAdmin !== null ? $aksesAdmin['pesan'] : $pesanKasir; ?>
                <?php if ($pesanMasuk !== null): ?>
                    <p class="pesan-masuk-staf" role="alert"><?= htmlspecialchars($pesanMasuk, ENT_QUOTES, 'UTF-8') ?></p>
                <?php endif; ?>
                <?= $ruteAdmin !== null ? $isiHalamanAdmin : $isiHalamanKasir ?>
            </div>
        <?php elseif ($ruteKasir === 'kasir/struk'): ?>
            <?php require $akarProyek . '/app/kasir/tampilan_struk.php'; ?>
        <?php elseif ($ruteAdmin !== null): ?>
            <?php if ($aksesAdmin['pesan'] !== null): ?>
                <p role="alert"><?= htmlspecialchars($aksesAdmin['pesan'], ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>
            <?= $isiHalamanAdmin ?>
        <?php elseif ($ruteKasir !== null): ?>
            <?php if ($pesanKasir !== null): ?>
                <p role="alert"><?= htmlspecialchars($pesanKasir, ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>
            <?= $isiHalamanKasir ?>
        <?php else: ?>
            <?= $isiHalamanPelanggan ?>
        <?php endif; ?>
    </main>
    <?php if ($tampilkanRingkasan): ?>
        <aside class="ringkasan-keranjang" aria-label="Ringkasan keranjang">
            <?php if (isset($pesanTambahKeranjang)): ?>
                <p id="notifikasi-keranjang" class="notifikasi-keranjang" role="status">
                    <span class="ikon-notifikasi-keranjang" aria-hidden="true">&#10003;</span>
                    <span><?= htmlspecialchars($pesanTambahKeranjang, ENT_QUOTES, 'UTF-8') ?></span>
                </p>
            <?php endif; ?>
            <a href="?r=keranjang">
                <span>Keranjang &middot; <?= $ringkasanKeranjang['jumlah'] ?> item</span>
                <strong><?= formatHargaKeranjang($ringkasanKeranjang['total_sen']) ?></strong>
            </a>
        </aside>
    <?php endif; ?>
</body>
</html>
