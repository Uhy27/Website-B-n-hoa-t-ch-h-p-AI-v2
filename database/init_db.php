<?php
declare(strict_types=1);

/**
 * Bloomora - Idempotent Database Initializer & Migrator (for Docker / Railway / Render)
 * Usage: php database/init_db.php
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Forbidden: CLI only.');
}

require_once __DIR__ . '/../config/database.php';

function bloomora_connect_with_retry(int $maxRetries = 15, int $sleepSec = 2): PDO
{
    $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
    $sslCa = trim((string)(bloomora_env('DB_SSL_CA', '') ?: bloomora_env('MYSQL_SSL_CA', '')));
    if ($sslCa !== '' && is_file($sslCa) && defined('PDO::MYSQL_ATTR_SSL_CA')) {
        $options[PDO::MYSQL_ATTR_SSL_CA] = $sslCa;
    }

    $lastErr = null;
    for ($i = 1; $i <= $maxRetries; $i++) {
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
            $pdo->exec("SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci");
            return $pdo;
        } catch (PDOException $e) {
            $lastErr = $e;
            fwrite(STDOUT, "[init_db] Waiting for MySQL (" . DB_HOST . ":" . DB_PORT . "/" . DB_NAME . ") attempt {$i}/{$maxRetries}...\n");
            sleep($sleepSec);
        }
    }
    throw new RuntimeException('Cannot connect to MySQL: ' . ($lastErr ? $lastErr->getMessage() : 'unknown error'));
}

function bloomora_rewrite_sql_for_target_db(string $sql): string
{
    // Remove hardcoded CREATE DATABASE / USE bloomora_db statements so cloud DBs (e.g. `railway`) work cleanly
    $sql = (string)preg_replace('/^\s*CREATE\s+DATABASE\b[^;]*;/ims', '', $sql);
    $sql = (string)preg_replace('/^\s*CHARACTER\s+SET\b[^;]*;/ims', '', $sql);
    $sql = (string)preg_replace('/^\s*USE\s+`?bloomora_db`?\s*;/im', '', $sql);
    $sql = (string)preg_replace("/TABLE_SCHEMA\s*=\s*'bloomora_db'/i", 'TABLE_SCHEMA = DATABASE()', $sql);
    return $sql;
}

function bloomora_run_sql_file(PDO $pdo, string $path): void
{
    if (!is_file($path)) {
        throw new RuntimeException("SQL file not found: {$path}");
    }
    $raw = file_get_contents($path);
    if ($raw === false) {
        throw new RuntimeException("Cannot read SQL file: {$path}");
    }
    $sql = bloomora_rewrite_sql_for_target_db($raw);

    // Prefer mysql CLI if available on Linux container (handles DELIMITER $$ stored procedures natively)
    $mysqlBin = DIRECTORY_SEPARATOR === '/' ? trim((string)shell_exec('command -v mysql 2>/dev/null')) : '';
    if ($mysqlBin !== '') {
        $tmp = tempnam(sys_get_temp_dir(), 'bm_sql_');
        file_put_contents($tmp, $sql);
        $envPass = DB_PASS !== '' ? ('MYSQL_PWD=' . escapeshellarg(DB_PASS) . ' ') : '';
        $sslArg = '';
        $sslCa = trim((string)(bloomora_env('DB_SSL_CA', '') ?: bloomora_env('MYSQL_SSL_CA', '')));
        if ($sslCa !== '' && is_file($sslCa)) {
            $sslArg = ' --ssl-ca=' . escapeshellarg($sslCa);
        }
        $cmd = sprintf(
            '%s%s --default-character-set=utf8mb4 -h %s -P %s -u %s%s %s < %s 2>&1',
            $envPass,
            escapeshellcmd($mysqlBin),
            escapeshellarg(DB_HOST),
            escapeshellarg(DB_PORT),
            escapeshellarg(DB_USER),
            $sslArg,
            escapeshellarg(DB_NAME),
            escapeshellarg($tmp)
        );
        exec($cmd, $out, $code);
        @unlink($tmp);
        if ($code !== 0) {
            throw new RuntimeException("Failed running " . basename($path) . ": " . implode("\n", $out));
        }
        return;
    }

    // Fallback: parse DELIMITER statements in PHP PDO
    $delimiter = ';';
    $buffer = '';
    $lines = preg_split('/\R/', $sql) ?: [];
    foreach ($lines as $line) {
        $trim = trim($line);
        if ($trim === '' || str_starts_with($trim, '--') || str_starts_with($trim, '#')) {
            continue;
        }
        if (preg_match('/^DELIMITER\s+(\S+)$/i', $trim, $m)) {
            $delimiter = $m[1];
            continue;
        }
        $buffer .= $line . "\n";
        if (str_ends_with(rtrim($buffer), $delimiter)) {
            $stmt = substr(rtrim($buffer), 0, -strlen($delimiter));
            $buffer = '';
            if (trim($stmt) !== '') {
                $pdo->exec($stmt);
            }
        }
    }
    if (trim($buffer) !== '') {
        $pdo->exec($buffer);
    }
}

try {
    $pdo = bloomora_connect_with_retry();

    $hasProducts = (bool)$pdo->query("SHOW TABLES LIKE 'products'")->fetch();
    $hasPayments = (bool)$pdo->query("SHOW TABLES LIKE 'payments'")->fetch();

    if ($hasProducts && $hasPayments) {
        fwrite(STDOUT, "[init_db] Database '" . DB_NAME . "' already initialized. Skipping base import.\n");
        exit(0);
    }

    fwrite(STDOUT, "[init_db] Initializing database '" . DB_NAME . "'...\n");

    $baseDir = dirname(__DIR__) . '/database';
    if (!$hasProducts) {
        fwrite(STDOUT, "[init_db] Importing schema.sql...\n");
        bloomora_run_sql_file($pdo, $baseDir . '/schema.sql');
    }

    $migrations = [
        'migration_v2.sql',
        'migration_admin2.sql',
        'migration_products_v3.sql',
        'migration_product_system_v4.sql',
        'migration_categories_upgrade.sql',
        'migration_image_system_v5.sql',
        'migration_payment_system_v6.sql',
        'migration_social_auth_v7.sql',
        'migration_attributes_upgrade_v8.sql',
        'migration_wishlists_v9.sql',
        'migration_news_v12.sql',
        'migration_news_ai_v14.sql',
        'migration_ai_v1.sql',
        'migration_contacts.sql',
        'migration_login_rate_limit.sql',
        'migration_order_audit.sql',
        'migration_promotions_upgrade.sql',
    ];

    foreach ($migrations as $mig) {
        fwrite(STDOUT, "[init_db] Running {$mig}...\n");
        bloomora_run_sql_file($pdo, $baseDir . '/migrations/' . $mig);
    }

    // Upgrade legacy reviews table from migration_v2.sql to migration_reviews.sql schema if needed
    $hasReviewsStatus = (bool)$pdo->query("SHOW COLUMNS FROM reviews LIKE 'status'")->fetch();
    if (!$hasReviewsStatus) {
        $pdo->exec("SET FOREIGN_KEY_CHECKS=0; DROP TABLE IF EXISTS review_audit_logs, review_replies, review_images, reviews; SET FOREIGN_KEY_CHECKS=1;");
    }
    fwrite(STDOUT, "[init_db] Running migration_reviews.sql...\n");
    bloomora_run_sql_file($pdo, $baseDir . '/migrations/migration_reviews.sql');

    fwrite(STDOUT, "[init_db] Database initialization complete!\n");
    exit(0);
} catch (Throwable $e) {
    fwrite(STDERR, "[init_db ERROR] " . $e->getMessage() . "\n");
    exit(1);
}
