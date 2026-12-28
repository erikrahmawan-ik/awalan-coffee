<?php

declare(strict_types=1);

function ambilKategoriAdmin(mysqli $conn, int $outletId): array
{
    $sql = 'SELECT k.kategori_id, k.nama_kategori, k.urutan_tampil, k.jalur_foto, COUNT(m.menu_id)
            FROM kategori k
            LEFT JOIN menu m ON m.kategori_id = k.kategori_id
            WHERE k.outlet_id = ? AND k.dihapus_pada IS NULL
            GROUP BY k.kategori_id, k.nama_kategori, k.urutan_tampil, k.jalur_foto
            ORDER BY k.urutan_tampil, k.kategori_id';
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'i', $outletId);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_bind_result($stmt, $id, $nama, $urutan, $foto, $jumlahMenu);
    $daftar = [];

    while (mysqli_stmt_fetch($stmt)) {
        $daftar[(int) $id] = [
            'id' => (int) $id,
            'nama' => $nama,
            'urutan' => (int) $urutan,
            'foto' => $foto,
            'jumlah_menu' => (int) $jumlahMenu,
        ];
    }

    mysqli_stmt_close($stmt);
    return $daftar;
}

function ambilMenuAdmin(mysqli $conn, int $outletId): array
{
    $sql = 'SELECT m.menu_id, m.kategori_id, m.nama_menu, m.deskripsi, m.harga, m.diskon_persen, m.is_aktif, m.is_habis, m.jalur_foto
            FROM menu m
            JOIN kategori k ON k.kategori_id = m.kategori_id
            WHERE k.outlet_id = ? AND k.dihapus_pada IS NULL
            ORDER BY k.urutan_tampil, k.kategori_id, m.nama_menu, m.menu_id';
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'i', $outletId);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_bind_result($stmt, $id, $kategoriId, $nama, $deskripsi, $harga, $diskon, $aktif, $habis, $foto);
    $daftar = [];

    while (mysqli_stmt_fetch($stmt)) {
        $daftar[(int) $id] = [
            'id' => (int) $id,
            'kategori_id' => (int) $kategoriId,
            'nama' => $nama,
            'deskripsi' => $deskripsi,
            'harga' => $harga,
            'diskon' => (int) $diskon,
            'aktif' => (bool) $aktif,
            'habis' => (bool) $habis,
            'foto' => $foto,
        ];
    }

    mysqli_stmt_close($stmt);
    return $daftar;
}

function statusMenuAdmin(array $menu): string
{
    return !$menu['aktif'] ? 'nonaktif' : ($menu['habis'] ? 'habis' : 'tersedia');
}

function bacaTeksFormAdmin(array $input, string $kolom): string
{
    $nilai = $input[$kolom] ?? '';
    return is_string($nilai) ? $nilai : '';
}

function bacaIdAdmin(mixed $nilai): int|false
{
    return filter_var($nilai, FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1, 'max_range' => 4294967295],
    ]);
}

function bacaHargaAdmin(string $input): string
{
    $harga = str_replace(',', '.', trim($input));
    if (!preg_match('/\A[0-9]{1,10}(?:\.[0-9]{1,2})?\z/', $harga)) {
        throw new DomainException('Isi harga tanpa pemisah ribuan, dengan maksimal dua angka desimal.');
    }

    return $harga;
}

function jalankanPerubahanDenganKunciOutlet(mysqli $conn, int $outletId, callable $perubahan): string
{
    mysqli_begin_transaction($conn);
    try {
        // Gunakan kunci outlet yang sama dengan checkout agar perubahan data admin tidak menyela penyimpanan pesanan.
        $stmt = mysqli_prepare($conn, 'SELECT outlet_id FROM outlet WHERE outlet_id = ? FOR UPDATE');
        mysqli_stmt_bind_param($stmt, 'i', $outletId);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        $pesan = $perubahan();
        mysqli_commit($conn);
        return $pesan;
    } catch (Throwable $kesalahan) {
        mysqli_rollback($conn);
        throw $kesalahan;
    }
}

