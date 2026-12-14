<?php
define('DB_HOST', 'localhost');
define('DB_PORT', '3306');
define('DB_NAME', 'db_restoran_nusantara');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

class Database
{
    private static ?PDO $connection = null;
    private function __construct()
    {
    }

    public static function getConnection(): PDO
    {
        if (self::$connection === null) {
            $dsn = sprintf(
                'mysql:host=%s;port=%s;dbname=%s;charset=%s',
                DB_HOST,
                DB_PORT,
                DB_NAME,
                DB_CHARSET
            );

            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];

            try {
                self::$connection = new PDO($dsn, DB_USER, DB_PASS, $options);
            } catch (PDOException $e) {
                self::renderConnectionError($e->getMessage());
            }
        }

        return self::$connection;
    }

    private static function renderConnectionError(string $detail): never
    {
        http_response_code(500);
        $safeDetail = htmlspecialchars($detail, ENT_QUOTES, 'UTF-8');
        $dbName = htmlspecialchars(DB_NAME, ENT_QUOTES, 'UTF-8');
        echo <<<HTML
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Koneksi Database Diperlukan - Restoran Nusantara</title>
    <style>
        body { font-family: system-ui, -apple-system, sans-serif; background: #faf8f5; color: #1c1917; margin: 0; padding: 32px 16px; }
        .card { max-width: 680px; margin: 40px auto; background: #fff; border: 1px solid #e7e5e4; border-radius: 16px; padding: 28px; box-shadow: 0 10px 30px rgba(0,0,0,0.06); }
        h1 { margin-top: 0; font-size: 1.35rem; color: #9a3412; }
        ol { line-height: 1.75; padding-left: 20px; }
        code { background: #f5f5f4; padding: 2px 6px; border-radius: 6px; font-size: 0.9em; }
        .detail { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: 12px 14px; border-radius: 10px; font-size: 0.88rem; margin-top: 16px; word-break: break-word; }
    </style>
</head>
<body>
    <div class="card">
        <h1>Database MySQL Belum Terhubung</h1>
        <p>Aplikasi <strong>Restoran Nusantara</strong> belum dapat terhubung ke database <code>{$dbName}</code>.</p>
        <ol>
            <li>Pastikan module <strong>Apache</strong> dan <strong>MySQL</strong> pada XAMPP Control Panel berstatus <em>Running</em>.</li>
            <li>Buka <code>http://localhost/phpmyadmin</code>, buat atau impor file <code>database.sql</code> yang ada di folder proyek ini.</li>
            <li>Jika konfigurasi MySQL Anda berbeda (port/username/password), sesuaikan konstanta di <code>config/database.php</code>.</li>
            <li>Muat ulang (refresh) halaman ini setelah database siap.</li>
        </ol>
        <div class="detail"><strong>Detail teknis:</strong> {$safeDetail}</div>
    </div>
</body>
</html>
HTML;
        exit;
    }
}
