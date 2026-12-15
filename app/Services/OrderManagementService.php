<?php
declare(strict_types=1);

/**
 * Bloomora - OrderManagementService
 * Trung tâm nghiệp vụ quản lý đơn hàng Admin:
 * - Tách bạch hoàn toàn Trạng thái đơn hàng (order_status) và Trạng thái thanh toán (payment_status).
 * - State machine chặt chẽ, Transaction + SELECT ... FOR UPDATE chống tranh chấp đồng thời.
 * - Tính lại giá/tổng tiền trên Server, kiểm tra tồn kho theo delta (không trừ/hoàn kho 2 lần).
 * - Lưu vết đầy đủ giá trị trước/sau, người thao tác và thời gian vào `order_change_logs`.
 */
class OrderManagementService
{
    public const VALID_ORDER_STATUSES = [
        'pending_payment',
        'received',
        'confirmed',
        'preparing',
        'photo_ready',
        'delivering',
        'completed',
        'cancelled',
    ];

    public const VALID_PAYMENT_STATUSES = [
        'unpaid',
        'pending',
        'processing',
        'paid',
        'failed',
        'expired',
        'cancelled',
        'partially_refunded',
        'refunded',
    ];

    public const ALLOWED_ORDER_TRANSITIONS = [
        'pending_payment' => ['confirmed', 'received', 'preparing', 'cancelled'],
        'received'        => ['confirmed', 'preparing', 'cancelled'],
        'confirmed'       => ['preparing', 'photo_ready', 'delivering', 'cancelled'],
        'preparing'       => ['photo_ready', 'delivering', 'cancelled'],
        'photo_ready'     => ['delivering', 'completed', 'cancelled'],
        'delivering'      => ['completed', 'cancelled'],
        'completed'       => [],
        'cancelled'       => [],
    ];

    public const ALLOWED_PAYMENT_TRANSITIONS = [
        'unpaid'             => ['pending', 'processing', 'paid', 'failed', 'cancelled'],
        'pending'            => ['processing', 'paid', 'failed', 'expired', 'cancelled'],
        'processing'         => ['paid', 'failed', 'expired', 'cancelled'],
        'paid'               => ['partially_refunded', 'refunded'],
        'partially_refunded' => ['refunded'],
        'failed'             => ['pending', 'processing', 'paid', 'cancelled'],
        'expired'            => ['pending', 'paid', 'cancelled'],
        'cancelled'          => ['pending', 'paid'],
        'refunded'           => [],
    ];

    public const ORDER_STATUS_LABELS = [
        'pending_payment' => 'Chờ thanh toán (PENDING)',
        'received'        => 'Tiếp nhận (PENDING)',
        'confirmed'       => 'Đã xác nhận (CONFIRMED)',
        'preparing'       => 'Đang xử lý / Cắm hoa (PROCESSING)',
        'photo_ready'     => 'Đã chụp ảnh QC (PROCESSING)',
        'delivering'      => 'Đang giao hàng (SHIPPING)',
        'completed'       => 'Hoàn tất (COMPLETED)',
        'cancelled'       => 'Đã hủy (CANCELLED)',
    ];

