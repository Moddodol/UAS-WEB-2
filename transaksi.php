<?php
require_once __DIR__ . '/config/app.php';
Auth::requireLogin();

$pageTitle = 'Transaksi & Pembayaran';
$transaksiModel = new TransaksiModel();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_or_abort('transaksi.php');
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'update') {
        $id = (int)($_POST['id'] ?? 0);
        if ($transaksiModel->updateTransaksi($id, $_POST)) {
            set_flash('success', 'Data transaksi berhasil diperbarui.');
        } else {
            set_flash('danger', $transaksiModel->getFirstError() ?: 'Gagal memperbarui transaksi.');
        }
        redirect('transaksi.php');
    }

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($transaksiModel->deleteById($id)) {
            set_flash('success', 'Data transaksi berhasil dihapus.');
        } else {
            set_flash('danger', 'Gagal menghapus data transaksi.');
        }
        redirect('transaksi.php');
    }
}

$search = trim((string)($_GET['q'] ?? ''));
$filterStatus = trim((string)($_GET['status'] ?? ''));
$filterMetode = trim((string)($_GET['metode'] ?? ''));
$tglAwal = trim((string)($_GET['tgl_awal'] ?? ''));
$tglAkhir = trim((string)($_GET['tgl_akhir'] ?? ''));

$editId = (int)($_GET['edit'] ?? 0);
$editItem = $editId > 0 ? $transaksiModel->getDetailForReceipt($editId) : null;

$transaksiList = $transaksiModel->getAllFiltered($search, $filterStatus, $filterMetode, $tglAwal, $tglAkhir);

include __DIR__ . '/includes/header.php';
?>

