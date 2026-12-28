<?php

declare(strict_types=1);

// Siapkan daftar, filter, dan isian formulir.
$kategoriMenuAdmin = ambilKategoriAdmin($conn, $outletId);
$daftarMenuAdmin = ambilMenuAdmin($conn, $outletId);
$labelFilterMenu = ['tersedia' => 'Tersedia', 'habis' => 'Habis', 'nonaktif' => 'Nonaktif'];
$filterMenu = $_GET['status'] ?? 'tersedia';
if (!is_string($filterMenu) || !isset($labelFilterMenu[$filterMenu])) {
    $filterMenu = 'tersedia';
}

$urlDaftarMenu = '?r=admin/menu' . ($filterMenu === 'tersedia' ? '' : '&status=' . $filterMenu);
$pesanMenuAdmin = $_SESSION['pesan_menu_admin'] ?? null;
unset($_SESSION['pesan_menu_admin']);
$tampilkanFormMenu = false;
$isianMenu = ['id' => '', 'kategori_id' => '', 'nama' => '', 'deskripsi' => '', 'harga' => '', 'diskon' => '0', 'aktif' => true, 'habis' => false, 'foto' => null, 'suhu_cepat' => ''];

// Proses kiriman sebelum menampilkan halaman.
if ($aksesAdmin['post'] && !$aksesAdmin['token_sah']) {
    http_response_code(403);
    $aksesAdmin['pesan'] = 'Permintaan tidak valid. Muat ulang halaman dan coba lagi.';
} elseif ($aksesAdmin['post']) {
    try {
        $aksi = $_POST['aksi'] ?? null;
        $inputId = $_POST['menu_id'] ?? '';
        $menuId = $inputId === '' ? null : bacaIdAdmin($inputId);
        if ($menuId === false) {
            throw new DomainException('ID menu tidak valid.');
        }

        if ($aksi === 'simpan_menu') {
            $tampilkanFormMenu = true;
            $isianMenu = [
                'id' => $menuId ?? '',
                'kategori_id' => bacaTeksFormAdmin($_POST, 'kategori_id'),
                'nama' => bacaTeksFormAdmin($_POST, 'nama'),
                'deskripsi' => bacaTeksFormAdmin($_POST, 'deskripsi'),
                'harga' => bacaTeksFormAdmin($_POST, 'harga'),
                'diskon' => $_POST['diskon_persen'] ?? '0',
                'aktif' => ($_POST['aktif'] ?? null) === '1',
                'habis' => ($_POST['habis'] ?? null) === '1',
                'foto' => $daftarMenuAdmin[$menuId]['foto'] ?? null,
                'suhu_cepat' => bacaTeksFormAdmin($_POST, 'suhu_cepat'),
            ];
        } elseif ($menuId !== null && isset($daftarMenuAdmin[$menuId])) {
            $tampilkanFormMenu = true;
            $isianMenu = $daftarMenuAdmin[$menuId];
        }

        $_SESSION['pesan_menu_admin'] = ubahDataMenuAdmin($conn, $outletId, $menuId, $isianMenu, $aksi, $_FILES['foto'] ?? null);
        header('Location: ' . $urlDaftarMenu, true, 303);
        exit;
    } catch (DomainException $kesalahan) {
        http_response_code(422);
        $aksesAdmin['pesan'] = $kesalahan->getMessage();
    }
} elseif (isset($_GET['edit'])) {
    $editId = bacaIdAdmin($_GET['edit']);
    if ($editId === false || !isset($daftarMenuAdmin[$editId])) {
        http_response_code(404);
        $aksesAdmin['pesan'] = 'Menu tidak ditemukan.';
    } else {
        $tampilkanFormMenu = true;
        $isianMenu = $daftarMenuAdmin[$editId];
    }
} else {
    $tampilkanFormMenu = ($_GET['tambah'] ?? null) === '1';
}

$menuTerfilter = array_filter($daftarMenuAdmin, static function (array $menu) use ($filterMenu): bool {
    return statusMenuAdmin($menu) === $filterMenu;
});
$urlDaftarMenuHtml = htmlspecialchars($urlDaftarMenu, ENT_QUOTES, 'UTF-8');

// Tampilan halaman.
?>
<?php $formMenuTerbuka = $tampilkanFormMenu && $kategoriMenuAdmin !== []; ?>
<p class="navigasi-kembali">
    <a class="tautan-kembali" href="<?= $formMenuTerbuka ? $urlDaftarMenuHtml : '?r=admin' ?>"><?= $formMenuTerbuka ? 'Kelola menu' : 'Dasbor admin' ?></a>
