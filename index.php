<?php
require_once __DIR__ . '/config/app.php';
Auth::requireLogin();

$pageTitle = 'Dashboard';
$transaksiModel = new TransaksiModel();
$pesananModel = new PesananModel();
$menuModel = new MenuModel();

$stats = $transaksiModel->getDashboardStats();
$chart7Hari = $transaksiModel->getDailySalesLast7Days();
$pesananTerbaru = $pesananModel->getAllWithSummary('', '', '', 6);
$menuHabis = $menuModel->getAllFiltered('', 0, 'habis');

$maxChartTotal = 1.0;
foreach ($chart7Hari as $hari) {
    if ($hari['total'] > $maxChartTotal) {
        $maxChartTotal = $hari['total'];
    }
}

include __DIR__ . '/includes/header.php';
?>

<div class="row g-3 mb-4">
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="rn-stat-card h-100">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="text-muted small fw-semibold mb-1">Jumlah Menu</div>
                    <div class="fs-3 fw-bold tabular-nums"><?= (int)$stats['total_menu'] ?></div>
                    <div class="x-small text-success mt-1">
                        <i class="bi bi-check-circle me-1"></i><?= (int)$stats['menu_tersedia'] ?> menu tersedia
                    </div>
                </div>
                <div class="rn-stat-icon bg-warning bg-opacity-25 text-warning-emphasis">
                    <i class="bi bi-journal-richtext"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="rn-stat-card h-100">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="text-muted small fw-semibold mb-1">Jumlah Transaksi</div>
                    <div class="fs-3 fw-bold tabular-nums"><?= (int)$stats['total_transaksi'] ?></div>
                    <div class="x-small text-muted mt-1">
                        <i class="bi bi-receipt-cutoff me-1"></i><?= (int)$stats['transaksi_lunas'] ?> transaksi lunas
                    </div>
                </div>
                <div class="rn-stat-icon bg-primary bg-opacity-10 text-primary">
                    <i class="bi bi-credit-card-2-front"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="rn-stat-card h-100">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="text-muted small fw-semibold mb-1">Total Penjualan</div>
                    <div class="fs-4 fw-bold tabular-nums text-success"><?= e(rupiah($stats['total_penjualan'])) ?></div>
                    <div class="x-small text-muted mt-1">
                        Hari ini: <strong><?= e(rupiah($stats['penjualan_hari_ini'])) ?></strong>
                    </div>
                </div>
                <div class="rn-stat-icon bg-success bg-opacity-10 text-success">
                    <i class="bi bi-cash-stack"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="rn-stat-card h-100">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="text-muted small fw-semibold mb-1">Pesanan Hari Ini</div>
                    <div class="fs-3 fw-bold tabular-nums"><?= (int)$stats['pesanan_hari_ini'] ?></div>
                    <div class="x-small text-warning-emphasis mt-1">
                        <i class="bi bi-clock-history me-1"></i><?= (int)$stats['pesanan_aktif'] ?> pesanan belum selesai
                    </div>
                </div>
                <div class="rn-stat-icon bg-danger bg-opacity-10 text-danger">
                    <i class="bi bi-bag-check"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-12 col-lg-7">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <div>
                    <h2 class="h6 fw-bold mb-0">Pendapatan 7 Hari Terakhir</h2>
                    <div class="x-small text-muted">Berdasarkan transaksi berstatus Lunas</div>
                </div>
                <a href="<?= e(base_url('laporan.php')) ?>" class="btn btn-outline-primary btn-sm">
                    Lihat Laporan
                </a>
            </div>
            <div class="card-body">
                <div class="rn-chart-bars">
                    <?php foreach ($chart7Hari as $hari):
                        $heightPct = $hari['total'] > 0 ? max(8, (int)round(($hari['total'] / $maxChartTotal) * 100)) : 4;
                    ?>
                        <div class="rn-chart-col">
                            <div class="x-small text-muted fw-semibold mb-1 tabular-nums" title="<?= e(rupiah($hari['total'])) ?>">
                                <?= $hari['total'] > 0 ? e(number_format($hari['total'] / 1000, 0) . 'rb') : '0' ?>
                            </div>
                            <div
                                class="rn-chart-bar"
                                style="height: <?= $heightPct ?>%; <?= $hari['total'] <= 0 ? 'opacity: 0.25;' : '' ?>"
                                title="<?= e($hari['tanggal'] . ': ' . rupiah($hari['total']) . ' (' . $hari['jumlah'] . ' trx)') ?>"
                            ></div>
                            <div class="x-small text-muted mt-2"><?= e($hari['label']) ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-5">
        <div class="card mb-4">
            <div class="card-header">
                <h2 class="h6 fw-bold mb-0">Aksi Cepat Operasional</h2>
            </div>
            <div class="card-body">
                <div class="row g-2">
                    <div class="col-6">
                        <a href="<?= e(base_url('pemesanan.php')) ?>" class="btn btn-outline-primary w-100 py-2 text-start">
                            <i class="bi bi-cart-plus me-1"></i> Buat Pesanan
                        </a>
                    </div>
                    <div class="col-6">
                        <a href="<?= e(base_url('pesanan.php')) ?>" class="btn btn-outline-secondary w-100 py-2 text-start">
                            <i class="bi bi-list-check me-1"></i> Antrean Dapur
                        </a>
                    </div>
                    <div class="col-6">
                        <a href="<?= e(base_url('transaksi.php')) ?>" class="btn btn-outline-success w-100 py-2 text-start">
                            <i class="bi bi-cash-coin me-1"></i> Bayar Transaksi
                        </a>
                    </div>
                    <div class="col-6">
                        <a href="<?= e(base_url('menu.php')) ?>" class="btn btn-outline-dark w-100 py-2 text-start">
                            <i class="bi bi-plus-square me-1"></i> Kelola Menu
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h2 class="h6 fw-bold mb-0">Menu Stok Habis</h2>
                <span class="badge bg-danger rounded-pill"><?= count($menuHabis) ?></span>
            </div>
            <div class="card-body">
                <?php if (empty($menuHabis)): ?>
                    <div class="text-muted small mb-0">
                        <i class="bi bi-check2-circle text-success me-1"></i> Semua menu saat ini berstatus <strong>Tersedia</strong>.
                    </div>
                <?php else: ?>
                    <ul class="list-group list-group-flush">
                        <?php foreach (array_slice($menuHabis, 0, 5) as $mh): ?>
                            <li class="list-group-item px-0 d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="fw-semibold small"><?= e($mh['nama_menu']) ?></div>
                                    <div class="x-small text-muted"><?= e($mh['nama_kategori']) ?></div>
                                </div>
                                <a href="<?= e(base_url('menu.php?edit=' . (int)$mh['id'])) ?>" class="btn btn-sm btn-outline-warning">Ubah</a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-12">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <div>
                    <h2 class="h6 fw-bold mb-0">Pesanan Terbaru</h2>
                    <div class="x-small text-muted">Pantau status dapur dan pembayaran pelanggan secara cepat</div>
                </div>
                <a href="<?= e(base_url('pesanan.php')) ?>" class="btn btn-sm btn-outline-secondary">Semua Pesanan</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr class="small">
                            <th>No. Pesanan</th>
                            <th>Pelanggan / Meja</th>
                            <th>Waktu</th>
                            <th class="text-center">Item</th>
                            <th class="text-end">Total Bayar</th>
                            <th>Status Pesanan</th>
                            <th>Pembayaran</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($pesananTerbaru)): ?>
                            <tr>
                                <td colspan="8" class="text-center text-muted py-4">Belum ada data pesanan.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($pesananTerbaru as $p): ?>
                                <tr>
                                    <td class="fw-semibold small"><?= e($p['nomor_pesanan']) ?></td>
                                    <td>
                                        <div class="small fw-semibold"><?= e($p['nama_pelanggan']) ?></div>
                                        <div class="x-small text-muted">
                                            <?= $p['jenis_pesanan'] === 'dine_in' ? 'Meja: ' . e($p['nomor_meja'] ?: '-') : 'Take Away' ?>
                                        </div>
                                    </td>
                                    <td class="small text-muted"><?= e(format_tanggal($p['tanggal_pesanan'])) ?></td>
                                    <td class="text-center small"><?= (int)$p['total_item'] ?></td>
                                    <td class="text-end fw-semibold tabular-nums small">
                                        <?= e(rupiah($p['total_bayar'] ?? $p['subtotal_items'])) ?>
                                    </td>
                                    <td><?= badge_status_pesanan((string)$p['status_pesanan']) ?></td>
                                    <td><?= badge_status_pembayaran((string)($p['status_pembayaran'] ?? 'Belum Lunas')) ?></td>
                                    <td class="text-end">
                                        <?php if (($p['status_pembayaran'] ?? 'Belum Lunas') !== 'Lunas'): ?>
                                            <a href="<?= e(base_url('bayar.php?pesanan_id=' . (int)$p['id'])) ?>" class="btn btn-sm btn-success">
                                                <i class="bi bi-cash"></i> Bayar
                                            </a>
                                        <?php elseif (!empty($p['transaksi_id'])): ?>
                                            <a href="<?= e(base_url('struk.php?id=' . (int)$p['transaksi_id'])) ?>" class="btn btn-sm btn-outline-dark">
                                                <i class="bi bi-printer"></i> Struk
                                            </a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
