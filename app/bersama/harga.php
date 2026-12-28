<?php

declare(strict_types=1);

function formatHargaMenu(string $harga): string
{
    $jumlahDesimal = str_ends_with($harga, '.00') ? 0 : 2;
    return 'Rp' . number_format((float) $harga, $jumlahDesimal, ',', '.');
}

function hargaDalamSen(string $harga): int
{
    [$rupiah, $sen] = explode('.', $harga);
    return (int) $rupiah * 100 + (int) $sen;
}

function formatHargaKeranjang(int $sen): string
{
    return formatHargaMenu(nominalUntukDatabase($sen));
}

function nominalUntukDatabase(int $sen): string
{
    return sprintf('%d.%02d', intdiv($sen, 100), $sen % 100);
}

function hargaMenuSetelahDiskon(string $hargaNormal, int $diskonPersen): string
{
    $sen = hargaDalamSen($hargaNormal);
    $persenDibayar = 100 - $diskonPersen;

    // Bulatkan harga akhir ke sen terdekat tanpa perhitungan pecahan.
    $hargaAkhir = intdiv($sen, 100) * $persenDibayar
        + intdiv(($sen % 100) * $persenDibayar + 50, 100);

    return nominalUntukDatabase($hargaAkhir);
}
