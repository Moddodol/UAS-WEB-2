<?php

date_default_timezone_set('Asia/Jakarta');

define('APP_NAME', 'Restoran Nusantara');
define('APP_SUBTITLE', 'Sistem Informasi Manajemen Restoran');
define('APP_ADDRESS', 'Jl. Puspitek Raya No. 10, Serpong, Tangerang Selatan');
define('APP_PHONE', '(021) 742-7010');
define('DEFAULT_PAJAK_PERSEN', 10.0);
define('ROOT_PATH', dirname(__DIR__));

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

require_once __DIR__ . '/database.php';

spl_autoload_register(function (string $className): void {
    $file = ROOT_PATH . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . $className . '.php';
    if (is_file($file)) {
        require_once $file;
    }
});

function base_url(string $path = ''): string
{
    static $base = null;

    if ($base === null) {
        $docRoot = realpath($_SERVER['DOCUMENT_ROOT'] ?? '');
        $appRoot = realpath(ROOT_PATH);

        if ($docRoot !== false && $appRoot !== false) {
            $docNorm = rtrim(str_replace('\\', '/', $docRoot), '/');
            $appNorm = rtrim(str_replace('\\', '/', $appRoot), '/');

            if (stripos($appNorm, $docNorm) === 0) {
                $base = substr($appNorm, strlen($docNorm));
            }
        }

        if ($base === null) {
            $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
            $base = $scriptDir === '/' ? '' : rtrim($scriptDir, '/');
        }
    }

    $cleanPath = ltrim($path, '/');
    return $cleanPath === '' ? ($base === '' ? '/' : $base) : $base . '/' . $cleanPath;
}

function redirect(string $path): never
{
    header('Location: ' . base_url($path));
    exit;
}

function e(mixed $value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function rupiah(float|int|string|null $angka): string
{
    return 'Rp ' . number_format((float)($angka ?? 0), 0, ',', '.');
}

function format_tanggal(?string $datetime, bool $withTime = true): string
{
    if (empty($datetime)) {
        return '-';
    }

    $timestamp = strtotime($datetime);
    if ($timestamp === false) {
        return $datetime;
    }

    $bulan = [
        1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
        'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des',
    ];

    $tgl = date('d', $timestamp) . ' ' . $bulan[(int)date('n', $timestamp)] . ' ' . date('Y', $timestamp);
    return $withTime ? $tgl . ' ' . date('H:i', $timestamp) : $tgl;
}

function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = [
        'type'    => $type,
        'message' => $message,
    ];
}

function get_flash(): ?array
{
    if (!isset($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(Csrf::token()) . '">';
}

function verify_csrf_or_abort(?string $redirectTo = null): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!Csrf::verify($token)) {
        set_flash('danger', 'Sesi formulir tidak valid atau kedaluwarsa. Silakan ulangi aksi Anda.');
        if ($redirectTo !== null) {
            redirect($redirectTo);
        }
        redirect('index.php');
    }
}

function active_nav(string|array $pages): string
{
    $current = basename($_SERVER['PHP_SELF'] ?? '');
    $list = is_array($pages) ? $pages : [$pages];
    return in_array($current, $list, true) ? 'active' : '';
}

function badge_status_pesanan(string $status): string
{
    $map = [
        'Waiting'        => ['class' => 'bg-warning text-dark', 'label' => 'Menunggu (Waiting)'],
        'Processed'      => ['class' => 'bg-info text-dark', 'label' => 'Diproses (Processed)'],
        'Ready to Serve' => ['class' => 'bg-primary', 'label' => 'Siap Disajikan (Ready to Serve)'],
        'Completed'      => ['class' => 'bg-success', 'label' => 'Selesai (Completed)'],
    ];

    $item = $map[$status] ?? ['class' => 'bg-secondary', 'label' => $status];
    return '<span class="badge ' . $item['class'] . '">' . e($item['label']) . '</span>';
}

function badge_status_pembayaran(string $status): string
{
    $map = [
        'Lunas'       => 'bg-success',
        'Belum Lunas' => 'bg-danger',
        'Dibatalkan'  => 'bg-secondary',
    ];

    $cls = $map[$status] ?? 'bg-secondary';
    return '<span class="badge ' . $cls . '">' . e($status) . '</span>';
}

function label_jenis_pesanan(string $jenis): string
{
    return $jenis === 'take_away' ? 'Take Away (Bungkus)' : 'Dine-In (Makan di Tempat)';
}
