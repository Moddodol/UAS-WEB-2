<?php
require_once __DIR__ . '/config/app.php';
Auth::requireLogin();

$pageTitle = 'Pemesanan & Keranjang';
$menuModel = new MenuModel();
$kategoriModel = new KategoriModel();
$pelangganModel = new PelangganModel();
$pesananModel = new PesananModel();

if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_or_abort('pemesanan.php');
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'add_to_cart') {
        $menuId = (int)($_POST['menu_id'] ?? 0);
        $qty = max(1, (int)($_POST['jumlah'] ?? 1));
        $menu = $menuModel->findById($menuId);

        if (!$menu) {
            set_flash('danger', 'Menu tidak ditemukan.');
        } elseif ($menu['status_ketersediaan'] !== 'tersedia') {
            set_flash('warning', 'Menu "' . $menu['nama_menu'] . '" sedang habis dan tidak dapat dipesan.');
        } else {
            if (isset($_SESSION['cart'][$menuId])) {
                $_SESSION['cart'][$menuId]['jumlah'] += $qty;
            } else {
                $_SESSION['cart'][$menuId] = [
                    'menu_id'   => (int)$menu['id'],
                    'nama_menu' => (string)$menu['nama_menu'],
                    'harga'     => (float)$menu['harga'],
                    'jumlah'    => $qty,
                    'catatan'   => '',
                ];
            }
            set_flash('success', '"' . $menu['nama_menu'] . '" ditambahkan ke keranjang.');
        }

        $backQuery = trim((string)($_POST['return_query'] ?? ''));
        redirect('pemesanan.php' . ($backQuery !== '' ? '?' . $backQuery : ''));
    }

    if ($action === 'update_cart_qty') {
        $menuId = (int)($_POST['menu_id'] ?? 0);
        if (isset($_SESSION['cart'][$menuId])) {
            if (isset($_POST['delta'])) {
                $newQty = (int)$_SESSION['cart'][$menuId]['jumlah'] + (int)$_POST['delta'];
            } else {
                $newQty = (int)($_POST['jumlah'] ?? 1);
            }

            if ($newQty <= 0) {
                unset($_SESSION['cart'][$menuId]);
                set_flash('info', 'Item dihapus dari keranjang.');
            } else {
                $_SESSION['cart'][$menuId]['jumlah'] = $newQty;
                if (isset($_POST['catatan_item'])) {
                    $_SESSION['cart'][$menuId]['catatan'] = trim((string)$_POST['catatan_item']);
                }
            }
        }
        redirect('pemesanan.php');
    }

    if ($action === 'remove_from_cart') {
        $menuId = (int)($_POST['menu_id'] ?? 0);
        unset($_SESSION['cart'][$menuId]);
        set_flash('info', 'Item dihapus dari keranjang.');
        redirect('pemesanan.php');
    }

    if ($action === 'clear_cart') {
        $_SESSION['cart'] = [];
        set_flash('info', 'Keranjang pesanan telah dikosongkan.');
        redirect('pemesanan.php');
    }

    if ($action === 'submit_order') {
        $orderPayload = [
            'pelanggan_id'          => $_POST['pelanggan_id'] ?? '',
            'jenis_pesanan'         => $_POST['jenis_pesanan'] ?? 'dine_in',
            'nomor_meja'            => $_POST['nomor_meja'] ?? '',
            'catatan'               => $_POST['catatan'] ?? '',
            'bayar_sekarang'        => isset($_POST['bayar_sekarang']) ? 1 : 0,
            'diskon'                => $_POST['diskon'] ?? 0,
            'metode_pembayaran'     => $_POST['metode_pembayaran'] ?? 'Tunai',
            'uang_bayar'            => $_POST['uang_bayar'] ?? 0,
            'keterangan_pembayaran' => $_POST['keterangan_pembayaran'] ?? '',
        ];

        $result = $pesananModel->createOrderFromCart($orderPayload, $_SESSION['cart'], Auth::id());
        if ($result['success']) {
            $_SESSION['cart'] = [];
            set_flash('success', $result['message']);
            if (!empty($orderPayload['bayar_sekarang'])) {
                redirect('struk.php?id=' . (int)$result['transaksi_id']);
            }
            redirect('pesanan.php');
        } else {
            set_flash('danger', $result['message']);
            redirect('pemesanan.php');
        }
    }
}

$search = trim((string)($_GET['q'] ?? ''));
$filterKategori = (int)($_GET['kategori'] ?? 0);
$returnParams = [];
if ($search !== '') {
    $returnParams['q'] = $search;
}
if ($filterKategori > 0) {
    $returnParams['kategori'] = $filterKategori;
}
$returnQuery = http_build_query($returnParams);

