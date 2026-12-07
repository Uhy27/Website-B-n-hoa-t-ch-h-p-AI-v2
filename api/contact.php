<?php
declare(strict_types=1);

/**
 * API Liên Hệ Khách Hàng Bloomora (Contact Us)
 * GET  /api/contact.php -> Lấy thông tin cửa hàng (từ DB), CSRF token, danh sách chủ đề & prefill user đang đăng nhập
 * POST /api/contact.php -> Kiểm tra bảo mật, lưu DB & gửi Gmail SMTP
 */
require_once __DIR__ . '/../core/bootstrap.php';

init_secure_session();
header('Content-Type: application/json; charset=UTF-8');

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$service = new ContactService();

if ($method === 'GET') {
    $prefill = null;
    if (!empty($_SESSION['user_id'])) {
        try {
            $pdo = getDBConnection();
            $st = $pdo->prepare("SELECT id, full_name, email, phone FROM users WHERE id = :id LIMIT 1");
            $st->execute([':id' => (int)$_SESSION['user_id']]);
            $u = $st->fetch(PDO::FETCH_ASSOC);
            if ($u) {
                $prefill = [
                    'full_name' => (string)$u['full_name'],
                    'email'     => (string)$u['email'],
                    'phone'     => (string)($u['phone'] ?? ''),
                ];
            }
        } catch (Throwable $e) {
        }
    }

    json_response([
        'success'     => true,
        'csrf_token'  => $service->getCsrfToken(),
        'subjects'    => ContactService::SUBJECT_OPTIONS,
        'store_info'  => $service->getPublicStoreInfo(),
        'prefill'     => $prefill,
    ]);
}

if ($method === 'POST') {
    $input      = get_json_input();
    require_csrf_token($input);
    $customerId = !empty($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
    $ipAddress  = (string)($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1');

    try {
        $result = $service->submitContact($input, $customerId, $ipAddress);
        $httpCode = (int)($result['http_code'] ?? ($result['ok'] ? 200 : 400));

        $payload = [
            'success'      => !empty($result['ok']),
            'message'      => (string)($result['message'] ?? ''),
            'contact_id'   => $result['contact_id'] ?? null,
            'email_status' => $result['email_status'] ?? null,
        ];
        if (!empty($result['error_code'])) {
            $payload['error_code'] = $result['error_code'];
        }
        if (!empty($result['errors'])) {
            $payload['errors'] = $result['errors'];
        }

        json_response($payload, $httpCode);
    } catch (Throwable $e) {
        error_log('[Bloomora Contact API] ' . sanitize_string($e->getMessage(), 300));
        json_response([
            'success'    => false,
            'error_code' => 'SERVER_ERROR',
            'message'    => 'Không thể gửi thông tin liên hệ lúc này. Vui lòng thử lại sau hoặc liên hệ trực tiếp với Bloomora.',
        ], 500);
    }
}

json_response(['success' => false, 'message' => 'Phương thức không được hỗ trợ.'], 405);
