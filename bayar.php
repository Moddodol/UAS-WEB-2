<?php
require_once __DIR__ . '/config/app.php';
Auth::requireLogin();

$pageTitle = 'Pembayaran Transaksi';
$pesananModel = new PesananModel();
$transaksiModel = new TransaksiModel();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_or_abort('transaksi.php');
    $pesananId = (int)($_POST['pesanan_id'] ?? 0);

    $result = $transaksiModel->processPaymentByPesananId($pesananId, Auth::id(), $_POST);
    if ($result['success']) {
        set_flash('success', $result['message']);
        redirect('struk.php?id=' . (int)$result['transaksi_id']);
    } else {
        set_flash('danger', $result['message']);
        redirect('bayar.php?pesanan_id=' . $pesananId);
    }
}

$pesananId = (int)($_GET['pesanan_id'] ?? 0);
$pesanan = $pesananId > 0 ? $pesananModel->getDetailWithItems($pesananId) : null;

if (!$pesanan) {
    set_flash('warning', 'Pilih pesanan yang ingin dibayar dari daftar berikut.');
    redirect('transaksi.php');
}

$subtotal = 0.0;
foreach ($pesanan['items'] as $item) {
    $subtotal += (float)$item['subtotal'];
}

$existingDiskon = (float)($pesanan['transaksi']['diskon'] ?? 0);
$existingMetode = (string)($pesanan['transaksi']['metode_pembayaran'] ?? 'Tunai');
$kalkulator = MetodePembayaran::buat($existingMetode, DEFAULT_PAJAK_PERSEN);
$ringkasan = $kalkulator->hitungRingkasan($subtotal, $existingDiskon);

include __DIR__ . '/includes/header.php';
?>

