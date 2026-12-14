<?php
abstract class MetodePembayaran
{
    protected float $persenPajak;

    public function __construct(float $persenPajak = DEFAULT_PAJAK_PERSEN)
    {
        $this->persenPajak = max(0.0, $persenPajak);
    }

    public function getPersenPajak(): float
    {
        return $this->persenPajak;
    }

    public function hitungRingkasan(float $subtotal, float $diskon = 0.0): array
    {
        $subtotalBersih = max(0.0, round($subtotal, 2));
        $pajak = round($subtotalBersih * ($this->persenPajak / 100), 2);
        $diskonBersih = max(0.0, round($diskon, 2));
        $totalSebelumDiskon = $subtotalBersih + $pajak;

        if ($diskonBersih > $totalSebelumDiskon) {
            $diskonBersih = $totalSebelumDiskon;
        }

        $totalBayar = max(0.0, round($totalSebelumDiskon - $diskonBersih, 2));

        return [
            'subtotal'     => $subtotalBersih,
            'persen_pajak' => $this->persenPajak,
            'pajak'        => $pajak,
            'diskon'       => $diskonBersih,
            'total_bayar'  => $totalBayar,
        ];
    }

    public static function buat(string $metode, float $persenPajak = DEFAULT_PAJAK_PERSEN): self
    {
        if ($metode === 'Non-Tunai') {
            return new PembayaranNonTunai($persenPajak);
        }
        return new PembayaranTunai($persenPajak);
    }

    abstract public function getNamaMetode(): string;

    abstract public function prosesPembayaran(float $totalBayar, float $uangBayar, string $keterangan = ''): array;
}
