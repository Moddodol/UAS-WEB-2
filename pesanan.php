<?php
require_once __DIR__ . '/config/app.php';
Auth::requireLogin();

$pageTitle = 'Status Pesanan';
$pesananModel = new PesananModel();
$pelangganModel = new PelangganModel();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_or_abort('pesanan.php');
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'update_status') {
        $id = (int)($_POST['id'] ?? 0);
        $status = (string)($_POST['status_pesanan'] ?? '');
        if ($pesananModel->updateStatus($id, $status)) {
            set_flash('success', 'Status pesanan berhasil diubah menjadi "' . $status . '".');
        } else {
            set_flash('danger', $pesananModel->getFirstError() ?: 'Gagal mengubah status pesanan.');
        }
        redirect('pesanan.php');
    }

    if ($action === 'update_header') {
        $id = (int)($_POST['id'] ?? 0);
        if ($pesananModel->updateOrderHeader($id, $_POST)) {
            set_flash('success', 'Informasi pesanan berhasil diperbarui.');
        } else {
            set_flash('danger', $pesananModel->getFirstError() ?: 'Gagal memperbarui pesanan.');
        }
        redirect('pesanan.php');
    }

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($pesananModel->deleteById($id)) {
            set_flash('success', 'Pesanan beserta rinciannya berhasil dihapus.');
        } else {
            set_flash('danger', 'Gagal menghapus pesanan.');
        }
        redirect('pesanan.php');
    }
}

$search = trim((string)($_GET['q'] ?? ''));
$filterStatus = trim((string)($_GET['status'] ?? ''));
$filterTanggal = trim((string)($_GET['tanggal'] ?? ''));

$detailId = (int)($_GET['detail'] ?? 0);
$editId = (int)($_GET['edit'] ?? 0);
$detailPesanan = $detailId > 0 ? $pesananModel->getDetailWithItems($detailId) : null;
$editPesanan = $editId > 0 ? $pesananModel->getDetailWithItems($editId) : null;

$pesananList = $pesananModel->getAllWithSummary($search, $filterStatus, $filterTanggal);
$pelangganList = $pelangganModel->findAll('nama_pelanggan ASC');

include __DIR__ . '/includes/header.php';
?>

