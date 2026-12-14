<?php
require_once __DIR__ . '/config/app.php';

if (Auth::check()) {
    redirect('index.php');
}

$rememberedUser = Auth::getRememberedUsername();
$lastLoginCookie = Auth::getLastLoginCookie();
$usernameInput = $rememberedUser;
$errorMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_or_abort('login.php');

    $usernameInput = trim((string)($_POST['username'] ?? ''));
    $passwordInput = (string)($_POST['password'] ?? '');
    $remember = isset($_POST['remember']);

    $result = Auth::login($usernameInput, $passwordInput, $remember);
    if ($result['success']) {
        set_flash('success', $result['message']);
        redirect('index.php');
    } else {
        $errorMessage = $result['message'];
    }
}

$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk (Login) — <?= e(APP_NAME) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= e(base_url('assets/css/style.css')) ?>" rel="stylesheet">
</head>
<body>
<div class="rn-login-page">
    <div class="rn-login-card p-4 p-md-5">
        <div class="text-center mb-4">
            <div class="rn-brand-icon mx-auto mb-3" style="width: 56px; height: 56px; font-size: 1.7rem;">
                <i class="bi bi-shop-window"></i>
            </div>
            <h1 class="h4 fw-bold mb-1"><?= e(APP_NAME) ?></h1>
            <p class="text-muted small mb-0"><?= e(APP_SUBTITLE) ?></p>
        </div>

        <?php if ($flash !== null): ?>
            <div class="alert alert-<?= e($flash['type']) ?> py-2 small" role="alert">
                <?= e($flash['message']) ?>
            </div>
        <?php endif; ?>

        <?php if ($errorMessage !== ''): ?>
            <div class="alert alert-danger py-2 small" role="alert">
                <i class="bi bi-exclamation-circle me-1"></i> <?= e($errorMessage) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="<?= e(base_url('login.php')) ?>" novalidate>
            <?= csrf_field() ?>

            <div class="mb-3">
                <label for="username" class="form-label small fw-semibold">Username</label>
                <div class="input-group">
                    <span class="input-group-text bg-light"><i class="bi bi-person"></i></span>
                    <input
                        type="text"
                        class="form-control"
                        id="username"
                        name="username"
                        value="<?= e($usernameInput) ?>"
                        placeholder="Masukkan username"
                        required
                        autofocus
                    >
                </div>
            </div>

            <div class="mb-3">
                <label for="password" class="form-label small fw-semibold">Password</label>
                <div class="input-group">
                    <span class="input-group-text bg-light"><i class="bi bi-lock"></i></span>
                    <input
                        type="password"
                        class="form-control"
                        id="password"
                        name="password"
                        placeholder="Masukkan password"
                        required
                    >
                    <button class="btn btn-outline-secondary" type="button" id="togglePassBtn" title="Lihat/Sembunyikan Password">
                        <i class="bi bi-eye"></i>
                    </button>
                </div>
            </div>

            <div class="d-flex justify-content-between align-items-center mb-4">
                <div class="form-check">
                    <input
                        class="form-check-input"
                        type="checkbox"
                        id="remember"
                        name="remember"
                        value="1"
                        <?= $rememberedUser !== '' ? 'checked' : '' ?>
                    >
                    <label class="form-check-label small" for="remember">
                        Ingat username saya
                    </label>
                </div>
                <?php if ($lastLoginCookie !== ''): ?>
                    <span class="x-small text-muted" title="Login terakhir tersimpan di Cookie">
                        Terakhir: <?= e($lastLoginCookie) ?>
                    </span>
                <?php endif; ?>
            </div>

            <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
                <i class="bi bi-box-arrow-in-right me-1"></i> Masuk ke Sistem
            </button>
        </form>

        <div class="mt-4 pt-3 border-top">
            <div class="small text-muted mb-2 fw-semibold">Akun Bawaan (Uji Sistem):</div>
            <div class="d-flex flex-column gap-1 x-small text-muted">
                <div><span class="badge bg-dark">Admin</span> <code>admin</code> / <code>admin123</code></div>
                <div><span class="badge bg-secondary">Kasir</span> <code>kasir</code> / <code>kasir123</code></div>
                <div><span class="badge bg-secondary">Staf</span> <code>staf</code> / <code>staf123</code></div>
            </div>
        </div>
    </div>
</div>

<script>
document.getElementById('togglePassBtn').addEventListener('click', function () {
    const input = document.getElementById('password');
    const icon = this.querySelector('i');
    if (input.type === 'password') {
        input.type = 'text';
        icon.className = 'bi bi-eye-slash';
    } else {
        input.type = 'password';
        icon.className = 'bi bi-eye';
    }
});
</script>
</body>
</html>