<div class="row g-4">
    <!-- Rincian Pesanan -->
    <div class="col-12 col-lg-6">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <div>
                    <h2 class="h6 fw-bold mb-0">Rincian Pesanan <?= e($pesanan['nomor_pesanan']) ?></h2>
                    <div class="x-small text-muted">
                        <?= e($pesanan['nama_pelanggan']) ?> &bull;
                        <?= $pesanan['jenis_pesanan'] === 'dine_in' ? 'Meja: ' . e($pesanan['nomor_meja'] ?: '-') : 'Take Away' ?>
                    </div>
                </div>
                <?= badge_status_pesanan($pesanan['status_pesanan']) ?>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead class="table-light">
                            <tr class="small">
                                <th>Menu</th>
                                <th class="text-end">Harga</th>
                                <th class="text-center">Qty</th>
                                <th class="text-end">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($pesanan['items'] as $item): ?>
                                <tr>
                                    <td class="small fw-semibold"><?= e($item['nama_menu_snapshot']) ?></td>
                                    <td class="text-end small tabular-nums"><?= e(rupiah($item['harga_satuan'])) ?></td>
                                    <td class="text-center small"><?= (int)$item['jumlah'] ?></td>
                                    <td class="text-end small fw-semibold tabular-nums"><?= e(rupiah($item['subtotal'])) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot class="table-light">
                            <tr>
                                <th colspan="3" class="text-end small">Total Subtotal Pesanan</th>
                                <th class="text-end tabular-nums"><?= e(rupiah($subtotal)) ?></th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Form Pembayaran Otomatis -->
    <div class="col-12 col-lg-6">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h2 class="h6 fw-bold mb-0">Proses Pembayaran Kasir</h2>
                <a href="<?= e(base_url('transaksi.php')) ?>" class="btn btn-sm btn-outline-secondary">Kembali</a>
            </div>
            <div class="card-body">
                <form
                    method="POST"
                    action="<?= e(base_url('bayar.php')) ?>"
                    id="kalkulatorTransaksi"
                    data-subtotal="<?= (float)$ringkasan['subtotal'] ?>"
                    data-pajak-persen="<?= (float)DEFAULT_PAJAK_PERSEN ?>"
                >
                    <?= csrf_field() ?>
                    <input type="hidden" name="pesanan_id" value="<?= (int)$pesanan['id'] ?>">

                    <div class="bg-light border rounded-3 p-3 mb-3">
                        <div class="d-flex justify-content-between small mb-1">
                            <span class="text-muted">Subtotal Pesanan</span>
                            <span class="fw-semibold tabular-nums"><?= e(rupiah($ringkasan['subtotal'])) ?></span>
                        </div>
                        <div class="d-flex justify-content-between small mb-2">
                            <span class="text-muted">Pajak Restoran (10%)</span>
                            <span class="fw-semibold tabular-nums" data-calc-out="pajak"><?= e(rupiah($ringkasan['pajak'])) ?></span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center small mb-2">
                            <label for="diskon" class="text-muted mb-0">Diskon (Rp)</label>
                            <input
                                type="number"
                                id="diskon"
                                name="diskon"
                                data-calc="diskon"
                                class="form-control form-control-sm text-end tabular-nums"
                                style="width: 150px;"
                                min="0"
                                step="500"
                                value="<?= (int)$ringkasan['diskon'] ?>"
                            >
                        </div>
                        <hr class="my-2">
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="fw-bold">Total Pembayaran</span>
                            <span class="fs-4 fw-bold text-primary tabular-nums" data-calc-out="total"><?= e(rupiah($ringkasan['total_bayar'])) ?></span>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-12 col-sm-6">
                            <label for="metode_pembayaran" class="form-label small fw-semibold">Metode Pembayaran</label>
                            <select class="form-select" id="metode_pembayaran" name="metode_pembayaran" data-calc="metode">
                                <option value="Tunai" <?= $existingMetode === 'Tunai' ? 'selected' : '' ?>>Tunai</option>
                                <option value="Non-Tunai" <?= $existingMetode === 'Non-Tunai' ? 'selected' : '' ?>>Non-Tunai (QRIS / Transfer / Kartu)</option>
                            </select>
                        </div>
                        <div class="col-12 col-sm-6">
                            <label for="keterangan_pembayaran" class="form-label small fw-semibold">Keterangan Metode</label>
                            <input type="text" class="form-control" id="keterangan_pembayaran" name="keterangan_pembayaran" placeholder="Misal: QRIS BCA / Tunai">
                        </div>
                    </div>

                    <div class="mb-2">
                        <label for="uang_bayar" class="form-label small fw-semibold">Uang Bayar Pelanggan (Rp)</label>
                        <input
                            type="number"
                            class="form-control form-control-lg tabular-nums fw-bold"
                            id="uang_bayar"
                            name="uang_bayar"
                            data-calc="uang-bayar"
                            min="0"
                            step="500"
                            value="<?= (int)$ringkasan['total_bayar'] ?>"
                            required
                        >
                        <div class="x-small text-muted mt-1" data-calc-out="hint"></div>
                    </div>

                    <div class="d-flex flex-wrap gap-2 mb-3">
                        <button type="button" class="btn btn-outline-secondary btn-sm" data-quick-cash="exact">Uang Pas</button>
                        <button type="button" class="btn btn-outline-secondary btn-sm" data-quick-cash="50000">Rp 50.000</button>
                        <button type="button" class="btn btn-outline-secondary btn-sm" data-quick-cash="100000">Rp 100.000</button>
                        <button type="button" class="btn btn-outline-secondary btn-sm" data-quick-cash="150000">Rp 150.000</button>
                        <button type="button" class="btn btn-outline-secondary btn-sm" data-quick-cash="200000">Rp 200.000</button>
                    </div>

                    <div class="alert alert-light border d-flex justify-content-between align-items-center mb-3">
                        <span class="fw-semibold">Kembalian</span>
                        <span class="fs-5 fw-bold tabular-nums text-success" data-calc-out="kembalian">Rp 0</span>
                    </div>

                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" id="selesaikan_pesanan" name="selesaikan_pesanan" value="1" checked>
                        <label class="form-check-label small" for="selesaikan_pesanan">
                            Ubah status pesanan menjadi <strong>Selesai (Completed)</strong> setelah lunas
                        </label>
                    </div>

                    <button type="submit" class="btn btn-success w-100 py-2 fw-semibold">
                        <i class="bi bi-check-circle me-1"></i> Selesaikan Pembayaran &amp; Cetak Struk
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
