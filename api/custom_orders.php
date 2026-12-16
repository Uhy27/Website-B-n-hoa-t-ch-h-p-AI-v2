<?php
declare(strict_types=1);

/**
 * API Đặt Hoa Theo Yêu Cầu (Khách hàng)
 * GET  /api/custom_orders.php                  -> CSRF token, danh sách lựa chọn, prefill & danh sách yêu cầu của user đang đăng nhập
 * GET  /api/custom_orders.php?code=...&phone=  -> Tra cứu trạng thái & báo giá theo Mã yêu cầu + SĐT
 * POST /api/custom_orders.php                  -> Gửi yêu cầu đặt hoa mới (multipart/form-data có ảnh mẫu hoặc JSON) / Xác nhận báo giá
 */
require_once __DIR__ . '/../core/bootstrap.php';

init_secure_session();
header('Content-Type: application/json; charset=UTF-8');

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$customerId = !empty($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;

try {
    $service = new CustomFlowerOrderService();

    if ($method === 'GET') {
        $lookupCode = trim((string)($_GET['code'] ?? ''));
        $lookupPhone = trim((string)($_GET['phone'] ?? ''));
        if ($lookupCode !== '') {
            $found = $service->lookupByCode($lookupCode, $lookupPhone);
            if (!$found) {
                json_response([
                    'success' => false,
                    'message' => 'Không tìm thấy yêu cầu khớp với mã và số điện thoại đã nhập.',
                ], 404);
            }
            // Không trả ghi chú nội bộ admin ra phía khách hàng
            unset($found['admin_note']);
            json_response(['success' => true, 'data' => $found]);
        }

        $prefill = null;
        $myRequests = [];
        if ($customerId !== null && $customerId > 0) {
            try {
                $pdo = getDBConnection();
                $st = $pdo->prepare('SELECT full_name, email, phone, address FROM users WHERE id = :id LIMIT 1');
                $st->execute([':id' => $customerId]);
                if ($u = $st->fetch(PDO::FETCH_ASSOC)) {
                    $prefill = [
                        'customer_name'    => (string)$u['full_name'],
                        'customer_email'   => (string)$u['email'],
                        'customer_phone'   => (string)($u['phone'] ?? ''),
                        'delivery_address' => (string)($u['address'] ?? ''),
                    ];
                }
            } catch (Throwable $ignore) {
            }
            $myRequests = array_map(static function (array $r): array {
                unset($r['admin_note']);
                return $r;
            }, $service->listForCustomer($customerId));
        }

        json_response([
            'success'     => true,
            'csrf_token'  => csrf_token(),
            'logged_in'   => ($customerId !== null && $customerId > 0),
            'options'     => CustomFlowerOrderService::getOptions(),
            'prefill'     => $prefill,
            'my_requests' => $myRequests,
        ]);
    }

    if ($method === 'POST') {
        $contentType = strtolower(trim((string)($_SERVER['CONTENT_TYPE'] ?? '')));
        $isJson = str_contains($contentType, 'application/json');
        $input = $isJson ? get_json_input(true) : $_POST;
        require_csrf_token($isJson ? $input : null);

        $action = trim((string)($input['action'] ?? 'create'));

        if ($action === 'confirm_quote') {
            if ($customerId === null || $customerId <= 0) {
                json_response(['success' => false, 'message' => 'Vui lòng đăng nhập để xác nhận báo giá.'], 401);
            }
            $reqId = (int)($input['id'] ?? 0);
            $res = $service->customerConfirmQuote($reqId, $customerId);
            $http = (int)($res['http'] ?? 200);
            if (!empty($res['data'])) {
                unset($res['data']['admin_note']);
            }
            unset($res['http']);
            $res['success'] = !empty($res['ok']);
            json_response($res, $http);
        }

        $imageFile = $_FILES['reference_image'] ?? null;
        $res = $service->create($input, $customerId, is_array($imageFile) ? $imageFile : null, null);
        $http = (int)($res['http'] ?? 201);
        if (!empty($res['data'])) {
            unset($res['data']['admin_note']);
        }
        unset($res['http']);
        $res['success'] = !empty($res['ok']);
        json_response($res, $http);
    }

    json_response(['success' => false, 'message' => 'Phương thức HTTP không được hỗ trợ.'], 405);
} catch (InvalidArgumentException $e) {
    json_response(['success' => false, 'message' => $e->getMessage()], 422);
} catch (Throwable $e) {
    error_log('[Bloomora Custom Orders API] ' . sanitize_string($e->getMessage(), 300));
    json_response(['success' => false, 'message' => 'Không thể xử lý yêu cầu đặt hoa lúc này. Vui lòng thử lại sau.'], 500);
}
