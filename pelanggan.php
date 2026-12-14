<?php
require_once __DIR__ . '/config/app.php';
Auth::requireLogin();

$pageTitle = 'Data Pelanggan';
$model = new PelangganModel();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_or_abort('pelanggan.php');
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'create') {
        if ($model->create($_POST)) {
            set_flash('success', 'Data pelanggan berhasil ditambahkan.');
        } else {
            set_flash('danger', $model->getFirstError() ?: 'Gagal menambahkan pelanggan.');
        }
        redirect('pelanggan.php');
    }

    if ($action === 'update') {
        $id = (int)($_POST['id'] ?? 0);
        if ($model->update($id, $_POST)) {
            set_flash('success', 'Data pelanggan berhasil diperbarui.');
        } else {
            set_flash('danger', $model->getFirstError() ?: 'Gagal memperbarui pelanggan.');
        }
        redirect('pelanggan.php');
    }

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($model->deleteById($id)) {
            set_flash('success', 'Data pelanggan berhasil dihapus.');
        } else {
            set_flash('danger', 'Gagal menghapus data pelanggan.');
        }
        redirect('pelanggan.php');
    }
}

$search = trim((string)($_GET['q'] ?? ''));
$editId = (int)($_GET['edit'] ?? 0);
$editItem = $editId > 0 ? $model->findById($editId) : null;
$pelangganList = $model->getAllWithOrderStats($search);

include __DIR__ . '/includes/header.php';
?>

<div class="row g-4">
    <div class="col-12 col-lg-4">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h2 class="h6 fw-bold mb-0">
                    <?= $editItem ? 'Ubah Data Pelanggan' : 'Tambah Pelanggan Baru' ?>
                </h2>
                <?php if ($editItem): ?>
                    <a href="<?= e(base_url('pelanggan.php')) ?>" class="btn btn-sm btn-outline-secondary">Batal</a>
                <?php endif; ?>
            </div>
            <div class="card-body">
                <form method="POST" action="<?= e(base_url('pelanggan.php')) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="<?= $editItem ? 'update' : 'create' ?>">
                    <?php if ($editItem): ?>
                        <input type="hidden" name="id" value="<?= (int)$editItem['id'] ?>">
                    <?php endif; ?>

                    <div class="mb-3">
                        <label for="nama_pelanggan" class="form-label small fw-semibold">
                            Nama Pelanggan <span class="text-danger">*</span>
                        </label>
                        <input
                            type="text"
                            class="form-control"
                            id="nama_pelanggan"
                            name="nama_pelanggan"
                            value="<?= e($editItem['nama_pelanggan'] ?? '') ?>"
                            placeholder="Nama lengkap pelanggan"
                            maxlength="100"
                            required
                        >
                    </div>

                    <div class="mb-3">
                        <label for="no_hp" class="form-label small fw-semibold">No. HP / WhatsApp</label>
                        <input
                            type="text"
                            class="form-control"
                            id="no_hp"
                            name="no_hp"
                            value="<?= e($editItem['no_hp'] ?? '') ?>"
                            placeholder="08xxxxxxxxxx"
                            maxlength="25"
                        >
                    </div>

                    <div class="mb-3">
                        <label for="email" class="form-label small fw-semibold">Email</label>
                        <input
                            type="email"
                            class="form-control"
                            id="email"
                            name="email"
                            value="<?= e($editItem['email'] ?? '') ?>"
                            placeholder="pelanggan@email.com"
                            maxlength="100"
                        >
                    </div>

                    <div class="mb-3">
                        <label for="alamat" class="form-label small fw-semibold">Alamat</label>
                        <textarea class="form-control" id="alamat" name="alamat" rows="2" placeholder="Alamat pelanggan..."><?= e($editItem['alamat'] ?? '') ?></textarea>
                    </div>

                    <div class="mb-3">
                        <label for="catatan" class="form-label small fw-semibold">Catatan Preferensi</label>
                        <input
                            type="text"
                            class="form-control"
                            id="catatan"
                            name="catatan"
                            value="<?= e($editItem['catatan'] ?? '') ?>"
                            placeholder="Misal: Tidak pedas / Member VIP"
                            maxlength="255"
                        >
                    </div>

                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-save me-1"></i>
                        <?= $editItem ? 'Simpan Perubahan' : 'Tambah Pelanggan' ?>
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-8">
        <div class="card">
            <div class="card-header d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2">
                <div>
                    <h2 class="h6 fw-bold mb-0">Daftar Pelanggan Restoran</h2>
                    <div class="x-small text-muted">Total: <?= count($pelangganList) ?> pelanggan terdaftar</div>
                </div>
                <form method="GET" action="<?= e(base_url('pelanggan.php')) ?>" class="d-flex gap-2">
                    <input type="text" name="q" class="form-control form-control-sm" value="<?= e($search) ?>" placeholder="Cari nama / HP...">
                    <button type="submit" class="btn btn-sm btn-outline-primary">Cari</button>
                    <?php if ($search !== ''): ?>
                        <a href="<?= e(base_url('pelanggan.php')) ?>" class="btn btn-sm btn-outline-secondary">Reset</a>
                    <?php endif; ?>
                </form>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr class="small">
                            <th>Nama Pelanggan</th>
                            <th>Kontak</th>
                            <th>Alamat &amp; Catatan</th>
                            <th class="text-center">Pesanan</th>
                            <th class="text-end" width="130">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($pelangganList)): ?>
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">Belum ada data pelanggan.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($pelangganList as $pl): ?>
                                <tr>
                                    <td class="fw-semibold small"><?= e($pl['nama_pelanggan']) ?></td>
                                    <td class="small">
                                        <div><i class="bi bi-telephone me-1 text-muted"></i><?= e($pl['no_hp'] ?: '-') ?></div>
                                        <?php if (!empty($pl['email'])): ?>
                                            <div class="x-small text-muted"><?= e($pl['email']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="small">
                                        <div class="text-muted"><?= e($pl['alamat'] ?: '-') ?></div>
                                        <?php if (!empty($pl['catatan'])): ?>
                                            <span class="badge bg-warning-subtle text-dark border mt-1"><?= e($pl['catatan']) ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-light text-dark border"><?= (int)$pl['total_pesanan'] ?>x</span>
                                    </td>
                                    <td class="text-end">
                                        <a href="<?= e(base_url('pelanggan.php?edit=' . (int)$pl['id'])) ?>" class="btn btn-sm btn-outline-warning">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <form method="POST" action="<?= e(base_url('pelanggan.php')) ?>" class="d-inline" onsubmit="return confirm('Hapus data pelanggan ini? Riwayat pesanan tetap tersimpan sebagai Pelanggan Umum.')">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?= (int)$pl['id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger">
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
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
