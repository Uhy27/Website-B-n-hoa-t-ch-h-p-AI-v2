<?php
declare(strict_types=1);

/**
 * API Quản Lý Liên Hệ Khách Hàng (Admin Portal)
 * Yêu cầu đăng nhập quyền quản trị ('admin', 'manager', 'staff').
 * GET  /api/admin/contacts.php          -> Danh sách liên hệ (q, status, email_status, page)
 * GET  /api/admin/contacts.php?id=...   -> Chi tiết một liên hệ
 * PUT  /api/admin/contacts.php          -> Cập nhật trạng thái (NEW|PROCESSING|REPLIED|CLOSED) & ghi chú nội bộ
 */
require_once __DIR__ . '/../../core/bootstrap.php';

require_admin_auth(['admin', 'manager', 'staff']);
header('Content-Type: application/json; charset=UTF-8');

$method  = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$adminId = (int)($_SESSION['user_id'] ?? 0);
$service = new ContactService();

try {
    if ($method === 'GET') {
        $id = (int)($_GET['id'] ?? 0);
        if ($id > 0) {
            $item = $service->getContactDetail($id);
            if (!$item) {
                json_response(['success' => false, 'message' => 'Không tìm thấy yêu cầu liên hệ.'], 404);
            }
            json_response(['success' => true, 'data' => $item]);
        }

        $list = $service->listContacts([
            'q'            => (string)($_GET['q'] ?? ''),
            'status'       => (string)($_GET['status'] ?? ''),
            'email_status' => (string)($_GET['email_status'] ?? ''),
            'page'         => (int)($_GET['page'] ?? 1),
            'limit'        => (int)($_GET['limit'] ?? 15),
        ]);

        json_response([
            'success' => true,
            'data'    => $list,
        ]);
    }

    if ($method === 'PUT' || $method === 'POST') {
        $in = get_json_input();
        $id = (int)($_GET['id'] ?? ($in['id'] ?? 0));
        $status = strtoupper(trim((string)($in['status'] ?? '')));
        $adminNote = array_key_exists('admin_note', $in) ? (string)$in['admin_note'] : null;

        if ($id <= 0 || !in_array($status, ContactService::VALID_STATUSES, true)) {
            json_response([
                'success' => false,
                'message' => 'Mã liên hệ hoặc trạng thái cập nhật không hợp lệ.',
            ], 400);
        }

        $updated = $service->updateContactStatus($id, $status, $adminNote);
        if (!$updated) {
            json_response(['success' => false, 'message' => 'Không tìm thấy liên hệ để cập nhật.'], 404);
        }

        log_activity($adminId, 'update_contact_status', 'contacts', $id, "Cập nhật trạng thái liên hệ #{$id} -> {$status}");
        json_response([
            'success' => true,
            'message' => 'Đã cập nhật trạng thái liên hệ.',
            'data'    => $service->getContactDetail($id),
        ]);
    }

    json_response(['success' => false, 'message' => 'Phương thức không được hỗ trợ.'], 405);
} catch (Throwable $e) {
    error_log('[Bloomora Admin Contacts API] ' . sanitize_string($e->getMessage(), 300));
    json_response(['success' => false, 'message' => 'Lỗi hệ thống khi xử lý dữ liệu liên hệ.'], 500);
}
