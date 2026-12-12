<?php
declare(strict_types=1);

/**
 * Bloomora - Database connection (PDO, UTF-8, secure defaults)
 * Supports local .env (DB_*) as well as Railway/Render cloud env vars (MYSQL*, MYSQL_URL, DATABASE_URL).
 */

require_once __DIR__ . '/helpers.php';

date_default_timezone_set((string)bloomora_env('APP_TIMEZONE', 'Asia/Ho_Chi_Minh'));

(static function (): void {
    $host = bloomora_env('DB_HOST', '') ?: bloomora_env('MYSQLHOST', '');
    $port = bloomora_env('DB_PORT', '') ?: bloomora_env('MYSQLPORT', '');
    $name = bloomora_env('DB_NAME', '') ?: bloomora_env('MYSQLDATABASE', '');
    $user = bloomora_env('DB_USER', '') ?: bloomora_env('MYSQLUSER', '');
    $pass = bloomora_env('DB_PASS', '');
    if ($pass === '' || $pass === null) {
        $pass = bloomora_env('MYSQLPASSWORD', '');
    }

    $dbUrl = trim((string)(bloomora_env('MYSQL_URL', '') ?: bloomora_env('DATABASE_URL', '')));
    if ($dbUrl !== '' && ($host === '' || $name === '' || $user === '')) {
        $parts = @parse_url($dbUrl);
        if (is_array($parts)) {
            if ($host === '' && !empty($parts['host'])) $host = (string)$parts['host'];
            if ($port === '' && !empty($parts['port'])) $port = (string)$parts['port'];
            if ($name === '' && !empty($parts['path'])) $name = ltrim((string)$parts['path'], '/');
            if ($user === '' && isset($parts['user'])) $user = rawurldecode((string)$parts['user']);
            if (($pass === '' || $pass === null) && isset($parts['pass'])) $pass = rawurldecode((string)$parts['pass']);
        }
    }

    define('DB_HOST', (string)($host !== '' ? $host : '127.0.0.1'));
    define('DB_PORT', (string)($port !== '' ? $port : '3306'));
    define('DB_NAME', (string)($name !== '' ? $name : 'bloomora_db'));
    define('DB_USER', (string)($user !== '' ? $user : 'root'));
    define('DB_PASS', (string)($pass ?? ''));
})();

function getDBConnection(bool $throwOnError = false): PDO {
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci",
    ];

    $sslCa = trim((string)(bloomora_env('DB_SSL_CA', '') ?: bloomora_env('MYSQL_SSL_CA', '')));
    if ($sslCa !== '' && is_file($sslCa) && defined('PDO::MYSQL_ATTR_SSL_CA')) {
        $options[PDO::MYSQL_ATTR_SSL_CA] = $sslCa;
    }

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        $pdo->exec("SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci");
        $pdo->exec("SET time_zone = '+07:00'");
        return $pdo;
    } catch (PDOException $e) {
        error_log('[Bloomora DB Error] ' . $e->getMessage());
        if ($throwOnError) {
            throw $e;
        }
        if (!headers_sent()) {
            header('Content-Type: application/json; charset=UTF-8');
        }
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Không thể kết nối cơ sở dữ liệu. Vui lòng kiểm tra dịch vụ MySQL.'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
}
