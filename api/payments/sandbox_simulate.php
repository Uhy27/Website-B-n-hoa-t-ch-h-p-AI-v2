<?php
declare(strict_types=1);

/**
 * POST /api/payments/sandbox_simulate.php
 * Chỉ hoạt động khi PAYMENT_SANDBOX_SIMULATOR=1 và PAYMENT_ENV != 'production'.
 * Thực hiện ký payload đúng thuật toán cổng tương ứng và gửi qua PaymentVerificationService::processWebhook
 * để kiểm thử toàn bộ quy trình xác minh tự động trong môi trường Sandbox (gắn nhãn [SANDBOX]).
 */
require_once __DIR__ . '/../../core/bootstrap.php';

api_only_method('POST');
require_admin_auth(['admin']);

$cfg = bloomora_payment_config();
$appEnv = strtolower((string)bloomora_env('APP_ENV', 'local'));
if (empty($cfg['sandbox_simulator']) || $cfg['env'] === 'production' || $appEnv === 'production') {
    json_response([
        'success' => false,
        'message' => 'Trình mô phỏng Sandbox đang tắt hoặc không được phép trên môi trường production.'
    ], 403);
}

try {
    $pdo = getDBConnection();
    $in = get_json_input();
    $paymentCode = strtoupper(trim((string)($in['payment_code'] ?? ($in['order_code'] ?? ''))));
    $outcome = strtolower(trim((string)($in['outcome'] ?? 'paid'))); // paid | failed | cancelled

    if ($paymentCode === '') {
        json_response(['success' => false, 'message' => 'Thiếu payment_code hoặc order_code.'], 400);
    }
    if (!in_array($outcome, ['paid', 'failed', 'cancelled'], true)) {
        json_response(['success' => false, 'message' => 'Trạng thái mô phỏng không hợp lệ.'], 400);
    }

    $cur = PaymentService::getPaymentStatus($pdo, $paymentCode);
    $provCode = (string)($cur['provider'] ?? '');
    $txRef = (string)($cur['transaction_reference'] ?? '');
    $amount = (float)($cur['amount'] ?? 0);
    $curStatus = strtolower((string)($cur['status'] ?? ''));

    if ($amount <= 0) {
        json_response(['success' => false, 'message' => 'Số tiền thanh toán không hợp lệ để mô phỏng.'], 400);
    }
    if (!in_array($curStatus, ['pending', 'processing'], true)) {
        json_response(['success' => false, 'message' => 'Chỉ có thể mô phỏng giao dịch đang ở trạng thái chờ thanh toán.'], 409);
    }
    $ordCheck = $pdo->prepare("SELECT id, order_status FROM orders WHERE order_code = :c LIMIT 1");
    $ordCheck->execute([':c' => (string)($cur['order_code'] ?? '')]);
    $ordRow = $ordCheck->fetch(PDO::FETCH_ASSOC);
    if (!$ordRow || in_array((string)$ordRow['order_status'], ['cancelled', 'completed'], true)) {
        json_response(['success' => false, 'message' => 'Đơn hàng đã hủy hoặc hoàn tất, không thể mô phỏng thanh toán.'], 409);
    }
    $simTxId = 'SBX_' . strtoupper($provCode) . '_' . date('His') . random_int(100, 999);

    if ($provCode === 'vnpay') {
        $secret = (string)($cfg['vnpay']['hash_secret'] ?? '');
        if ($secret === '') {
            json_response(['success' => false, 'message' => 'Cần cấu hình VNPAY_HASH_SECRET (Sandbox) để ký thử nghiệm VNPay IPN.'], 400);
        }
        $vnp = new VNPayProvider($cfg);
        $params = [
            'vnp_TmnCode'           => (string)($cfg['vnpay']['tmn_code'] ?: 'SANDBOX'),
            'vnp_Amount'            => (string)((int)round($amount * 100)),
            'vnp_BankCode'          => 'NCB',
            'vnp_OrderInfo'         => '[SANDBOX] Thanh toan ' . $cur['order_code'],
            'vnp_PayDate'           => date('YmdHis'),
            'vnp_ResponseCode'      => $outcome === 'paid' ? '00' : ($outcome === 'cancelled' ? '24' : '99'),
            'vnp_TransactionStatus' => $outcome === 'paid' ? '00' : '02',
            'vnp_TransactionNo'     => $simTxId,
            'vnp_TxnRef'            => $txRef,
        ];
        $params['vnp_SecureHash'] = $vnp->computeSignature($params, $secret);
        $res = PaymentVerificationService::processWebhook($pdo, 'vnpay', [], json_encode($params), $params, '127.0.0.1');
    } elseif ($provCode === 'momo') {
        $secret = (string)($cfg['momo']['secret_key'] ?? '');
        $access = (string)($cfg['momo']['access_key'] ?? '');
        if ($secret === '' || $access === '') {
            json_response(['success' => false, 'message' => 'Cần cấu hình MOMO_ACCESS_KEY & MOMO_SECRET_KEY (Sandbox) để ký thử nghiệm MoMo IPN.'], 400);
        }
        $momo = new MoMoProvider($cfg);
        $params = [
            'partnerCode'  => (string)($cfg['momo']['partner_code'] ?: 'MOMO'),
            'orderId'      => $txRef,
            'requestId'    => $txRef . '_' . time(),
            'amount'       => (int)round($amount),
            'orderInfo'    => '[SANDBOX] Thanh toan ' . $cur['order_code'],
            'orderType'    => 'momo_wallet',
            'transId'      => (string)random_int(10000000, 99999999),
            'resultCode'   => $outcome === 'paid' ? 0 : ($outcome === 'cancelled' ? 1006 : 1001),
            'message'      => $outcome === 'paid' ? '[SANDBOX] Successful.' : '[SANDBOX] Failed.',
            'payType'      => 'qr',
            'responseTime' => (string)(time() * 1000),
            'extraData'    => '',
        ];
        $params['signature'] = $momo->computeWebhookSignature($params);
        $res = PaymentVerificationService::processWebhook($pdo, 'momo', [], json_encode($params), $params, '127.0.0.1');
    } elseif ($provCode === 'bank_transfer') {
        $key = (string)($cfg['bank']['webhook_api_key'] ?? '');
        $sec = (string)($cfg['bank']['webhook_secret'] ?? '');
        if ($key === '' && $sec === '') {
            json_response(['success' => false, 'message' => 'Cần cấu hình BANK_WEBHOOK_API_KEY hoặc BANK_WEBHOOK_SECRET để mô phỏng Webhook ngân hàng.'], 400);
        }
        $params = [
            'id'             => $simTxId,
            'gateway'        => 'MBBank [SANDBOX]',
            'transferType'   => 'in',
            'transferAmount' => (int)round($amount),
            'content'        => '[SANDBOX] Chuyen khoan ' . $txRef,
            'referenceCode'  => $simTxId,
        ];
        $raw = json_encode($params);
        $headers = [];
        if ($key !== '') {
            $headers['Authorization'] = 'Apikey ' . $key;
        } else {
            $headers['X-Webhook-Signature'] = hash_hmac('sha256', $raw, $sec);
        }
        $res = PaymentVerificationService::processWebhook($pdo, 'bank_transfer', $headers, $raw, $params, '127.0.0.1');
    } else {
        json_response(['success' => false, 'message' => 'Phương thức COD không có Webhook thanh toán tự động.'], 400);
    }

    $updated = PaymentService::getPaymentStatus($pdo, $paymentCode);
    log_activity(
        (int)($_SESSION['user_id'] ?? 0),
        'sandbox_simulate',
        'payments',
        (int)$ordRow['id'],
        sprintf('Admin simulated %s (%s) -> outcome=%s', $paymentCode, $provCode, $outcome)
    );
    json_response([
        'success' => !empty($res['ok']),
        'message' => '[SANDBOX] ' . ($res['message'] ?? ''),
        'data'    => $updated,
    ]);
} catch (Throwable $e) {
    json_response(['success' => false, 'message' => $e->getMessage()], 400);
}
