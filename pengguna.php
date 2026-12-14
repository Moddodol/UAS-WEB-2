<?php
require_once __DIR__ . '/config/app.php';
Auth::requireAdmin();

$pageTitle = 'Kelola Pengguna (Admin & Staf)';
$model = new UserModel();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_or_abort('pengguna.php');
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'create') {
        if ($model->create($_POST)) {
            set_flash('success', 'Akun pengguna baru berhasil ditambahkan.');
        } else {
            set_flash('danger', $model->getFirstError() ?: 'Gagal menambahkan pengguna.');
        }
        redirect('pengguna.php');
    }

    if ($action === 'update') {
        $id = (int)($_POST['id'] ?? 0);
        if ($model->update($id, $_POST)) {
            set_flash('success', 'Data pengguna berhasil diperbarui.');
        } else {
            set_flash('danger', $model->getFirstError() ?: 'Gagal memperbarui pengguna.');
        }
        redirect('pengguna.php');
    }

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($model->safeDelete($id, Auth::id())) {
            set_flash('success', 'Akun pengguna berhasil dihapus.');
        } else {
            set_flash('danger', $model->getFirstError() ?: 'Gagal menghapus pengguna.');
        }
        redirect('pengguna.php');
    }
}

$editId = (int)($_GET['edit'] ?? 0);
$editItem = $editId > 0 ? $model->findById($editId) : null;
$users = $model->getAllSafe();

include __DIR__ . '/includes/header.php';
?>

<div class="row g-4">
    <div class="col-12 col-lg-4">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h2 class="h6 fw-bold mb-0"><?= $editItem ? 'Ubah Akun Staf' : 'Tambah Akun Baru' ?></h2>
                <?php if ($editItem): ?>
                    <a href="<?= e(base_url('pengguna.php')) ?>" class="btn btn-sm btn-outline-secondary">Batal</a>
                <?php endif; ?>
            </div>
            <div class="card-body">
                <form method="POST" action="<?= e(base_url('pengguna.php')) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="<?= $editItem ? 'update' : 'create' ?>">
                    <?php if ($editItem): ?>
                        <input type="hidden" name="id" value="<?= (int)$editItem['id'] ?>">
                    <?php endif; ?>

                    <div class="mb-3">
                        <label for="nama_lengkap" class="form-label small fw-semibold">Nama Lengkap <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="nama_lengkap" name="nama_lengkap" value="<?= e($editItem['nama_lengkap'] ?? '') ?>" required>
                    </div>

                    <div class="mb-3">
                        <label for="username" class="form-label small fw-semibold">Username <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="username" name="username" value="<?= e($editItem['username'] ?? '') ?>" required>
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label small fw-semibold">
                            Password <?= $editItem ? '<span class="text-muted fw-normal">(kosongkan jika tidak diubah)</span>' : '<span class="text-danger">*</span>' ?>
                        </label>
                        <input type="password" class="form-control" id="password" name="password" <?= $editItem ? '' : 'required' ?> minlength="6" placeholder="Minimal 6 karakter">
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label for="role" class="form-label small fw-semibold">Role</label>
                            <select class="form-select" id="role" name="role">
                                <option value="admin" <?= ($editItem['role'] ?? '') === 'admin' ? 'selected' : '' ?>>Admin</option>
                                <option value="kasir" <?= ($editItem['role'] ?? 'kasir') === 'kasir' ? 'selected' : '' ?>>Kasir</option>
                                <option value="staf" <?= ($editItem['role'] ?? '') === 'staf' ? 'selected' : '' ?>>Staf</option>
                            </select>
                        </div>
                        <div class="col-6">
                            <label for="status" class="form-label small fw-semibold">Status</label>
                            <select class="form-select" id="status" name="status">
                                <option value="aktif" <?= ($editItem['status'] ?? 'aktif') === 'aktif' ? 'selected' : '' ?>>Aktif</option>
                                <option value="nonaktif" <?= ($editItem['status'] ?? '') === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
                            </select>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-save me-1"></i> <?= $editItem ? 'Simpan Perubahan' : 'Tambah Pengguna' ?>
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-8">
        <div class="card">
            <div class="card-header">
                <h2 class="h6 fw-bold mb-0">Daftar Admin &amp; Staf Restoran</h2>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr class="small">
                            <th>Nama Lengkap</th>
                            <th>Username</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th>Login Terakhir</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $u): ?>
                            <tr>
                                <td class="fw-semibold small"><?= e($u['nama_lengkap']) ?></td>
                                <td class="small"><code><?= e($u['username']) ?></code></td>
                                <td><span class="badge bg-dark text-uppercase"><?= e($u['role']) ?></span></td>
                                <td>
                                    <?php if ($u['status'] === 'aktif'): ?>
                                        <span class="badge bg-success">Aktif</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Nonaktif</span>
                                    <?php endif; ?>
                                </td>
                                <td class="small text-muted"><?= e(format_tanggal($u['last_login'])) ?></td>
                                <td class="text-end">
                                    <a href="<?= e(base_url('pengguna.php?edit=' . (int)$u['id'])) ?>" class="btn btn-sm btn-outline-warning">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <?php if ((int)$u['id'] !== Auth::id()): ?>
                                        <form method="POST" action="<?= e(base_url('pengguna.php')) ?>" class="d-inline" onsubmit="return confirm('Yakin ingin menghapus akun <?= e($u['username']) ?>?')">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