    /**
     * Tạo đơn hàng mới từ Admin (hỗ trợ nhiều sản phẩm, biến thể, kiểm tra tồn kho & tính giá trên Server).
     */
    public static function createAdminOrder(PDO $pdo, array $input, int $adminId): array
    {
        $senderName      = sanitize_string($input['sender_name'] ?? '', 100);
        $senderPhone     = sanitize_string($input['sender_phone'] ?? '', 20);
        $receiverName    = sanitize_string($input['receiver_name'] ?? '', 100);
        $receiverPhone   = sanitize_string($input['receiver_phone'] ?? '', 20);
        $receiverAddress = sanitize_string($input['receiver_address'] ?? '', 255);
        $city            = sanitize_string($input['city'] ?? 'Đắk Lắk', 50);
        $deliveryDate    = trim((string)($input['delivery_date'] ?? date('Y-m-d')));
        $deliverySlot    = sanitize_string($input['delivery_time_slot'] ?? '09:00 - 11:00', 50);
        $paymentMethod   = strtolower(trim((string)($input['payment_method'] ?? 'cod')));
        $cardMsg         = trim((string)($input['card_message'] ?? ''));
        $ribbonMsg       = sanitize_string($input['ribbon_message'] ?? '', 255);
        $notes           = trim((string)($input['notes'] ?? 'Đơn tạo trực tiếp bởi Admin'));

        // Chuẩn hóa danh sách items (tương thích cả dạng items[] mới và product_id/quantity cũ)
        $rawItems = (isset($input['items']) && is_array($input['items'])) ? $input['items'] : [];
        if (empty($rawItems) && !empty($input['product_id'])) {
            $rawItems = [[
                'product_id' => (int)$input['product_id'],
                'variant_id' => !empty($input['variant_id']) ? (int)$input['variant_id'] : null,
                'quantity'   => max(1, (int)($input['quantity'] ?? 1)),
            ]];
        }

        if (empty($rawItems) || $receiverName === '' || $receiverPhone === '' || $receiverAddress === '') {
            return ['ok' => false, 'http' => 400, 'message' => 'Vui lòng chọn ít nhất 1 sản phẩm và nhập đầy đủ tên, SĐT, địa chỉ người nhận.'];
        }

        if (!in_array($paymentMethod, ['cod', 'vietqr', 'bank_transfer'], true)) {
            $paymentMethod = 'cod';
        }
        if ($senderName === '') $senderName = $receiverName;
        if ($senderPhone === '') $senderPhone = $receiverPhone;

        // Gom trùng (product_id, variant_id) trên Server để tránh trừ kho sai
        $merged = [];
        $pidsToLock = [];
        foreach ($rawItems as $ri) {
            $pid = (int)($ri['product_id'] ?? 0);
            $vid = !empty($ri['variant_id']) ? (int)$ri['variant_id'] : 0;
            $qty = (int)($ri['quantity'] ?? 0);
            if ($pid <= 0 || $qty < 1) {
                return ['ok' => false, 'http' => 400, 'message' => 'Dữ liệu sản phẩm hoặc số lượng không hợp lệ.'];
            }
            $key = $pid . ':' . $vid;
            if (!isset($merged[$key])) {
                $merged[$key] = ['product_id' => $pid, 'variant_id' => $vid, 'quantity' => 0];
            }
            $merged[$key]['quantity'] += $qty;
            $pidsToLock[$pid] = true;
        }

        $sortedPids = array_keys($pidsToLock);
        sort($sortedPids, SORT_NUMERIC);

        $pdo->beginTransaction();
        try {
            $lockedProducts = [];
            $pLockStmt = $pdo->prepare("SELECT id, sku, name, price, sale_price, stock_quantity, reserved_quantity, stock_status, has_variants, is_active FROM products WHERE id = :id FOR UPDATE");
            foreach ($sortedPids as $lockPid) {
                $pLockStmt->execute([':id' => $lockPid]);
                $pRow = $pLockStmt->fetch(PDO::FETCH_ASSOC);
                if (!$pRow || (int)($pRow['is_active'] ?? 1) === 0) {
                    $pdo->rollBack();
                    return ['ok' => false, 'http' => 404, 'message' => "Sản phẩm ID #{$lockPid} không tồn tại hoặc đã ngừng kinh doanh."];
                }
                $lockedProducts[$lockPid] = $pRow;
            }

            $subtotal = 0.0;
            $resolvedItems = [];
            $parentsToSync = [];

            foreach ($merged as $item) {
                $pid = $item['product_id'];
                $vid = $item['variant_id'];
                $qty = $item['quantity'];
                $prod = $lockedProducts[$pid];

                $unitPrice = ($prod['sale_price'] !== null && (float)$prod['sale_price'] > 0 && (float)$prod['sale_price'] < (float)$prod['price'])
                    ? (float)$prod['sale_price']
                    : (float)$prod['price'];
                $varName = null;
                $varSku  = null;

                if ($vid > 0) {
                    $vStmt = $pdo->prepare("SELECT id, variant_name, sku, price, stock_quantity, reserved_quantity, status FROM product_variants WHERE id = :vid AND product_id = :pid FOR UPDATE");
                    $vStmt->execute([':vid' => $vid, ':pid' => $pid]);
                    $vRow = $vStmt->fetch(PDO::FETCH_ASSOC);
                    if (!$vRow || ($vRow['status'] ?? 'active') !== 'active') {
                        $pdo->rollBack();
                        return ['ok' => false, 'http' => 404, 'message' => "Biến thể đã chọn của \"{$prod['name']}\" không tồn tại hoặc ngừng bán."];
                    }
                    $avail = max(0, (int)$vRow['stock_quantity'] - (int)($vRow['reserved_quantity'] ?? 0));
                    if ($avail < $qty) {
                        $pdo->rollBack();
                        return ['ok' => false, 'http' => 409, 'message' => "Biến thể \"{$vRow['variant_name']}\" của \"{$prod['name']}\" chỉ còn {$avail} trong kho."];
                    }
                    $unitPrice = round((float)$vRow['price'], 2);
                    $varName   = (string)$vRow['variant_name'];
                    $varSku    = (string)($vRow['sku'] ?: $prod['sku']);
                    $parentsToSync[$pid] = true;
                } else {
                    if (!empty($prod['has_variants'])) {
                        // Kiểm tra nếu sản phẩm có biến thể active thì bắt buộc chọn biến thể
                        $chkV = $pdo->prepare("SELECT COUNT(*) FROM product_variants WHERE product_id = :pid AND status = 'active'");
                        $chkV->execute([':pid' => $pid]);
                        if ((int)$chkV->fetchColumn() > 0) {
                            $pdo->rollBack();
                            return ['ok' => false, 'http' => 400, 'message' => "Vui lòng chọn biến thể cho sản phẩm \"{$prod['name']}\"."];
                        }
                    }
                    $avail = max(0, (int)$prod['stock_quantity'] - (int)($prod['reserved_quantity'] ?? 0));
                    if ($avail < $qty || ($prod['stock_status'] ?? 'in_stock') === 'out_of_stock') {
                        $pdo->rollBack();
                        return ['ok' => false, 'http' => 409, 'message' => "Sản phẩm \"{$prod['name']}\" chỉ còn {$avail} trong kho."];
                    }
                }

                $lineTotal = round($unitPrice * $qty, 2);
                $subtotal  = round($subtotal + $lineTotal, 2);

                $resolvedItems[] = [
                    'product_id'   => $pid,
                    'variant_id'   => $vid > 0 ? $vid : null,
                    'product_name' => $prod['name'],
                    'variant_name' => $varName,
                    'product_sku'  => $prod['sku'],
                    'variant_sku'  => $varSku,
                    'unit_price'   => $unitPrice,
                    'quantity'     => $qty,
                    'total_price'  => $lineTotal,
                ];
            }

            $shippingFee = $subtotal >= 500000 ? 0.0 : 30000.0;
            $totalAmount = round($subtotal + $shippingFee, 2);
            $orderCode   = 'BL' . random_int(10000, 99999);
            $orderStatus   = $paymentMethod === 'cod' ? 'confirmed' : 'pending_payment';
            $paymentStatus = $paymentMethod === 'cod' ? 'unpaid' : 'pending';

            $pdo->prepare("
                INSERT INTO orders (
                    order_code, user_id, sender_name, sender_phone, receiver_name, receiver_phone,
                    receiver_address, city, delivery_date, delivery_time_slot, card_message, ribbon_message,
                    subtotal, shipping_fee, discount_amount, total_amount,
                    payment_method, payment_status, order_status, notes
                ) VALUES (
                    :oc, NULL, :sn, :sp, :rn, :rp,
                    :ra, :ct, :dd, :ds, :cm, :rm,
                    :sub, :ship, 0, :tot,
                    :pm, :ps, :os, :nt
                )
            ")->execute([
                ':oc' => $orderCode, ':sn' => $senderName, ':sp' => $senderPhone,
                ':rn' => $receiverName, ':rp' => $receiverPhone, ':ra' => $receiverAddress, ':ct' => $city,
                ':dd' => $deliveryDate, ':ds' => $deliverySlot,
                ':cm' => $cardMsg !== '' ? $cardMsg : null, ':rm' => $ribbonMsg !== '' ? $ribbonMsg : null,
                ':sub' => $subtotal, ':ship' => $shippingFee, ':tot' => $totalAmount,
                ':pm' => $paymentMethod, ':ps' => $paymentStatus, ':os' => $orderStatus, ':nt' => $notes,
            ]);
            $newOrderId = (int)$pdo->lastInsertId();

            $insItem = $pdo->prepare("
                INSERT INTO order_items (order_id, product_id, variant_id, product_name, variant_name, product_sku, variant_sku, unit_price, quantity, total_price)
                VALUES (:oid, :pid, :vid, :pn, :vn, :psku, :vsku, :up, :q, :tot)
            ");
            foreach ($resolvedItems as $ri) {
                $insItem->execute([
                    ':oid'  => $newOrderId, ':pid' => $ri['product_id'], ':vid' => $ri['variant_id'],
                    ':pn'   => $ri['product_name'], ':vn' => $ri['variant_name'],
                    ':psku' => $ri['product_sku'], ':vsku' => $ri['variant_sku'],
                    ':up'   => $ri['unit_price'], ':q' => $ri['quantity'], ':tot' => $ri['total_price'],
                ]);

                if ($ri['variant_id']) {
                    $pdo->prepare("UPDATE product_variants SET stock_quantity = stock_quantity - :q WHERE id = :vid")
                        ->execute([':q' => $ri['quantity'], ':vid' => $ri['variant_id']]);
                    $remV = (int)$pdo->query("SELECT stock_quantity FROM product_variants WHERE id = " . (int)$ri['variant_id'])->fetchColumn();
                    self::logInventoryDelta($pdo, $ri['product_id'], $ri['variant_id'], -$ri['quantity'], $remV, $newOrderId, $adminId, "Xuất kho tạo đơn Admin #{$orderCode}", 'sale');
                } else {
                    $pdo->prepare("UPDATE products SET stock_quantity = stock_quantity - :q WHERE id = :pid")
                        ->execute([':q' => $ri['quantity'], ':pid' => $ri['product_id']]);
                    $remP = (int)$pdo->query("SELECT stock_quantity FROM products WHERE id = " . (int)$ri['product_id'])->fetchColumn();
                    $stP = $remP <= 0 ? 'out_of_stock' : ($remP <= 5 ? 'low_stock' : 'in_stock');
                    $pdo->prepare("UPDATE products SET stock_status = :st WHERE id = :pid")->execute([':st' => $stP, ':pid' => $ri['product_id']]);
                    self::logInventoryDelta($pdo, $ri['product_id'], null, -$ri['quantity'], $remP, $newOrderId, $adminId, "Xuất kho tạo đơn Admin #{$orderCode}", 'sale');
                }
            }

            foreach (array_keys($parentsToSync) as $syncPid) {
                $tot = (int)$pdo->query("SELECT COALESCE(SUM(stock_quantity), 0) FROM product_variants WHERE product_id = {$syncPid} AND status = 'active'")->fetchColumn();
                $stLabel = $tot <= 0 ? 'out_of_stock' : ($tot <= 5 ? 'low_stock' : 'in_stock');
                $pdo->prepare("UPDATE products SET stock_quantity = :tot, stock_status = :st WHERE id = :pid")
                    ->execute([':tot' => $tot, ':st' => $stLabel, ':pid' => $syncPid]);
            }

            $pdo->prepare("INSERT INTO order_status_history (order_id, status, note, created_by) VALUES (:oid, :st, :nt, :uid)")
                ->execute([':oid' => $newOrderId, ':st' => $orderStatus, ':nt' => "Admin tạo đơn hàng mới #{$orderCode}", ':uid' => $adminId]);

            $orderRow = $pdo->query("SELECT * FROM orders WHERE id = {$newOrderId}")->fetch(PDO::FETCH_ASSOC);
            if ($orderRow && class_exists('PaymentService')) {
                PaymentService::createPaymentForOrder($pdo, $orderRow, 1);
            }
            self::recordChangeLog($pdo, $newOrderId, $adminId, 'create_order', 'order', null, $orderCode, "Tạo đơn mới với " . count($resolvedItems) . " dòng sản phẩm");
            log_activity($adminId, 'create_order', 'orders', $newOrderId, "Admin tạo đơn #{$orderCode} ({$receiverName})");

            $pdo->commit();
            return [
                'ok'      => true,
                'http'    => 201,
                'message' => "Đã tạo đơn hàng #{$orderCode} thành công.",
                'data'    => ['id' => $newOrderId, 'order_code' => $orderCode, 'total_amount' => $totalAmount],
            ];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('[OrderManagementService::createAdminOrder] ' . $e->getMessage());
            return ['ok' => false, 'http' => 500, 'message' => 'Lỗi hệ thống khi tạo đơn hàng.'];
        }
    }

