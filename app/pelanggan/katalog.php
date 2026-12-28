<?php

declare(strict_types=1);

function ambilKatalog(mysqli $conn): array
{
    // LEFT JOIN mempertahankan status outlet meski katalog masih kosong.
    $sql = 'SELECT o.outlet_id, o.is_menerima_pesanan,
                   k.kategori_id, k.nama_kategori, k.jalur_foto AS foto_kategori,
                   m.menu_id, m.nama_menu, m.deskripsi, m.harga, m.diskon_persen, m.jalur_foto, m.is_habis
            FROM outlet o
            LEFT JOIN kategori k ON k.outlet_id = o.outlet_id AND k.dihapus_pada IS NULL
            LEFT JOIN menu m ON m.kategori_id = k.kategori_id AND m.is_aktif = TRUE
            WHERE o.outlet_id = (SELECT MIN(outlet_id) FROM outlet HAVING COUNT(*) = 1)
            ORDER BY k.urutan_tampil, k.kategori_id, m.menu_id';
    $hasil = mysqli_query($conn, $sql);
    $baris = mysqli_fetch_assoc($hasil);
    $katalog = [
        'outlet_id' => isset($baris['outlet_id']) ? (int) $baris['outlet_id'] : null,
        'menerima_pesanan' => (bool) ($baris['is_menerima_pesanan'] ?? false),
        'kategori' => [],
    ];

    while ($baris !== null) {
        if ($baris['menu_id'] !== null) {
            $kategoriId = (int) $baris['kategori_id'];
            if (!isset($katalog['kategori'][$kategoriId])) {
                $katalog['kategori'][$kategoriId] = [
                    'nama' => $baris['nama_kategori'],
                    'foto' => $baris['foto_kategori'],
                    'menu' => [],
                ];
            }

            $katalog['kategori'][$kategoriId]['menu'][(int) $baris['menu_id']] = [
                'nama' => $baris['nama_menu'],
                'deskripsi' => $baris['deskripsi'],
                'harga' => hargaMenuSetelahDiskon($baris['harga'], (int) $baris['diskon_persen']),
                'harga_normal' => $baris['harga'],
                'diskon' => (int) $baris['diskon_persen'],
                'foto' => $baris['jalur_foto'],
                'habis' => (bool) $baris['is_habis'],
            ];
        }

        $baris = mysqli_fetch_assoc($hasil);
    }

    return $katalog;
}


function ambilOpsiMenu(mysqli $conn, int $menuId): array
{
    $sql = 'SELECT g.grup_opsi_id, g.nama_grup, g.pilihan_min, g.pilihan_maks,
                   p.pilihan_opsi_id, p.nama_pilihan, p.harga_tambahan
            FROM grup_opsi g
            LEFT JOIN pilihan_opsi p ON p.grup_opsi_id = g.grup_opsi_id AND p.is_aktif = TRUE
            WHERE g.menu_id = ? AND g.pilihan_maks > 0
            ORDER BY g.grup_opsi_id, p.pilihan_opsi_id';
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'i', $menuId);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_bind_result($stmt, $grupId, $namaGrup, $minimum, $maksimum, $pilihanId, $namaPilihan, $hargaTambahan);

    $grup = [];
    while (mysqli_stmt_fetch($stmt)) {
        if (!isset($grup[$grupId])) {
            $grup[$grupId] = [
                'nama' => $namaGrup,
                'minimum' => (int) $minimum,
                'maksimum' => (int) $maksimum,
                'pilihan' => [],
            ];
        }

        if ($pilihanId !== null) {
            $grup[$grupId]['pilihan'][$pilihanId] = [
                'nama' => $namaPilihan,
                'harga' => $hargaTambahan,
            ];
        }
    }
    mysqli_stmt_close($stmt);

    return $grup;
}

function cariMenuKatalog(array $katalog, int $menuId): ?array
{
    foreach ($katalog['kategori'] as $kategori) {
        if (isset($kategori['menu'][$menuId])) {
            return $kategori['menu'][$menuId];
        }
    }

    return null;
}

