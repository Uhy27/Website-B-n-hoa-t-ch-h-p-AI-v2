<?php
declare(strict_types=1);

/**
 * Bloomora - Core helpers (session, auth, json, input)
 */

if (function_exists('mb_internal_encoding')) {
    mb_internal_encoding('UTF-8');
}

function bloomora_load_dotenv(): array {
    static $loaded = null;
    if ($loaded !== null) {
        return $loaded;
    }
    $loaded = [];
    $candidates = [
        __DIR__ . '/../.env',
        dirname(__DIR__, 2) . '/.env',
    ];
    $envPath = null;
    foreach ($candidates as $cand) {
        if (is_file($cand) && is_readable($cand)) {
            $envPath = $cand;
            break;
        }
    }
    if ($envPath === null) {
        return $loaded;
    }
    $lines = @file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if (!is_array($lines)) {
        return $loaded;
    }
    foreach ($lines as $idx => $line) {
        if ($idx === 0) {
            $line = preg_replace('/^\xEF\xBB\xBF/', '', $line) ?? $line;
        }
        $trim = trim($line);
        if ($trim === '' || $trim[0] === '#') {
            continue;
        }
        if (stripos($trim, 'export ') === 0) {
            $trim = trim(substr($trim, 7));
        }
        $eq = strpos($trim, '=');
        if ($eq === false) {
            continue;
        }
        $k = trim(substr($trim, 0, $eq));
        $v = trim(substr($trim, $eq + 1));
        if ((str_starts_with($v, '"') && str_ends_with($v, '"')) || (str_starts_with($v, "'") && str_ends_with($v, "'"))) {
            $v = substr($v, 1, -1);
        }
        if ($k !== '') {
            $loaded[$k] = $v;
        }
    }
    return $loaded;
}

function bloomora_env(string $key, $default = null) {
    $v = getenv($key);
    if ($v !== false && $v !== '') {
        return $v;
    }
    if (isset($_ENV[$key]) && $_ENV[$key] !== '') {
        return $_ENV[$key];
    }
    $dotenv = bloomora_load_dotenv();
    if (array_key_exists($key, $dotenv) && $dotenv[$key] !== '') {
        return $dotenv[$key];
    }
    return $default;
}

function get_json_input(bool $requireJsonContentType = true): array {
    if ($requireJsonContentType) {
        $ct = strtolower(trim((string)($_SERVER['CONTENT_TYPE'] ?? '')));
        if ($ct === '' || !str_contains($ct, 'application/json')) {
            json_response([
                'success' => false,
                'message' => 'Định dạng yêu cầu không hợp lệ. Vui lòng gửi JSON (Content-Type: application/json).'
            ], 415);
        }
    }
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') {
        return [];
    }
    $raw = preg_replace('/^\xEF\xBB\xBF/', '', $raw);
    $data = json_decode((string)$raw, true);
    if (json_last_error() !== JSON_ERROR_NONE || !is_array($data)) {
        json_response([
            'success' => false,
            'message' => 'Dữ liệu JSON không hợp lệ.'
        ], 400);
    }
    return $data;
}

function csrf_token(): string {
    init_secure_session();
    $tok = $_SESSION['csrf_token'] ?? '';
    if (!is_string($tok) || !preg_match('/^[a-f0-9]{64}$/', $tok)) {
        $tok = bin2hex(random_bytes(32));
        $_SESSION['csrf_token'] = $tok;
    }
    return $tok;
}

function verify_csrf_token(?string $token): bool {
    init_secure_session();
    $expected = $_SESSION['csrf_token'] ?? '';
    if (!is_string($expected) || $expected === '' || !is_string($token) || trim($token) === '') {
        return false;
    }
    return hash_equals($expected, trim($token));
}

function require_csrf_token(?array $jsonBody = null): void {
    $method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));
    if (!in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
        return;
    }
    $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
    if ((!is_string($token) || trim($token) === '') && is_array($jsonBody) && isset($jsonBody['csrf_token'])) {
        $token = is_string($jsonBody['csrf_token']) ? $jsonBody['csrf_token'] : null;
    }
    if ((!is_string($token) || trim($token) === '') && isset($_POST['csrf_token']) && is_string($_POST['csrf_token'])) {
        $token = $_POST['csrf_token'];
    }
    if (!verify_csrf_token(is_string($token) ? $token : null)) {
        json_response([
            'success'    => false,
            'error_code' => 'CSRF_INVALID',
            'message'    => 'Phiên làm việc không hợp lệ hoặc đã hết hạn (CSRF). Vui lòng tải lại trang.'
        ], 403);
    }
}

