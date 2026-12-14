<?php
require_once __DIR__ . '/config/app.php';
Auth::requireLogin();

$pageTitle = 'Data Menu';
$menuModel = new MenuModel();
$kategoriModel = new KategoriModel();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_or_abort('menu.php');
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'create') {
        $file = $_FILES['gambar'] ?? null;
        if ($menuModel->create($_POST, $file)) {
            set_flash('success', 'Menu baru berhasil ditambahkan ke katalog.');
        } else {
            set_flash('danger', $menuModel->getFirstError() ?: 'Gagal menambahkan menu.');
        }
        redirect('menu.php');
    }

    if ($action === 'update') {
        $id = (int)($_POST['id'] ?? 0);
        $file = $_FILES['gambar'] ?? null;
        $hapusGambar = isset($_POST['hapus_gambar']);
        if ($menuModel->update($id, $_POST, $file, $hapusGambar)) {
            set_flash('success', 'Data menu berhasil diperbarui.');
        } else {
            set_flash('danger', $menuModel->getFirstError() ?: 'Gagal memperbarui menu.');
        }
        redirect('menu.php');
    }

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($menuModel->deleteMenu($id)) {
            set_flash('success', 'Menu berhasil dihapus.');
        } else {
            set_flash('danger', $menuModel->getFirstError() ?: 'Gagal menghapus menu.');
        }
        redirect('menu.php');
    }
}

$search = trim((string)($_GET['q'] ?? ''));
$filterKategori = (int)($_GET['kategori'] ?? 0);
$filterStatus = trim((string)($_GET['status'] ?? ''));

$editId = (int)($_GET['edit'] ?? 0);
$editItem = $editId > 0 ? $menuModel->findById($editId) : null;

$kategoriList = $kategoriModel->findAll('nama_kategori ASC');
$menuList = $menuModel->getAllFiltered($search, $filterKategori, $filterStatus);

include __DIR__ . '/includes/header.php';
?>

