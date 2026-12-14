<?php
require_once __DIR__ . '/config/app.php';
Auth::requireLogin();

$pageTitle = 'Kategori Menu';
$model = new KategoriModel();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_or_abort('kategori.php');
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'create') {
        if ($model->create($_POST)) {
            set_flash('success', 'Kategori menu baru berhasil ditambahkan.');
        } else {
            set_flash('danger', $model->getFirstError() ?: 'Gagal menambahkan kategori.');
        }
        redirect('kategori.php');
    }

    if ($action === 'update') {
        $id = (int)($_POST['id'] ?? 0);
        if ($model->update($id, $_POST)) {
            set_flash('success', 'Kategori menu berhasil diperbarui.');
        } else {
            set_flash('danger', $model->getFirstError() ?: 'Gagal memperbarui kategori.');
        }
        redirect('kategori.php');
    }

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($model->safeDelete($id)) {
            set_flash('success', 'Kategori menu berhasil dihapus.');
        } else {
            set_flash('danger', $model->getFirstError() ?: 'Gagal menghapus kategori.');
        }
        redirect('kategori.php');
    }
}

$search = trim((string)($_GET['q'] ?? ''));
$editId = (int)($_GET['edit'] ?? 0);
$editItem = $editId > 0 ? $model->findById($editId) : null;
$kategoriList = $model->getAllWithMenuCount($search);

include __DIR__ . '/includes/header.php';
?>

<div class="row g-4">
    <div class="col-12 col-lg-4">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h2 class="h6 fw-bold mb-0">
                    <?= $editItem ? 'Ubah Kategori Menu' : 'Tambah Kategori Baru' ?>
                </h2>
                <?php if ($editItem): ?>
                    <a href="<?= e(base_url('kategori.php')) ?>" class="btn btn-sm btn-outline-secondary">Batal</a>
                <?php endif; ?>
            </div>
            <div class="card-body">
                <form method="POST" action="<?= e(base_url('kategori.php')) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="<?= $editItem ? 'update' : 'create' ?>">
                    <?php if ($editItem): ?>
                        <input type="hidden" name="id" value="<?= (int)$editItem['id'] ?>">
                    <?php endif; ?>

                    <div class="mb-3">
                        <label for="nama_kategori" class="form-label small fw-semibold">
                            Nama Kategori <span class="text-danger">*</span>
                        </label>
                        <input
                            type="text"
                            class="form-control"
                            id="nama_kategori"
                            name="nama_kategori"
                            value="<?= e($editItem['nama_kategori'] ?? '') ?>"
                            placeholder="Contoh: Makanan, Minuman, Camilan"
                            maxlength="80"
                            required
                        >
                    </div>

                    <div class="mb-3">
                        <label for="deskripsi" class="form-label small fw-semibold">Deskripsi</label>
                        <textarea
                            class="form-control"
                            id="deskripsi"
                            name="deskripsi"
                            rows="3"
                            placeholder="Deskripsi singkat kategori..."
                        ><?= e($editItem['deskripsi'] ?? '') ?></textarea>
                    </div>

                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-save me-1"></i>
                        <?= $editItem ? 'Simpan Perubahan' : 'Tambah Kategori' ?>
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-8">
        <div class="card">
            <div class="card-header d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2">
                <div>
                    <h2 class="h6 fw-bold mb-0">Daftar Kategori Menu</h2>
                    <div class="x-small text-muted">Total: <?= count($kategoriList) ?> kategori</div>
                </div>
                <form method="GET" action="<?= e(base_url('kategori.php')) ?>" class="d-flex gap-2">
                    <input type="text" name="q" class="form-control form-control-sm" value="<?= e($search) ?>" placeholder="Cari kategori...">
                    <button type="submit" class="btn btn-sm btn-outline-primary">Cari</button>
                    <?php if ($search !== ''): ?>
                        <a href="<?= e(base_url('kategori.php')) ?>" class="btn btn-sm btn-outline-secondary">Reset</a>
                    <?php endif; ?>
                </form>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr class="small">
                            <th width="50">#</th>
                            <th>Nama Kategori</th>
                            <th>Deskripsi</th>
                            <th class="text-center">Jumlah Menu</th>
                            <th class="text-end" width="160">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($kategoriList)): ?>
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">Tidak ada data kategori.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($kategoriList as $idx => $kat): ?>
                                <tr>
                                    <td class="small text-muted"><?= $idx + 1 ?></td>
                                    <td class="fw-semibold small"><?= e($kat['nama_kategori']) ?></td>
                                    <td class="small text-muted"><?= e($kat['deskripsi'] ?: '-') ?></td>
                                    <td class="text-center">
                                        <span class="badge bg-light text-dark border"><?= (int)$kat['total_menu'] ?> menu</span>
                                    </td>
                                    <td class="text-end">
                                        <a href="<?= e(base_url('kategori.php?edit=' . (int)$kat['id'])) ?>" class="btn btn-sm btn-outline-warning">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <form method="POST" action="<?= e(base_url('kategori.php')) ?>" class="d-inline" onsubmit="return confirm('Yakin ingin menghapus kategori ini?')">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?= (int)$kat['id'] ?>">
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
