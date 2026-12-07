<?php
declare(strict_types=1);
/**
 * API Quản trị Đơn hàng - Bloomora Admin 2.0
 * Liệt kê, lọc, xem chi tiết, dữ liệu in hóa đơn & cập nhật trạng thái kèm hoàn kho/voucher an toàn khi hủy đơn
 */
require_once __DIR__ . '/../../core/bootstrap.php';
require_admin_auth();

try {
    $pdo = getDBConnection();

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        // Chi tiết 1 đơn hàng cụ thể (kèm lịch sử tiến trình & QC)
        $singleId = (int)($_GET['id'] ?? 0);
        if ($singleId > 0) {
            $stmt = $pdo->prepare("
                SELECT o.*, u_f.full_name AS florist_name, u_s.full_name AS shipper_name
                FROM orders o
                LEFT JOIN users u_f ON u_f.id = o.assigned_florist_id
                LEFT JOIN users u_s ON u_s.id = o.assigned_shipper_id
                WHERE o.id = :id
            ");
            $stmt->execute([':id' => $singleId]);
            $order = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$order) {
                json_response(['success' => false, 'message' => 'Không tìm thấy đơn hàng.'], 404);
            }

            // Lấy danh sách sản phẩm trong đơn
            $itStmt = $pdo->prepare("
                SELECT oi.*, p.thumbnail, p.primary_flower, p.color_name
                FROM order_items oi
                LEFT JOIN products p ON p.id = oi.product_id
                WHERE oi.order_id = :oid
            ");
            $itStmt->execute([':oid' => $singleId]);
            $order['items'] = $itStmt->fetchAll(PDO::FETCH_ASSOC);

            // Lịch sử trạng thái đơn
            $hStmt = $pdo->prepare("
                SELECT h.*, u.full_name AS created_by_name
                FROM order_status_history h
                LEFT JOIN users u ON u.id = h.created_by
                WHERE h.order_id = :oid
                ORDER BY h.id ASC
            ");
            $hStmt->execute([':oid' => $singleId]);
            $order['history'] = $hStmt->fetchAll(PDO::FETCH_ASSOC);

            // Kiểm định chất lượng QC gần nhất
            $qcStmt = $pdo->prepare("
                SELECT qc.*, u.full_name AS checker_name
                FROM order_quality_checks qc
                LEFT JOIN users u ON u.id = qc.checked_by
                WHERE qc.order_id = :oid
                ORDER BY qc.id DESC LIMIT 1
            ");
            $qcStmt->execute([':oid' => $singleId]);
            $order['quality_check'] = $qcStmt->fetch(PDO::FETCH_ASSOC) ?: null;

            // Phiên thanh toán & lịch sử hoàn tiền gắn với đơn
            $payStmt = $pdo->prepare("SELECT * FROM payments WHERE order_id = :oid ORDER BY id DESC LIMIT 1");
            $payStmt->execute([':oid' => $singleId]);
            $payRow = $payStmt->fetch(PDO::FETCH_ASSOC) ?: null;
            if ($payRow) {
                $txSt = $pdo->prepare("SELECT id, transaction_reference, provider_transaction_id, amount, transaction_type, status, response_code, response_message, created_at FROM payment_transactions WHERE payment_id = :pid ORDER BY id DESC");
                $txSt->execute([':pid' => (int)$payRow['id']]);
                $payRow['transactions'] = $txSt->fetchAll(PDO::FETCH_ASSOC);
                $rfSt = $pdo->prepare("SELECT * FROM refunds WHERE order_id = :oid ORDER BY id DESC");
                $rfSt->execute([':oid' => $singleId]);
                $payRow['refunds'] = $rfSt->fetchAll(PDO::FETCH_ASSOC);
            }
            $order['payment'] = $payRow;

            // Lịch sử thay đổi chi tiết (giá trị trước/sau, người sửa, thời gian)
            try {
                $clStmt = $pdo->prepare("
                    SELECT cl.*, u.full_name AS changed_by_name
                    FROM order_change_logs cl
                    LEFT JOIN users u ON u.id = cl.changed_by
                    WHERE cl.order_id = :oid
                    ORDER BY cl.id DESC
                    LIMIT 50
                ");
                $clStmt->execute([':oid' => $singleId]);
                $order['change_logs'] = $clStmt->fetchAll(PDO::FETCH_ASSOC);
            } catch (Throwable $ignore) {
                $order['change_logs'] = [];
            }

            json_response(['success' => true, 'data' => $order]);
        }

        // Lọc danh sách đơn hàng
        $status = isset($_GET['status']) ? trim((string)$_GET['status']) : '';
        $paymentStatus = isset($_GET['payment_status']) ? trim((string)$_GET['payment_status']) : '';
        $paymentMethod = isset($_GET['payment_method']) ? trim((string)$_GET['payment_method']) : '';
        $search = isset($_GET['search']) ? trim((string)$_GET['search']) : '';
        $deliveryDate = isset($_GET['delivery_date']) ? trim((string)$_GET['delivery_date']) : '';

        $where = [];
        $params = [];

        if ($status !== '' && $status !== 'all') {
            $where[] = 'o.order_status = :status';
            $params[':status'] = $status;
        }

        if ($paymentStatus !== '' && $paymentStatus !== 'all') {
            $where[] = 'o.payment_status = :pstatus';
            $params[':pstatus'] = $paymentStatus;
        }

        if ($paymentMethod !== '' && $paymentMethod !== 'all') {
            $where[] = 'o.payment_method = :pmethod';
            $params[':pmethod'] = $paymentMethod;
        }

        if ($deliveryDate !== '') {
            $where[] = 'o.delivery_date = :ddate';
            $params[':ddate'] = $deliveryDate;
        }

        if ($search !== '') {
            $where[] = '(o.order_code LIKE :s1 OR o.sender_name LIKE :s2 OR o.receiver_name LIKE :s3 OR o.receiver_phone LIKE :s4)';
            $params[':s1'] = "%$search%";
            $params[':s2'] = "%$search%";
            $params[':s3'] = "%$search%";
            $params[':s4'] = "%$search%";
        }

        $whereSql = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

        $sql = "
            SELECT o.id, o.order_code, o.user_id, o.sender_name, o.sender_phone, o.is_anonymous,
                   o.receiver_name, o.receiver_phone, o.receiver_address, o.city,
                   o.delivery_date, o.delivery_time_slot, o.card_message, o.ribbon_message,
                   o.voucher_code, o.subtotal, o.shipping_fee, o.discount_amount, o.total_amount, 
                   o.payment_method, o.payment_status, o.order_status, o.photo_proof, o.created_at,
                   o.assigned_florist_id, o.assigned_shipper_id,
                   u_f.full_name AS florist_name, u_s.full_name AS shipper_name
            FROM orders o
            LEFT JOIN users u_f ON u_f.id = o.assigned_florist_id
            LEFT JOIN users u_s ON u_s.id = o.assigned_shipper_id
            $whereSql 
            ORDER BY o.id DESC
        ";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (!empty($orders)) {
            $ids = array_column($orders, 'id');
            $ph = implode(',', array_fill(0, count($ids), '?'));
            $it = $pdo->prepare("SELECT order_id, product_id, variant_id, product_name, variant_name, variant_sku, product_sku, unit_price, quantity, total_price, customization_json FROM order_items WHERE order_id IN ($ph)");
            $it->execute($ids);
            $by = [];
            foreach ($it->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $by[$row['order_id']][] = $row;
            }
            foreach ($orders as &$o) {
                $o['items'] = $by[$o['id']] ?? [];
                $o['voucher_code'] = $o['voucher_code'] ?? null;
            }
        }

        json_response(['success' => true, 'count' => count($orders), 'data' => $orders]);
    }

    if (in_array($_SERVER['REQUEST_METHOD'], ['POST', 'PUT', 'PATCH'], true)) {
        $input = get_json_input();
        $action = trim((string)($input['action'] ?? ''));
        $adminId = (int)($_SESSION['user_id'] ?? 0);
        $roleName = (string)($_SESSION['role_name'] ?? 'staff');

        // 1. TẠO ĐƠN HÀNG MỚI TỪ ADMIN (POS / ĐẶT HỘ - ĐA SẢN PHẨM & BIẾN THỂ)
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'create') {
            $res = OrderManagementService::createAdminOrder($pdo, $input, $adminId);
            $http = (int)($res['http'] ?? 201);
            unset($res['http']);
            $res['success'] = !empty($res['ok']);
            json_response($res, $http);
        }

        // 1B. TIẾP NHẬN ĐƠN HÀNG (PENDING/RECEIVED -> CONFIRMED, KHÓA FOR UPDATE CHỐNG TRANH CHẤP ĐỒNG THỜI)
        if ($action === 'accept_order') {
            $orderId = (int)($input['orderId'] ?? ($input['id'] ?? 0));
            $res = OrderManagementService::changeOrderStatus($pdo, $orderId, 'confirmed', $adminId, 'Nhân viên/Admin tiếp nhận xử lý đơn');
            if (!empty($res['ok'])) {
                $pdo->prepare("UPDATE orders SET assigned_florist_id = COALESCE(assigned_florist_id, :uid) WHERE id = :id")
                    ->execute([':uid' => $adminId, ':id' => $orderId]);
            }
            $http = (int)($res['http'] ?? 200);
            unset($res['http']);
            $res['success'] = !empty($res['ok']);
            json_response($res, $http);
        }

        // 2. CHỈNH SỬA ĐẦY ĐỦ ĐƠN HÀNG (KHÁCH HÀNG, ĐỊA CHỈ, SẢN PHẨM/SL, PHÍ SHIP, GIẢM GIÁ, GHI CHÚ)
        if ($action === 'edit_order_full' || $action === 'edit_info') {
            $orderId = (int)($input['orderId'] ?? ($input['id'] ?? ($_GET['id'] ?? 0)));
            $res = OrderManagementService::editOrderFull($pdo, $orderId, $input, $adminId, $roleName);
            $http = (int)($res['http'] ?? 200);
            unset($res['http']);
            $res['success'] = !empty($res['ok']);
            json_response($res, $http);
        }

        // 3. CẬP NHẬT TRẠNG THÁI THANH TOÁN ĐỘC LẬP THEO QUYỀN & BẰNG CHỨNG GIAO DỊCH
        if ($action === 'update_payment_status') {
            $orderId = (int)($input['orderId'] ?? ($input['id'] ?? ($_GET['id'] ?? 0)));
            $newPayStatus = (string)($input['payment_status'] ?? '');
            $res = OrderManagementService::updatePaymentStatus($pdo, $orderId, $newPayStatus, $adminId, $roleName, $input);
            $http = (int)($res['http'] ?? 200);
            unset($res['http']);
            $res['success'] = !empty($res['ok']);
            json_response($res, $http);
        }

        // 4. CẬP NHẬT TRẠNG THÁI ĐƠN HÀNG TRỰC TIẾP THEO STATE MACHINE
        $orderId = (int)($input['orderId'] ?? ($input['id'] ?? ($_GET['id'] ?? 0)));
        $newStatus = trim((string)($input['status'] ?? ($input['order_status'] ?? '')));
        $note = trim((string)($input['note'] ?? ''));
        $res = OrderManagementService::changeOrderStatus($pdo, $orderId, $newStatus, $adminId, $note, $input);
        $http = (int)($res['http'] ?? 200);
        unset($res['http']);
        $res['success'] = !empty($res['ok']);
        json_response($res, $http);
    }

    if ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
        json_response([
            'success' => false,
            'message' => 'Hệ thống không cho phép xóa vĩnh viễn lịch sử đơn hàng. Vui lòng chuyển trạng thái sang Đã hủy (CANCELLED) kèm lý do để lưu vết kiểm toán.'
        ], 409);
    }

    json_response(['success' => false, 'message' => 'Phương thức HTTP không được hỗ trợ.'], 405);

} catch (Throwable $e) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('[Admin Orders Error] ' . $e->getMessage());
    json_response(['success' => false, 'message' => 'Lỗi xử lý đơn hàng quản trị.'], 500);
}