<?php if ($detailPesanan): ?>
    <div class="card mb-4 border-primary">
        <div class="card-header d-flex justify-content-between align-items-center bg-light">
            <div>
                <h2 class="h6 fw-bold mb-0">Detail Pesanan <?= e($detailPesanan['nomor_pesanan']) ?></h2>
                <div class="x-small text-muted">
                    <?= e($detailPesanan['nama_pelanggan']) ?> &bull;
                    <?= e(label_jenis_pesanan($detailPesanan['jenis_pesanan'])) ?>
                    <?= !empty($detailPesanan['nomor_meja']) ? ' (' . e($detailPesanan['nomor_meja']) . ')' : '' ?>
                </div>
            </div>
            <a href="<?= e(base_url('pesanan.php')) ?>" class="btn btn-sm btn-outline-secondary">Tutup Detail</a>
        </div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-12 col-lg-8">
                    <table class="table table-sm table-bordered mb-0">
                        <thead class="table-light">
                            <tr class="small">
                                <th>Menu</th>
                                <th class="text-end">Harga</th>
                                <th class="text-center">Jumlah</th>
                                <th class="text-end">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($detailPesanan['items'] as $it): ?>
                                <tr class="small">
                                    <td><?= e($it['nama_menu_snapshot']) ?></td>
                                    <td class="text-end tabular-nums"><?= e(rupiah($it['harga_satuan'])) ?></td>
                                    <td class="text-center"><?= (int)$it['jumlah'] ?></td>
                                    <td class="text-end tabular-nums fw-semibold"><?= e(rupiah($it['subtotal'])) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <div class="col-12 col-lg-4">
                    <div class="bg-light rounded-3 p-3 h-100">
                        <div class="small mb-2"><strong>Status Pesanan:</strong> <?= badge_status_pesanan($detailPesanan['status_pesanan']) ?></div>
                        <div class="small mb-2"><strong>Dicatat Oleh:</strong> <?= e($detailPesanan['nama_staf']) ?></div>
                        <div class="small mb-2"><strong>Catatan:</strong> <?= e($detailPesanan['catatan'] ?: '-') ?></div>
                        <?php if ($detailPesanan['transaksi']): ?>
                            <hr class="my-2">
                            <div class="small mb-1"><strong>Total Tagihan:</strong> <?= e(rupiah($detailPesanan['transaksi']['total_bayar'])) ?></div>
                            <div class="small mb-2"><strong>Pembayaran:</strong> <?= badge_status_pembayaran($detailPesanan['transaksi']['status_pembayaran']) ?></div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php if ($editPesanan): ?>
    <div class="card mb-4 border-warning">
        <div class="card-header d-flex justify-content-between align-items-center bg-warning-subtle">
            <h2 class="h6 fw-bold mb-0">Ubah Informasi Pesanan <?= e($editPesanan['nomor_pesanan']) ?></h2>
            <a href="<?= e(base_url('pesanan.php')) ?>" class="btn btn-sm btn-outline-secondary">Batal</a>
        </div>
        <div class="card-body">
            <form method="POST" action="<?= e(base_url('pesanan.php')) ?>" class="row g-3">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="update_header">
                <input type="hidden" name="id" value="<?= (int)$editPesanan['id'] ?>">

                <div class="col-12 col-md-3">
                    <label class="form-label small fw-semibold">Pelanggan</label>
                    <select name="pelanggan_id" class="form-select form-select-sm">
                        <option value="">-- Pelanggan Umum --</option>
                        <?php foreach ($pelangganList as $pl): ?>
                            <option value="<?= (int)$pl['id'] ?>" <?= (int)($editPesanan['pelanggan_id'] ?? 0) === (int)$pl['id'] ? 'selected' : '' ?>>
                                <?= e($pl['nama_pelanggan']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12 col-md-2">
                    <label class="form-label small fw-semibold">Jenis Pesanan</label>
                    <select name="jenis_pesanan" id="jenisPesananSelect" class="form-select form-select-sm">
                        <option value="dine_in" <?= $editPesanan['jenis_pesanan'] === 'dine_in' ? 'selected' : '' ?>>Dine-In</option>
                        <option value="take_away" <?= $editPesanan['jenis_pesanan'] === 'take_away' ? 'selected' : '' ?>>Take Away</option>
                    </select>
                </div>
                <div class="col-12 col-md-2" id="nomorMejaGroup">
                    <label class="form-label small fw-semibold">Nomor Meja</label>
                    <input type="text" name="nomor_meja" id="nomorMejaInput" class="form-control form-control-sm" value="<?= e($editPesanan['nomor_meja'] ?? '') ?>">
                </div>
                <div class="col-12 col-md-2">
                    <label class="form-label small fw-semibold">Status Pesanan</label>
                    <select name="status_pesanan" class="form-select form-select-sm">
                        <?php foreach (PesananModel::STATUS_LIST as $st): ?>
                            <option value="<?= e($st) ?>" <?= $editPesanan['status_pesanan'] === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12 col-md-3">
                    <label class="form-label small fw-semibold">Catatan</label>
                    <input type="text" name="catatan" class="form-control form-control-sm" value="<?= e($editPesanan['catatan'] ?? '') ?>">
                </div>
                <div class="col-12 text-end">
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="bi bi-save me-1"></i> Simpan Perubahan Pesanan
                    </button>
                </div>
            </form>
        </div>
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-header">
        <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3">
            <div class="d-flex flex-wrap gap-1">
                <a href="<?= e(base_url('pesanan.php')) ?>" class="btn btn-sm <?= $filterStatus === '' ? 'btn-primary' : 'btn-outline-secondary' ?>">Semua</a>
                <?php foreach (PesananModel::STATUS_LIST as $st): ?>
                    <a href="<?= e(base_url('pesanan.php?status=' . urlencode($st))) ?>"
                       class="btn btn-sm <?= $filterStatus === $st ? 'btn-primary' : 'btn-outline-secondary' ?>">
                        <?= e($st) ?>
                    </a>
                <?php endforeach; ?>
            </div>

            <form method="GET" action="<?= e(base_url('pesanan.php')) ?>" class="d-flex flex-wrap gap-2">
                <input type="hidden" name="status" value="<?= e($filterStatus) ?>">
                <input type="text" name="q" class="form-control form-control-sm" style="width: 180px;" value="<?= e($search) ?>" placeholder="No. pesanan / meja / nama">
                <input type="date" name="tanggal" class="form-control form-control-sm" style="width: auto;" value="<?= e($filterTanggal) ?>">
                <button type="submit" class="btn btn-sm btn-outline-primary">Filter</button>
                <?php if ($search !== '' || $filterStatus !== '' || $filterTanggal !== ''): ?>
                    <a href="<?= e(base_url('pesanan.php')) ?>" class="btn btn-sm btn-outline-secondary">Reset</a>
                <?php endif; ?>
            </form>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr class="small">
                    <th>No. Pesanan</th>
                    <th>Pelanggan &amp; Meja</th>
                    <th>Waktu</th>
                    <th class="text-center">Qty</th>
                    <th class="text-end">Total</th>
                    <th>Ubah Status Pesanan</th>
                    <th>Pembayaran</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($pesananList)): ?>
                    <tr>
                        <td colspan="8" class="text-center text-muted py-4">Tidak ada pesanan yang cocok.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($pesananList as $p): ?>
                        <tr>
                            <td>
                                <a href="<?= e(base_url('pesanan.php?detail=' . (int)$p['id'])) ?>" class="fw-bold small text-decoration-none">
                                    <?= e($p['nomor_pesanan']) ?>
                                </a>
                                <div class="x-small text-muted"><?= e($p['nama_staf']) ?></div>
                            </td>
                            <td>
                                <div class="fw-semibold small"><?= e($p['nama_pelanggan']) ?></div>
                                <div class="x-small text-muted">
                                    <?= $p['jenis_pesanan'] === 'dine_in' ? 'Meja: ' . e($p['nomor_meja'] ?: '-') : 'Take Away' ?>
                                </div>
                            </td>
                            <td class="small text-muted"><?= e(format_tanggal($p['tanggal_pesanan'])) ?></td>
                            <td class="text-center small"><?= (int)$p['total_item'] ?></td>
                            <td class="text-end fw-semibold tabular-nums small">
                                <?= e(rupiah($p['total_bayar'] ?? $p['subtotal_items'])) ?>
                            </td>
                            <td>
                                <form method="POST" action="<?= e(base_url('pesanan.php')) ?>" class="d-flex align-items-center gap-1">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="update_status">
                                    <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                                    <select name="status_pesanan" class="form-select form-select-sm" style="min-width: 145px;" onchange="this.form.submit()">
                                        <?php foreach (PesananModel::STATUS_LIST as $st): ?>
                                            <option value="<?= e($st) ?>" <?= $p['status_pesanan'] === $st ? 'selected' : '' ?>>
                                                <?= e($st) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </form>
                            </td>
                            <td><?= badge_status_pembayaran((string)($p['status_pembayaran'] ?? 'Belum Lunas')) ?></td>
                            <td class="text-end text-nowrap">
                                <a href="<?= e(base_url('pesanan.php?detail=' . (int)$p['id'])) ?>" class="btn btn-sm btn-outline-secondary" title="Lihat Rincian">
                                    <i class="bi bi-eye"></i>
                                </a>
                                <a href="<?= e(base_url('pesanan.php?edit=' . (int)$p['id'])) ?>" class="btn btn-sm btn-outline-warning" title="Ubah Info Pesanan">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <?php if (($p['status_pembayaran'] ?? 'Belum Lunas') !== 'Lunas'): ?>
                                    <a href="<?= e(base_url('bayar.php?pesanan_id=' . (int)$p['id'])) ?>" class="btn btn-sm btn-success" title="Proses Pembayaran">
                                        <i class="bi bi-cash"></i>
                                    </a>
                                <?php elseif (!empty($p['transaksi_id'])): ?>
                                    <a href="<?= e(base_url('struk.php?id=' . (int)$p['transaksi_id'])) ?>" class="btn btn-sm btn-outline-dark" title="Cetak Struk">
                                        <i class="bi bi-printer"></i>
                                    </a>
                                <?php endif; ?>
                                <form method="POST" action="<?= e(base_url('pesanan.php')) ?>" class="d-inline" onsubmit="return confirm('Yakin ingin menghapus pesanan <?= e($p['nomor_pesanan']) ?>?')">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus Pesanan">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
