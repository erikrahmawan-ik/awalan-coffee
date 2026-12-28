<?php

declare(strict_types=1);

$akarProyek = dirname(__DIR__);
$rute = $_GET['r'] ?? null;

if ($rute === 'notifikasi-midtrans') {
    require $akarProyek . '/app/pelanggan/notifikasi_midtrans.php';
    exit;
}

$penanganAdmin = [
    'admin' => null,
    'admin/masuk' => null,
    'admin/keluar' => null,
    'admin/kategori' => 'kategori_admin.php',
    'admin/menu' => 'menu_admin.php',
    'admin/opsi-menu' => 'opsi_menu_admin.php',
    'admin/meja' => 'meja_admin.php',
    'admin/qr-meja' => 'qr_meja.php',
    'admin/laporan' => 'laporan_admin.php',
];

$ruteAdmin = is_string($rute) && array_key_exists($rute, $penanganAdmin) ? $rute : null;
$ruteKasir = in_array($rute, ['masuk', 'kasir/pesanan', 'kasir/antrean', 'kasir/detail', 'kasir/struk', 'keluar'], true) ? $rute : null;

$jalurAplikasi = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
// Tiap peran memakai cookie sendiri agar pergantian sesi staf tidak memutus peran lain.
session_name(match (true) {
    $ruteAdmin !== null => 'qr_ordering_admin_session',
    $ruteKasir !== null => 'qr_ordering_kasir_session',
    default => 'qr_ordering_session',
});
$https = $_SERVER['HTTPS'] ?? '';
session_start([
    'cookie_path' => $jalurAplikasi,
    'cookie_httponly' => true,
    'cookie_samesite' => 'Lax',
    'cookie_secure' => $https !== '' && strtolower($https) !== 'off',
    'use_strict_mode' => true,
]);

require $akarProyek . '/app/bersama/autentikasi_staf.php';
require $akarProyek . '/app/bersama/harga.php';
require $akarProyek . '/app/bersama/meja.php';
require $akarProyek . '/app/bersama/pesanan.php';
require $akarProyek . '/app/pelanggan/katalog.php';
require $akarProyek . '/app/pelanggan/keranjang.php';
require $akarProyek . '/app/pelanggan/checkout.php';

$conn = require $akarProyek . '/config/database.php';
$katalog = ambilKatalog($conn);
$outletId = $katalog['outlet_id'];

require $akarProyek . '/app/kasir/rute_kasir.php';
require $akarProyek . '/app/admin/rute_admin.php';
require $akarProyek . '/app/pelanggan/rute_pelanggan.php';
require $akarProyek . '/app/bersama/tampilan_halaman.php';
