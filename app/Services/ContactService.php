<?php
declare(strict_types=1);

/**
 * Bloomora - ContactService
 * Xác thực đầu vào, chống spam (CSRF, Honeypot, Rate-limit), lưu lịch sử bảng `contacts`,
 * kích hoạt gửi Gmail qua MailService và phục vụ Admin quản lý liên hệ.
 */
class ContactService
{
    public const MAX_MESSAGE_LENGTH = 2000;
    public const MIN_MESSAGE_LENGTH = 10;
    public const RATE_LIMIT_MAX_ATTEMPTS = 5;
    public const RATE_LIMIT_WINDOW_SECONDS = 600; // 10 phút

    public const SUBJECT_OPTIONS = [
        'Tư vấn sản phẩm',
        'Hỏi về đơn hàng',
        'Thanh toán',
        'Giao hàng',
        'Khiếu nại',
        'Góp ý',
        'Khác',
    ];

    public const VALID_STATUSES = ['NEW', 'PROCESSING', 'REPLIED', 'CLOSED'];

    private PDO $pdo;
    private MailService $mailService;

    public function __construct(?PDO $pdo = null, ?MailService $mailService = null)
    {
        $this->pdo         = $pdo ?? getDBConnection();
        $this->mailService = $mailService ?? new MailService();
    }

    /**
     * Lấy thông tin cửa hàng thực tế từ database (`store_settings` & `ai_settings`).
     */
    public function getPublicStoreInfo(): array
    {
        return bloomora_get_store_info();
    }

    /**
     * Sinh và lưu CSRF token cho form liên hệ trong session.
     */
    public function getCsrfToken(): string
    {
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            init_secure_session();
        }
        if (empty($_SESSION['contact_csrf_token']) || !is_string($_SESSION['contact_csrf_token'])) {
            $_SESSION['contact_csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['contact_csrf_token'];
    }

    public function verifyCsrfToken(?string $token): bool
    {
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            init_secure_session();
        }
        $expected = $_SESSION['contact_csrf_token'] ?? '';
        if (!is_string($expected) || $expected === '' || !is_string($token) || $token === '') {
            return false;
        }
        return hash_equals($expected, trim($token));
    }

    /**
     * Kiểm tra giới hạn gửi liên hệ chống spam theo IP và Email.
     */
    public function checkRateLimit(string $ipAddress, string $email = '', bool $increment = true): bool
    {
        $keys = ['ip_' . hash('sha256', trim($ipAddress) ?: '127.0.0.1')];
        $normEmail = strtolower(trim($email));
        if ($normEmail !== '') {
            $keys[] = 'em_' . hash('sha256', $normEmail);
        }

        $now = time();
        foreach ($keys as $key) {
            $file = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'bloomora_contact_rl_' . $key . '.json';
            $timestamps = [];
            if (is_file($file)) {
                $decoded = @json_decode((string)@file_get_contents($file), true);
                if (is_array($decoded)) {
                    $timestamps = array_values(array_filter($decoded, fn($ts) => is_int($ts) && ($now - $ts) < self::RATE_LIMIT_WINDOW_SECONDS));
                }
            }
            if (count($timestamps) >= self::RATE_LIMIT_MAX_ATTEMPTS) {
                return false;
            }
            if ($increment) {
                $timestamps[] = $now;
                @file_put_contents($file, json_encode($timestamps));
            }
        }
        return true;
    }