function init_secure_session(): void {
    if (session_status() === PHP_SESSION_NONE) {
        $fwdProto = strtolower(trim((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')));
        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || ((int)($_SERVER['SERVER_PORT'] ?? 0) === 443)
            || ($fwdProto === 'https');
        session_set_cookie_params([
            'lifetime' => 86400 * 7,
            'path' => '/',
            'domain' => '',
            'secure' => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax'
        ]);
        session_start();
    }
}

function require_admin_auth(array $roles = ['admin', 'staff', 'manager', 'florist', 'shipper', 'warehouse']): void {
    init_secure_session();
    $role = $_SESSION['role_name'] ?? '';
    if (empty($_SESSION['user_id']) || !in_array($role, $roles, true)) {
        json_response([
            'success' => false,
            'message' => 'Yêu cầu quyền truy cập quản trị. Vui lòng đăng nhập.'
        ], 401);
    }
    require_csrf_token();
}

function log_activity(?int $userId, string $action, string $module, ?int $entityId = null, ?string $details = null): void {
    try {
        $pdo = getDBConnection();
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $stmt = $pdo->prepare("INSERT INTO activity_logs (user_id, action, module, entity_id, details, ip_address, created_at) VALUES (:uid, :act, :mod, :eid, :dt, :ip, NOW())");
        $stmt->execute([
            ':uid' => $userId,
            ':act' => $action,
            ':mod' => $module,
            ':eid' => $entityId,
            ':dt' => $details,
            ':ip' => $ip
        ]);
    } catch (Throwable $e) {
        error_log('[Activity Log Error] ' . $e->getMessage());
    }
}

function json_response(array $data, int $statusCode = 200): void {
    http_response_code($statusCode);
    if (!headers_sent()) {
        header('Content-Type: application/json; charset=UTF-8');
    }
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function sanitize_string($value, int $maxLen = 255): string {
    $s = trim((string)$value);
    if (mb_strlen($s, 'UTF-8') > $maxLen) {
        $s = mb_substr($s, 0, $maxLen, 'UTF-8');
    }
    return $s;
}

function api_only_method($allowed): void {
    $allowed = is_array($allowed) ? $allowed : [$allowed];
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    if (!in_array($method, $allowed, true)) {
        json_response(['success' => false, 'message' => 'Phương thức HTTP không được hỗ trợ.'], 405);
    }
}

if (!function_exists('bloomora_get_store_info')) {
    function bloomora_get_store_info(): array {
        static $cached = null;
        if ($cached !== null) {
            return $cached;
        }
        $settings = [];
        if (getenv('BLOOMORA_STATIC_EXPORT') !== '1') {
            try {
                $pdo = getDBConnection(true);
                $rows = $pdo->query("SELECT key_name, key_value FROM store_settings")->fetchAll(PDO::FETCH_ASSOC);
                foreach ($rows as $r) {
                    $k = strtolower((string)$r['key_name']);
                    if (preg_match('/secret|token|password|api_key|private/', $k)) {
                        continue;
                    }
                    $settings[$r['key_name']] = (string)$r['key_value'];
                }
            } catch (Throwable $e) {
            }
        }
        $rawHotline = trim((string)($settings['store_hotline'] ?? '1900 6868 - 0988 123 456'));
        $hotlineParts = preg_split('/\s*[-|\/]\s*/', $rawHotline);
        $hotlinePrimary = trim((string)($hotlineParts[0] ?? $rawHotline)) ?: '1900 6868';
        $hotlineTel = preg_replace('/\D+/', '', $hotlinePrimary) ?: '19006868';
        $zaloPhone = trim((string)($settings['zalo_phone'] ?? '0908 123 456'));
        $zaloTel = preg_replace('/\D+/', '', $zaloPhone) ?: '0908123456';

        $cached = [
            'store_name'          => $settings['store_name'] ?? 'Bloomora Florist & Gifts',
            'store_address'       => $settings['store_address'] ?? 'TP. Buôn Ma Thuột, Đắk Lắk',
            'store_hotline'       => $rawHotline,
            'hotline_primary'     => $hotlinePrimary,
            'hotline_tel'         => $hotlineTel,
            'store_email'         => $settings['store_email'] ?? 'contact@bloomora.vn',
            'store_opening_hours' => $settings['store_opening_hours'] ?? '07:30 - 21:30 (Thứ 2 - Chủ Nhật)',
            'zalo_url'            => 'https://zalo.me/' . $zaloTel,
            'zalo_phone'          => $zaloPhone,
            'zalo_tel'            => $zaloTel,
        ];
        return $cached;
    }
}

if (!function_exists('bloomora_slugify')) {
    function bloomora_slugify(string $text): string {
        $text = mb_strtolower(trim($text), 'UTF-8');
        $map = [
            'à'=>'a','á'=>'a','ạ'=>'a','ả'=>'a','ã'=>'a','â'=>'a','ầ'=>'a','ấ'=>'a','ậ'=>'a','ẩ'=>'a','ẫ'=>'a','ă'=>'a','ằ'=>'a','ắ'=>'a','ặ'=>'a','ẳ'=>'a','ẵ'=>'a',
            'è'=>'e','é'=>'e','ẹ'=>'e','ẻ'=>'e','ẽ'=>'e','ê'=>'e','ề'=>'e','ế'=>'e','ệ'=>'e','ể'=>'e','ễ'=>'e',
            'ì'=>'i','í'=>'i','ị'=>'i','ỉ'=>'i','ĩ'=>'i',
            'ò'=>'o','ó'=>'o','ọ'=>'o','ỏ'=>'o','õ'=>'o','ô'=>'o','ồ'=>'o','ố'=>'o','ộ'=>'o','ổ'=>'o','ỗ'=>'o','ơ'=>'o','ờ'=>'o','ớ'=>'o','ợ'=>'o','ở'=>'o','ỡ'=>'o',
            'ù'=>'u','ú'=>'u','ụ'=>'u','ủ'=>'u','ũ'=>'u','ư'=>'u','ừ'=>'u','ứ'=>'u','ự'=>'u','ử'=>'u','ữ'=>'u',
            'ỳ'=>'y','ý'=>'y','ỵ'=>'y','ỷ'=>'y','ỹ'=>'y','đ'=>'d'
        ];
        $text = strtr($text, $map);
        $text = preg_replace('/[^a-z0-9\s-]/', '', $text);
        $text = preg_replace('/[\s-]+/', '-', (string)$text);
        return trim((string)$text, '-');
    }
}