function simpanUnggahanFotoAdmin(mixed $unggahan): ?string
{
    if ($unggahan === null || (is_array($unggahan) && ($unggahan['error'] ?? null) === UPLOAD_ERR_NO_FILE)) {
        return null;
    }

    $tmp = is_array($unggahan) ? ($unggahan['tmp_name'] ?? null) : null;
    if (!is_string($tmp) || ($unggahan['error'] ?? null) !== UPLOAD_ERR_OK || !is_uploaded_file($tmp)) {
        throw new DomainException('Foto tidak bisa diunggah. Pilih gambar maksimal 2 MB.');
    }
    $ukuran = filesize($tmp);
    if ($ukuran === false || $ukuran > 2 * 1024 * 1024) {
        throw new DomainException('Ukuran foto maksimal 2 MB.');
    }
    $info = @getimagesize($tmp);
    if ($info === false || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)
        || $info[0] < 1 || $info[1] < 1 || $info[0] * $info[1] > 12000000) {
        throw new DomainException('Pilih gambar JPG, PNG, atau WebP dengan resolusi maksimal 12 megapiksel.');
    }
    if (!function_exists('imagecreatefromstring') || !function_exists('imagejpeg')) {
        throw new DomainException('Pengolahan foto belum diaktifkan di server.');
    }

    $isi = file_get_contents($tmp);
    $sumber = $isi === false ? false : @imagecreatefromstring($isi);
    if ($sumber === false) {
        throw new DomainException('Gambar tidak bisa dibaca. Pilih file lain.');
    }

    // Buat ulang gambar untuk menyimpan pikselnya saja, tanpa nama asli atau metadata unggahan.
    $skala = min(1, 1280 / max($info[0], $info[1]));
    $lebar = max(1, (int) round($info[0] * $skala));
    $tinggi = max(1, (int) round($info[1] * $skala));
    $gambar = imagecreatetruecolor($lebar, $tinggi);
    if ($gambar === false) {
        throw new DomainException('Gambar tidak bisa diproses.');
    }
    imagefill($gambar, 0, 0, imagecolorallocate($gambar, 255, 250, 242));
    imagecopyresampled($gambar, $sumber, 0, 0, 0, 0, $lebar, $tinggi, $info[0], $info[1]);

    $folder = dirname(__DIR__, 2) . '/public/assets/img/unggahan';
    if (!is_dir($folder) && !@mkdir($folder, 0755) && !is_dir($folder)) {
        throw new DomainException('Folder penyimpanan foto belum siap.');
    }
    $jalur = 'assets/img/unggahan/' . bin2hex(random_bytes(16)) . '.jpg';
    $tujuan = dirname(__DIR__, 2) . '/public/' . $jalur;
    if (!@imagejpeg($gambar, $tujuan, 86) || !is_file($tujuan) || filesize($tujuan) === 0) {
        hapusUnggahanFotoAdmin($jalur);
        throw new DomainException('Foto tidak bisa disimpan. Periksa izin folder penyimpanan.');
    }

    return $jalur;
}

function hapusUnggahanFotoAdmin(?string $jalur): void
{
    if ($jalur === null || !preg_match('~\Aassets/img/unggahan/[a-f0-9]{32}\.jpg\z~', $jalur)) {
        return;
    }

    $file = dirname(__DIR__, 2) . '/public/' . $jalur;
    if (is_file($file) && !@unlink($file)) {
        error_log('File unggahan admin yang tidak terpakai tidak bisa dibersihkan.');
    }
}

function tampilkanIsianFotoAdmin(string $id, string $label, ?string $foto): void
{
    ?>
    <label for="<?= $id ?>"><?= $label ?></label>
    <?php if ($foto !== null && $foto !== ''): ?>
        <img class="pratinjau-foto-admin" src="./<?= htmlspecialchars($foto, ENT_QUOTES, 'UTF-8') ?>" alt="">
    <?php endif; ?>
    <input id="<?= $id ?>" name="foto" type="file" accept="image/jpeg,image/png,image/webp" aria-describedby="<?= $id ?>-petunjuk">
    <small id="<?= $id ?>-petunjuk">JPG, PNG, atau WebP. Maksimal 2 MB.</small>
    <?php
}

// Fungsi MySQL untuk membaca dan menyimpan grup serta pilihannya.
function ambilOpsiMenuAdmin(mysqli $conn, int $outletId, int $menuId): ?array
{
    $sql = 'SELECT m.nama_menu, g.grup_opsi_id, g.nama_grup, g.pilihan_min, g.pilihan_maks,
                   p.pilihan_opsi_id, p.nama_pilihan, p.harga_tambahan, p.is_aktif
            FROM menu m
            JOIN kategori k ON k.kategori_id = m.kategori_id
            LEFT JOIN grup_opsi g ON g.menu_id = m.menu_id
            LEFT JOIN pilihan_opsi p ON p.grup_opsi_id = g.grup_opsi_id
            WHERE k.outlet_id = ? AND k.dihapus_pada IS NULL AND m.menu_id = ?
            ORDER BY g.grup_opsi_id, p.pilihan_opsi_id';
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'ii', $outletId, $menuId);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_bind_result($stmt, $namaMenu, $grupId, $namaGrup, $minimum, $maksimum, $pilihanId, $namaPilihan, $harga, $aktif);
    $data = null;

    while (mysqli_stmt_fetch($stmt)) {
        $data ??= ['nama' => $namaMenu, 'grup' => []];
        if ($grupId === null) {
            continue;
        }

        $data['grup'][$grupId] ??= [
            'nama' => $namaGrup, 'min' => (int) $minimum, 'maks' => (int) $maksimum, 'pilihan' => [],
        ];
        if ($pilihanId !== null) {
            $data['grup'][$grupId]['pilihan'][$pilihanId] = [
                'nama' => $namaPilihan, 'harga' => $harga, 'aktif' => (bool) $aktif,
            ];
        }
    }

    mysqli_stmt_close($stmt);
    return $data;
}

