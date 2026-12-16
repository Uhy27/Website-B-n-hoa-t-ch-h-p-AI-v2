<?php
declare(strict_types=1);

/**
 * API Quản Trị Đặt Hoa Theo Yêu Cầu (Admin Portal)
 * Yêu cầu đăng nhập quyền quản trị; khách hàng thường bị từ chối 401.
 * GET    /api/admin/custom_orders.php        -> Danh sách + lọc (q, status, date, page, limit) hoặc ?id=X
 * POST   /api/admin/custom_orders.php        -> Tạo yêu cầu mới hoặc cập nhật kèm upload ảnh (action=update)
 * PUT    /api/admin/custom_orders.php?id=X   -> Cập nhật yêu cầu, trạng thái, báo giá, ghi chú nội bộ
 * DELETE /api/admin/custom_orders.php?id=X   -> Xóa yêu cầu (chỉ admin / manager)
 */
require_once __DIR__ . '/../../core/bootstrap.php';

require_admin_auth(['admin', 'manager', 'staff', 'florist']);
header('Content-Type: application/json; charset=UTF-8');

$method   = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$adminId  = (int)($_SESSION['user_id'] ?? 0);
$roleName = strtolower(trim((string)($_SESSION['role_name'] ?? '')));

try {
    $service = new CustomFlowerOrderService();

    if ($method === 'GET') {
        $id = (int)($_GET['id'] ?? 0);
        if ($id > 0) {
            $item = $service->getById($id);
            if (!$item) {
                json_response(['success' => false, 'message' => 'Không tìm thấy yêu cầu đặt hoa.'], 404);
            }
            json_response(['success' => true, 'data' => $item]);
        }

        $list = $service->listForAdmin([
            'q'         => (string)($_GET['q'] ?? ''),
            'status'    => (string)($_GET['status'] ?? ''),
            'date'      => (string)($_GET['date'] ?? ''),
            'date_from' => (string)($_GET['date_from'] ?? ''),
            'date_to'   => (string)($_GET['date_to'] ?? ''),
            'page'      => (int)($_GET['page'] ?? 1),
            'limit'     => (int)($_GET['limit'] ?? 15),
        ]);

        json_response([
            'success' => true,
            'options' => CustomFlowerOrderService::getOptions(),
            'data'    => $list,
        ]);
    }

    if ($method === 'POST') {
        $contentType = strtolower(trim((string)($_SERVER['CONTENT_TYPE'] ?? '')));
        $input = str_contains($contentType, 'application/json') ? get_json_input(true) : $_POST;
        $action = trim((string)($input['action'] ?? 'create'));
        $imageFile = isset($_FILES['reference_image']) && is_array($_FILES['reference_image']) ? $_FILES['reference_image'] : null;

        if ($action === 'update' || !empty($input['id'])) {
            $id = (int)($input['id'] ?? ($_GET['id'] ?? 0));
            $res = $service->updateByAdmin($id, $input, $adminId, $imageFile);
        } else {
            $res = $service->create($input, null, $imageFile, $adminId);
        }

        $http = (int)($res['http'] ?? 200);
        unset($res['http']);
        $res['success'] = !empty($res['ok']);
        json_response($res, $http);
    }

    if ($method === 'PUT' || $method === 'PATCH') {
        $input = get_json_input(true);
        $id = (int)($_GET['id'] ?? ($input['id'] ?? 0));
        $res = $service->updateByAdmin($id, $input, $adminId, null);
        $http = (int)($res['http'] ?? 200);
        unset($res['http']);
        $res['success'] = !empty($res['ok']);
        json_response($res, $http);
    }

    if ($method === 'DELETE') {
        if (!in_array($roleName, ['admin', 'manager'], true)) {
            json_response(['success' => false, 'message' => 'Chỉ Quản trị viên (Admin/Manager) mới có quyền xóa yêu cầu đặt hoa.'], 403);
        }
        $id = (int)($_GET['id'] ?? 0);
        if ($id <= 0) {
            json_response(['success' => false, 'message' => 'Thiếu mã ID yêu cầu cần xóa.'], 400);
        }
        $res = $service->deleteByAdmin($id, $adminId);
        $http = (int)($res['http'] ?? 200);
        unset($res['http']);
        $res['success'] = !empty($res['ok']);
        json_response($res, $http);
    }

    json_response(['success' => false, 'message' => 'Phương thức HTTP không được hỗ trợ.'], 405);
} catch (InvalidArgumentException $e) {
    json_response(['success' => false, 'message' => $e->getMessage()], 422);
} catch (Throwable $e) {
    error_log('[Bloomora Admin Custom Orders API] ' . sanitize_string($e->getMessage(), 300));
    json_response(['success' => false, 'message' => 'Lỗi hệ thống khi xử lý yêu cầu đặt hoa.'], 500);
}