    public static function canTransitionOrderStatus(string $from, string $to): bool
    {
        if ($from === $to) {
            return true;
        }
        $allowed = self::ALLOWED_ORDER_TRANSITIONS[$from] ?? [];
        return in_array($to, $allowed, true);
    }

    public static function canTransitionPaymentStatus(string $from, string $to, string $orderStatus): bool
    {
        if ($from === $to) {
            return true;
        }
        // Đơn đã Hoàn tất: khóa thay đổi trạng thái thanh toán trực tiếp
        if ($orderStatus === 'completed') {
            return false;
        }
        // Đơn đã Hủy: chỉ cho phép hoàn tiền nếu trước đó đã thu tiền
        if ($orderStatus === 'cancelled') {
            if ($from === 'paid') {
                return in_array($to, ['partially_refunded', 'refunded'], true);
            }
            if ($from === 'partially_refunded') {
                return $to === 'refunded';
            }
            return false;
        }
        $allowed = self::ALLOWED_PAYMENT_TRANSITIONS[$from] ?? [];
        return in_array($to, $allowed, true);
    }

    /**
     * Đổi trạng thái đơn hàng trực tiếp kèm kiểm tra state machine, hoàn kho 1 lần duy nhất & ghi log.
     */
    public static function changeOrderStatus(
        PDO $pdo,
        int $orderId,
        string $newStatus,
        int $adminId,
        string $note = '',
        array $options = []
    ): array {
        if ($orderId <= 0 || !in_array($newStatus, self::VALID_ORDER_STATUSES, true)) {
            return ['ok' => false, 'http' => 400, 'message' => 'Mã đơn hàng hoặc trạng thái đơn không hợp lệ.'];
        }

        $pdo->beginTransaction();
        try {
            $st = $pdo->prepare("SELECT * FROM orders WHERE id = :id FOR UPDATE");
            $st->execute([':id' => $orderId]);
            $order = $st->fetch(PDO::FETCH_ASSOC);

            if (!$order) {
                $pdo->rollBack();
                return ['ok' => false, 'http' => 404, 'message' => 'Đơn hàng không tồn tại.'];
            }

            $oldStatus = (string)$order['order_status'];
            if ($oldStatus === $newStatus) {
                $pdo->commit();
                return [
                    'ok'           => true,
                    'http'         => 200,
                    'message'      => 'Trạng thái đơn hàng giữ nguyên.',
                    'order_status' => $newStatus,
                ];
            }

            if (!self::canTransitionOrderStatus($oldStatus, $newStatus)) {
                $pdo->rollBack();
                $fromLabel = self::ORDER_STATUS_LABELS[$oldStatus] ?? $oldStatus;
                $toLabel   = self::ORDER_STATUS_LABELS[$newStatus] ?? $newStatus;
                return [
                    'ok'      => false,
                    'http'    => 409,
                    'code'    => 'INVALID_TRANSITION',
                    'message' => "Không cho phép chuyển trạng thái từ \"{$fromLabel}\" sang \"{$toLabel}\".",
                ];
            }

            if ($newStatus === 'cancelled' && ($order['payment_status'] ?? '') === 'paid' && empty($options['confirm_cancel_paid'])) {
                $pdo->rollBack();
                return [
                    'ok'      => false,
                    'http'    => 409,
                    'code'    => 'CONFIRM_CANCEL_PAID',
                    'message' => "Đơn hàng #{$order['order_code']} đã thanh toán. Vui lòng xác nhận hủy đơn (sau khi hủy cần xử lý hoàn tiền riêng).",
                ];
            }

            $curPayStatus = strtolower((string)($order['payment_status'] ?? 'unpaid'));
            $curPayMethod = strtolower((string)($order['payment_method'] ?? 'cod'));

            // Ngăn trạng thái mâu thuẫn giữa thanh toán và tiến trình đơn hàng
            if ($curPayStatus === 'refunded' && $newStatus !== 'cancelled') {
                $pdo->rollBack();
                return [
                    'ok'      => false,
                    'http'    => 409,
                    'code'    => 'CONFLICTING_PAYMENT_STATUS',
                    'message' => "Đơn hàng #{$order['order_code']} đã hoàn tiền toàn bộ, không thể chuyển sang trạng thái đang xử lý hoặc Hoàn tất.",
                ];
            }

            if ($newStatus === 'completed') {
                if (in_array($curPayStatus, ['refunded', 'partially_refunded'], true)) {
                    $pdo->rollBack();
                    return [
                        'ok'      => false,
                        'http'    => 409,
                        'code'    => 'CONFLICTING_PAYMENT_STATUS',
                        'message' => "Đơn hàng #{$order['order_code']} đã phát sinh hoàn tiền, không thể chuyển sang trạng thái Hoàn tất.",
                    ];
                }
                if ($curPayMethod !== 'cod' && $curPayStatus !== 'paid') {
                    $pdo->rollBack();
                    return [
                        'ok'      => false,
                        'http'    => 409,
                        'code'    => 'UNPAID_ONLINE_ORDER',
                        'message' => "Đơn thanh toán online #{$order['order_code']} chưa được xác nhận Đã thanh toán, không thể chuyển sang Hoàn tất.",
                    ];
                }
            }

            $updateSql = "UPDATE orders SET order_status = :status";
            $params = [':status' => $newStatus, ':id' => $orderId];

            $photoProof = isset($options['photoProof']) ? trim((string)$options['photoProof']) : '';
            if ($photoProof !== '') {
                $updateSql .= ", photo_proof = :photo";
                $params[':photo'] = $photoProof;
            }

            // Chỉ tự động ghi nhận đã thu tiền khi COD chưa thanh toán hoàn tất giao hàng
            $paymentChangedToPaid = false;
            if ($newStatus === 'completed' && $curPayMethod === 'cod' && !in_array($curPayStatus, ['paid', 'refunded', 'partially_refunded'], true)) {
                $nowStr = bloomora_now();
                $updateSql .= ", payment_status = 'paid', paid_amount = total_amount, payment_confirmed_at = COALESCE(payment_confirmed_at, :pcat)";
                $params[':pcat'] = $nowStr;
                $pdo->prepare("UPDATE payments SET status = 'paid', paid_at = COALESCE(paid_at, :now) WHERE order_id = :oid AND status IN ('pending','processing')")
                    ->execute([':now' => $nowStr, ':oid' => $orderId]);
                $paymentChangedToPaid = true;
            }

            $updateSql .= " WHERE id = :id";
            $pdo->prepare($updateSql)->execute($params);

            if ($paymentChangedToPaid) {
                self::recordChangeLog($pdo, $orderId, $adminId, 'payment_status', 'payment_status', (string)$order['payment_status'], 'paid', 'Thu tiền COD khi hoàn tất giao hàng');
            }

            // Xử lý hoàn kho 1 lần duy nhất & hoàn voucher khi chuyển sang CANCELLED
            if ($newStatus === 'cancelled') {
                if (($order['payment_status'] ?? '') === 'paid') {
                    $pdo->prepare("UPDATE payments SET needs_reconciliation = 1, reconciliation_note = :n WHERE order_id = :oid AND status = 'paid'")
                        ->execute([
                            ':n'   => "Đơn đã thanh toán bị hủy bởi Admin #{$adminId} — chờ xử lý hoàn tiền",
                            ':oid' => $orderId,
                        ]);
                } else {
                    $pdo->prepare("UPDATE payments SET status = 'cancelled' WHERE order_id = :oid AND status IN ('pending','processing')")
                        ->execute([':oid' => $orderId]);
                    $pdo->prepare("UPDATE orders SET payment_status = 'cancelled' WHERE id = :oid AND payment_status IN ('pending','processing')")
                        ->execute([':oid' => $orderId]);
                }

                self::refundStockIdempotent($pdo, $order, $adminId);

                try {
                    if (class_exists('PromotionService')) {
                        PromotionService::refundVoucherForOrder($pdo, $orderId);
                    }
                } catch (Throwable $ignore) {
                }
            }

            $cleanNote = trim($note) !== '' ? sanitize_string($note, 255) : "Cập nhật trạng thái: {$oldStatus} -> {$newStatus}";
            $pdo->prepare("INSERT INTO order_status_history (order_id, status, note, created_by) VALUES (:oid, :st, :nt, :uid)")
                ->execute([':oid' => $orderId, ':st' => $newStatus, ':nt' => $cleanNote, ':uid' => $adminId]);

            self::recordChangeLog($pdo, $orderId, $adminId, 'order_status', 'order_status', $oldStatus, $newStatus, $cleanNote);
            log_activity($adminId, 'update_order_status', 'orders', $orderId, "Đơn #{$order['order_code']}: {$oldStatus} -> {$newStatus}");

            $pdo->commit();

            return [
                'ok'           => true,
                'http'         => 200,
                'message'      => "Đã cập nhật trạng thái đơn #{$order['order_code']}.",
                'order_status' => $newStatus,
            ];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('[OrderManagementService::changeOrderStatus] ' . $e->getMessage());
            return ['ok' => false, 'http' => 500, 'message' => 'Lỗi hệ thống khi cập nhật trạng thái đơn hàng.'];
        }
    }

