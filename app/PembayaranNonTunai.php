<?php
class PembayaranNonTunai extends MetodePembayaran
{
    public function getNamaMetode(): string
    {
        return 'Non-Tunai';
    }

    public function prosesPembayaran(float $totalBayar, float $uangBayar, string $keterangan = ''): array
    {
        $totalBayar = max(0.0, round($totalBayar, 2));
        $uangBayar = $uangBayar <= 0 ? $totalBayar : round($uangBayar, 2);

        if ($uangBayar < $totalBayar) {
            return [
                'valid'   => false,
                'message' => 'Nominal pembayaran non-tunai tidak boleh kurang dari total tagihan.',
            ];
        }

        $kembalian = round($uangBayar - $totalBayar, 2);

        return [
            'valid'      => true,
            'metode'     => $this->getNamaMetode(),
            'uang_bayar' => $uangBayar,
            'kembalian'  => $kembalian,
            'keterangan' => trim($keterangan) !== '' ? trim($keterangan) : 'Pembayaran Non-Tunai (QRIS / Transfer / Debit)',
        ];
    }
}
