<?php
require_once __DIR__ . '/config/app.php';
Auth::requireLogin();

$transaksiModel = new TransaksiModel();

$tglAwal = trim((string)($_GET['tgl_awal'] ?? date('Y-m-01')));
$tglAkhir = trim((string)($_GET['tgl_akhir'] ?? date('Y-m-d')));
$filterMetode = trim((string)($_GET['metode'] ?? ''));
$filterStatus = trim((string)($_GET['status'] ?? 'Lunas'));

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tglAwal)) {
    $tglAwal = date('Y-m-01');
}
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tglAkhir)) {
    $tglAkhir = date('Y-m-d');
}
if ($tglAwal > $tglAkhir) {
    [$tglAwal, $tglAkhir] = [$tglAkhir, $tglAwal];
}
if (!in_array($filterStatus, ['', 'Lunas', 'Belum Lunas', 'Dibatalkan'], true)) {
    $filterStatus = 'Lunas';
}

$transaksiList = $transaksiModel->getAllFiltered('', $filterStatus, $filterMetode, $tglAwal, $tglAkhir);
$summary = $transaksiModel->getReportSummaryByPeriod($tglAwal, $tglAkhir, $filterMetode, $filterStatus);
$metodeBreakdown = $transaksiModel->getMethodBreakdownByPeriod($tglAwal, $tglAkhir);
$topMenus = $transaksiModel->getTopMenusByPeriod($tglAwal, $tglAkhir, 5);

if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $filename = 'laporan_penjualan_' . $tglAwal . '_sd_' . $tglAkhir . '.csv';
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');

    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, [
        'Kode Transaksi',
        'Nomor Pesanan',
        'Tanggal Transaksi',
        'Pelanggan',
        'Kasir',
        'Metode Pembayaran',
        'Status Pembayaran',
        'Subtotal',
        'Pajak',
        'Diskon',
        'Total Bayar',
        'Uang Bayar',
        'Kembalian',
    ]);

    foreach ($transaksiList as $row) {
        fputcsv($out, [
            $row['kode_transaksi'],
            $row['nomor_pesanan'],
            $row['tanggal_transaksi'],
            $row['nama_pelanggan'],
            $row['nama_kasir'],
            $row['metode_pembayaran'],
            $row['status_pembayaran'],
            (float)$row['subtotal'],
            (float)$row['pajak'],
            (float)$row['diskon'],
            (float)$row['total_bayar'],
            (float)$row['uang_bayar'],
            (float)$row['kembalian'],
        ]);
    }
    fclose($out);
    exit;
}

$pageTitle = 'Laporan Penjualan';
$exportParams = http_build_query([
    'tgl_awal' => $tglAwal,
    'tgl_akhir' => $tglAkhir,
    'metode' => $filterMetode,
    'status' => $filterStatus,
    'export' => 'csv',
]);

include __DIR__ . '/includes/header.php';
?>

