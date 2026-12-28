<?php

declare(strict_types=1);

final class TagihanPesanan
{
    public function __construct(
        private readonly int $subtotalSen,
        private readonly int $pajakPersen,
    ) {
    }

    public function ringkasan(): array
    {
        // Bulatkan pajak ke sen terdekat dengan aritmetika bilangan bulat.
        $pajakSen = intdiv($this->subtotalSen, 100) * $this->pajakPersen
            + intdiv(($this->subtotalSen % 100) * $this->pajakPersen + 50, 100);

        return [
            'subtotal_sen' => $this->subtotalSen,
            'pajak_persen' => $this->pajakPersen,
            'pajak_sen' => $pajakSen,
            'total_sen' => $this->subtotalSen + $pajakSen,
        ];
    }
}