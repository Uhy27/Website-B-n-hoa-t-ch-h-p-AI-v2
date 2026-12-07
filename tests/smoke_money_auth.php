<?php
declare(strict_types=1);

/**
 * BLOOMORA SMOKE TEST - Money, Orders, Inventory, Vouchers, Webhooks & Admin Auth
 * Chạy qua CLI: php tests/smoke_money_auth.php
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Forbidden');
}

require_once __DIR__ . '/../core/bootstrap.php';

$pdo = getDBConnection();
$baseUrl = rtrim((string)bloomora_env('APP_BASE_URL', 'http://localhost/flow'), '/');

$passed = 0;
$failed = 0;

function assertTrue(string $label, bool $cond, string $detail = ''): void
{
    global $passed, $failed;
    if ($cond) {
        $passed++;
        echo "[PASS] {$label}" . ($detail !== '' ? " ({$detail})" : '') . PHP_EOL;
    } else {
        $failed++;
        echo "[FAIL] {$label}" . ($detail !== '' ? " -> {$detail}" : '') . PHP_EOL;
    }
}

function httpCall(string $url, string $method = 'GET', ?string $body = null, array $headers = [], ?string $cookieFile = null): array
{
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);
    if ($body !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
    }
    if (!empty($headers)) {
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    }
    if ($cookieFile !== null) {
        curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
        curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
    }
    $resp = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return ['code' => $code, 'body' => (string)$resp, 'json' => json_decode((string)$resp, true)];
}

echo "=== BLOOMORA SMOKE TEST (CLI) ===\n";

// Tìm 1 sản phẩm đang active và còn tồn kho để test (chỉ đọc và hoàn nguyên sạch)
$sampleProd = $pdo->query("SELECT id, name, price, sale_price, stock_quantity FROM products WHERE is_active = 1 AND stock_quantity >= 5 ORDER BY id ASC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
if (!$sampleProd) {
    echo "[FAIL] Không tìm thấy sản phẩm active có stock >= 5 trong DB để chạy smoke test.\n";
    exit(1);
}
$prodId = (int)$sampleProd['id'];
$prodUnitPrice = (!empty($sampleProd['sale_price']) && (float)$sampleProd['sale_price'] > 0 && (float)$sampleProd['sale_price'] < (float)$sampleProd['price'])
    ? (float)$sampleProd['sale_price']
    : (float)$sampleProd['price'];
$origStock = (int)$sampleProd['stock_quantity'];

// =========================================================================
// A. CHECKOUT & TÍNH TIỀN (Backend tự tính giá, chống âm, chống giả giá)
// =========================================================================
echo "\n--- A. Checkout & Pricing ---\n";
$cookieGuest = tempnam(sys_get_temp_dir(), 'smk_g_');
$csrfGuest = (httpCall("$baseUrl/api/auth/csrf.php", 'GET', null, [], $cookieGuest)['json']['csrf_token'] ?? '');
$createdOrderIds = [];

try {
    // A1: Từ chối số lượng âm
    $resNeg = httpCall("$baseUrl/api/checkout.php", 'POST', json_encode([
        'receiverName' => 'Smoke Test',
        'receiverPhone' => '0909123456',
        'address' => '123 Test Street',
        'paymentMethod' => 'cod',
        'items' => [['id' => $prodId, 'quantity' => -2]]
    ]), ['Content-Type: application/json', "X-CSRF-Token: $csrfGuest"], $cookieGuest);
    assertTrue('A1. Checkout từ chối số lượng âm', $resNeg['code'] === 400 && empty($resNeg['json']['success']), "HTTP {$resNeg['code']}");

    // A2: Đặt vượt tồn kho bị từ chối & không trừ kho
    $resOver = httpCall("$baseUrl/api/checkout.php", 'POST', json_encode([
        'receiverName' => 'Smoke Test',
        'receiverPhone' => '0909123456',
        'address' => '123 Test Street',
        'paymentMethod' => 'cod',
        'items' => [['id' => $prodId, 'quantity' => $origStock + 99]]
    ]), ['Content-Type: application/json', "X-CSRF-Token: $csrfGuest"], $cookieGuest);
    $stockAfterOver = (int)$pdo->query("SELECT stock_quantity FROM products WHERE id = $prodId")->fetchColumn();
    assertTrue('A2. Checkout từ chối đặt vượt tồn kho & giữ nguyên kho', $resOver['code'] === 400 && $stockAfterOver === $origStock, "HTTP {$resOver['code']}, stock={$stockAfterOver}/{$origStock}");

    // A3: Backend tự tính giá, bỏ qua totalAmount/price giả mạo từ frontend
    $qtyTest = 2;
    $resOk = httpCall("$baseUrl/api/checkout.php", 'POST', json_encode([
        'senderName' => 'Smoke Tester',
        'senderPhone' => '0909123456',
        'receiverName' => 'Smoke Receiver',
        'receiverPhone' => '0909123456',
        'address' => '123 Test Street',
        'city' => 'Đắk Lắk',
        'paymentMethod' => 'vietqr',
        'totalAmount' => 1, // Giả mạo tổng tiền = 1đ
        'items' => [['id' => $prodId, 'quantity' => $qtyTest, 'price' => 1]]
    ]), ['Content-Type: application/json', "X-CSRF-Token: $csrfGuest"], $cookieGuest);

    $okData = $resOk['json']['data'] ?? [];
    $orderCodeA = (string)($okData['orderCode'] ?? '');
    if ($orderCodeA !== '') {
        $ordRow = $pdo->prepare("SELECT id, subtotal, shipping_fee, discount_amount, total_amount FROM orders WHERE order_code = ?");
        $ordRow->execute([$orderCodeA]);
        $dbOrd = $ordRow->fetch(PDO::FETCH_ASSOC);
        if ($dbOrd) {
            $createdOrderIds[] = (int)$dbOrd['id'];
            $expectedSubtotal = round($prodUnitPrice * $qtyTest, 2);
            $expectedTotal = round((float)$dbOrd['subtotal'] + (float)$dbOrd['shipping_fee'] - (float)$dbOrd['discount_amount'], 2);
            $stockAfterOk = (int)$pdo->query("SELECT stock_quantity FROM products WHERE id = $prodId")->fetchColumn();
            assertTrue(
                'A3. Backend tự tính lại giá & bỏ qua giá giả từ frontend',
                abs((float)$dbOrd['subtotal'] - $expectedSubtotal) < 0.01
                && abs((float)$dbOrd['total_amount'] - $expectedTotal) < 0.01
                && (float)$dbOrd['total_amount'] > 1000,
                "subtotal={$dbOrd['subtotal']} (exp {$expectedSubtotal}), total={$dbOrd['total_amount']}"
            );
            assertTrue(
                'A4. Checkout trừ đúng tồn kho',
                $stockAfterOk === ($origStock - $qtyTest),
                "stock={$stockAfterOk} (exp " . ($origStock - $qtyTest) . ")"
            );
        } else {
            assertTrue('A3. Lưu đơn hàng vào DB', false, 'Không thấy order trong DB');
        }
    } else {
        assertTrue('A3. Checkout hợp lệ', false, "HTTP {$resOk['code']} " . ($resOk['json']['message'] ?? ''));
    }
} finally {
    foreach ($createdOrderIds as $oid) {
        $pdo->prepare("DELETE FROM payments WHERE order_id = ?")->execute([$oid]);
        $pdo->prepare("DELETE FROM order_status_history WHERE order_id = ?")->execute([$oid]);
        $pdo->prepare("DELETE FROM order_items WHERE order_id = ?")->execute([$oid]);
        $pdo->prepare("DELETE FROM inventory_logs WHERE order_id = ?")->execute([$oid]);
        $pdo->prepare("DELETE FROM orders WHERE id = ?")->execute([$oid]);
    }
    $pdo->prepare("UPDATE products SET stock_quantity = ? WHERE id = ?")->execute([$origStock, $prodId]);
    @unlink($cookieGuest);
}

// =========================================================================
// B. VOUCHER (Trong Transaction -> Rollback)
// =========================================================================
echo "\n--- B. Voucher Validation & Calculation ---\n";
$pdo->beginTransaction();
try {
    $vPrefix = 'SMKV' . random_int(100, 999);
    $minOrderHigh = $prodUnitPrice * 2;
    // Voucher 1: 10% max 50k, min order = 2x giá sản phẩm, usage_limit 5, per_user 1
    $pdo->prepare("INSERT INTO vouchers (code, program_name, discount_type, discount_value, max_discount_amount, min_order_value, usage_limit, used_count, per_user_limit, scope_type, customer_scope, start_at, end_at, status, is_active)
                   VALUES (?, 'Smoke 10%', 'percentage', 10, 50000, ?, 5, 0, 1, 'all', 'all', DATE_SUB(NOW(), INTERVAL 1 DAY), DATE_ADD(NOW(), INTERVAL 7 DAY), 'active', 1)")
        ->execute([$vPrefix . 'PCT', $minOrderHigh]);
    // Voucher 2: Hết hạn
    $pdo->prepare("INSERT INTO vouchers (code, program_name, discount_type, discount_value, min_order_value, usage_limit, used_count, scope_type, customer_scope, start_at, end_at, status, is_active)
                   VALUES (?, 'Smoke Expired', 'fixed_amount', 50000, 0, 10, 0, 'all', 'all', DATE_SUB(NOW(), INTERVAL 10 DAY), DATE_SUB(NOW(), INTERVAL 1 DAY), 'active', 1)")
        ->execute([$vPrefix . 'EXP']);
    // Voucher 3: Đã hết lượt
    $pdo->prepare("INSERT INTO vouchers (code, program_name, discount_type, discount_value, min_order_value, usage_limit, used_count, scope_type, customer_scope, start_at, end_at, status, is_active)
                   VALUES (?, 'Smoke Maxed', 'fixed_amount', 50000, 0, 2, 2, 'all', 'all', DATE_SUB(NOW(), INTERVAL 1 DAY), DATE_ADD(NOW(), INTERVAL 7 DAY), 'active', 1)")
        ->execute([$vPrefix . 'MAX']);

    // Giỏ hàng 1 sản phẩm (< min_order_value = 2x giá SP)
    $cartLow = [['id' => $prodId, 'quantity' => 1]];
    $rLow = PromotionService::checkVoucher($pdo, $vPrefix . 'PCT', $prodUnitPrice, null, $cartLow, null, true);
    assertTrue('B1. Từ chối voucher khi chưa đạt đơn tối thiểu', empty($rLow['valid']), $rLow['message'] ?? '');

    // Giỏ hàng 2 sản phẩm (>= min_order_value) -> 10% cap 50k
    $cartOk = [['id' => $prodId, 'quantity' => 2]];
    $rOk = PromotionService::checkVoucher($pdo, $vPrefix . 'PCT', $prodUnitPrice * 2, null, $cartOk, null, true);
    assertTrue('B2. Tính đúng giảm % có trần max_discount (cap 50k)', !empty($rOk['valid']) && abs((float)$rOk['discountAmount'] - 50000.0) < 0.01, "discount={$rOk['discountAmount']}");

    $rExp = PromotionService::checkVoucher($pdo, $vPrefix . 'EXP', $prodUnitPrice * 2, null, $cartOk, null, true);
    assertTrue('B3. Từ chối voucher hết hạn', empty($rExp['valid']), $rExp['message'] ?? '');

    $rMax = PromotionService::checkVoucher($pdo, $vPrefix . 'MAX', $prodUnitPrice * 2, null, $cartOk, null, true);
    assertTrue('B4. Từ chối voucher đã hết lượt sử dụng', empty($rMax['valid']), $rMax['message'] ?? '');

    // Test fixed discount + thay đổi giỏ hàng
    $pdo->prepare("INSERT INTO vouchers (code, program_name, discount_type, discount_value, min_order_value, usage_limit, used_count, scope_type, customer_scope, start_at, end_at, status, is_active)
                   VALUES (?, 'Smoke Fixed', 'fixed_amount', 30000, 100000, 10, 0, 'all', 'all', DATE_SUB(NOW(), INTERVAL 1 DAY), DATE_ADD(NOW(), INTERVAL 7 DAY), 'active', 1)")
        ->execute([$vPrefix . 'FIX']);
    $rFix = PromotionService::checkVoucher($pdo, $vPrefix . 'FIX', $prodUnitPrice, null, $cartLow, null, true);
    assertTrue('B5. Tính đúng giảm tiền cố định', !empty($rFix['valid']) && abs((float)$rFix['discountAmount'] - 30000.0) < 0.01, "discount={$rFix['discountAmount']}");
} finally {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
}

// =========================================================================
// C. TỒN KHO & ROLLBACK TRANSACTION
// =========================================================================
echo "\n--- C. Inventory & Transaction Rollback ---\n";
$pdo->beginTransaction();
try {
    InventoryService::deductStock($pdo, $prodId, 3, null, null);
    $midStock = (int)$pdo->query("SELECT stock_quantity FROM products WHERE id = $prodId")->fetchColumn();
    assertTrue('C1. InventoryService::deductStock trừ đúng số lượng', $midStock === ($origStock - 3), "mid={$midStock}");
} finally {
    $pdo->rollBack();
}
$afterRollbackStock = (int)$pdo->query("SELECT stock_quantity FROM products WHERE id = $prodId")->fetchColumn();
assertTrue('C2. Rollback transaction hoàn nguyên tồn kho', $afterRollbackStock === $origStock, "after={$afterRollbackStock}");

// =========================================================================
// D. WEBHOOK THANH TOÁN (Chữ ký, số tiền, idempotency)
// =========================================================================
echo "\n--- D. Payment Webhook Verification ---\n";
if ((string)bloomora_env('VNPAY_HASH_SECRET', '') === '') {
    $_ENV['VNPAY_HASH_SECRET'] = 'SMOKE_VNPAY_TEST_SECRET_KEY_123456';
    $_ENV['VNPAY_TMN_CODE'] = 'SMOKETMN';
}
$cfg = bloomora_payment_config();
$vnpSecret = (string)($cfg['vnpay']['hash_secret'] ?? '');
$whOrderId = 0;
$whPaymentId = 0;
$whTxRef = 'SMKTX' . time();
$whOrderCode = 'SMKORD' . time();

try {
    // Tạo đơn + payment test tạm
    $pdo->prepare("INSERT INTO orders (order_code, sender_name, sender_phone, receiver_name, receiver_phone, receiver_address, city, delivery_date, delivery_time_slot, subtotal, shipping_fee, discount_amount, total_amount, payment_method, payment_status, order_status)
                   VALUES (?, 'Smoke', '0909123456', 'Smoke R', '0909123456', 'Addr', 'Đắk Lắk', CURDATE(), 'Sáng', 200000, 0, 0, 200000, 'vnpay', 'pending', 'pending_payment')")
        ->execute([$whOrderCode]);
    $whOrderId = (int)$pdo->lastInsertId();
    $pdo->prepare("INSERT INTO payments (order_id, payment_code, provider, payment_method, transaction_reference, amount, status, expired_at)
                   VALUES (?, ?, 'vnpay', 'vnpay', ?, 200000, 'pending', DATE_ADD(NOW(), INTERVAL 15 MINUTE))")
        ->execute([$whOrderId, 'PAY' . $whTxRef, $whTxRef]);
    $whPaymentId = (int)$pdo->lastInsertId();

    // D1: Chữ ký sai bị từ chối
    $badVnp = [
        'vnp_TmnCode' => 'TEST',
        'vnp_Amount' => '20000000',
        'vnp_ResponseCode' => '00',
        'vnp_TransactionStatus' => '00',
        'vnp_TransactionNo' => 'VNP_BAD_' . time(),
        'vnp_TxnRef' => $whTxRef,
        'vnp_SecureHash' => 'INVALID_HASH_0000'
    ];
    $rBadSig = PaymentVerificationService::processWebhook($pdo, 'vnpay', [], json_encode($badVnp), $badVnp, '127.0.0.1');
    assertTrue('D1. Webhook chữ ký sai bị từ chối', empty($rBadSig['ok']), $rBadSig['message'] ?? '');

    if ($vnpSecret !== '') {
        $vnp = new VNPayProvider($cfg);
        // D2: Chữ ký đúng nhưng sai số tiền -> không đánh dấu paid
        $wrongAmtParams = [
            'vnp_TmnCode' => (string)($cfg['vnpay']['tmn_code'] ?: 'SANDBOX'),
            'vnp_Amount' => '10000000', // 100k thay vì 200k
            'vnp_BankCode' => 'NCB',
            'vnp_OrderInfo' => 'Smoke wrong amount',
            'vnp_PayDate' => date('YmdHis'),
            'vnp_ResponseCode' => '00',
            'vnp_TransactionStatus' => '00',
            'vnp_TransactionNo' => 'VNP_WAMT_' . time(),
            'vnp_TxnRef' => $whTxRef,
        ];
        $wrongAmtParams['vnp_SecureHash'] = $vnp->computeSignature($wrongAmtParams, $vnpSecret);
        $rWrongAmt = PaymentVerificationService::processWebhook($pdo, 'vnpay', [], json_encode($wrongAmtParams), $wrongAmtParams, '127.0.0.1');
        $stAfterWrong = (string)$pdo->query("SELECT payment_status FROM orders WHERE id = $whOrderId")->fetchColumn();
        assertTrue('D2. Webhook sai số tiền không đánh dấu paid', empty($rWrongAmt['ok']) && $stAfterWrong !== 'paid', "status={$stAfterWrong}");

        // D3: Chữ ký đúng + số tiền đúng -> đánh dấu paid
        $goodTxNo = 'VNP_OK_' . time();
        $goodParams = $wrongAmtParams;
        $goodParams['vnp_Amount'] = '20000000';
        $goodParams['vnp_TransactionNo'] = $goodTxNo;
        unset($goodParams['vnp_SecureHash']);
        $goodParams['vnp_SecureHash'] = $vnp->computeSignature($goodParams, $vnpSecret);

        $rGood = PaymentVerificationService::processWebhook($pdo, 'vnpay', [], json_encode($goodParams), $goodParams, '127.0.0.1');
        $stAfterGood = (string)$pdo->query("SELECT payment_status FROM orders WHERE id = $whOrderId")->fetchColumn();
        assertTrue('D3. Webhook hợp lệ đánh dấu paid', !empty($rGood['ok']) && $stAfterGood === 'paid', "status={$stAfterGood}");

        // D4: Gửi lặp lại cùng webhook -> idempotent (duplicate = true)
        $rDup = PaymentVerificationService::processWebhook($pdo, 'vnpay', [], json_encode($goodParams), $goodParams, '127.0.0.1');
        assertTrue('D4. Webhook lặp lại xử lý idempotent', !empty($rDup['duplicate']), $rDup['message'] ?? '');
    } else {
        echo "[SKIP] D2-D4: VNPAY_HASH_SECRET chưa cấu hình trong .env.\n";
    }
} finally {
    if ($whOrderId > 0) {
        $pdo->prepare("DELETE FROM payment_webhooks WHERE transaction_reference = ?")->execute([$whTxRef]);
        $pdo->prepare("DELETE FROM payments WHERE order_id = ?")->execute([$whOrderId]);
        $pdo->prepare("DELETE FROM order_status_history WHERE order_id = ?")->execute([$whOrderId]);
        $pdo->prepare("DELETE FROM orders WHERE id = ?")->execute([$whOrderId]);
    }
}

// =========================================================================
// E. PHÂN QUYỀN ADMIN (Guest 401, Customer 401/403, Admin 200)
// =========================================================================
echo "\n--- E. Admin RBAC Authorization ---\n";
$custEmail = 'smk_cust_' . time() . '@example.com';
$admEmail = 'smk_adm_' . time() . '@example.com';
$testPass = 'SmokePass!234';
$custCookie = tempnam(sys_get_temp_dir(), 'smk_c_');
$admCookie = tempnam(sys_get_temp_dir(), 'smk_a_');

try {
    // E1: Guest gọi Admin API -> 401
    $rGuestAdm = httpCall("$baseUrl/api/admin/orders.php", 'GET');
    assertTrue('E1. Guest gọi API Admin bị chặn (401)', $rGuestAdm['code'] === 401, "HTTP {$rGuestAdm['code']}");

    // Tạo customer & admin test tạm
    $custRoleId = (int)$pdo->query("SELECT id FROM roles WHERE name = 'customer' LIMIT 1")->fetchColumn();
    $admRoleId = (int)$pdo->query("SELECT id FROM roles WHERE name = 'admin' LIMIT 1")->fetchColumn();
    $hash = password_hash($testPass, PASSWORD_DEFAULT);
    $pdo->prepare("INSERT INTO users (role_id, email, password_hash, full_name, phone, status) VALUES (?, ?, ?, 'Smoke Cust', '0900000001', 'active')")
        ->execute([$custRoleId, $custEmail, $hash]);
    $pdo->prepare("INSERT INTO users (role_id, email, password_hash, full_name, phone, status) VALUES (?, ?, ?, 'Smoke Admin', '0900000002', 'active')")
        ->execute([$admRoleId, $admEmail, $hash]);

    // E2: Customer đăng nhập gọi Admin API -> 401/403
    $cCsrf = (httpCall("$baseUrl/api/auth/csrf.php", 'GET', null, [], $custCookie)['json']['csrf_token'] ?? '');
    httpCall("$baseUrl/api/auth/login.php", 'POST', json_encode(['email' => $custEmail, 'password' => $testPass]), ['Content-Type: application/json', "X-CSRF-Token: $cCsrf"], $custCookie);
    $rCustAdm = httpCall("$baseUrl/api/admin/orders.php", 'GET', null, [], $custCookie);
    assertTrue('E2. Customer gọi API Admin bị từ chối (401/403)', in_array($rCustAdm['code'], [401, 403], true), "HTTP {$rCustAdm['code']}");

    // E3: Admin đăng nhập gọi Admin API -> 200
    $aCsrf = (httpCall("$baseUrl/api/auth/csrf.php", 'GET', null, [], $admCookie)['json']['csrf_token'] ?? '');
    $rAdmLogin = httpCall("$baseUrl/api/auth/login.php", 'POST', json_encode(['email' => $admEmail, 'password' => $testPass, 'require_admin' => true]), ['Content-Type: application/json', "X-CSRF-Token: $aCsrf"], $admCookie);
    $rAdmGet = httpCall("$baseUrl/api/admin/orders.php", 'GET', null, [], $admCookie);
    assertTrue('E3. Admin hợp lệ gọi API Admin thành công (200)', $rAdmLogin['code'] === 200 && $rAdmGet['code'] === 200, "login={$rAdmLogin['code']}, orders={$rAdmGet['code']}");
} finally {
    $pdo->prepare("DELETE FROM users WHERE email IN (?, ?)")->execute([$custEmail, $admEmail]);
    $pdo->exec("DELETE FROM login_rate_limits");
    @unlink($custCookie);
    @unlink($admCookie);
}

echo "\n=== SUMMARY: {$passed} passed, {$failed} failed ===\n";
exit($failed > 0 ? 1 : 0);