<div class="card mb-4 no-print">
    <div class="card-body">
        <div class="d-flex flex-column flex-xl-row justify-content-between align-items-xl-end gap-3">
            <form method="GET" action="<?= e(base_url('laporan.php')) ?>" class="row g-2 flex-grow-1 align-items-end">
                <div class="col-6 col-md-3">
                    <label for="tgl_awal" class="form-label x-small fw-semibold mb-1">Dari Tanggal</label>
                    <input type="date" id="tgl_awal" name="tgl_awal" class="form-control form-control-sm" value="<?= e($tglAwal) ?>" required>
                </div>
                <div class="col-6 col-md-3">
                    <label for="tgl_akhir" class="form-label x-small fw-semibold mb-1">Sampai Tanggal</label>
                    <input type="date" id="tgl_akhir" name="tgl_akhir" class="form-control form-control-sm" value="<?= e($tglAkhir) ?>" required>
                </div>
                <div class="col-6 col-md-2">
                    <label for="metode" class="form-label x-small fw-semibold mb-1">Metode</label>
                    <select id="metode" name="metode" class="form-select form-select-sm">
                        <option value="">Semua Metode</option>
                        <option value="Tunai" <?= $filterMetode === 'Tunai' ? 'selected' : '' ?>>Tunai</option>
                        <option value="Non-Tunai" <?= $filterMetode === 'Non-Tunai' ? 'selected' : '' ?>>Non-Tunai</option>
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label for="status" class="form-label x-small fw-semibold mb-1">Status Bayar</label>
                    <select id="status" name="status" class="form-select form-select-sm">
                        <option value="Lunas" <?= $filterStatus === 'Lunas' ? 'selected' : '' ?>>Lunas</option>
                        <option value="" <?= $filterStatus === '' ? 'selected' : '' ?>>Semua Status</option>
                        <option value="Belum Lunas" <?= $filterStatus === 'Belum Lunas' ? 'selected' : '' ?>>Belum Lunas</option>
                        <option value="Dibatalkan" <?= $filterStatus === 'Dibatalkan' ? 'selected' : '' ?>>Dibatalkan</option>
                    </select>
                </div>
                <div class="col-12 col-md-2">
                    <button type="submit" class="btn btn-primary btn-sm w-100">
                        <i class="bi bi-funnel me-1"></i> Tampilkan
                    </button>
                </div>
            </form>

            <div class="d-flex flex-wrap gap-2">
                <a href="<?= e(base_url('laporan.php?tgl_awal=' . date('Y-m-d') . '&tgl_akhir=' . date('Y-m-d'))) ?>" class="btn btn-outline-secondary btn-sm">Hari Ini</a>
                <a href="<?= e(base_url('laporan.php?tgl_awal=' . date('Y-m-d', strtotime('-6 days')) . '&tgl_akhir=' . date('Y-m-d'))) ?>" class="btn btn-outline-secondary btn-sm">7 Hari</a>
                <a href="<?= e(base_url('laporan.php?' . $exportParams)) ?>" class="btn btn-success btn-sm">
                    <i class="bi bi-file-earmark-spreadsheet me-1"></i> Export CSV
                </a>
                <button type="button" onclick="window.print()" class="btn btn-dark btn-sm">
                    <i class="bi bi-printer me-1"></i> Cetak Laporan
                </button>
            </div>
        </div>
    </div>
</div>