    /**
     * Cập nhật trạng thái thanh toán theo đúng quyền hạn và bằng chứng giao dịch hợp lệ.
     */
    public static function updatePaymentStatus(
        PDO $pdo,
        int $orderId,
        string $newPayStatus,
        int $adminId,
        string $roleName,
        array $options = []
    ): array {
        $newPayStatus = strtolower(trim($newPayStatus));
        if ($orderId <= 0 || !in_array($newPayStatus, self::VALID_PAYMENT_STATUSES, true)) {
            return ['ok' => false, 'http' => 400, 'message' => 'Trạng thái thanh toán không hợp lệ.'];
        }

        // Phân quyền chặt chẽ
        $canManagePayments = in_array($roleName, ['admin', 'manager'], true);
        $isShipperCod      = ($roleName === 'shipper' && $newPayStatus === 'paid');
        if (!$canManagePayments && !$isShipperCod) {
            return ['ok' => false, 'http' => 403, 'message' => 'Bạn không có quyền thay đổi trạng thái thanh toán.'];
        }

        $reason = sanitize_string((string)($options['reason'] ?? ''), 255);
        $txRef  = sanitize_string((string)($options['transaction_ref'] ?? ''), 120);

        $pdo->beginTransaction();
        try {
            $st = $pdo->prepare("SELECT * FROM orders WHERE id = :id FOR UPDATE");
            $st->execute([':id' => $orderId]);
            $order = $st->fetch(PDO::FETCH_ASSOC);

            if (!$order) {
                $pdo->rollBack();
                return ['ok' => false, 'http' => 404, 'message' => 'Không tìm thấy đơn hàng.'];
            }

            $oldPayStatus = strtolower((string)$order['payment_status']);
            $orderStatus  = strtolower((string)$order['order_status']);
            $method       = strtolower((string)$order['payment_method']);

            if ($oldPayStatus === $newPayStatus) {
                $pdo->commit();
                return ['ok' => true, 'http' => 200, 'message' => 'Trạng thái thanh toán giữ nguyên.', 'payment_status' => $newPayStatus];
            }

            if ($orderStatus === 'completed') {
                $pdo->rollBack();
                return [
                    'ok'      => false,
                    'http'    => 409,
                    'code'    => 'ORDER_COMPLETED_LOCKED',
                    'message' => 'Đơn hàng đã Hoàn tất không cho phép thay đổi trạng thái thanh toán trực tiếp. Nếu cần hoàn tiền sau hoàn tất, vui lòng thực hiện qua quy trình Hoàn tiền riêng (mục Quản lý Thanh toán) với quyền Quản trị viên (Admin).',
                ];
            }

            if ($oldPayStatus === 'refunded') {
                $pdo->rollBack();
                return ['ok' => false, 'http' => 409, 'message' => 'Đơn hàng đã hoàn tiền toàn bộ, không thể thay đổi trạng thái thanh toán.'];
            }

            if (!self::canTransitionPaymentStatus($oldPayStatus, $newPayStatus, $orderStatus)) {
                $pdo->rollBack();
                return [
                    'ok'      => false,
                    'http'    => 409,
                    'code'    => 'INVALID_PAYMENT_TRANSITION',
                    'message' => "Không cho phép chuyển trạng thái thanh toán từ \"{$oldPayStatus}\" sang \"{$newPayStatus}\" khi đơn hàng đang ở trạng thái \"{$orderStatus}\".",
                ];
            }

            if (in_array($newPayStatus, ['refunded', 'partially_refunded'], true)) {
                if (!in_array($oldPayStatus, ['paid', 'partially_refunded'], true)) {
                    $pdo->rollBack();
                    return ['ok' => false, 'http' => 409, 'message' => 'Chỉ có thể hoàn tiền cho đơn đã thanh toán.'];
                }
                if (empty($options['confirm_refund'])) {
                    $pdo->rollBack();
                    return [
                        'ok'      => false,
                        'http'    => 409,
                        'code'    => 'CONFIRM_REFUND',
                        'message' => "Xác nhận chuyển trạng thái sang hoàn tiền cho đơn #{$order['order_code']}?",
                    ];
                }
                if (mb_strlen($reason, 'UTF-8') < 5) {
                    $pdo->rollBack();
                    return [
                        'ok'      => false,
                        'http'    => 422,
                        'code'    => 'REQUIRE_REFUND_REASON',
                        'message' => 'Vui lòng nhập lý do hoàn tiền rõ ràng (tối thiểu 5 ký tự).',
                    ];
                }
            }

            // Chống đánh dấu PAID giả cho đơn thanh toán online
            if ($newPayStatus === 'paid') {
                if ($order['order_status'] === 'cancelled') {
                    $pdo->rollBack();
                    return ['ok' => false, 'http' => 409, 'message' => 'Không thể xác nhận thanh toán cho đơn hàng đã hủy.'];
                }

                if ($method !== 'cod') {
                    $pStmt = $pdo->prepare("SELECT id, status, provider_transaction_id FROM payments WHERE order_id = :oid ORDER BY id DESC LIMIT 1");
                    $pStmt->execute([':oid' => $orderId]);
                    $payRow = $pStmt->fetch(PDO::FETCH_ASSOC);
                    $hasVerifiedPay = $payRow && ($payRow['status'] === 'paid');

                    if (!$hasVerifiedPay && mb_strlen($txRef, 'UTF-8') < 6) {
                        $pdo->rollBack();
                        return [
                            'ok'      => false,
                            'http'    => 422,
                            'code'    => 'REQUIRE_TX_PROOF',
                            'message' => 'Đơn thanh toán online chỉ được đánh dấu Đã thanh toán khi có mã giao dịch ngân hàng/SePay hợp lệ (>= 6 ký tự) hoặc webhook đã xác minh.',
                        ];
                    }
                    if (!$hasVerifiedPay && mb_strlen($reason, 'UTF-8') < 5) {
                        $pdo->rollBack();
                        return [
                            'ok'      => false,
                            'http'    => 422,
                            'code'    => 'REQUIRE_TX_PROOF',
                            'message' => 'Vui lòng nhập lý do đối soát thủ công tối thiểu 5 ký tự.',
                        ];
                    }
                }

                $nowStr = bloomora_now();
                $pdo->prepare("
                    UPDATE orders
                    SET payment_status = 'paid',
                        paid_amount = total_amount,
                        payment_confirmed_at = COALESCE(payment_confirmed_at, :pcat),
                        order_status = CASE WHEN order_status IN ('pending_payment', 'received') THEN 'confirmed' ELSE order_status END
                    WHERE id = :id
                ")->execute([':pcat' => $nowStr, ':id' => $orderId]);

                $pdo->prepare("
                    UPDATE payments
                    SET status = 'paid',
                        paid_at = COALESCE(paid_at, :now),
                        provider_transaction_id = COALESCE(provider_transaction_id, NULLIF(:ptx, '')),
                        needs_reconciliation = 0
                    WHERE order_id = :oid
                ")->execute([':now' => $nowStr, ':ptx' => $txRef, ':oid' => $orderId]);
            } else {
                $pdo->prepare("UPDATE orders SET payment_status = :ps WHERE id = :id")
                    ->execute([':ps' => $newPayStatus, ':id' => $orderId]);
                $pdo->prepare("UPDATE payments SET status = :ps WHERE order_id = :oid")
                    ->execute([':ps' => $newPayStatus, ':oid' => $orderId]);
            }

            $logReason = $reason !== '' ? $reason : ($txRef !== '' ? "Mã GD đối soát: {$txRef}" : "Cập nhật bởi Admin #{$adminId}");
            self::recordChangeLog($pdo, $orderId, $adminId, 'payment_status', 'payment_status', $oldPayStatus, $newPayStatus, $logReason);
            log_activity($adminId, 'update_payment_status', 'orders', $orderId, "Thanh toán đơn #{$order['order_code']}: {$oldPayStatus} -> {$newPayStatus} ({$logReason})");

            $pdo->commit();
            return [
                'ok'             => true,
                'http'           => 200,
                'message'        => "Đã cập nhật trạng thái thanh toán đơn #{$order['order_code']}.",
                'payment_status' => $newPayStatus,
            ];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('[OrderManagementService::updatePaymentStatus] ' . $e->getMessage());
            return ['ok' => false, 'http' => 500, 'message' => 'Lỗi hệ thống khi cập nhật thanh toán.'];
        }
    }

    /**
     * Chỉnh sửa đầy đủ đơn hàng (Khách hàng, Địa chỉ, Sản phẩm/SL, Phí ship, Giảm giá, Phương thức TT, Ghi chú).
     * Backend tự tính lại tổng tiền, kiểm tra tồn kho theo delta, ghi log trước/sau và xử lý chênh lệch nếu đơn đã thanh toán.
     */
    public static function editOrderFull(PDO $pdo, int $orderId, array $input, int $adminId, string $roleName): array
    {
        if ($orderId <= 0) {
            return ['ok' => false, 'http' => 400, 'message' => 'Mã đơn hàng không hợp lệ.'];
        }

        $pdo->beginTransaction();
        try {
            $st = $pdo->prepare("SELECT * FROM orders WHERE id = :id FOR UPDATE");
            $st->execute([':id' => $orderId]);
            $order = $st->fetch(PDO::FETCH_ASSOC);

            if (!$order) {
                $pdo->rollBack();
                return ['ok' => false, 'http' => 404, 'message' => 'Không tìm thấy đơn hàng.'];
            }

            $isTerminalOrder = in_array((string)$order['order_status'], ['completed', 'cancelled'], true)
                || in_array((string)$order['payment_status'], ['refunded', 'partially_refunded'], true);

            // Đơn đã hoàn thành / hủy / hoàn tiền: chỉ cho phép cập nhật ghi chú nội bộ
            if ($isTerminalOrder) {
                $newNotes = trim((string)($input['notes'] ?? ($order['notes'] ?? '')));
                $oldNotes = (string)($order['notes'] ?? '');
                if ($newNotes !== $oldNotes) {
                    $pdo->prepare("UPDATE orders SET notes = :nt WHERE id = :id")
                        ->execute([':nt' => $newNotes !== '' ? $newNotes : null, ':id' => $orderId]);
                    self::recordChangeLog($pdo, $orderId, $adminId, 'edit_order', 'notes', $oldNotes, $newNotes, 'Cập nhật ghi chú trên đơn đã đóng/hoàn tất');
                }
                $pdo->commit();
                return [
                    'ok'      => true,
                    'http'    => 200,
                    'locked'  => true,
                    'message' => "Đơn #{$order['order_code']} đã đóng/hoàn tất/hủy nên chỉ lưu ghi chú nội bộ (không sửa sản phẩm & số tiền).",
                ];
            }

            // Kiểm tra dữ liệu người nhận & người gửi
            $senderName      = sanitize_string($input['sender_name'] ?? $order['sender_name'], 100);
            $senderPhone     = sanitize_string($input['sender_phone'] ?? $order['sender_phone'], 20);
            $receiverName    = sanitize_string($input['receiver_name'] ?? '', 100);
            $receiverPhone   = sanitize_string($input['receiver_phone'] ?? '', 20);
            $receiverAddress = sanitize_string($input['receiver_address'] ?? '', 255);
            $city            = sanitize_string($input['city'] ?? ($order['city'] ?? 'Đắk Lắk'), 50);
            $deliveryDate    = trim((string)($input['delivery_date'] ?? $order['delivery_date']));
            $deliverySlot    = sanitize_string($input['delivery_time_slot'] ?? $order['delivery_time_slot'], 50);
            $cardMsg         = trim((string)($input['card_message'] ?? ''));
            $ribbonMsg       = sanitize_string($input['ribbon_message'] ?? '', 255);
            $notes           = trim((string)($input['notes'] ?? ''));

            if ($receiverName === '' || $receiverPhone === '' || $receiverAddress === '') {
                $pdo->rollBack();
                return ['ok' => false, 'http' => 400, 'message' => 'Vui lòng nhập đầy đủ họ tên, SĐT và địa chỉ nhận hoa.'];
            }

            $rawMethod = strtolower(trim((string)($input['payment_method'] ?? $order['payment_method'])));
            $validMethods = ['cod', 'vietqr', 'vnpay', 'momo', 'bank_transfer'];
            $paymentMethod = in_array($rawMethod, $validMethods, true) ? $rawMethod : (string)$order['payment_method'];
            if ((string)$order['payment_status'] === 'paid' && $paymentMethod !== (string)$order['payment_method']) {
                $pdo->rollBack();
                return ['ok' => false, 'http' => 409, 'message' => 'Không thể đổi phương thức thanh toán khi đơn hàng đã thanh toán.'];
            }

            $shippingFee    = max(0.0, round((float)($input['shipping_fee'] ?? $order['shipping_fee']), 2));
            $discountAmount = max(0.0, round((float)($input['discount_amount'] ?? $order['discount_amount']), 2));

            // Xử lý danh sách sản phẩm & delta tồn kho
            $reqItems = isset($input['items']) && is_array($input['items']) ? $input['items'] : null;
            $oldItems = $pdo->prepare("SELECT * FROM order_items WHERE order_id = :oid");
            $oldItems->execute([':oid' => $orderId]);
            $existingItems = $oldItems->fetchAll(PDO::FETCH_ASSOC);

            $newSubtotal = (float)$order['subtotal'];
            $rebuiltItems = null;

            if ($reqItems !== null) {
                if (empty($reqItems)) {
                    $pdo->rollBack();
                    return ['ok' => false, 'http' => 400, 'message' => 'Đơn hàng phải có ít nhất 1 sản phẩm.'];
                }

                // Gom số lượng cũ theo key product_id:variant_id
                $oldQtyMap = [];
                foreach ($existingItems as $ei) {
                    $key = (int)$ei['product_id'] . ':' . (int)($ei['variant_id'] ?? 0);
                    $oldQtyMap[$key] = ($oldQtyMap[$key] ?? 0) + (int)$ei['quantity'];
                }

                // Gom số lượng mới theo key product_id:variant_id
                $mergedNew = [];
                $productIdsToLock = [];
                foreach ($reqItems as $ri) {
                    $pid = (int)($ri['product_id'] ?? 0);
                    $vid = !empty($ri['variant_id']) ? (int)$ri['variant_id'] : 0;
                    $qty = max(1, (int)($ri['quantity'] ?? 1));
                    if ($pid <= 0) {
                        $pdo->rollBack();
                        return ['ok' => false, 'http' => 400, 'message' => 'Có sản phẩm không hợp lệ trong danh sách chỉnh sửa.'];
                    }
                    $key = $pid . ':' . $vid;
                    if (!isset($mergedNew[$key])) {
                        $mergedNew[$key] = ['product_id' => $pid, 'variant_id' => $vid, 'quantity' => 0];
                    }
                    $mergedNew[$key]['quantity'] += $qty;
                    $productIdsToLock[$pid] = true;
                }
                foreach ($existingItems as $ei) {
                    $productIdsToLock[(int)$ei['product_id']] = true;
                }

                // Khóa các product rows theo thứ tự ID tăng dần để tránh deadlock giữa 2 Admin
                $sortedPids = array_keys($productIdsToLock);
                sort($sortedPids, SORT_NUMERIC);
                $lockedProducts = [];
                $pLockStmt = $pdo->prepare("SELECT id, sku, name, price, sale_price, stock_quantity, is_active FROM products WHERE id = :id FOR UPDATE");
                foreach ($sortedPids as $lockPid) {
                    $pLockStmt->execute([':id' => $lockPid]);
                    $pRow = $pLockStmt->fetch(PDO::FETCH_ASSOC);
                    if ($pRow) {
                        $lockedProducts[$lockPid] = $pRow;
                    }
                }

                $newQtyMap = [];
                $rebuiltItems = [];
                $newSubtotal = 0.0;

                foreach ($mergedNew as $key => $item) {
                    $pid = $item['product_id'];
                    $vid = $item['variant_id'];
                    $qty = $item['quantity'];
                    $newQtyMap[$key] = $qty;

                    $prod = $lockedProducts[$pid] ?? null;
                    if (!$prod) {
                        $pdo->rollBack();
                        return ['ok' => false, 'http' => 404, 'message' => "Sản phẩm ID #{$pid} không tồn tại."];
                    }

                    $unitPrice = ($prod['sale_price'] !== null && (float)$prod['sale_price'] > 0 && (float)$prod['sale_price'] < (float)$prod['price'])
                        ? (float)$prod['sale_price']
                        : (float)$prod['price'];
                    $varName = null;
                    $varSku  = null;

                    if ($vid > 0) {
                        $vStmt = $pdo->prepare("SELECT id, variant_name, sku, price, stock_quantity FROM product_variants WHERE id = :vid AND product_id = :pid FOR UPDATE");
                        $vStmt->execute([':vid' => $vid, ':pid' => $pid]);
                        $vRow = $vStmt->fetch(PDO::FETCH_ASSOC);
                        if (!$vRow) {
                            $pdo->rollBack();
                            return ['ok' => false, 'http' => 404, 'message' => "Biến thể #{$vid} của sản phẩm \"{$prod['name']}\" không tồn tại."];
                        }
                        $unitPrice = (float)$vRow['price'];
                        $varName   = $vRow['variant_name'];
                        $varSku    = $vRow['sku'];
                    }

                    $lineTotal = round($unitPrice * $qty, 2);
                    $newSubtotal = round($newSubtotal + $lineTotal, 2);

                    $rebuiltItems[] = [
                        'product_id'   => $pid,
                        'variant_id'   => $vid > 0 ? $vid : null,
                        'product_name' => $prod['name'],
                        'variant_name' => $varName,
                        'product_sku'  => $prod['sku'],
                        'variant_sku'  => $varSku,
                        'unit_price'   => $unitPrice,
                        'quantity'     => $qty,
                        'total_price'  => $lineTotal,
                    ];
                }

                // Kiểm tra & điều chỉnh tồn kho đúng theo DELTA (không trừ kho 2 lần!)
                $allKeys = array_unique(array_merge(array_keys($oldQtyMap), array_keys($newQtyMap)));
                foreach ($allKeys as $key) {
                    [$pidStr, $vidStr] = explode(':', $key);
                    $pid = (int)$pidStr;
                    $vid = (int)$vidStr;
                    $oldQ = $oldQtyMap[$key] ?? 0;
                    $newQ = $newQtyMap[$key] ?? 0;
                    $delta = $newQ - $oldQ; // >0: lấy thêm từ kho; <0: trả bớt về kho
                    if ($delta === 0) {
                        continue;
                    }

                    if ($vid > 0) {
                        $vCur = $pdo->prepare("SELECT stock_quantity, variant_name FROM product_variants WHERE id = :vid FOR UPDATE");
                        $vCur->execute([':vid' => $vid]);
                        $vr = $vCur->fetch(PDO::FETCH_ASSOC);
                        $curStock = (int)($vr['stock_quantity'] ?? 0);
                        if ($delta > 0 && $curStock < $delta) {
                            $pdo->rollBack();
                            return ['ok' => false, 'http' => 409, 'message' => "Biến thể \"{$vr['variant_name']}\" chỉ còn {$curStock} sản phẩm trong kho."];
                        }
                        $nextStock = $curStock - $delta;
                        $pdo->prepare("UPDATE product_variants SET stock_quantity = :q WHERE id = :vid")
                            ->execute([':q' => $nextStock, ':vid' => $vid]);
                        // Đồng bộ tổng kho sản phẩm cha
                        $sumSt = $pdo->prepare("SELECT COALESCE(SUM(stock_quantity), 0) FROM product_variants WHERE product_id = :pid AND status = 'active'");
                        $sumSt->execute([':pid' => $pid]);
                        $totParent = (int)$sumSt->fetchColumn();
                        $stLabel = $totParent <= 0 ? 'out_of_stock' : ($totParent <= 5 ? 'low_stock' : 'in_stock');
                        $pdo->prepare("UPDATE products SET stock_quantity = :tot, stock_status = :st WHERE id = :pid")
                            ->execute([':tot' => $totParent, ':st' => $stLabel, ':pid' => $pid]);
                        self::logInventoryDelta($pdo, $pid, $vid, -$delta, $nextStock, $orderId, $adminId, "Điều chỉnh SL khi sửa đơn #{$order['order_code']}");
                    } else {
                        $prod = $lockedProducts[$pid];
                        $curStock = (int)$prod['stock_quantity'];
                        if ($delta > 0 && $curStock < $delta) {
                            $pdo->rollBack();
                            return ['ok' => false, 'http' => 409, 'message' => "Sản phẩm \"{$prod['name']}\" chỉ còn {$curStock} trong kho."];
                        }
                        $nextStock = $curStock - $delta;
                        $stLabel = $nextStock <= 0 ? 'out_of_stock' : ($nextStock <= 5 ? 'low_stock' : 'in_stock');
                        $pdo->prepare("UPDATE products SET stock_quantity = :q, stock_status = :st WHERE id = :pid")
                            ->execute([':q' => $nextStock, ':st' => $stLabel, ':pid' => $pid]);
                        $lockedProducts[$pid]['stock_quantity'] = $nextStock;
                        self::logInventoryDelta($pdo, $pid, null, -$delta, $nextStock, $orderId, $adminId, "Điều chỉnh SL khi sửa đơn #{$order['order_code']}");
                    }
                }

                // Ghi lại order_items mới
                $pdo->prepare("DELETE FROM order_items WHERE order_id = :oid")->execute([':oid' => $orderId]);
                $insItem = $pdo->prepare("
                    INSERT INTO order_items (order_id, product_id, variant_id, product_name, variant_name, product_sku, variant_sku, unit_price, quantity, total_price)
                    VALUES (:oid, :pid, :vid, :pn, :vn, :psku, :vsku, :up, :q, :tot)
                ");
                foreach ($rebuiltItems as $ri) {
                    $insItem->execute([
                        ':oid'  => $orderId,
                        ':pid'  => $ri['product_id'],
                        ':vid'  => $ri['variant_id'],
                        ':pn'   => $ri['product_name'],
                        ':vn'   => $ri['variant_name'],
                        ':psku' => $ri['product_sku'],
                        ':vsku' => $ri['variant_sku'],
                        ':up'   => $ri['unit_price'],
                        ':q'    => $ri['quantity'],
                        ':tot'  => $ri['total_price'],
                    ]);
                }
            }

            // Server tự tính lại tổng tiền (không tin tổng tiền từ Frontend)
            $maxDiscount = round($newSubtotal + $shippingFee, 2);
            if ($discountAmount > $maxDiscount) {
                $discountAmount = $maxDiscount;
            }
            $newTotal = round(max(0.0, $newSubtotal + $shippingFee - $discountAmount), 2);
            $oldTotal = round((float)$order['total_amount'], 2);
            $priceDiff = round($newTotal - $oldTotal, 2);

            // Nếu đơn ĐÃ THANH TOÁN mà tổng tiền thay đổi -> KHÔNG tự ý sửa số tiền giao dịch SePay, gắn cờ đối soát chênh lệch!
            $reconciliationWarning = null;
            if ((string)$order['payment_status'] === 'paid' && abs($priceDiff) > 0.01) {
                $diffText = $priceDiff > 0
                    ? 'Khách cần thanh toán thêm +' . number_format($priceDiff, 0, ',', '.') . 'đ'
                    : 'Cần hoàn lại khách ' . number_format(abs($priceDiff), 0, ',', '.') . 'đ';
                $reconciliationWarning = "Đơn #{$order['order_code']} đã thanh toán trước đó (" . number_format($oldTotal, 0, ',', '.') . "đ -> " . number_format($newTotal, 0, ',', '.') . "đ). {$diffText}. Giao dịch SePay gốc được giữ nguyên.";

                $pdo->prepare("UPDATE payments SET needs_reconciliation = 1, reconciliation_note = :n WHERE order_id = :oid AND status = 'paid'")
                    ->execute([':n' => sanitize_string($reconciliationWarning, 255), ':oid' => $orderId]);
                self::recordChangeLog($pdo, $orderId, $adminId, 'price_adjustment', 'total_amount', (string)$oldTotal, (string)$newTotal, $reconciliationWarning);
            }

            // Cập nhật đơn hàng
            $pdo->prepare("
                UPDATE orders
                SET sender_name = :sn, sender_phone = :sp,
                    receiver_name = :rn, receiver_phone = :rp, receiver_address = :ra, city = :ct,
                    delivery_date = COALESCE(NULLIF(:dd, ''), delivery_date),
                    delivery_time_slot = COALESCE(NULLIF(:ds, ''), delivery_time_slot),
                    card_message = :cm, ribbon_message = :rm, notes = :nt,
                    payment_method = :pm, subtotal = :sub, shipping_fee = :ship, discount_amount = :disc, total_amount = :tot
                WHERE id = :id
            ")->execute([
                ':sn'   => $senderName,
                ':sp'   => $senderPhone,
                ':rn'   => $receiverName,
                ':rp'   => $receiverPhone,
                ':ra'   => $receiverAddress,
                ':ct'   => $city,
                ':dd'   => $deliveryDate,
                ':ds'   => $deliverySlot,
                ':cm'   => $cardMsg !== '' ? $cardMsg : null,
                ':rm'   => $ribbonMsg !== '' ? $ribbonMsg : null,
                ':nt'   => $notes !== '' ? $notes : null,
                ':pm'   => $paymentMethod,
                ':sub'  => $newSubtotal,
                ':ship' => $shippingFee,
                ':disc' => $discountAmount,
                ':tot'  => $newTotal,
                ':id'   => $orderId,
            ]);

            // Lưu vết các trường thay đổi chính
            $trackFields = [
                'receiver_name'    => [$order['receiver_name'], $receiverName],
                'receiver_phone'   => [$order['receiver_phone'], $receiverPhone],
                'receiver_address' => [$order['receiver_address'], $receiverAddress],
                'city'             => [$order['city'] ?? '', $city],
                'shipping_fee'     => [(string)$order['shipping_fee'], (string)$shippingFee],
                'discount_amount'  => [(string)$order['discount_amount'], (string)$discountAmount],
                'total_amount'     => [(string)$oldTotal, (string)$newTotal],
                'payment_method'   => [$order['payment_method'], $paymentMethod],
            ];
            foreach ($trackFields as $fname => [$ov, $nv]) {
                if ((string)$ov !== (string)$nv) {
                    self::recordChangeLog($pdo, $orderId, $adminId, 'edit_order', $fname, (string)$ov, (string)$nv, 'Chỉnh sửa đơn hàng từ Admin');
                }
            }
            if ($rebuiltItems !== null) {
                $oldSummary = implode(', ', array_map(fn($i) => $i['product_name'] . ' x' . $i['quantity'], $existingItems));
                $newSummary = implode(', ', array_map(fn($i) => $i['product_name'] . ' x' . $i['quantity'], $rebuiltItems));
                if ($oldSummary !== $newSummary) {
                    self::recordChangeLog($pdo, $orderId, $adminId, 'edit_order', 'order_items', $oldSummary, $newSummary, 'Cập nhật sản phẩm/số lượng đơn');
                }
            }

            log_activity($adminId, 'edit_order_full', 'orders', $orderId, "Cập nhật đầy đủ đơn #{$order['order_code']} (Tổng mới: {$newTotal})");
            $pdo->commit();

            return [
                'ok'                     => true,
                'http'                   => 200,
                'message'                => $reconciliationWarning ?: "Đã lưu thay đổi đơn hàng #{$order['order_code']} (Tổng tiền mới: " . number_format($newTotal, 0, ',', '.') . "đ).",
                'total_amount'           => $newTotal,
                'price_difference'       => $priceDiff,
                'reconciliation_warning' => $reconciliationWarning,
            ];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('[OrderManagementService::editOrderFull] ' . $e->getMessage());
            return ['ok' => false, 'http' => 500, 'message' => 'Lỗi hệ thống khi lưu chỉnh sửa đơn hàng.'];
        }
    }

    /**
     * Hoàn kho idempotent khi hủy đơn: kiểm tra inventory_logs trước để đảm bảo không bao giờ hoàn kho 2 lần.
     */
    private static function refundStockIdempotent(PDO $pdo, array $order, int $adminId): void
    {
        $orderId = (int)$order['id'];
        $chk = $pdo->prepare("SELECT COUNT(*) FROM inventory_logs WHERE order_id = :oid AND reason = 'cancel_refund'");
        $chk->execute([':oid' => $orderId]);
        if ((int)$chk->fetchColumn() > 0) {
            return; // Đã hoàn kho trước đó rồi -> tuyệt đối không cộng lần 2
        }

        $itemsStmt = $pdo->prepare("SELECT product_id, variant_id, variant_name, quantity FROM order_items WHERE order_id = :oid");
        $itemsStmt->execute([':oid' => $orderId]);
        $items = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);

        $invUpdate    = $pdo->prepare("UPDATE products SET stock_quantity = stock_quantity + :q WHERE id = :pid");
        $varUpdate    = $pdo->prepare("UPDATE product_variants SET stock_quantity = stock_quantity + :q WHERE id = :vid");
        $remSel       = $pdo->prepare("SELECT stock_quantity FROM products WHERE id = :pid");
        $varRemSel    = $pdo->prepare("SELECT stock_quantity FROM product_variants WHERE id = :vid");
        $statusUpd    = $pdo->prepare("UPDATE products SET stock_status = :st WHERE id = :pid");
        $parentSync   = $pdo->prepare("UPDATE products SET stock_quantity = :tot, stock_status = :st WHERE id = :pid");
        $varSumSel    = $pdo->prepare("SELECT COALESCE(SUM(stock_quantity), 0) FROM product_variants WHERE product_id = :pid AND status = 'active'");
        $comboCompSel = $pdo->prepare("SELECT component_product_id, component_variant_id, component_name, quantity FROM product_combo_items WHERE combo_product_id = :pid AND component_product_id IS NOT NULL");

        $refundOne = function (int $pid, ?int $vid, int $qty, string $noteText) use (
            $pdo, $invUpdate, $varUpdate, $remSel, $varRemSel, $statusUpd, $parentSync, $varSumSel, $orderId, $adminId
        ) {
            $statusCalc = fn(int $rem): string => $rem <= 0 ? 'out_of_stock' : ($rem <= 5 ? 'low_stock' : 'in_stock');
            if ($vid && $vid > 0) {
                $varUpdate->execute([':q' => $qty, ':vid' => $vid]);
                $varRemSel->execute([':vid' => $vid]);
                $rem = (int)$varRemSel->fetchColumn();
                $varSumSel->execute([':pid' => $pid]);
                $tot = (int)$varSumSel->fetchColumn();
                $parentSync->execute([':tot' => $tot, ':st' => $statusCalc($tot), ':pid' => $pid]);
            } else {
                $invUpdate->execute([':q' => $qty, ':pid' => $pid]);
                $remSel->execute([':pid' => $pid]);
                $rem = (int)$remSel->fetchColumn();
                $statusUpd->execute([':st' => $statusCalc($rem), ':pid' => $pid]);
            }
            self::logInventoryDelta($pdo, $pid, $vid, $qty, $rem, $orderId, $adminId, $noteText, 'cancel_refund');
        };

        foreach ($items as $it) {
            $pid = (int)$it['product_id'];
            $vid = !empty($it['variant_id']) ? (int)$it['variant_id'] : null;
            $qty = (int)$it['quantity'];
            $vLabel = !empty($it['variant_name']) ? ' [' . $it['variant_name'] . ']' : '';
            $refundOne($pid, $vid, $qty, 'Hoàn kho do hủy đơn ' . $order['order_code'] . $vLabel);

            $comboCompSel->execute([':pid' => $pid]);
            foreach ($comboCompSel->fetchAll(PDO::FETCH_ASSOC) as $pci) {
                $compPid = (int)$pci['component_product_id'];
                if ($compPid <= 0 || $compPid === $pid) {
                    continue;
                }
                $compVid = !empty($pci['component_variant_id']) ? (int)$pci['component_variant_id'] : null;
                $compQty = max(1, (int)ceil((float)$pci['quantity'] * $qty));
                $refundOne($compPid, $compVid, $compQty, 'Hoàn kho combo (' . $pci['component_name'] . ') do hủy đơn ' . $order['order_code']);
            }
        }
    }

    private static function logInventoryDelta(
        PDO $pdo,
        int $pid,
        ?int $vid,
        int $changeQty,
        int $remQty,
        int $orderId,
        int $adminId,
        string $note,
        string $reason = ''
    ): void {
        if ($reason === '') {
            $reason = $changeQty < 0 ? 'sale' : 'audit_adjustment';
        }
        try {
            $pdo->prepare("
                INSERT INTO inventory_logs (product_id, variant_id, change_quantity, remaining_quantity, reason, order_id, user_id, note, created_at)
                VALUES (:pid, :vid, :chg, :rem, :rsn, :oid, :uid, :note, NOW())
            ")->execute([
                ':pid'  => $pid,
                ':vid'  => ($vid && $vid > 0) ? $vid : null,
                ':chg'  => $changeQty,
                ':rem'  => $remQty,
                ':rsn'  => $reason,
                ':oid'  => $orderId,
                ':uid'  => $adminId,
                ':note' => sanitize_string($note, 255),
            ]);
        } catch (Throwable $ignore) {
        }
    }

    public static function recordChangeLog(
        PDO $pdo,
        int $orderId,
        ?int $userId,
        string $changeType,
        string $fieldName,
        ?string $oldVal,
        ?string $newVal,
        ?string $reason = null
    ): void {
        try {
            $pdo->prepare("
                INSERT INTO order_change_logs (order_id, changed_by, change_type, field_name, old_value, new_value, reason)
                VALUES (:oid, :uid, :ct, :fn, :ov, :nv, :rs)
            ")->execute([
                ':oid' => $orderId,
                ':uid' => ($userId && $userId > 0) ? $userId : null,
                ':ct'  => sanitize_string($changeType, 50),
                ':fn'  => sanitize_string($fieldName, 80),
                ':ov'  => $oldVal,
                ':nv'  => $newVal,
                ':rs'  => $reason !== null ? sanitize_string($reason, 500) : null,
            ]);
        } catch (Throwable $ignore) {
        }
    }
}