function simpanOpsiMenuAdmin(
    mysqli $conn, int $outletId, int $menuId, ?int $grupId, ?int $pilihanId, bool $formPilihan, array $isian
): string {
    return jalankanPerubahanDenganKunciOutlet($conn, $outletId, function () use ($conn, $outletId, $menuId, $grupId, $pilihanId, $formPilihan, $isian): string {
        // Muat ulang setelah kunci diperoleh untuk memeriksa relasi dan pilihan aktif terbaru.
        $data = ambilOpsiMenuAdmin($conn, $outletId, $menuId);
        if ($data === null || ($grupId !== null && !isset($data['grup'][$grupId]))) {
            throw new DomainException('Menu atau grup tidak ditemukan.');
        }

        $nama = trim($isian['nama']);
        if ($nama === '' || mb_strlen($nama, 'UTF-8') > 100) {
            throw new DomainException('Nama wajib diisi, maksimal 100 karakter.');
        }

        if ($formPilihan && $grupId !== null) {
            return simpanPilihanAdmin($conn, $grupId, $pilihanId, $data['grup'][$grupId], $nama, $isian);
        }

        return simpanGrupOpsiAdmin($conn, $menuId, $grupId, $data['grup'][$grupId] ?? null, $nama, $isian);
    });
}

function jumlahPilihanAktifAdmin(array $grup): int
{
    return count(array_filter($grup['pilihan'], static fn (array $pilihan): bool => $pilihan['aktif']));
}

function simpanGrupOpsiAdmin(mysqli $conn, int $menuId, ?int $grupId, ?array $grup, string $nama, array $isian): string
{
    if ($grupId === null) {
        $stmt = mysqli_prepare($conn, 'INSERT INTO grup_opsi (menu_id, nama_grup, pilihan_min, pilihan_maks) VALUES (?, ?, 0, 0)');
        mysqli_stmt_bind_param($stmt, 'is', $menuId, $nama);
    } else {
        $batas = ['options' => ['min_range' => 0, 'max_range' => 65535]];
        $minimum = filter_var($isian['min'], FILTER_VALIDATE_INT, $batas);
        $maksimum = filter_var($isian['maks'], FILTER_VALIDATE_INT, $batas);
        if ($minimum === false || $maksimum === false || $minimum > $maksimum) {
            throw new DomainException('Minimum dan maksimum harus antara 0 dan 65.535. Minimum tidak boleh melebihi maksimum.');
        }
        if ($minimum > jumlahPilihanAktifAdmin($grup)) {
            throw new DomainException('Tambahkan atau aktifkan pilihan sebelum menaikkan batas minimum.');
        }

        $stmt = mysqli_prepare($conn, 'UPDATE grup_opsi SET nama_grup = ?, pilihan_min = ?, pilihan_maks = ? WHERE grup_opsi_id = ? AND menu_id = ?');
        mysqli_stmt_bind_param($stmt, 'siiii', $nama, $minimum, $maksimum, $grupId, $menuId);
    }

    try {
        mysqli_stmt_execute($stmt);
    } finally {
        mysqli_stmt_close($stmt);
    }

    return $grupId === null ? 'Grup ditambahkan. Tambahkan pilihan lalu atur batas agar grup tampil di katalog.' : 'Grup diperbarui.';
}

function simpanPilihanAdmin(mysqli $conn, int $grupId, ?int $pilihanId, array $grup, string $nama, array $isian): string
{
    $harga = bacaHargaAdmin($isian['harga']);
    $aktif = (int) $isian['aktif'];
    if ($pilihanId === null) {
        $stmt = mysqli_prepare($conn, 'INSERT INTO pilihan_opsi (grup_opsi_id, nama_pilihan, harga_tambahan, is_aktif) VALUES (?, ?, ?, ?)');
        mysqli_stmt_bind_param($stmt, 'issi', $grupId, $nama, $harga, $aktif);
    } else {
        $pilihan = $grup['pilihan'][$pilihanId] ?? null;
        if ($pilihan === null) {
            throw new DomainException('Pilihan tidak ditemukan pada grup ini.');
        }
        if (!$aktif && $pilihan['aktif'] && jumlahPilihanAktifAdmin($grup) <= $grup['min']) {
            throw new DomainException('Aktifkan pilihan pengganti atau turunkan batas minimum terlebih dahulu.');
        }

        $stmt = mysqli_prepare($conn, 'UPDATE pilihan_opsi SET nama_pilihan = ?, harga_tambahan = ?, is_aktif = ? WHERE pilihan_opsi_id = ? AND grup_opsi_id = ?');
        mysqli_stmt_bind_param($stmt, 'ssiii', $nama, $harga, $aktif, $pilihanId, $grupId);
    }

    try {
        mysqli_stmt_execute($stmt);
    } finally {
        mysqli_stmt_close($stmt);
    }

    return $pilihanId === null ? 'Pilihan ditambahkan.' : 'Pilihan diperbarui.';
}