    /**
     * Xác thực toàn bộ dữ liệu liên hệ phía Backend.
     */
    public function validateSubmission(array $input): array
    {
        $errors = [];

        $fullName  = $this->cleanText((string)($input['full_name'] ?? ''), 120);
        $email     = $this->cleanText((string)($input['email'] ?? ''), 160);
        $phoneRaw  = $this->cleanText((string)($input['phone'] ?? ''), 30);
        $subject   = $this->cleanText((string)($input['subject'] ?? ''), 150);
        $orderCode = strtoupper($this->cleanText((string)($input['order_code'] ?? ''), 40));
        $message   = trim(str_replace("\0", '', strip_tags((string)($input['message'] ?? ''))));

        // Ngăn CRLF header injection ngay từ khâu validate
        if ($fullName === '' || mb_strlen($fullName, 'UTF-8') < 2) {
            $errors['full_name'] = 'Vui lòng nhập họ và tên (tối thiểu 2 ký tự).';
        } elseif (preg_match('/[\r\n]/', (string)($input['full_name'] ?? ''))) {
            $errors['full_name'] = 'Họ và tên chứa ký tự không hợp lệ.';
        }

        if ($email === '') {
            $errors['email'] = 'Vui lòng nhập địa chỉ email.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || preg_match('/[\r\n]/', (string)($input['email'] ?? ''))) {
            $errors['email'] = 'Địa chỉ email không đúng định dạng.';
        }

        $normalizedPhone = null;
        if ($phoneRaw !== '') {
            $compactPhone = preg_replace('/[\s.\-()]/', '', $phoneRaw) ?? '';
            if (!preg_match('/^(0|\+84|84)[0-9]{8,11}$/', $compactPhone)) {
                $errors['phone'] = 'Số điện thoại không hợp lệ (ví dụ: 0908123456 hoặc +84908123456).';
            } else {
                $normalizedPhone = $compactPhone;
            }
        }

        if ($subject === '' || !in_array($subject, self::SUBJECT_OPTIONS, true)) {
            $errors['subject'] = 'Vui lòng chọn chủ đề liên hệ hợp lệ.';
        }

        if ($orderCode !== '' && !preg_match('/^[A-Z0-9\-]{3,40}$/', $orderCode)) {
            $errors['order_code'] = 'Mã đơn hàng chỉ gồm chữ cái, số và dấu gạch ngang (3–40 ký tự).';
        }

        $msgLen = mb_strlen($message, 'UTF-8');
        if ($message === '') {
            $errors['message'] = 'Vui lòng nhập nội dung liên hệ.';
        } elseif ($msgLen < self::MIN_MESSAGE_LENGTH) {
            $errors['message'] = 'Nội dung liên hệ cần tối thiểu ' . self::MIN_MESSAGE_LENGTH . ' ký tự.';
        } elseif ($msgLen > self::MAX_MESSAGE_LENGTH) {
            $errors['message'] = 'Nội dung liên hệ tối đa ' . self::MAX_MESSAGE_LENGTH . ' ký tự (hiện tại ' . $msgLen . ' ký tự).';
        }

        return [
            'ok'     => empty($errors),
            'errors' => $errors,
            'data'   => [
                'full_name'  => $fullName,
                'email'      => $email,
                'phone'      => $normalizedPhone,
                'subject'    => $subject,
                'order_code' => $orderCode !== '' ? $orderCode : null,
                'message'    => $message,
            ],
        ];
    }