<?php if ($editItem): ?>
    <div class="card mb-4 border-warning">
        <div class="card-header d-flex justify-content-between align-items-center bg-warning-subtle">
            <div>
                <h2 class="h6 fw-bold mb-0">Ubah Transaksi <?= e($editItem['kode_transaksi']) ?></h2>
                <div class="x-small text-muted">No. Pesanan: <?= e($editItem['nomor_pesanan']) ?> &bull; Subtotal: <?= e(rupiah($editItem['subtotal'])) ?></div>
            </div>
            <a href="<?= e(base_url('transaksi.php')) ?>" class="btn btn-sm btn-outline-secondary">Batal</a>
        </div>
        <div class="card-body">
            <form
                method="POST"
                action="<?= e(base_url('transaksi.php')) ?>"
                class="row g-3"
                id="kalkulatorTransaksi"
                data-subtotal="<?= (float)$editItem['subtotal'] ?>"
                data-pajak-persen="<?= (float)$editItem['persen_pajak'] ?>"
            >
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="id" value="<?= (int)$editItem['id'] ?>">

                <div class="col-12 col-md-2">
                    <label class="form-label small fw-semibold">Diskon (Rp)</label>
                    <input type="number" name="diskon" data-calc="diskon" class="form-control form-control-sm tabular-nums" min="0" step="500" value="<?= (int)$editItem['diskon'] ?>">
                </div>

                <div class="col-12 col-md-2">
                    <label class="form-label small fw-semibold">Metode</label>
                    <select name="metode_pembayaran" data-calc="metode" class="form-select form-select-sm">
                        <option value="Tunai" <?= $editItem['metode_pembayaran'] === 'Tunai' ? 'selected' : '' ?>>Tunai</option>
                        <option value="Non-Tunai" <?= $editItem['metode_pembayaran'] === 'Non-Tunai' ? 'selected' : '' ?>>Non-Tunai</option>
                    </select>
                </div>

                <div class="col-12 col-md-2">
                    <label class="form-label small fw-semibold">Status Pembayaran</label>
                    <select name="status_pembayaran" class="form-select form-select-sm">
                        <option value="Belum Lunas" <?= $editItem['status_pembayaran'] === 'Belum Lunas' ? 'selected' : '' ?>>Belum Lunas</option>
                        <option value="Lunas" <?= $editItem['status_pembayaran'] === 'Lunas' ? 'selected' : '' ?>>Lunas</option>
                        <option value="Dibatalkan" <?= $editItem['status_pembayaran'] === 'Dibatalkan' ? 'selected' : '' ?>>Dibatalkan</option>
                    </select>
                </div>

                <div class="col-12 col-md-2">
                    <label class="form-label small fw-semibold">Uang Bayar (Rp)</label>
                    <input type="number" name="uang_bayar" data-calc="uang-bayar" class="form-control form-control-sm tabular-nums" min="0" step="500" value="<?= (int)$editItem['uang_bayar'] ?>">
                </div>

                <div class="col-12 col-md-4">
                    <label class="form-label small fw-semibold">Keterangan</label>
                    <input type="text" name="keterangan_pembayaran" class="form-control form-control-sm" value="<?= e($editItem['keterangan_pembayaran'] ?? '') ?>" placeholder="Catatan metode / referensi...">
                </div>

                <div class="col-12">
                    <div class="bg-light rounded-3 p-2 px-3 d-flex flex-wrap justify-content-between align-items-center gap-3 small">
                        <div>Pajak (<?= (float)$editItem['persen_pajak'] ?>%): <strong class="tabular-nums" data-calc-out="pajak"><?= e(rupiah($editItem['pajak'])) ?></strong></div>
                        <div>Total Pembayaran: <strong class="text-primary tabular-nums" data-calc-out="total"><?= e(rupiah($editItem['total_bayar'])) ?></strong></div>
                        <div>Kembalian: <strong class="text-success tabular-nums" data-calc-out="kembalian"><?= e(rupiah($editItem['kembalian'])) ?></strong></div>
                        <button type="submit" class="btn btn-primary btn-sm">
                            <i class="bi bi-save me-1"></i> Simpan Perubahan Transaksi
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-header">
        <div class="d-flex flex-column flex-xl-row justify-content-between align-items-xl-center gap-3">
            <div>
                <h2 class="h6 fw-bold mb-0">Daftar Transaksi &amp; Pembayaran</h2>
                <div class="x-small text-muted">Menampilkan <?= count($transaksiList) ?> transaksi tercatat</div>
            </div>

            <form method="GET" action="<?= e(base_url('transaksi.php')) ?>" class="d-flex flex-wrap gap-2">
                <input type="text" name="q" class="form-control form-control-sm" style="width: 170px;" value="<?= e($search) ?>" placeholder="Kode / No. Pesanan...">
                <select name="status" class="form-select form-select-sm" style="width: auto;">
                    <option value="">Semua Status</option>
                    <option value="Belum Lunas" <?= $filterStatus === 'Belum Lunas' ? 'selected' : '' ?>>Belum Lunas</option>
                    <option value="Lunas" <?= $filterStatus === 'Lunas' ? 'selected' : '' ?>>Lunas</option>
                    <option value="Dibatalkan" <?= $filterStatus === 'Dibatalkan' ? 'selected' : '' ?>>Dibatalkan</option>
                </select>
                <select name="metode" class="form-select form-select-sm" style="width: auto;">
                    <option value="">Semua Metode</option>
                    <option value="Tunai" <?= $filterMetode === 'Tunai' ? 'selected' : '' ?>>Tunai</option>
                    <option value="Non-Tunai" <?= $filterMetode === 'Non-Tunai' ? 'selected' : '' ?>>Non-Tunai</option>
                </select>
                <input type="date" name="tgl_awal" class="form-control form-control-sm" style="width: auto;" value="<?= e($tglAwal) ?>" title="Tanggal Awal">
                <input type="date" name="tgl_akhir" class="form-control form-control-sm" style="width: auto;" value="<?= e($tglAkhir) ?>" title="Tanggal Akhir">
                <button type="submit" class="btn btn-sm btn-outline-primary">Filter</button>
                <?php if ($search !== '' || $filterStatus !== '' || $filterMetode !== '' || $tglAwal !== '' || $tglAkhir !== ''): ?>
                    <a href="<?= e(base_url('transaksi.php')) ?>" class="btn btn-sm btn-outline-secondary">Reset</a>
                <?php endif; ?>
            </form>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr class="small">
                    <th>Kode &amp; Pesanan</th>
                    <th>Pelanggan</th>
                    <th class="text-end">Subtotal</th>
                    <th class="text-end">Pajak (10%)</th>
                    <th class="text-end">Diskon</th>
                    <th class="text-end">Total Bayar</th>
                    <th>Metode &amp; Bayar</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($transaksiList)): ?>
                    <tr>
                        <td colspan="9" class="text-center text-muted py-4">Belum ada data transaksi.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($transaksiList as $t): ?>
                        <tr>
                            <td>
                                <div class="fw-bold small"><?= e($t['kode_transaksi']) ?></div>
                                <div class="x-small text-muted"><?= e($t['nomor_pesanan']) ?> &bull; <?= e(format_tanggal($t['tanggal_transaksi'])) ?></div>
                            </td>
                            <td>
                                <div class="small fw-semibold"><?= e($t['nama_pelanggan']) ?></div>
                                <div class="x-small text-muted">
                                    <?= $t['jenis_pesanan'] === 'dine_in' ? 'Meja: ' . e($t['nomor_meja'] ?: '-') : 'Take Away' ?>
                                </div>
                            </td>
                            <td class="text-end small tabular-nums"><?= e(rupiah($t['subtotal'])) ?></td>
                            <td class="text-end small tabular-nums"><?= e(rupiah($t['pajak'])) ?></td>
                            <td class="text-end small tabular-nums text-danger">
                                <?= (float)$t['diskon'] > 0 ? '-' . e(rupiah($t['diskon'])) : 'Rp 0' ?>
                            </td>
                            <td class="text-end fw-bold small tabular-nums"><?= e(rupiah($t['total_bayar'])) ?></td>
                            <td class="small">
                                <span class="badge bg-light text-dark border"><?= e($t['metode_pembayaran']) ?></span>
                                <?php if ($t['status_pembayaran'] === 'Lunas'): ?>
                                    <div class="x-small text-muted tabular-nums mt-1">
                                        Bayar: <?= e(rupiah($t['uang_bayar'])) ?><br>
                                        Kembali: <?= e(rupiah($t['kembalian'])) ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td><?= badge_status_pembayaran($t['status_pembayaran']) ?></td>
                            <td class="text-end text-nowrap">
                                <?php if ($t['status_pembayaran'] === 'Belum Lunas'): ?>
                                    <a href="<?= e(base_url('bayar.php?pesanan_id=' . (int)$t['pesanan_id'])) ?>" class="btn btn-sm btn-success" title="Proses Pembayaran">
                                        <i class="bi bi-cash"></i> Bayar
                                    </a>
                                <?php endif; ?>
                                <a href="<?= e(base_url('struk.php?id=' . (int)$t['id'])) ?>" class="btn btn-sm btn-outline-dark" title="Cetak Struk">
                                    <i class="bi bi-printer"></i>
                                </a>
                                <a href="<?= e(base_url('transaksi.php?edit=' . (int)$t['id'])) ?>" class="btn btn-sm btn-outline-warning" title="Ubah Transaksi">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <form method="POST" action="<?= e(base_url('transaksi.php')) ?>" class="d-inline" onsubmit="return confirm('Hapus transaksi <?= e($t['kode_transaksi']) ?>?')">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus Transaksi">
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
