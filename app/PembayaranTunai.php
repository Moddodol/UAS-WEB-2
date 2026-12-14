<?php
class PembayaranTunai extends MetodePembayaran
{
    public function getNamaMetode(): string
    {
        return 'Tunai';
    }

    public function prosesPembayaran(float $totalBayar, float $uangBayar, string $keterangan = ''): array
    {
        $totalBayar = max(0.0, round($totalBayar, 2));
        $uangBayar = max(0.0, round($uangBayar, 2));

        if ($uangBayar < $totalBayar) {
            return [
                'valid'   => false,
                'message' => 'Uang bayar tunai kurang dari total pembayaran (' . rupiah($totalBayar) . ').',
            ];
        }

        $kembalian = round($uangBayar - $totalBayar, 2);

        return [
            'valid'      => true,
            'metode'     => $this->getNamaMetode(),
            'uang_bayar' => $uangBayar,
            'kembalian'  => $kembalian,
            'keterangan' => trim($keterangan) !== '' ? trim($keterangan) : 'Pembayaran tunai di kasir',
        ];
    }
}