<div class="row g-4">
    <div class="col-12 col-xl-4">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h2 class="h6 fw-bold mb-0">
                    <?= $editItem ? 'Ubah Data Menu' : 'Tambah Menu Baru' ?>
                </h2>
                <?php if ($editItem): ?>
                    <a href="<?= e(base_url('menu.php')) ?>" class="btn btn-sm btn-outline-secondary">Batal</a>
                <?php endif; ?>
            </div>
            <div class="card-body">
                <?php if (empty($kategoriList)): ?>
                    <div class="alert alert-warning small">
                        Belum ada kategori menu. Silakan tambah kategori terlebih dahulu di <a href="<?= e(base_url('kategori.php')) ?>">Kategori Menu</a>.
                    </div>
                <?php else: ?>
                    <form method="POST" action="<?= e(base_url('menu.php')) ?>" enctype="multipart/form-data">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="<?= $editItem ? 'update' : 'create' ?>">
                        <?php if ($editItem): ?>
                            <input type="hidden" name="id" value="<?= (int)$editItem['id'] ?>">
                        <?php endif; ?>

                        <div class="mb-3">
                            <label for="nama_menu" class="form-label small fw-semibold">
                                Nama Menu <span class="text-danger">*</span>
                            </label>
                            <input
                                type="text"
                                class="form-control"
                                id="nama_menu"
                                name="nama_menu"
                                value="<?= e($editItem['nama_menu'] ?? '') ?>"
                                placeholder="Contoh: Nasi Goreng Spesial"
                                maxlength="120"
                                required
                            >
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col-12 col-sm-6">
                                <label for="kategori_id" class="form-label small fw-semibold">
                                    Kategori <span class="text-danger">*</span>
                                </label>
                                <select class="form-select" id="kategori_id" name="kategori_id" required>
                                    <option value="">-- Pilih Kategori --</option>
                                    <?php foreach ($kategoriList as $kat): ?>
                                        <option value="<?= (int)$kat['id'] ?>" <?= (int)($editItem['kategori_id'] ?? 0) === (int)$kat['id'] ? 'selected' : '' ?>>
                                            <?= e($kat['nama_kategori']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-12 col-sm-6">
                                <label for="harga" class="form-label small fw-semibold">
                                    Harga (Rp) <span class="text-danger">*</span>
                                </label>
                                <input
                                    type="number"
                                    class="form-control"
                                    id="harga"
                                    name="harga"
                                    min="100"
                                    step="100"
                                    value="<?= e(isset($editItem['harga']) ? (string)(int)$editItem['harga'] : '') ?>"
                                    placeholder="35000"
                                    required
                                >
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="status_ketersediaan" class="form-label small fw-semibold">
                                Status Ketersediaan <span class="text-danger">*</span>
                            </label>
                            <select class="form-select" id="status_ketersediaan" name="status_ketersediaan" required>
                                <option value="tersedia" <?= ($editItem['status_ketersediaan'] ?? 'tersedia') === 'tersedia' ? 'selected' : '' ?>>Tersedia</option>
                                <option value="habis" <?= ($editItem['status_ketersediaan'] ?? '') === 'habis' ? 'selected' : '' ?>>Habis</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="deskripsi" class="form-label small fw-semibold">Deskripsi</label>
                            <textarea
                                class="form-control"
                                id="deskripsi"
                                name="deskripsi"
                                rows="2"
                                placeholder="Keterangan komposisi atau rasa menu..."
                            ><?= e($editItem['deskripsi'] ?? '') ?></textarea>
                        </div>

                        <div class="mb-3">
                            <label for="gambar" class="form-label small fw-semibold">Gambar Menu (JPG/PNG/WEBP, maks 2MB)</label>
                            <input
                                type="file"
                                class="form-control form-control-sm"
                                id="gambar"
                                name="gambar"
                                accept=".jpg,.jpeg,.png,.webp"
                                data-preview-target="#menuImgPreview"
                            >
                            <?php
                            $hasExistingImg = !empty($editItem['gambar']) && is_file(ROOT_PATH . '/' . $editItem['gambar']);
                            ?>
                            <div class="mt-2">
                                <img
                                    id="menuImgPreview"
                                    src="<?= $hasExistingImg ? e(base_url($editItem['gambar'])) : '' ?>"
                                    alt="Preview Gambar Menu"
                                    class="img-thumbnail <?= $hasExistingImg ? '' : 'd-none' ?>"
                                    style="max-height: 130px;"
                                >
                            </div>
                            <?php if ($hasExistingImg): ?>
                                <div class="form-check mt-2">
                                    <input class="form-check-input" type="checkbox" id="hapus_gambar" name="hapus_gambar" value="1">
                                    <label class="form-check-label x-small text-danger" for="hapus_gambar">
                                        Hapus gambar saat ini
                                    </label>
                                </div>
                            <?php endif; ?>
                        </div>

                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-save me-1"></i>
                            <?= $editItem ? 'Simpan Perubahan Menu' : 'Tambah Menu' ?>
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-12 col-xl-8">
        <div class="card">
            <div class="card-header">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
                    <div>
                        <h2 class="h6 fw-bold mb-0">Katalog Menu Makanan &amp; Minuman</h2>
                        <div class="x-small text-muted">Menampilkan <?= count($menuList) ?> menu</div>
                    </div>
                    <form method="GET" action="<?= e(base_url('menu.php')) ?>" class="d-flex flex-wrap gap-2">
                        <input type="text" name="q" class="form-control form-control-sm" style="width: 170px;" value="<?= e($search) ?>" placeholder="Cari nama menu...">
                        <select name="kategori" class="form-select form-select-sm" style="width: auto;">
                            <option value="0">Semua Kategori</option>
                            <?php foreach ($kategoriList as $kat): ?>
                                <option value="<?= (int)$kat['id'] ?>" <?= $filterKategori === (int)$kat['id'] ? 'selected' : '' ?>>
                                    <?= e($kat['nama_kategori']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <select name="status" class="form-select form-select-sm" style="width: auto;">
                            <option value="">Semua Status</option>
                            <option value="tersedia" <?= $filterStatus === 'tersedia' ? 'selected' : '' ?>>Tersedia</option>
                            <option value="habis" <?= $filterStatus === 'habis' ? 'selected' : '' ?>>Habis</option>
                        </select>
                        <button type="submit" class="btn btn-sm btn-outline-primary">Filter</button>
                        <?php if ($search !== '' || $filterKategori > 0 || $filterStatus !== ''): ?>
                            <a href="<?= e(base_url('menu.php')) ?>" class="btn btn-sm btn-outline-secondary">Reset</a>
                        <?php endif; ?>
                    </form>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr class="small">
                            <th>Menu</th>
                            <th>Kategori</th>
                            <th class="text-end">Harga</th>
                            <th class="text-center">Status</th>
                            <th class="text-end" width="130">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($menuList)): ?>
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">Tidak ada menu yang sesuai filter.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($menuList as $m):
                                $imgExists = !empty($m['gambar']) && is_file(ROOT_PATH . '/' . $m['gambar']);
                            ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center gap-3">
                                            <?php if ($imgExists): ?>
                                                <img src="<?= e(base_url($m['gambar'])) ?>" alt="<?= e($m['nama_menu']) ?>" class="rn-menu-thumb">
                                            <?php else: ?>
                                                <div class="rn-menu-placeholder">
                                                    <i class="bi bi-egg-fried"></i>
                                                </div>
                                            <?php endif; ?>
                                            <div>
                                                <div class="fw-semibold small"><?= e($m['nama_menu']) ?></div>
                                                <div class="x-small text-muted text-truncate" style="max-width: 240px;">
                                                    <?= e($m['deskripsi'] ?: 'Belum ada deskripsi') ?>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-dark border"><?= e($m['nama_kategori']) ?></span>
                                    </td>
                                    <td class="text-end fw-semibold tabular-nums small">
                                        <?= e(rupiah($m['harga'])) ?>
                                    </td>
                                    <td class="text-center">
                                        <?php if ($m['status_ketersediaan'] === 'tersedia'): ?>
                                            <span class="badge bg-success">Tersedia</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger">Habis</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end">
                                        <a href="<?= e(base_url('menu.php?edit=' . (int)$m['id'])) ?>" class="btn btn-sm btn-outline-warning" title="Ubah Menu">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <form method="POST" action="<?= e(base_url('menu.php')) ?>" class="d-inline" onsubmit="return confirm('Yakin ingin menghapus menu <?= e($m['nama_menu']) ?>?')">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus Menu">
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