$kategoriList = $kategoriModel->findAll('nama_kategori ASC');
$menuList = $menuModel->getAllFiltered($search, $filterKategori, '');
$pelangganList = $pelangganModel->findAll('nama_pelanggan ASC');

$cartItems = $_SESSION['cart'];
$cartSubtotal = 0.0;
foreach ($cartItems as $item) {
    $cartSubtotal += (float)$item['harga'] * (int)$item['jumlah'];
}
$kalkulator = new PembayaranTunai(DEFAULT_PAJAK_PERSEN);
$ringkasanAwal = $kalkulator->hitungRingkasan($cartSubtotal, 0);

include __DIR__ . '/includes/header.php';
?>

<div class="row g-4">
    <div class="col-12 col-xl-7">
        <div class="card">
            <div class="card-header">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
                    <div>
                        <h2 class="h6 fw-bold mb-0">Pilih Menu Restoran</h2>
                        <div class="x-small text-muted">Klik tambah untuk memasukkan menu ke keranjang pesanan</div>
                    </div>
                    <form method="GET" action="<?= e(base_url('pemesanan.php')) ?>" class="d-flex gap-2">
                        <input type="text" name="q" class="form-control form-control-sm" value="<?= e($search) ?>" placeholder="Cari menu...">
                        <input type="hidden" name="kategori" value="<?= $filterKategori ?>">
                        <button type="submit" class="btn btn-sm btn-outline-primary">Cari</button>
                    </form>
                </div>

                <div class="d-flex flex-wrap gap-1 mt-3">
                    <a href="<?= e(base_url('pemesanan.php' . ($search !== '' ? '?q=' . urlencode($search) : ''))) ?>"
                       class="btn btn-sm <?= $filterKategori === 0 ? 'btn-primary' : 'btn-outline-secondary' ?>">
                        Semua
                    </a>
                    <?php foreach ($kategoriList as $kat): ?>
                        <a href="<?= e(base_url('pemesanan.php?kategori=' . (int)$kat['id'] . ($search !== '' ? '&q=' . urlencode($search) : ''))) ?>"
                           class="btn btn-sm <?= $filterKategori === (int)$kat['id'] ? 'btn-primary' : 'btn-outline-secondary' ?>">
                            <?= e($kat['nama_kategori']) ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="card-body">
                <?php if (empty($menuList)): ?>
                    <div class="text-center text-muted py-5">
                        <i class="bi bi-search fs-2 d-block mb-2"></i>
                        Tidak ada menu yang ditemukan.
                    </div>
                <?php else: ?>
                    <div class="row g-3">
                        <?php foreach ($menuList as $m):
                            $tersedia = $m['status_ketersediaan'] === 'tersedia';
                            $imgExists = !empty($m['gambar']) && is_file(ROOT_PATH . '/' . $m['gambar']);
                        ?>
                            <div class="col-12 col-sm-6 col-md-4">
                                <div class="card h-100 <?= $tersedia ? '' : 'opacity-75 bg-light' ?>">
                                    <?php if ($imgExists): ?>
                                        <img src="<?= e(base_url($m['gambar'])) ?>" alt="<?= e($m['nama_menu']) ?>" class="rn-pos-img">
                                    <?php else: ?>
                                        <div class="rn-pos-placeholder">
                                            <i class="bi bi-egg-fried"></i>
                                        </div>
                                    <?php endif; ?>

                                    <div class="card-body d-flex flex-column p-3">
                                        <div class="d-flex justify-content-between align-items-start gap-1 mb-1">
                                            <span class="badge bg-light text-dark border x-small"><?= e($m['nama_kategori']) ?></span>
                                            <?php if (!$tersedia): ?>
                                                <span class="badge bg-danger x-small">Habis</span>
                                            <?php endif; ?>
                                        </div>
                                        <h3 class="h6 fw-bold mb-1" style="font-size: 0.92rem;"><?= e($m['nama_menu']) ?></h3>
                                        <div class="text-primary fw-bold tabular-nums small mb-3">
                                            <?= e(rupiah($m['harga'])) ?>
                                        </div>

                                        <form method="POST" action="<?= e(base_url('pemesanan.php')) ?>" class="mt-auto">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="add_to_cart">
                                            <input type="hidden" name="menu_id" value="<?= (int)$m['id'] ?>">
                                            <input type="hidden" name="return_query" value="<?= e($returnQuery) ?>">
                                            <div class="input-group input-group-sm">
                                                <input type="number" name="jumlah" class="form-control text-center" value="1" min="1" max="99" <?= $tersedia ? '' : 'disabled' ?>>
                                                <button type="submit" class="btn <?= $tersedia ? 'btn-primary' : 'btn-secondary' ?>" <?= $tersedia ? '' : 'disabled' ?>>
                                                    <i class="bi bi-cart-plus"></i> Tambah
                                                </button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Keranjang Pesanan & Checkout -->
    <div class="col-12 col-xl-5">
        <div class="card sticky-top" style="top: 76px; z-index: 10;">
            <div class="card-header d-flex justify-content-between align-items-center">
                <div>
                    <h2 class="h6 fw-bold mb-0"><i class="bi bi-cart3 me-1"></i> Keranjang Pesanan</h2>
                    <div class="x-small text-muted"><?= count($cartItems) ?> jenis menu dipilih</div>
                </div>
                <?php if (!empty($cartItems)): ?>
                    <form method="POST" action="<?= e(base_url('pemesanan.php')) ?>" onsubmit="return confirm('Kosongkan seluruh keranjang pesanan?')">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="clear_cart">
                        <button type="submit" class="btn btn-sm btn-outline-danger">Kosongkan</button>
                    </form>
                <?php endif; ?>
            </div>

            <div class="card-body">
                <?php if (empty($cartItems)): ?>
                    <div class="text-center text-muted py-4">
                        <i class="bi bi-basket fs-1 d-block mb-2 opacity-50"></i>
                        <div class="small">Keranjang masih kosong.</div>
                        <div class="x-small">Pilih menu di sebelah kiri untuk mulai membuat pesanan.</div>
                    </div>
                <?php else: ?>
                    <!-- Daftar Item Keranjang -->
                    <div class="list-group list-group-flush mb-3">
                        <?php foreach ($cartItems as $item):
                            $subItem = (float)$item['harga'] * (int)$item['jumlah'];
                        ?>
                            <div class="list-group-item px-0 py-2">
                                <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                    <div>
                                        <div class="fw-semibold small"><?= e($item['nama_menu']) ?></div>
                                        <div class="x-small text-muted tabular-nums"><?= e(rupiah($item['harga'])) ?> / porsi</div>
                                    </div>
                                    <div class="text-end">
                                        <div class="fw-bold small tabular-nums"><?= e(rupiah($subItem)) ?></div>
                                    </div>
                                </div>
                                <div class="d-flex align-items-center justify-content-between gap-2">
                                    <div class="d-flex align-items-center gap-1">
                                        <form method="POST" action="<?= e(base_url('pemesanan.php')) ?>" class="d-inline">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="update_cart_qty">
                                            <input type="hidden" name="menu_id" value="<?= (int)$item['menu_id'] ?>">
                                            <input type="hidden" name="delta" value="-1">
                                            <button type="submit" class="btn btn-sm btn-outline-secondary px-2">-</button>
                                        </form>

                                        <form method="POST" action="<?= e(base_url('pemesanan.php')) ?>" class="d-inline-flex gap-1">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="update_cart_qty">
                                            <input type="hidden" name="menu_id" value="<?= (int)$item['menu_id'] ?>">
                                            <input type="number" name="jumlah" class="form-control form-control-sm text-center" style="width: 58px;" value="<?= (int)$item['jumlah'] ?>" min="1" max="99">
                                            <button type="submit" class="btn btn-sm btn-outline-primary" title="Simpan Jumlah">OK</button>
                                        </form>

                                        <form method="POST" action="<?= e(base_url('pemesanan.php')) ?>" class="d-inline">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="update_cart_qty">
                                            <input type="hidden" name="menu_id" value="<?= (int)$item['menu_id'] ?>">
                                            <input type="hidden" name="delta" value="1">
                                            <button type="submit" class="btn btn-sm btn-outline-secondary px-2">+</button>
                                        </form>
                                    </div>

                                    <form method="POST" action="<?= e(base_url('pemesanan.php')) ?>">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="remove_from_cart">
                                        <input type="hidden" name="menu_id" value="<?= (int)$item['menu_id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus dari keranjang">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Form Submit Pesanan & Kalkulasi Otomatis -->
                    <form
                        method="POST"
                        action="<?= e(base_url('pemesanan.php')) ?>"
                        id="kalkulatorTransaksi"
                        data-subtotal="<?= (float)$ringkasanAwal['subtotal'] ?>"
                        data-pajak-persen="<?= (float)DEFAULT_PAJAK_PERSEN ?>"
                    >
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="submit_order">

                        <div class="bg-light border rounded-3 p-3 mb-3">
                            <div class="d-flex justify-content-between small mb-1">
                                <span class="text-muted">Subtotal Pesanan</span>
                                <span class="fw-semibold tabular-nums"><?= e(rupiah($ringkasanAwal['subtotal'])) ?></span>
                            </div>
                            <div class="d-flex justify-content-between small mb-1">
                                <span class="text-muted">Pajak Restoran (10%)</span>
                                <span class="fw-semibold tabular-nums" data-calc-out="pajak"><?= e(rupiah($ringkasanAwal['pajak'])) ?></span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center small mb-2">
                                <label for="diskonInput" class="text-muted mb-0">Diskon (Rp)</label>
                                <input type="number" id="diskonInput" name="diskon" data-calc="diskon" class="form-control form-control-sm text-end" style="width: 130px;" min="0" step="500" value="0">
                            </div>
                            <hr class="my-2">
                            <div class="d-flex justify-content-between fw-bold">
                                <span>Total Pembayaran</span>
                                <span class="text-primary fs-5 tabular-nums" data-calc-out="total"><?= e(rupiah($ringkasanAwal['total_bayar'])) ?></span>
                            </div>
                        </div>

                        <div class="row g-2 mb-2">
                            <div class="col-6">
                                <label for="jenisPesananSelect" class="form-label x-small fw-semibold mb-1">Jenis Pesanan</label>
                                <select class="form-select form-select-sm" id="jenisPesananSelect" name="jenis_pesanan">
                                    <option value="dine_in">Dine-In (Makan di Tempat)</option>
                                    <option value="take_away">Take Away (Bungkus)</option>
                                </select>
                            </div>
                            <div class="col-6" id="nomorMejaGroup">
                                <label for="nomorMejaInput" class="form-label x-small fw-semibold mb-1">Nomor Meja</label>
                                <input type="text" class="form-control form-control-sm" id="nomorMejaInput" name="nomor_meja" placeholder="Misal: Meja 04">
                            </div>
                        </div>

                        <div class="mb-2">
                            <label for="pelanggan_id" class="form-label x-small fw-semibold mb-1">Pelanggan</label>
                            <select class="form-select form-select-sm" id="pelanggan_id" name="pelanggan_id">
                                <option value="">-- Pelanggan Umum (Walk-in) --</option>
                                <?php foreach ($pelangganList as $pl): ?>
                                    <option value="<?= (int)$pl['id'] ?>">
                                        <?= e($pl['nama_pelanggan']) ?><?= !empty($pl['no_hp']) ? ' (' . e($pl['no_hp']) . ')' : '' ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="catatan" class="form-label x-small fw-semibold mb-1">Catatan Pesanan</label>
                            <input type="text" class="form-control form-control-sm" id="catatan" name="catatan" placeholder="Contoh: Sambal dipisah, es sedikit">
                        </div>

                        <div class="form-check form-switch mb-3">
                            <input class="form-check-input" type="checkbox" id="bayarSekarangCheck" name="bayar_sekarang" value="1">
                            <label class="form-check-label small fw-semibold" for="bayarSekarangCheck">
                                Bayar Sekarang (Langsung Cetak Struk)
                            </label>
                        </div>

                        <div id="boxPembayaranLangsung" class="border rounded-3 p-3 mb-3 bg-white d-none">
                            <div class="row g-2 mb-2">
                                <div class="col-6">
                                    <label class="form-label x-small fw-semibold mb-1">Metode Pembayaran</label>
                                    <select name="metode_pembayaran" data-calc="metode" class="form-select form-select-sm">
                                        <option value="Tunai">Tunai</option>
                                        <option value="Non-Tunai">Non-Tunai</option>
                                    </select>
                                </div>
                                <div class="col-6">
                                    <label class="form-label x-small fw-semibold mb-1">Keterangan</label>
                                    <input type="text" name="keterangan_pembayaran" class="form-control form-control-sm" placeholder="QRIS / Tunai / BCA">
                                </div>
                            </div>

                            <div class="mb-2">
                                <label class="form-label x-small fw-semibold mb-1">Uang Bayar Pelanggan (Rp)</label>
                                <input type="number" name="uang_bayar" data-calc="uang-bayar" class="form-control form-control-sm tabular-nums" min="0" step="500" placeholder="0">
                                <div class="x-small text-muted mt-1" data-calc-out="hint"></div>
                            </div>

                            <div class="d-flex flex-wrap gap-1 mb-2">
                                <button type="button" class="btn btn-outline-secondary btn-sm x-small" data-quick-cash="exact">Uang Pas</button>
                                <button type="button" class="btn btn-outline-secondary btn-sm x-small" data-quick-cash="50000">50rb</button>
                                <button type="button" class="btn btn-outline-secondary btn-sm x-small" data-quick-cash="100000">100rb</button>
                                <button type="button" class="btn btn-outline-secondary btn-sm x-small" data-quick-cash="200000">200rb</button>
                            </div>

                            <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                                <span class="small fw-semibold">Kembalian</span>
                                <span class="fw-bold tabular-nums text-success" data-calc-out="kembalian">Rp 0</span>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
                            <i class="bi bi-check2-circle me-1"></i> Simpan Pesanan
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
