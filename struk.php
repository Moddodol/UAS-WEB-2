<?php
require_once __DIR__ . '/config/app.php';
Auth::requireLogin();

$transaksiId = (int)($_GET['id'] ?? 0);
$transaksiModel = new TransaksiModel();
$struk = $transaksiId > 0 ? $transaksiModel->getDetailForReceipt($transaksiId) : null;

if (!$struk) {
    set_flash('warning', 'Data struk transaksi tidak ditemukan.');
    redirect('transaksi.php');
}

$pageTitle = 'Cetak Struk ' . $struk['kode_transaksi'];
include __DIR__ . '/includes/header.php';
?>

<style>
.rn-receipt-box {
    max-width: 390px;
    margin: 0 auto;
    background: #ffffff;
    border: 1px solid #d6d3d1;
    border-radius: 12px;
    padding: 24px 20px;
    font-family: 'Courier New', Courier, monospace;
    font-size: 0.86rem;
    color: #111827;
}
.rn-receipt-divider {
    border-top: 1px dashed #9ca3af;
    margin: 10px 0;
}
@media print {
    .rn-receipt-box {
        border: none !important;
        box-shadow: none !important;
        max-width: 80mm !important;
        width: 100% !important;
        padding: 0 !important;
        margin: 0 auto !important;
    }
}
</style>

<div class="d-flex justify-content-center gap-2 mb-4 no-print">
    <button type="button" onclick="window.print()" class="btn btn-primary">
        <i class="bi bi-printer me-1"></i> Cetak Struk Sekarang
    </button>
    <a href="<?= e(base_url('transaksi.php')) ?>" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i> Kembali ke Transaksi
    </a>
    <a href="<?= e(base_url('pemesanan.php')) ?>" class="btn btn-outline-success">
        <i class="bi bi-plus-lg me-1"></i> Pesanan Baru
    </a>
</div>

<div class="rn-receipt-box shadow-sm">
    <div class="text-center mb-2">
        <div class="fw-bold fs-5"><?= e(strtoupper(APP_NAME)) ?></div>
        <div style="font-size: 0.78rem;"><?= e(APP_ADDRESS) ?></div>
        <div style="font-size: 0.78rem;">Telp: <?= e(APP_PHONE) ?></div>
    </div>

    <div class="rn-receipt-divider"></div>

    <div style="font-size: 0.8rem;">
        <div class="d-flex justify-content-between">
            <span>Kode Trx</span>
            <strong><?= e($struk['kode_transaksi']) ?></strong>
        </div>
        <div class="d-flex justify-content-between">
            <span>No. Pesanan</span>
            <span><?= e($struk['nomor_pesanan']) ?></span>
        </div>
        <div class="d-flex justify-content-between">
            <span>Tanggal</span>
            <span><?= e(format_tanggal($struk['tanggal_transaksi'])) ?></span>
        </div>
        <div class="d-flex justify-content-between">
            <span>Kasir</span>
            <span><?= e($struk['nama_kasir']) ?></span>
        </div>
        <div class="d-flex justify-content-between">
            <span>Pelanggan</span>
            <span><?= e($struk['nama_pelanggan']) ?></span>
        </div>
        <div class="d-flex justify-content-between">
            <span>Layanan</span>
            <span>
                <?= $struk['jenis_pesanan'] === 'dine_in' ? 'Dine-In (' . e($struk['nomor_meja'] ?: '-') . ')' : 'Take Away' ?>
            </span>
        </div>
    </div>

    <div class="rn-receipt-divider"></div>

    <div>
        <?php foreach ($struk['items'] as $item): ?>
            <div class="mb-2">
                <div class="fw-bold"><?= e($item['nama_menu_snapshot']) ?></div>
                <div class="d-flex justify-content-between">
                    <span><?= (int)$item['jumlah'] ?> x <?= e(rupiah($item['harga_satuan'])) ?></span>
                    <span><?= e(rupiah($item['subtotal'])) ?></span>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="rn-receipt-divider"></div>

    <div>
        <div class="d-flex justify-content-between">
            <span>Subtotal</span>
            <span><?= e(rupiah($struk['subtotal'])) ?></span>
        </div>
        <div class="d-flex justify-content-between">
            <span>Pajak (<?= (float)$struk['persen_pajak'] ?>%)</span>
            <span><?= e(rupiah($struk['pajak'])) ?></span>
        </div>
        <div class="d-flex justify-content-between">
            <span>Diskon</span>
            <span>-<?= e(rupiah($struk['diskon'])) ?></span>
        </div>
        <div class="rn-receipt-divider"></div>
        <div class="d-flex justify-content-between fw-bold fs-6">
            <span>TOTAL BAYAR</span>
            <span><?= e(rupiah($struk['total_bayar'])) ?></span>
        </div>
        <div class="d-flex justify-content-between mt-1">
            <span>Metode</span>
            <span><?= e($struk['metode_pembayaran']) ?></span>
        </div>
        <?php if (!empty($struk['keterangan_pembayaran'])): ?>
            <div class="d-flex justify-content-between" style="font-size: 0.78rem;">
                <span>Keterangan</span>
                <span><?= e($struk['keterangan_pembayaran']) ?></span>
            </div>
        <?php endif; ?>
        <div class="d-flex justify-content-between">
            <span>Uang Bayar</span>
            <span><?= e(rupiah($struk['uang_bayar'])) ?></span>
        </div>
        <div class="d-flex justify-content-between fw-bold">
            <span>Kembalian</span>
            <span><?= e(rupiah($struk['kembalian'])) ?></span>
        </div>
        <div class="d-flex justify-content-between mt-1">
            <span>Status</span>
            <strong><?= e(strtoupper($struk['status_pembayaran'])) ?></strong>
        </div>
    </div>

    <div class="rn-receipt-divider"></div>

    <div class="text-center mt-2" style="font-size: 0.78rem;">
        <div class="fw-bold">TERIMA KASIH ATAS KUNJUNGAN ANDA</div>
        <div>Selamat menikmati hidangan Restoran Nusantara</div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
