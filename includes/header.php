<?php
$pageTitle = $pageTitle ?? APP_NAME;
$currentUser = Auth::user();
$flash = get_flash();
$cartCount = 0;
if (!empty($_SESSION['cart']) && is_array($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $cItem) {
        $cartCount += (int)($cItem['jumlah'] ?? 0);
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> — <?= e(APP_NAME) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= e(base_url('assets/css/style.css')) ?>" rel="stylesheet">
</head>
<body>
<div class="rn-wrapper">
    <aside class="rn-sidebar offcanvas-lg offcanvas-start no-print" tabindex="-1" id="sidebarMenu" aria-labelledby="sidebarMenuLabel">
        <div class="rn-brand">
            <a href="<?= e(base_url('index.php')) ?>" class="rn-brand-link">
                <div class="rn-brand-icon">
                    <i class="bi bi-shop-window"></i>
                </div>
                <div>
                    <div class="rn-brand-title" id="sidebarMenuLabel"><?= e(APP_NAME) ?></div>
                    <div class="rn-brand-sub">Sistem Restoran</div>
                </div>
            </a>
            <button type="button" class="btn-close btn-close-white d-lg-none" data-bs-dismiss="offcanvas" data-bs-target="#sidebarMenu" aria-label="Tutup"></button>
        </div>

        <nav class="rn-nav">
            <div class="rn-nav-label">Operasional</div>
            <a href="<?= e(base_url('index.php')) ?>" class="rn-nav-link <?= active_nav('index.php') ?>">
                <i class="bi bi-speedometer2"></i>
                <span>Dashboard</span>
            </a>
            <a href="<?= e(base_url('pemesanan.php')) ?>" class="rn-nav-link <?= active_nav('pemesanan.php') ?>">
                <i class="bi bi-cart-plus"></i>
                <span>Pemesanan &amp; Keranjang</span>
                <?php if ($cartCount > 0): ?>
                    <span class="badge bg-warning text-dark ms-auto rounded-pill"><?= $cartCount ?></span>
                <?php endif; ?>
            </a>
            <a href="<?= e(base_url('pesanan.php')) ?>" class="rn-nav-link <?= active_nav('pesanan.php') ?>">
                <i class="bi bi-list-check"></i>
                <span>Status Pesanan</span>
            </a>
            <a href="<?= e(base_url('transaksi.php')) ?>" class="rn-nav-link <?= active_nav(['transaksi.php', 'bayar.php']) ?>">
                <i class="bi bi-cash-coin"></i>
                <span>Transaksi &amp; Pembayaran</span>
            </a>

            <div class="rn-nav-label mt-3">Data Master</div>
            <a href="<?= e(base_url('menu.php')) ?>" class="rn-nav-link <?= active_nav('menu.php') ?>">
                <i class="bi bi-journal-richtext"></i>
                <span>Data Menu</span>
            </a>
            <a href="<?= e(base_url('kategori.php')) ?>" class="rn-nav-link <?= active_nav('kategori.php') ?>">
                <i class="bi bi-tags"></i>
                <span>Kategori Menu</span>
            </a>
            <a href="<?= e(base_url('pelanggan.php')) ?>" class="rn-nav-link <?= active_nav('pelanggan.php') ?>">
                <i class="bi bi-people"></i>
                <span>Data Pelanggan</span>
            </a>

            <div class="rn-nav-label mt-3">Laporan &amp; Akun</div>
            <a href="<?= e(base_url('laporan.php')) ?>" class="rn-nav-link <?= active_nav('laporan.php') ?>">
                <i class="bi bi-graph-up-arrow"></i>
                <span>Laporan Penjualan</span>
            </a>
            <?php if (Auth::isAdmin()): ?>
                <a href="<?= e(base_url('pengguna.php')) ?>" class="rn-nav-link <?= active_nav('pengguna.php') ?>">
                    <i class="bi bi-person-badge"></i>
                    <span>Kelola Pengguna</span>
                </a>
            <?php endif; ?>
        </nav>

        <div class="rn-sidebar-footer">
            <div class="d-flex align-items-center gap-2 mb-2">
                <div class="rn-avatar">
                    <?= e(strtoupper(substr($currentUser['nama_lengkap'] ?? 'U', 0, 1))) ?>
                </div>
                <div class="overflow-hidden">
                    <div class="text-white fw-semibold small text-truncate"><?= e($currentUser['nama_lengkap'] ?? '') ?></div>
                    <div class="text-white-50 x-small text-uppercase"><?= e($currentUser['role'] ?? '') ?></div>
                </div>
            </div>
            <a href="<?= e(base_url('logout.php')) ?>" class="btn btn-outline-light btn-sm w-100" onclick="return confirm('Yakin ingin keluar dari sistem?')">
                <i class="bi bi-box-arrow-right me-1"></i> Keluar (Logout)
            </a>
        </div>
    </aside>

    <div class="rn-main">
        <header class="rn-topbar no-print">
            <div class="d-flex align-items-center gap-2">
                <button class="btn btn-outline-secondary btn-sm d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebarMenu" aria-controls="sidebarMenu">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <div>
                    <h1 class="rn-page-title mb-0"><?= e($pageTitle) ?></h1>
                </div>
            </div>
            <div class="d-flex align-items-center gap-3">
                <span class="d-none d-md-inline text-muted small">
                    <i class="bi bi-calendar3 me-1"></i><?= e(format_tanggal(date('Y-m-d H:i:s'), false)) ?>
                </span>
                <a href="<?= e(base_url('pemesanan.php')) ?>" class="btn btn-primary btn-sm">
                    <i class="bi bi-plus-lg me-1"></i> Pesanan Baru
                </a>
            </div>
        </header>

        <main class="rn-content">
            <?php if ($flash !== null): ?>
                <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show shadow-sm no-print" role="alert">
                    <?= e($flash['message']) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                </div>
            <?php endif; ?>