function tampilkanKatalog(array $katalog, array $keranjang, array $ringkasanKeranjang): void
{
    ?>
    <div class="susunan-katalog">
        <div class="daftar-menu-pelanggan">
            <h2 id="daftar-menu" class="judul-katalog">Menu</h2>
            <?php if ($katalog['kategori'] !== []): ?>
                <div class="menu-search">
                    <label for="cari-menu">Cari menu</label>
                    <input id="cari-menu" type="search" autocomplete="off" placeholder="Cari minuman atau makanan">
                </div>

                <nav class="category-nav" aria-label="Kategori menu">
                    <ul>
                        <li>
                            <a href="#daftar-menu" aria-current="true">
                                <img class="foto-kategori" src="assets/img/menu/americano.webp" alt="" width="768" height="768" decoding="async">
                                <span>Semua menu</span>
                            </a>
                        </li>
                        <?php foreach ($katalog['kategori'] as $kategoriId => $kategori): ?>
                            <li>
                                <a href="#kategori-<?= $kategoriId ?>">
                                    <?php
                                    $fotoKategori = $kategori['foto'];
                                    if ($fotoKategori === null || $fotoKategori === '') {
                                        foreach ($kategori['menu'] as $menuKategori) {
                                            if (!empty($menuKategori['foto'])) {
                                                $fotoKategori = $menuKategori['foto'];
                                                break;
                                            }
                                        }
                                    }
                                    ?>
                                    <?php if ($fotoKategori !== null && $fotoKategori !== ''): ?>
                                        <img class="foto-kategori" src="./<?= htmlspecialchars($fotoKategori, ENT_QUOTES, 'UTF-8') ?>"
                                            alt="" width="768" height="768" decoding="async">
                                    <?php endif; ?>
                                    <span><?= htmlspecialchars($kategori['nama'], ENT_QUOTES, 'UTF-8') ?></span>
                                    <small><?= count($kategori['menu']) ?> menu</small>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </nav>

                <p id="status-pencarian" class="search-status" role="status"></p>
            <?php endif; ?>
            <?php if ($katalog['kategori'] === []): ?>
                <p>Belum ada menu di katalog.</p>
            <?php endif; ?>

            <?php foreach ($katalog['kategori'] as $kategoriId => $kategori): ?>
                <section id="kategori-<?= $kategoriId ?>" class="catalog-category" aria-labelledby="judul-kategori-<?= $kategoriId ?>">
                    <h2 id="judul-kategori-<?= $kategoriId ?>"><?= htmlspecialchars($kategori['nama'], ENT_QUOTES, 'UTF-8') ?></h2>

                    <div class="grid-katalog">
                        <?php foreach ($kategori['menu'] as $menuId => $menu): ?>
                            <article class="menu-card kartu-katalog">
                                <?php if ($menu['foto'] !== null && $menu['foto'] !== ''): ?>
                                    <img class="foto-katalog" src="./<?= htmlspecialchars($menu['foto'], ENT_QUOTES, 'UTF-8') ?>"
                                        alt="" width="768" height="768" loading="lazy" decoding="async">
                                <?php endif; ?>
                                <div class="isi-kartu-katalog">
                                    <h3><a href="?r=detail-menu&amp;menu=<?= $menuId ?>"><?= htmlspecialchars($menu['nama'], ENT_QUOTES, 'UTF-8') ?></a></h3>
                                    <p><?= htmlspecialchars($menu['deskripsi'], ENT_QUOTES, 'UTF-8') ?></p>
                                    <?php if ($menu['habis']): ?>
                                        <p class="menu-status">Habis</p>
                                    <?php endif; ?>
                                    <div class="kaki-kartu-katalog">
                                        <div>
                                            <?php if ($menu['diskon'] > 0): ?>
                                                <span class="diskon-menu">Diskon <?= $menu['diskon'] ?>%</span>
                                                <del class="harga-normal-menu"><?= formatHargaMenu($menu['harga_normal']) ?></del>
                                            <?php endif; ?>
                                            <p class="menu-price"><?= formatHargaMenu($menu['harga']) ?></p>
                                        </div>
                                        <span class="aksi-kartu-katalog" aria-hidden="true"><?= $menu['habis'] ? '&rarr;' : '+' ?></span>
                                    </div>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endforeach; ?>
        </div>
        <aside class="panel-keranjang-katalog" aria-labelledby="judul-panel-keranjang">
            <h2 id="judul-panel-keranjang">Keranjang</h2>
            <?php if ($keranjang === []): ?>
                <p>Keranjang masih kosong.</p>
            <?php else: ?>
                <ul>
                    <?php foreach ($keranjang as $item): ?>
                        <li>
                            <div>
                                <strong><?= (int) $item['kuantitas'] ?> &times; <?= htmlspecialchars($item['nama'], ENT_QUOTES, 'UTF-8') ?></strong>
                                <?php if ($item['pilihan'] !== []): ?>
                                    <small><?= htmlspecialchars(implode(', ', $item['pilihan']), ENT_QUOTES, 'UTF-8') ?></small>
                                <?php endif; ?>
                            </div>
                            <span><?= formatHargaKeranjang($item['harga_satuan_sen'] * $item['kuantitas']) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <p class="subtotal-panel-keranjang">
                    Subtotal <strong><?= formatHargaKeranjang($ringkasanKeranjang['total_sen']) ?></strong>
                </p>
                <a href="?r=keranjang" class="tautan-checkout">Lihat keranjang</a>
            <?php endif; ?>
        </aside>
    </div>
    <?php
}
