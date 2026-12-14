<?php
class Auth
{
    private const SESSION_USER_KEY = 'auth_user';
    private const COOKIE_REMEMBER_USER = 'rn_remember_username';
    private const COOKIE_LAST_LOGIN = 'rn_last_login';

    public static function login(string $username, string $password, bool $remember = false): array
    {
        $username = trim($username);
        if ($username === '' || $password === '') {
            return ['success' => false, 'message' => 'Username dan password wajib diisi.'];
        }

        $db = Database::getConnection();
        $stmt = $db->prepare('SELECT id, nama_lengkap, username, password, role, status FROM users WHERE username = :username LIMIT 1');
        $stmt->execute(['username' => $username]);
        $user = $stmt->fetch();

        if (!$user) {
            return ['success' => false, 'message' => 'Username atau password salah.'];
        }

        if ($user['status'] !== 'aktif') {
            return ['success' => false, 'message' => 'Akun Anda sedang nonaktif. Hubungi Administrator.'];
        }

        $storedHash = (string)$user['password'];
        $passwordValid = false;
        $needsUpgrade = false;

        if (password_verify($password, $storedHash)) {
            $passwordValid = true;
            if (password_needs_rehash($storedHash, PASSWORD_DEFAULT)) {
                $needsUpgrade = true;
            }
        } elseif (strlen($storedHash) === 64 && ctype_xdigit($storedHash)) {
            if (hash_equals(strtolower($storedHash), hash('sha256', $password))) {
                $passwordValid = true;
                $needsUpgrade = true;
            }
        }

        if (!$passwordValid) {
            return ['success' => false, 'message' => 'Username atau password salah.'];
        }

        if ($needsUpgrade) {
            $newHash = password_hash($password, PASSWORD_DEFAULT);
            $upd = $db->prepare('UPDATE users SET password = :password WHERE id = :id');
            $upd->execute(['password' => $newHash, 'id' => (int)$user['id']]);
        }

        $updLogin = $db->prepare('UPDATE users SET last_login = NOW() WHERE id = :id');
        $updLogin->execute(['id' => (int)$user['id']]);

        session_regenerate_id(true);
        $_SESSION[self::SESSION_USER_KEY] = [
            'id'           => (int)$user['id'],
            'nama_lengkap' => (string)$user['nama_lengkap'],
            'username'     => (string)$user['username'],
            'role'         => (string)$user['role'],
        ];

        self::handleCookies((string)$user['username'], $remember);

        return ['success' => true, 'message' => 'Login berhasil. Selamat datang, ' . $user['nama_lengkap'] . '!'];
    }

    private static function handleCookies(string $username, bool $remember): void
    {
        $cookiePath = base_url('/');
        $expire30Days = time() + (30 * 24 * 60 * 60);

        if ($remember) {
            setcookie(self::COOKIE_REMEMBER_USER, $username, [
                'expires'  => $expire30Days,
                'path'     => $cookiePath,
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        } else {
            setcookie(self::COOKIE_REMEMBER_USER, '', [
                'expires'  => time() - 3600,
                'path'     => $cookiePath,
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        }

        setcookie(self::COOKIE_LAST_LOGIN, date('d M Y H:i'), [
            'expires'  => $expire30Days,
            'path'     => $cookiePath,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    public static function getRememberedUsername(): string
    {
        return trim((string)($_COOKIE[self::COOKIE_REMEMBER_USER] ?? ''));
    }

    public static function getLastLoginCookie(): string
    {
        return trim((string)($_COOKIE[self::COOKIE_LAST_LOGIN] ?? ''));
    }

    public static function check(): bool
    {
        return isset($_SESSION[self::SESSION_USER_KEY]['id']);
    }

    public static function user(): ?array
    {
        return $_SESSION[self::SESSION_USER_KEY] ?? null;
    }

    public static function id(): int
    {
        return (int)($_SESSION[self::SESSION_USER_KEY]['id'] ?? 0);
    }

    public static function role(): string
    {
        return (string)($_SESSION[self::SESSION_USER_KEY]['role'] ?? '');
    }

    public static function isAdmin(): bool
    {
        return self::role() === 'admin';
    }

    public static function requireLogin(): void
    {
        if (!self::check()) {
            set_flash('warning', 'Silakan login terlebih dahulu untuk mengakses sistem.');
            redirect('login.php');
        }
    }

    public static function requireAdmin(): void
    {
        self::requireLogin();
        if (!self::isAdmin()) {
            set_flash('danger', 'Akses ditolak. Halaman ini hanya tersedia untuk Administrator.');
            redirect('index.php');
        }
    }

    public static function logout(): void
    {
        unset($_SESSION[self::SESSION_USER_KEY], $_SESSION['cart']);
        session_regenerate_id(true);
    }
}
