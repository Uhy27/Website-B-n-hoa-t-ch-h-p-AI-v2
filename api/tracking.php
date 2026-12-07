<?php
declare(strict_types=1);
/** GET /api/tracking.php?code=BLxxxxx&phone=09xxxxxxxx */
require_once __DIR__ . '/../core/bootstrap.php';

api_only_method('GET');

function bloomora_mask_phone(string $phone): string
{
    $digits = preg_replace('/\D+/', '', $phone) ?? '';
    $len = strlen($digits);
    if ($len <= 4) {
        return str_repeat('*', max(4, $len));
    }
    if ($len <= 7) {
        return substr($digits, 0, 2) . str_repeat('*', $len - 4) . substr($digits, -2);
    }
    return substr($digits, 0, 3) . str_repeat('*', $len - 6) . substr($digits, -3);
}

function bloomora_check_tracking_rate_limit(string $ip): bool
{
    $safeKey = hash('sha256', trim($ip) ?: '127.0.0.1');
    $file = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'bloomora_track_rl_' . $safeKey . '.json';
    $now = time();
    $window = 600; // 10 minutes
    $maxAttempts = 20;

    $timestamps = [];
    if (is_file($file)) {
        $decoded = @json_decode((string)@file_get_contents($file), true);
        if (is_array($decoded)) {
            $timestamps = array_values(array_filter(
                $decoded,
                static fn($ts): bool => is_int($ts) && ($now - $ts) < $window
            ));
        }
    }

    if (count($timestamps) >= $maxAttempts) {
        return false;
    }

    $timestamps[] = $now;
    @file_put_contents($file, json_encode($timestamps), LOCK_EX);
    return true;
}

try {
    $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1');
    if (!bloomora_check_tracking_rate_limit($ip)) {
        json_response([
            'success' => false,
            'message' => 'Bạn đã tra cứu quá nhiều lần. Vui lòng thử lại sau ít phút.'
        ], 429);
    }

    $code = strtoupper(trim((string)($_GET['code'] ?? '')));
    $phoneDigits = preg_replace('/\D+/', '', trim((string)($_GET['phone'] ?? ''))) ?? '';

    if ($code === '' || $phoneDigits === '') {
        json_response([
            'success' => false,
            'message' => 'Vui lòng cung cấp đồng thời mã đơn hàng và số điện thoại đặt/nhận hàng.'
        ], 400);
    }

    if (!preg_match('/^[A-Z0-9_-]{3,40}$/', $code) || strlen($phoneDigits) < 8 || strlen($phoneDigits) > 15) {
        json_response([
            'success' => false,
            'message' => 'Không tìm thấy đơn hàng hoặc thông tin xác thực không khớp.'
        ], 404);
    }

    $pdo = getDBConnection();

    $sql = "SELECT o.id, o.order_code, o.order_status, o.payment_status, o.payment_method,
                   o.total_amount, o.delivery_date, o.delivery_time_slot, o.city,
                   o.photo_proof, o.payment_confirmed_at, o.created_at,
                   o.sender_phone, o.receiver_phone, o.is_anonymous
            FROM orders o
            WHERE o.order_code = :code
              AND (
                    REPLACE(REPLACE(REPLACE(REPLACE(COALESCE(o.sender_phone, ''), ' ', ''), '-', ''), '.', ''), '+', '') = :phone1
                 OR REPLACE(REPLACE(REPLACE(REPLACE(COALESCE(o.receiver_phone, ''), ' ', ''), '-', ''), '.', ''), '+', '') = :phone2
              )
            ORDER BY o.id DESC
            LIMIT 1";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':code'   => $code,
        ':phone1' => $phoneDigits,
        ':phone2' => $phoneDigits,
    ]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$row) {
        json_response([
            'success' => false,
            'message' => 'Không tìm thấy đơn hàng hoặc thông tin xác thực không khớp.'
        ], 404);
    }

    $orderId = (int)$row['id'];
    $order = [
        'id'                   => $orderId,
        'order_code'           => $row['order_code'],
        'order_status'         => $row['order_status'],
        'payment_status'       => $row['payment_status'],
        'payment_method'       => $row['payment_method'],
        'total_amount'         => (float)$row['total_amount'],
        'delivery_date'        => $row['delivery_date'],
        'delivery_time'        => $row['delivery_time_slot'],
        'city'                 => $row['city'],
        'photo_proof'          => $row['photo_proof'],
        'payment_confirmed_at' => $row['payment_confirmed_at'],
        'created_at'           => $row['created_at'],
        'is_anonymous'         => !empty($row['is_anonymous']) ? 1 : 0,
        'sender_phone_masked'  => !empty($row['is_anonymous']) ? '***.***.****' : bloomora_mask_phone((string)($row['sender_phone'] ?? '')),
        'receiver_phone_masked'=> bloomora_mask_phone((string)($row['receiver_phone'] ?? '')),
    ];

    $i = $pdo->prepare("SELECT oi.product_id, oi.variant_id, oi.product_name, oi.variant_name,
                               oi.quantity, oi.total_price, COALESCE(p.thumbnail, '') AS thumbnail
                        FROM order_items oi
                        LEFT JOIN products p ON oi.product_id = p.id
                        WHERE oi.order_id = :oid");
    $i->execute([':oid' => $orderId]);
    $items = $i->fetchAll(PDO::FETCH_ASSOC);

    $h = $pdo->prepare("SELECT status, note, created_at FROM order_status_history WHERE order_id = :oid ORDER BY id ASC");
    $h->execute([':oid' => $orderId]);
    $history = $h->fetchAll(PDO::FETCH_ASSOC);

    $payment = null;
    try {
        $payRow = PaymentService::getPaymentStatus($pdo, (string)$row['order_code']);
        if (is_array($payRow)) {
            $payment = [
                'payment_code'            => $payRow['payment_code'] ?? null,
                'payment_method'          => $payRow['payment_method'] ?? $row['payment_method'],
                'status'                  => $payRow['status'] ?? $row['payment_status'],
                'amount'                  => $payRow['amount'] ?? (float)$row['total_amount'],
                'transaction_reference'   => $payRow['transaction_reference'] ?? null,
                'provider_transaction_id' => $payRow['provider_transaction_id'] ?? null,
                'paid_at'                 => $payRow['paid_at'] ?? null,
                'refunded_amount'         => $payRow['refunded_amount'] ?? 0,
            ];
        }
    } catch (Throwable $ignore) {
    }

    json_response([
        'success' => true,
        'data'    => [
            'order'   => $order,
            'items'   => $items,
            'history' => $history,
            'payment' => $payment,
        ],
    ]);
} catch (Throwable $e) {
    error_log('[Tracking Error] ' . $e->getMessage());
    json_response(['success' => false, 'message' => 'Lỗi tra cứu đơn hàng.'], 500);
}