    /**
     * Tiếp nhận liên hệ: kiểm tra CSRF + Honeypot + Rate Limit + Validate -> Lưu DB -> Gửi Gmail SMTP -> Cập nhật trạng thái email.
     */
    public function submitContact(array $input, ?int $customerId, string $ipAddress): array
    {
        // 1. Honeypot chống bot spam (trường bẫy ẩn phải luôn rỗng)
        $honeypot = trim((string)($input['website'] ?? ($input['company_url'] ?? '')));
        if ($honeypot !== '') {
            return [
                'ok'         => false,
                'http_code'  => 400,
                'error_code' => 'SPAM_DETECTED',
                'message'    => 'Yêu cầu không hợp lệ.',
            ];
        }

        // 2. Xác thực CSRF token
        $csrf = (string)($input['csrf_token'] ?? '');
        if (!$this->verifyCsrfToken($csrf)) {
            return [
                'ok'         => false,
                'http_code'  => 403,
                'error_code' => 'INVALID_CSRF',
                'message'    => 'Phiên biểu mẫu đã hết hạn, vui lòng tải lại trang và gửi lại.',
            ];
        }

        // 3. Validate từng trường dữ liệu đầu vào
        $validated = $this->validateSubmission($input);
        if (!$validated['ok']) {
            return [
                'ok'         => false,
                'http_code'  => 422,
                'error_code' => 'VALIDATION_ERROR',
                'message'    => 'Vui lòng kiểm tra lại thông tin đã nhập.',
                'errors'     => $validated['errors'],
            ];
        }

        $clean = $validated['data'];

        // 4. Giới hạn tần suất gửi chống spam
        if (!$this->checkRateLimit($ipAddress, $clean['email'], true)) {
            return [
                'ok'         => false,
                'http_code'  => 429,
                'error_code' => 'RATE_LIMITED',
                'message'    => 'Bạn vừa gửi quá nhiều yêu cầu liên hệ liên tiếp. Vui lòng thử lại sau ít phút.',
            ];
        }

        // 5. Lưu lịch sử vào database trước để không bao giờ mất nội dung khách hàng đã gửi
        $now = bloomora_now();
        $stmt = $this->pdo->prepare("
            INSERT INTO contacts (customer_id, full_name, email, phone, subject, order_code, message, status, email_status, ip_address, created_at)
            VALUES (:cid, :fn, :em, :ph, :sb, :oc, :msg, 'NEW', 'PENDING', :ip, :ca)
        ");
        $stmt->execute([
            ':cid' => ($customerId !== null && $customerId > 0) ? $customerId : null,
            ':fn'  => $clean['full_name'],
            ':em'  => $clean['email'],
            ':ph'  => $clean['phone'],
            ':sb'  => $clean['subject'],
            ':oc'  => $clean['order_code'],
            ':msg' => $clean['message'],
            ':ip'  => sanitize_string($ipAddress, 45),
            ':ca'  => $now,
        ]);
        $contactId = (int)$this->pdo->lastInsertId();

        // 6. Thực hiện gửi Gmail thông qua PHPMailer SMTP
        $mailRes = $this->mailService->sendContactNotification([
            'full_name'  => $clean['full_name'],
            'email'      => $clean['email'],
            'phone'      => $clean['phone'],
            'subject'    => $clean['subject'],
            'order_code' => $clean['order_code'],
            'message'    => $clean['message'],
            'created_at' => $now,
        ]);

        // 7. Cập nhật chính xác trạng thái email trong DB (không đánh dấu SENT nếu thất bại)
        $upd = $this->pdo->prepare("UPDATE contacts SET email_status = :es, email_error = :ee WHERE id = :id");
        $upd->execute([
            ':es' => $mailRes['email_status'],
            ':ee' => $mailRes['error'] ? sanitize_string((string)$mailRes['error'], 480) : null,
            ':id' => $contactId,
        ]);

        if (!empty($mailRes['ok']) && $mailRes['email_status'] === 'SENT') {
            return [
                'ok'           => true,
                'http_code'    => 200,
                'contact_id'   => $contactId,
                'email_status' => 'SENT',
                'message'      => 'Cảm ơn bạn đã liên hệ với Bloomora! Chúng tôi đã nhận được thông tin và sẽ phản hồi bạn trong thời gian sớm nhất.',
            ];
        }

        // Không hiển thị thông báo thành công giả hay chi tiết lỗi SMTP nhạy cảm ra khách hàng
        return [
            'ok'           => false,
            'http_code'    => 503,
            'contact_id'   => $contactId,
            'email_status' => $mailRes['email_status'],
            'error_code'   => $mailRes['email_status'] === 'NOT_CONFIGURED' ? 'SMTP_NOT_CONFIGURED' : 'EMAIL_SEND_FAILED',
            'message'      => 'Không thể gửi thông tin liên hệ lúc này. Vui lòng thử lại sau hoặc liên hệ trực tiếp với Bloomora.',
        ];
    }

    /**
     * Danh sách liên hệ cho Admin (hỗ trợ tìm kiếm theo tên/email/mã đơn & lọc theo trạng thái).
     */
    public function listContacts(array $filters = []): array
    {
        $q           = trim((string)($filters['q'] ?? ''));
        $status      = strtoupper(trim((string)($filters['status'] ?? '')));
        $emailStatus = strtoupper(trim((string)($filters['email_status'] ?? '')));
        $page        = max(1, (int)($filters['page'] ?? 1));
        $limit       = max(5, min(50, (int)($filters['limit'] ?? 20)));
        $offset      = ($page - 1) * $limit;

        $where = ['1=1'];
        $params = [];

        if ($q !== '') {
            $like = '%' . $q . '%';
            $where[] = '(c.full_name LIKE :q1 OR c.email LIKE :q2 OR c.order_code LIKE :q3 OR c.subject LIKE :q4)';
            $params[':q1'] = $like;
            $params[':q2'] = $like;
            $params[':q3'] = $like;
            $params[':q4'] = $like;
        }

        if ($status !== '' && in_array($status, self::VALID_STATUSES, true)) {
            $where[] = 'c.status = :st';
            $params[':st'] = $status;
        }

        if ($emailStatus !== '' && in_array($emailStatus, ['PENDING', 'SENT', 'FAILED', 'NOT_CONFIGURED'], true)) {
            $where[] = 'c.email_status = :es';
            $params[':es'] = $emailStatus;
        }

        $whereSql = implode(' AND ', $where);

        $cntStmt = $this->pdo->prepare("SELECT COUNT(*) FROM contacts c WHERE {$whereSql}");
        $cntStmt->execute($params);
        $total = (int)$cntStmt->fetchColumn();

        $sql = "SELECT c.id, c.customer_id, c.full_name, c.email, c.phone, c.subject,
                       c.order_code, c.message, c.status, c.email_status, c.email_error,
                       c.admin_note, c.created_at, c.updated_at,
                       u.full_name AS account_name
                FROM contacts c
                LEFT JOIN users u ON u.id = c.customer_id
                WHERE {$whereSql}
                ORDER BY FIELD(c.status, 'NEW', 'PROCESSING', 'REPLIED', 'CLOSED'), c.created_at DESC
                LIMIT {$limit} OFFSET {$offset}";
        $st = $this->pdo->prepare($sql);
        $st->execute($params);
        $items = $st->fetchAll(PDO::FETCH_ASSOC);

        $summaryRow = $this->pdo->query("
            SELECT
              COUNT(*) AS total_all,
              SUM(CASE WHEN status = 'NEW' THEN 1 ELSE 0 END) AS new_count,
              SUM(CASE WHEN status = 'PROCESSING' THEN 1 ELSE 0 END) AS processing_count,
              SUM(CASE WHEN status = 'REPLIED' THEN 1 ELSE 0 END) AS replied_count,
              SUM(CASE WHEN email_status IN ('FAILED','NOT_CONFIGURED') THEN 1 ELSE 0 END) AS email_issue_count
            FROM contacts
        ")->fetch(PDO::FETCH_ASSOC);

        return [
            'items' => $items,
            'pagination' => [
                'page'        => $page,
                'limit'       => $limit,
                'total'       => $total,
                'total_pages' => max(1, (int)ceil($total / $limit)),
            ],
            'summary' => [
                'total_all'         => (int)($summaryRow['total_all'] ?? 0),
                'new_count'         => (int)($summaryRow['new_count'] ?? 0),
                'processing_count'  => (int)($summaryRow['processing_count'] ?? 0),
                'replied_count'     => (int)($summaryRow['replied_count'] ?? 0),
                'email_issue_count' => (int)($summaryRow['email_issue_count'] ?? 0),
            ],
        ];
    }

    public function getContactDetail(int $id): ?array
    {
        $st = $this->pdo->prepare("
            SELECT c.*, u.full_name AS account_name, u.phone AS account_phone
            FROM contacts c
            LEFT JOIN users u ON u.id = c.customer_id
            WHERE c.id = :id
            LIMIT 1
        ");
        $st->execute([':id' => $id]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function updateContactStatus(int $id, string $status, ?string $adminNote = null): bool
    {
        $normStatus = strtoupper(trim($status));
        if ($id <= 0 || !in_array($normStatus, self::VALID_STATUSES, true)) {
            return false;
        }
        if ($adminNote !== null) {
            $cleanNote = sanitize_string(strip_tags($adminNote), 1000);
            $st = $this->pdo->prepare("UPDATE contacts SET status = :st, admin_note = :note WHERE id = :id");
            $st->execute([
                ':st'   => $normStatus,
                ':note' => $cleanNote !== '' ? $cleanNote : null,
                ':id'   => $id,
            ]);
        } else {
            $st = $this->pdo->prepare("UPDATE contacts SET status = :st WHERE id = :id");
            $st->execute([
                ':st' => $normStatus,
                ':id' => $id,
            ]);
        }
        return $st->rowCount() > 0 || $this->getContactDetail($id) !== null;
    }

    private function cleanText(string $raw, int $maxLen): string
    {
        $clean = strip_tags($raw);
        $clean = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $clean) ?? '';
        return sanitize_string($clean, $maxLen);
    }
}