</p>
<h2 id="judul-form-menu" class="judul-kelola-admin"><?= $formMenuTerbuka ? ($isianMenu['id'] === '' ? 'Tambah menu' : 'Ubah menu') : 'Kelola menu' ?></h2>

<?php if ($pesanMenuAdmin !== null): ?>
    <p role="status"><?= htmlspecialchars($pesanMenuAdmin, ENT_QUOTES, 'UTF-8') ?></p>
<?php endif; ?>

<?php if ($formMenuTerbuka): ?>
    <section aria-labelledby="judul-form-menu">
        <form class="form-keranjang form-menu-admin" method="post" enctype="multipart/form-data" action="<?= $urlDaftarMenuHtml ?>">
            <input type="hidden" name="token" value="<?= $aksesAdmin['token'] ?>">
            <input type="hidden" name="menu_id" value="<?= $isianMenu['id'] ?>">
            <div class="susunan-form-menu-admin">
                <div class="kolom-form-menu-admin">
                    <fieldset class="bagian-form-menu-admin isian-keranjang">
                        <legend>Informasi menu</legend>
                        <label for="kategori-menu">Kategori</label>
                        <select id="kategori-menu" name="kategori_id" required>
                            <option value="">Pilih kategori</option>
                            <?php foreach ($kategoriMenuAdmin as $kategoriAdmin): ?>
                                <option value="<?= $kategoriAdmin['id'] ?>"<?= (string) $kategoriAdmin['id'] === (string) $isianMenu['kategori_id'] ? ' selected' : '' ?>>
                                    <?= htmlspecialchars($kategoriAdmin['nama'], ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <label for="nama-menu">Nama menu</label>
                        <input id="nama-menu" name="nama" maxlength="150" required
                            value="<?= htmlspecialchars($isianMenu['nama'], ENT_QUOTES, 'UTF-8') ?>">
                        <label for="deskripsi-menu">Deskripsi</label>
                        <textarea id="deskripsi-menu" name="deskripsi" rows="4" placeholder="Contoh: Kopi susu dengan gula aren"><?= htmlspecialchars($isianMenu['deskripsi'], ENT_QUOTES, 'UTF-8') ?></textarea>
                    </fieldset>

                    <fieldset class="bagian-form-menu-admin isian-keranjang">
                        <legend>Harga dan diskon</legend>
                        <div class="kolom-harga-form-menu">
                            <div class="isian-keranjang">
                                <label for="harga-menu">Harga normal (Rp)</label>
                                <input id="harga-menu" name="harga" inputmode="decimal" maxlength="13" required
                                    aria-describedby="petunjuk-harga-menu" value="<?= htmlspecialchars($isianMenu['harga'], ENT_QUOTES, 'UTF-8') ?>">
                                <small id="petunjuk-harga-menu">Tulis tanpa pemisah ribuan, misalnya 25000 atau 25000,50.</small>
                            </div>
                            <div class="isian-keranjang">
                                <label for="diskon-menu">Diskon (%)</label>
                                <input id="diskon-menu" name="diskon_persen" type="number" min="0" max="100" step="1"
                                    value="<?= htmlspecialchars(is_scalar($isianMenu['diskon']) ? (string) $isianMenu['diskon'] : '', ENT_QUOTES, 'UTF-8') ?>"
                                    aria-describedby="petunjuk-diskon-menu">
                                <small id="petunjuk-diskon-menu">Isi 0 atau kosongkan untuk harga normal. Diskon berlaku untuk harga dasar menu.</small>
                            </div>
                        </div>
                        <p class="pratinjau-harga-admin" hidden>Harga jual <strong><output id="harga-jual-menu" for="harga-menu diskon-menu"></output></strong></p>
                    </fieldset>
                </div>

                <div class="kolom-form-menu-admin">
                    <fieldset class="bagian-form-menu-admin isian-keranjang">
                        <legend>Foto</legend>
                        <?php tampilkanIsianFotoAdmin('foto-menu', 'Unggah foto menu', $isianMenu['foto']); ?>
                    </fieldset>

                    <fieldset class="bagian-form-menu-admin isian-keranjang">
                        <legend>Pilihan dan ketersediaan</legend>
                        <label for="suhu-cepat-menu">Pilihan suhu</label>
                        <select id="suhu-cepat-menu" name="suhu_cepat" aria-describedby="petunjuk-suhu-menu">
                            <option value=""><?= $isianMenu['id'] === '' ? 'Tanpa pilihan suhu' : 'Pertahankan pengaturan saat ini' ?></option>
                            <option value="hot_ice"<?= ($isianMenu['suhu_cepat'] ?? '') === 'hot_ice' ? ' selected' : '' ?>>Hot / Ice</option>
                            <?php if ($isianMenu['id'] !== ''): ?>
                                <option value="nonaktif"<?= ($isianMenu['suhu_cepat'] ?? '') === 'nonaktif' ? ' selected' : '' ?>>Nonaktifkan pilihan suhu</option>
                            <?php endif; ?>
                        </select>
                        <small id="petunjuk-suhu-menu">Jika Hot / Ice aktif, pelanggan memilih satu suhu saat memesan.</small>
                        <div class="status-form-menu-admin">
                            <label><input type="checkbox" name="aktif" value="1"<?= $isianMenu['aktif'] ? ' checked' : '' ?>> Tampilkan di katalog</label>
                            <label><input type="checkbox" name="habis" value="1"<?= $isianMenu['habis'] ? ' checked' : '' ?>> Tandai habis</label>
                        </div>
                    </fieldset>
                </div>
            </div>
            <div class="aksi-form-menu-admin">
                <a class="tautan-staf" href="<?= $urlDaftarMenuHtml ?>">Batal</a>
                <button type="submit" name="aksi" value="simpan_menu">Simpan menu</button>
            </div>
        </form>
        <?php if ($isianMenu['id'] !== '' && isset($daftarMenuAdmin[$isianMenu['id']])): ?>
            <p><a class="tautan-staf" href="?r=admin/opsi-menu&amp;menu=<?= $isianMenu['id'] ?><?= $filterMenu === 'tersedia' ? '' : '&amp;status=' . $filterMenu ?>">Kelola Varian dan Add-on</a></p>
            <form class="form-keranjang hapus-form-menu-admin" method="post" action="<?= $urlDaftarMenuHtml ?>">
                <input type="hidden" name="token" value="<?= $aksesAdmin['token'] ?>">
                <input type="hidden" name="menu_id" value="<?= $isianMenu['id'] ?>">
                <p id="petunjuk-hapus-menu">Menu yang sudah terhubung ke pesanan atau opsi dapat disembunyikan dengan menghapus centang Tampilkan di katalog.</p>
                <button type="submit" name="aksi" value="hapus_menu" aria-describedby="petunjuk-hapus-menu">Hapus menu ini</button>
            </form>
        <?php endif; ?>
    </section>
<?php else: ?>
    <?php if ($kategoriMenuAdmin === []): ?>
        <p><a href="?r=admin/kategori">Buat kategori</a> sebelum menambahkan menu.</p>
    <?php else: ?>
        <p><a class="tautan-checkout" href="<?= $urlDaftarMenuHtml ?>&amp;tambah=1">Tambah Menu</a></p>
    <?php endif; ?>

    <nav class="category-nav filter-menu-admin" aria-label="Filter status menu">
        <ul>
            <?php foreach ($labelFilterMenu as $status => $label): ?>
                <li><a href="?r=admin/menu<?= $status === 'tersedia' ? '' : '&amp;status=' . $status ?>"<?= $status === $filterMenu ? ' aria-current="page"' : '' ?>><?= $label ?></a></li>
            <?php endforeach; ?>
        </ul>
    </nav>

    <?php if ($menuTerfilter === []): ?>
        <p>Belum ada menu dengan status <?= strtolower($labelFilterMenu[$filterMenu]) ?>.</p>
    <?php else: ?>
        <div class="grid-koleksi-admin">
            <?php foreach ($menuTerfilter as $menuAdmin): ?>
                <article class="menu-card baris-menu-admin">
                    <?php if ($menuAdmin['foto'] !== null && $menuAdmin['foto'] !== ''): ?>
                        <img class="foto-koleksi-admin" src="./<?= htmlspecialchars($menuAdmin['foto'], ENT_QUOTES, 'UTF-8') ?>" alt="" loading="lazy">
                    <?php endif; ?>
                    <div>
                        <h3><?= htmlspecialchars($menuAdmin['nama'], ENT_QUOTES, 'UTF-8') ?></h3>
                        <p><?= htmlspecialchars($kategoriMenuAdmin[$menuAdmin['kategori_id']]['nama'] ?? '', ENT_QUOTES, 'UTF-8') ?></p>
                        <p>
                            <?php if ($menuAdmin['diskon'] > 0): ?>
                                <del><?= formatHargaMenu($menuAdmin['harga']) ?></del>
                                <span> &middot; Diskon <?= $menuAdmin['diskon'] ?>%</span>
                            <?php endif; ?>
                            <strong class="menu-price"><?= formatHargaMenu(hargaMenuSetelahDiskon($menuAdmin['harga'], $menuAdmin['diskon'])) ?></strong>
                        </p>
                    </div>
                    <a href="<?= $urlDaftarMenuHtml ?>&amp;edit=<?= $menuAdmin['id'] ?>"
                        aria-label="Ubah <?= htmlspecialchars($menuAdmin['nama'], ENT_QUOTES, 'UTF-8') ?>">Ubah</a>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
<?php endif; ?>

<?php

// Fungsi MySQL untuk membaca dan mengubah menu.
function ubahDataMenuAdmin(mysqli $conn, int $outletId, ?int $menuId, array $isian, mixed $aksi, mixed $unggahan): string
{
    $fotoBaru = $aksi === 'simpan_menu' ? simpanUnggahanFotoAdmin($unggahan) : null;
    try {
        return jalankanPerubahanDenganKunciOutlet($conn, $outletId, function () use ($conn, $outletId, $menuId, $isian, $aksi, $fotoBaru): string {
            if ($aksi === 'simpan_menu') {
                $id = simpanMenuAdmin($conn, $outletId, $menuId, $isian, $fotoBaru);
                aturSuhuCepatAdmin($conn, $outletId, $id, $isian['suhu_cepat']);
                return $menuId === null ? 'Menu ditambahkan.' : 'Menu diperbarui.';
            }
            if ($aksi === 'hapus_menu' && $menuId !== null) {
                hapusMenuAdmin($conn, $outletId, $menuId);
                return 'Menu dihapus.';
            }
            throw new DomainException('Tindakan menu tidak valid.');
        });
    } catch (Throwable $kesalahan) {
        hapusUnggahanFotoAdmin($fotoBaru);
        throw $kesalahan;
    }
}

function simpanMenuAdmin(mysqli $conn, int $outletId, ?int $menuId, array $isian, ?string $fotoBaru): int
{
    $kategoriId = bacaIdAdmin($isian['kategori_id']);
    $nama = trim($isian['nama']);
    $deskripsi = trim($isian['deskripsi']);
    $harga = bacaHargaAdmin($isian['harga']);
    $inputDiskon = $isian['diskon'] ?? '0';
    $diskon = $inputDiskon === '' ? 0 : filter_var($inputDiskon, FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 0, 'max_range' => 100],
    ]);
    if ($diskon === false) {
        throw new DomainException('Diskon harus berupa bilangan bulat dari 0 hingga 100.');
    }
    $aktif = (int) $isian['aktif'];
    $habis = (int) $isian['habis'];

    if (!in_array($isian['suhu_cepat'], ['', 'hot_ice', 'nonaktif'], true)) {
        throw new DomainException('Pilihan suhu tidak valid.');
    }

    if ($kategoriId === false) {
        throw new DomainException('Pilih kategori yang tersedia.');
    }
    if ($nama === '' || mb_strlen($nama, 'UTF-8') > 150) {
        throw new DomainException('Nama menu wajib diisi, maksimal 150 karakter.');
    }
    if (strlen($deskripsi) > 65535) {
        throw new DomainException('Deskripsi menu terlalu panjang.');
    }

    // Kunci kategori agar tidak terhapus selama perubahan menu.
    $stmt = mysqli_prepare($conn, 'SELECT kategori_id FROM kategori WHERE kategori_id = ? AND outlet_id = ? AND dihapus_pada IS NULL FOR UPDATE');
    mysqli_stmt_bind_param($stmt, 'ii', $kategoriId, $outletId);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_store_result($stmt);
    $kategoriAda = mysqli_stmt_num_rows($stmt) === 1;
    mysqli_stmt_close($stmt);
    if (!$kategoriAda) {
        throw new DomainException('Pilih kategori yang tersedia.');
    }

    if ($menuId === null) {
        $sql = 'INSERT INTO menu (kategori_id, nama_menu, deskripsi, harga, diskon_persen, is_aktif, is_habis, jalur_foto)
                SELECT kategori_id, ?, ?, ?, ?, ?, ?, ? FROM kategori WHERE kategori_id = ? AND outlet_id = ?';
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 'sssiiisii', $nama, $deskripsi, $harga, $diskon, $aktif, $habis, $fotoBaru, $kategoriId, $outletId);
    } else {
        if (!isset(ambilMenuAdmin($conn, $outletId)[$menuId])) {
            throw new DomainException('Menu tidak ditemukan.');
        }

        $sql = 'UPDATE menu m
                JOIN kategori asal ON asal.kategori_id = m.kategori_id AND asal.outlet_id = ?
                JOIN kategori tujuan ON tujuan.kategori_id = ? AND tujuan.outlet_id = asal.outlet_id
                SET m.kategori_id = tujuan.kategori_id, m.nama_menu = ?, m.deskripsi = ?, m.harga = ?, m.diskon_persen = ?,
                    m.is_aktif = ?, m.is_habis = ?, m.jalur_foto = COALESCE(?, m.jalur_foto)
                WHERE m.menu_id = ?';
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 'iisssiiisi', $outletId, $kategoriId, $nama, $deskripsi, $harga, $diskon, $aktif, $habis, $fotoBaru, $menuId);
    }

    try {
        mysqli_stmt_execute($stmt);
        // UPDATE tanpa perubahan juga menghasilkan nol baris.
        if ($menuId === null && mysqli_stmt_affected_rows($stmt) === 0) {
            throw new DomainException('Kategori tidak ditemukan.');
        }
        return $menuId ?? (int) mysqli_insert_id($conn);
    } finally {
        mysqli_stmt_close($stmt);
    }
}

