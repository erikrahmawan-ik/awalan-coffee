<?php if ($pesananKasir === null): ?>
    <p class="struk-aksi"><a class="tautan-kembali" href="?r=kasir/pesanan">Antrean pesanan</a></p>
    <h2>Pesanan tidak ditemukan.</h2>
<?php else: ?>
    <div class="struk-aksi">
        <a class="tautan-kembali" href="?r=kasir/detail&amp;kode=<?= rawurlencode($pesananKasir['kode']) ?>">Kembali ke detail pesanan</a>
        <?php if ($pesanKasir === null): ?>
            <button type="button" id="cetak-struk">Cetak struk</button>
        <?php endif; ?>
    </div>

    <?php if ($pesanKasir !== null): ?>
        <p role="alert"><?= htmlspecialchars($pesanKasir, ENT_QUOTES, 'UTF-8') ?></p>
    <?php else: ?>
        <article class="struk" aria-labelledby="judul-struk">
            <header class="struk-header">
                <h2 id="judul-struk"><?= $appName ?></h2>
                <?php if ($config['alamat_outlet'] !== ''): ?>
                    <address><?= nl2br(htmlspecialchars($config['alamat_outlet'], ENT_QUOTES, 'UTF-8')) ?></address>
                <?php endif; ?>
                <?php if ($config['telepon_outlet'] !== ''): ?>
                    <p>Tel. <?= htmlspecialchars($config['telepon_outlet'], ENT_QUOTES, 'UTF-8') ?></p>
                <?php endif; ?>
                <p class="struk-jenis">Struk pesanan</p>
            </header>
            <dl class="struk-data">
                <dt>Order ID</dt>
                <dd><?= htmlspecialchars($pesananKasir['kode'], ENT_QUOTES, 'UTF-8') ?></dd>
                <dt>Waktu pesan</dt>
                <dd><?= htmlspecialchars($pesananKasir['waktu'], ENT_QUOTES, 'UTF-8') ?></dd>
                <?php if ($pesananKasir['lunas_pada'] !== null): ?>
                    <dt>Waktu lunas</dt>
                    <dd><?= htmlspecialchars($pesananKasir['lunas_pada'], ENT_QUOTES, 'UTF-8') ?></dd>
                <?php endif; ?>
                <dt>Dicetak oleh</dt>
                <dd><?= htmlspecialchars($kasir['nama'], ENT_QUOTES, 'UTF-8') ?></dd>
                <dt>Pemesan</dt>
                <dd><?= htmlspecialchars($pesananKasir['nama'], ENT_QUOTES, 'UTF-8') ?></dd>
                <dt>Layanan</dt>
                <dd><?= $pesananKasir['meja'] === null ? 'Takeaway' : 'Dine-in &middot; Meja ' . (int) $pesananKasir['meja'] ?></dd>
                <dt>Pembayaran</dt>
                <dd><?= labelMetodePembayaran($pesananKasir['metode_bayar']) ?> &middot; Lunas</dd>
            </dl>

            <ul class="struk-item">
                <?php foreach ($pesananKasir['item'] as $item): ?>
                    <li>
                        <div class="struk-baris">
                            <strong><?= $item['kuantitas'] ?> &times; <?= htmlspecialchars($item['nama'], ENT_QUOTES, 'UTF-8') ?></strong>
                            <span><?= formatHargaKeranjang($item['harga_satuan_sen'] * $item['kuantitas']) ?></span>
                        </div>
                        <?php if ($item['kuantitas'] > 1): ?>
                            <p><?= formatHargaKeranjang($item['harga_satuan_sen']) ?> per item</p>
                        <?php endif; ?>
                        <?php if ($item['pilihan'] !== []): ?>
                            <p><?= htmlspecialchars(implode(', ', $item['pilihan']), ENT_QUOTES, 'UTF-8') ?></p>
                        <?php endif; ?>
                        <?php if ($item['catatan'] !== null): ?>
                            <p>Catatan: <?= htmlspecialchars($item['catatan'], ENT_QUOTES, 'UTF-8') ?></p>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>

            <dl class="struk-data">
                <dt>Subtotal</dt>
                <dd><?= formatHargaKeranjang($pesananKasir['subtotal_sen']) ?></dd>
                <dt>Pajak <?= $pesananKasir['pajak_persen'] ?>%</dt>
                <dd><?= formatHargaKeranjang($pesananKasir['pajak_sen']) ?></dd>
                <dt><strong>Total</strong></dt>
                <dd><strong><?= formatHargaKeranjang($pesananKasir['total_sen']) ?></strong></dd>
            </dl>
            <footer class="struk-penutup">Terima kasih sudah berkunjung!</footer>
        </article>
    <?php endif; ?>
<?php endif; ?>