<div class="d-none d-print-block text-center mb-4">
    <h2 class="h4 fw-bold mb-1"><?= e(APP_NAME) ?></h2>
    <div class="small"><?= e(APP_ADDRESS) ?> &bull; Telp: <?= e(APP_PHONE) ?></div>
    <hr>
    <h3 class="h5 fw-bold mb-0">LAPORAN PENJUALAN &amp; TRANSAKSI</h3>
    <div class="small">Periode: <?= e(format_tanggal($tglAwal, false)) ?> s/d <?= e(format_tanggal($tglAkhir, false)) ?></div>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-xl">
        <div class="rn-stat-card h-100">
            <div class="x-small text-muted fw-semibold">Jumlah Transaksi</div>
            <div class="fs-4 fw-bold tabular-nums mt-1"><?= (int)$summary['jumlah_transaksi'] ?></div>
        </div>
    </div>
    <div class="col-6 col-xl">
        <div class="rn-stat-card h-100">
            <div class="x-small text-muted fw-semibold">Total Subtotal</div>
            <div class="fs-5 fw-bold tabular-nums mt-1"><?= e(rupiah($summary['total_subtotal'])) ?></div>
        </div>
    </div>
    <div class="col-6 col-xl">
        <div class="rn-stat-card h-100">
            <div class="x-small text-muted fw-semibold">Total Pajak (10%)</div>
            <div class="fs-5 fw-bold tabular-nums mt-1"><?= e(rupiah($summary['total_pajak'])) ?></div>
        </div>
    </div>
    <div class="col-6 col-xl">
        <div class="rn-stat-card h-100">
            <div class="x-small text-muted fw-semibold">Total Diskon</div>
            <div class="fs-5 fw-bold tabular-nums text-danger mt-1"><?= e(rupiah($summary['total_diskon'])) ?></div>
        </div>
    </div>
    <div class="col-12 col-xl">
        <div class="rn-stat-card h-100 border-success">
            <div class="x-small text-muted fw-semibold">Total Penjualan Bersih</div>
            <div class="fs-4 fw-bold tabular-nums text-success mt-1"><?= e(rupiah($summary['total_penjualan'])) ?></div>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-12 col-lg-5">
        <div class="card h-100">
            <div class="card-header">
                <h2 class="h6 fw-bold mb-0">Rekap Metode Pembayaran (Lunas)</h2>
            </div>
            <div class="card-body">
                <?php if (empty($metodeBreakdown)): ?>
                    <div class="text-muted small">Belum ada transaksi lunas pada periode ini.</div>
                <?php else: ?>
                    <table class="table table-sm align-middle mb-0">
                        <thead class="table-light">
                            <tr class="small">
                                <th>Metode</th>
                                <th class="text-center">Jumlah</th>
                                <th class="text-end">Total Nominal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($metodeBreakdown as $mb): ?>
                                <tr class="small">
                                    <td class="fw-semibold"><?= e($mb['metode_pembayaran']) ?></td>
                                    <td class="text-center"><?= (int)$mb['jumlah'] ?>x</td>
                                    <td class="text-end fw-bold tabular-nums"><?= e(rupiah($mb['total'])) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-7">
        <div class="card h-100">
            <div class="card-header">
                <h2 class="h6 fw-bold mb-0">5 Menu Terlaris Periode Ini (Lunas)</h2>
            </div>
            <div class="card-body">
                <?php if (empty($topMenus)): ?>
                    <div class="text-muted small">Belum ada penjualan menu pada periode ini.</div>
                <?php else: ?>
                    <table class="table table-sm align-middle mb-0">
                        <thead class="table-light">
                            <tr class="small">
                                <th>Nama Menu</th>
                                <th class="text-center">Porsi Terjual</th>
                                <th class="text-end">Kontribusi Penjualan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($topMenus as $tm): ?>
                                <tr class="small">
                                    <td class="fw-semibold"><?= e($tm['nama_menu_snapshot']) ?></td>
                                    <td class="text-center"><span class="badge bg-warning text-dark"><?= (int)$tm['total_terjual'] ?> porsi</span></td>
                                    <td class="text-end fw-bold tabular-nums"><?= e(rupiah($tm['total_pendapatan'])) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <div>
            <h2 class="h6 fw-bold mb-0">Rincian Transaksi Periode</h2>
            <div class="x-small text-muted">
                <?= e(format_tanggal($tglAwal, false)) ?> s/d <?= e(format_tanggal($tglAkhir, false)) ?>
            </div>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr class="small">
                    <th>Tanggal</th>
                    <th>Kode Transaksi</th>
                    <th>No. Pesanan</th>
                    <th>Pelanggan</th>
                    <th>Metode</th>
                    <th>Status</th>
                    <th class="text-end">Subtotal</th>
                    <th class="text-end">Pajak</th>
                    <th class="text-end">Diskon</th>
                    <th class="text-end">Total Bayar</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($transaksiList)): ?>
                    <tr>
                        <td colspan="10" class="text-center text-muted py-4">Tidak ada transaksi pada periode yang dipilih.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($transaksiList as $row): ?>
                        <tr class="small">
                            <td><?= e(format_tanggal($row['tanggal_transaksi'])) ?></td>
                            <td class="fw-semibold">
                                <a href="<?= e(base_url('struk.php?id=' . (int)$row['id'])) ?>" class="text-decoration-none">
                                    <?= e($row['kode_transaksi']) ?>
                                </a>
                            </td>
                            <td><?= e($row['nomor_pesanan']) ?></td>
                            <td><?= e($row['nama_pelanggan']) ?></td>
                            <td><?= e($row['metode_pembayaran']) ?></td>
                            <td><?= badge_status_pembayaran($row['status_pembayaran']) ?></td>
                            <td class="text-end tabular-nums"><?= e(rupiah($row['subtotal'])) ?></td>
                            <td class="text-end tabular-nums"><?= e(rupiah($row['pajak'])) ?></td>
                            <td class="text-end tabular-nums"><?= e(rupiah($row['diskon'])) ?></td>
                            <td class="text-end fw-bold tabular-nums"><?= e(rupiah($row['total_bayar'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