function hapusMenuAdmin(mysqli $conn, int $outletId, int $menuId): void
{
    $stmt = mysqli_prepare($conn, 'DELETE m FROM menu m
        JOIN kategori k ON k.kategori_id = m.kategori_id
        WHERE k.outlet_id = ? AND k.dihapus_pada IS NULL AND m.menu_id = ?');
    mysqli_stmt_bind_param($stmt, 'ii', $outletId, $menuId);

    try {
        mysqli_stmt_execute($stmt);
        if (mysqli_stmt_affected_rows($stmt) === 0) {
            throw new DomainException('Menu tidak ditemukan.');
        }
    } catch (mysqli_sql_exception $kesalahan) {
        if ($kesalahan->getCode() === 1451) {
            throw new DomainException('Menu masih terhubung ke pesanan atau opsi. Nonaktifkan menu untuk menyembunyikannya.');
        }
        throw $kesalahan;
    } finally {
        mysqli_stmt_close($stmt);
    }
}

function aturSuhuCepatAdmin(mysqli $conn, int $outletId, int $menuId, string $mode): void
{
    if ($mode === '') {
        return;
    }

    $data = ambilOpsiMenuAdmin($conn, $outletId, $menuId);
    $grupSuhu = array_filter($data['grup'], static fn (array $grup): bool => strcasecmp(trim($grup['nama']), 'Suhu') === 0);
    if (count($grupSuhu) > 1) {
        throw new DomainException('Pengaturan suhu ini perlu diubah dari halaman Varian dan Add-on.');
    }
    $grupId = array_key_first($grupSuhu);
    if ($grupId === null && $mode === 'nonaktif') {
        return;
    }

    $pilihanSuhu = [];
    foreach ($grupSuhu[$grupId]['pilihan'] ?? [] as $id => $pilihan) {
        $nama = strtolower(trim($pilihan['nama']));
        if (!in_array($nama, ['hot', 'ice'], true) || isset($pilihanSuhu[$nama])) {
            throw new DomainException('Pengaturan suhu ini perlu diubah dari halaman Varian dan Add-on.');
        }
        $pilihanSuhu[$nama] = $id;
    }

    if ($grupId === null) {
        simpanGrupOpsiAdmin($conn, $menuId, null, null, 'Suhu', []);
        $grupId = (int) mysqli_insert_id($conn);
    }

    if ($mode === 'hot_ice') {
        foreach (['Hot', 'Ice'] as $nama) {
            $id = $pilihanSuhu[strtolower($nama)] ?? null;
            $grup = $grupSuhu[$grupId] ?? ['min' => 0, 'pilihan' => []];
            $harga = (string) ($grup['pilihan'][$id]['harga'] ?? '0');
            simpanPilihanAdmin($conn, $grupId, $id, $grup, $nama, ['harga' => $harga, 'aktif' => true]);
        }
    }

    $batas = $mode === 'hot_ice' ? '1' : '0';
    $grupTerbaru = ambilOpsiMenuAdmin($conn, $outletId, $menuId)['grup'][$grupId];
    simpanGrupOpsiAdmin($conn, $menuId, $grupId, $grupTerbaru, 'Suhu', ['min' => $batas, 'maks' => $batas]);
}
