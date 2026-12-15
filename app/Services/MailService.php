<?php
declare(strict_types=1);

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as PHPMailerException;

$vendorAutoload = __DIR__ . '/../../vendor/autoload.php';
if (is_file($vendorAutoload)) {
    require_once $vendorAutoload;
}

/**
 * Bloomora - MailService (PHPMailer SMTP Gmail)
 * Đọc cấu hình SMTP hoàn toàn từ .env, chống email header injection và escape HTML trước khi gửi.
 */
class MailService
{
    private const PLACEHOLDER_EMAILS = [
        'your_email@gmail.com',
        'your_google_app_password',
        'example@gmail.com',
        'contact@bloomora.vn',
        'admin@bloomora.vn',
    ];

    /**
     * Xác định địa chỉ email Admin nhận thông báo liên hệ/tư vấn.
     * Tuyệt đối chỉ lấy từ cấu hình hệ thống (env / store_settings), không bao giờ lấy email khách hàng hay session user.
     */
    private function resolveAdminReceiverEmail(string $fromEmail, string $username): string
    {
        $candidates = [
            trim((string)bloomora_env('CONTACT_RECEIVER_EMAIL', '')),
            trim((string)bloomora_env('ADMIN_EMAIL', '')),
        ];

        try {
            $storeInfo = bloomora_get_store_info();
            $storeEmail = trim((string)($storeInfo['store_email'] ?? ''));
            if ($storeEmail !== '' && !in_array(strtolower($storeEmail), self::PLACEHOLDER_EMAILS, true)) {
                $candidates[] = $storeEmail;
            }
        } catch (Throwable $e) {
        }

        $candidates[] = $fromEmail;
        $candidates[] = $username;

        foreach ($candidates as $email) {
            if (
                $email !== ''
                && !in_array(strtolower($email), self::PLACEHOLDER_EMAILS, true)
                && filter_var($email, FILTER_VALIDATE_EMAIL)
            ) {
                return $email;
            }
        }

        return '';
    }

    /**
     * Đọc cấu hình SMTP từ .env. Không bao giờ hardcode thông tin tài khoản.
     */
    private function getConfig(): array
    {
        $host       = trim((string)bloomora_env('MAIL_HOST', 'smtp.gmail.com'));
        $port       = (int)bloomora_env('MAIL_PORT', 587);
        $username   = trim((string)bloomora_env('MAIL_USERNAME', ''));
        $password   = trim((string)bloomora_env('MAIL_PASSWORD', ''));
        $encryption = strtolower(trim((string)bloomora_env('MAIL_ENCRYPTION', 'tls')));
        $fromEmail  = trim((string)bloomora_env('MAIL_FROM_ADDRESS', $username));
        $fromName   = trim((string)bloomora_env('MAIL_FROM_NAME', 'Bloomora'));
        $resolvedFrom = $fromEmail !== '' ? $fromEmail : $username;
        $receiver   = $this->resolveAdminReceiverEmail($resolvedFrom, $username);

        return [
            'host'       => $host !== '' ? $host : 'smtp.gmail.com',
            'port'       => $port > 0 ? $port : 587,
            'username'   => $username,
            'password'   => $password,
            'encryption' => $encryption,
            'from_email' => $resolvedFrom,
            'from_name'  => $fromName !== '' ? $fromName : 'Bloomora',
            'receiver'   => $receiver,
        ];
    }

    /**
     * Trả về email Admin đang được cấu hình nhận thông báo liên hệ/tư vấn.
     */
    public function getAdminReceiverEmail(): string
    {
        return $this->getConfig()['receiver'];
    }

    /**
     * Kiểm tra đã cấu hình SMTP Gmail hợp lệ chưa (loại trừ giá trị mẫu hoặc rỗng).
     */
    public function isConfigured(): bool
    {
        $cfg = $this->getConfig();
        if ($cfg['username'] === '' || $cfg['password'] === '' || $cfg['receiver'] === '') {
            return false;
        }
        $placeholders = ['your_email@gmail.com', 'your_google_app_password', 'example@gmail.com'];
        if (
            in_array(strtolower($cfg['username']), $placeholders, true)
            || in_array(strtolower($cfg['password']), $placeholders, true)
            || in_array(strtolower($cfg['receiver']), $placeholders, true)
        ) {
            return false;
        }
        if (!filter_var($cfg['from_email'], FILTER_VALIDATE_EMAIL) || !filter_var($cfg['receiver'], FILTER_VALIDATE_EMAIL)) {
            return false;
        }
        return class_exists(PHPMailer::class);
    }

    /**
     * Gửi email thông báo liên hệ mới về Gmail cửa hàng.
     *
     * @param array{
     *   full_name: string,
     *   email: string,
     *   phone?: ?string,
     *   subject: string,
     *   order_code?: ?string,
     *   message: string,
     *   created_at?: string
     * } $contact
     * @return array{ok: bool, email_status: string, error: ?string}
     */
    public function sendContactNotification(array $contact): array
    {
        if (!class_exists(PHPMailer::class)) {
            error_log('[Bloomora MailService] Thiếu thư viện PHPMailer (vendor/autoload.php).');
            return [
                'ok'           => false,
                'email_status' => 'NOT_CONFIGURED',
                'error'        => 'PHPMailer chưa được cài đặt.',
            ];
        }

        if (!$this->isConfigured()) {
            return [
                'ok'           => false,
                'email_status' => 'NOT_CONFIGURED',
                'error'        => 'Chưa cấu hình đầy đủ thông số SMTP Gmail trong .env.',
            ];
        }

        $cfg = $this->getConfig();

        $contactId     = isset($contact['contact_id']) ? (int)$contact['contact_id'] : 0;
        $customerName  = $this->sanitizeHeaderValue((string)($contact['full_name'] ?? 'Khách hàng'));
        $customerEmail = $this->sanitizeHeaderValue((string)($contact['email'] ?? ''));
        $subjectTopic  = $this->sanitizeHeaderValue((string)($contact['subject'] ?? 'Khác'));
        $phone         = trim((string)($contact['phone'] ?? ''));
        $orderCode     = $this->sanitizeHeaderValue((string)($contact['order_code'] ?? ''));
        $messageRaw    = trim((string)($contact['message'] ?? ''));
        $submittedAt   = trim((string)($contact['created_at'] ?? bloomora_now()));

        if (!filter_var($customerEmail, FILTER_VALIDATE_EMAIL)) {
            return [
                'ok'           => false,
                'email_status' => 'FAILED',
                'error'        => 'Địa chỉ email Reply-To không hợp lệ.',
            ];
        }

        $mailSubject = '[BLOOMORA CONTACT]' . ($contactId > 0 ? " #{$contactId}" : '') . ' - ' . $subjectTopic;
        $htmlBody    = $this->buildContactHtmlEmail([
            'contact_id' => $contactId > 0 ? ('#' . $contactId) : 'Mới',
            'full_name'  => $customerName,
            'email'      => $customerEmail,
            'phone'      => $phone !== '' ? $phone : 'Không cung cấp',
            'subject'    => $subjectTopic,
            'order_code' => $orderCode !== '' ? $orderCode : 'Không có',
            'message'    => $messageRaw,
            'created_at' => $submittedAt,
        ]);

        $plainBody = "BLOOMORA - THÔNG TIN LIÊN HỆ / TƯ VẤN MỚI\n"
            . "====================================\n"
            . ($contactId > 0 ? "Mã yêu cầu: #{$contactId}\n" : '')
            . "Họ và tên: {$customerName}\n"
            . "Email khách hàng: {$customerEmail}\n"
            . "Số điện thoại: " . ($phone !== '' ? $phone : 'Không cung cấp') . "\n"
            . "Chủ đề: {$subjectTopic}\n"
            . "Mã đơn hàng: " . ($orderCode !== '' ? $orderCode : 'Không có') . "\n"
            . "Thời gian gửi: {$submittedAt}\n\n"
            . "Nội dung tư vấn / liên hệ:\n{$messageRaw}\n";

        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host       = $cfg['host'];
            $mail->SMTPAuth   = true;
            $mail->Username   = $cfg['username'];
            $mail->Password   = $cfg['password'];
            $mail->Port       = $cfg['port'];
            $mail->Timeout    = 15;
            $mail->CharSet    = 'UTF-8';
            $mail->Encoding   = 'base64';

            if ($cfg['encryption'] === 'ssl' || $cfg['port'] === 465) {
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
            } else {
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            }

            // Luôn xóa mọi người nhận trước đó và chỉ gửi duy nhất đến email ADMIN đã cấu hình
            $mail->clearAllRecipients();
            $mail->clearReplyTos();
            $mail->setFrom($cfg['from_email'], $cfg['from_name']);
            $mail->addAddress($cfg['receiver'], $cfg['from_name'] . ' Admin');
            // Reply-To là email khách hàng để Admin nhấn Reply phản hồi trực tiếp (không gửi To về khách hàng)
            $mail->addReplyTo($customerEmail, $customerName);

            $mail->isHTML(true);
            $mail->Subject = $mailSubject;
            $mail->Body    = $htmlBody;
            $mail->AltBody = $plainBody;

            $mail->send();

            return [
                'ok'           => true,
                'email_status' => 'SENT',
                'receiver'     => $cfg['receiver'],
                'error'        => null,
            ];
        } catch (PHPMailerException $e) {
            error_log('[Bloomora MailService SMTP Error] ' . sanitize_string($e->getMessage(), 300));
            return [
                'ok'           => false,
                'email_status' => 'FAILED',
                'error'        => 'SMTP gửi thất bại: ' . sanitize_string($e->getMessage(), 220),
            ];
        } catch (Throwable $e) {
            error_log('[Bloomora MailService Error] ' . sanitize_string($e->getMessage(), 300));
            return [
                'ok'           => false,
                'email_status' => 'FAILED',
                'error'        => 'Lỗi xử lý email hệ thống.',
            ];
        }
    }

    /**
     * Loại bỏ ký tự xuống dòng / null byte để ngăn chặn Email Header Injection.
     */
    private function sanitizeHeaderValue(string $value): string
    {
        $clean = str_ireplace(["\r", "\n", "\0", '%0a', '%0d'], ' ', $value);
        $clean = preg_replace('/\s+/', ' ', $clean) ?? '';
        return trim($clean);
    }

    /**
     * Tạo template email HTML mang phong cách cao cấp của Bloomora, đã escape toàn bộ dữ liệu người dùng.
     */
    private function buildContactHtmlEmail(array $data): string
    {
        $esc = static fn(string $v): string => htmlspecialchars($v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        $contactId = $esc((string)($data['contact_id'] ?? 'Mới'));
        $name      = $esc($data['full_name']);
        $email     = $esc($data['email']);
        $phone     = $esc($data['phone']);
        $subject   = $esc($data['subject']);
        $orderCode = $esc($data['order_code']);
        $timeStr   = $esc($data['created_at']);
        $msgHtml   = nl2br($esc($data['message']));

        return <<<HTML
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <title>[BLOOMORA CONTACT] - {$subject}</title>
</head>
<body style="margin:0;padding:0;background-color:#fdf8f5;font-family:'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#292524;">
  <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#fdf8f5;padding:28px 12px;">
    <tr>
      <td align="center">
        <table role="presentation" width="600" cellspacing="0" cellpadding="0" style="max-width:600px;width:100%;background:#ffffff;border-radius:18px;overflow:hidden;border:1px solid #f2e4dc;box-shadow:0 8px 24px rgba(159,18,57,0.08);">
          <tr>
            <td style="background:linear-gradient(135deg,#9f1239 0%,#be123c 100%);padding:24px 28px;border-bottom:2px solid #e6c68a;">
              <div style="font-size:11px;letter-spacing:2px;text-transform:uppercase;color:#fde68a;font-weight:700;">BLOOMORA FLORIST &amp; GIFTS</div>
              <h1 style="margin:6px 0 0;font-size:20px;line-height:1.35;color:#ffffff;font-weight:700;">Thông Tin Liên Hệ Mới Từ Khách Hàng</h1>
            </td>
          </tr>
          <tr>
            <td style="padding:26px 28px;">
              <p style="margin:0 0 18px;font-size:14px;line-height:1.6;color:#57534e;">
                Hệ thống Bloomora vừa tiếp nhận một yêu cầu liên hệ mới. Bạn có thể nhấn <strong>Reply (Trả lời)</strong> trực tiếp email này để phản hồi khách hàng.
              </p>

              <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="border-collapse:collapse;margin-bottom:20px;background:#fffdfb;border:1px solid #f0e6de;border-radius:12px;">
                <tr>
                  <td style="padding:10px 14px;border-bottom:1px solid #f5ece5;width:155px;font-size:13px;font-weight:600;color:#78716c;">Mã yêu cầu</td>
                  <td style="padding:10px 14px;border-bottom:1px solid #f5ece5;font-size:13px;font-family:Consolas,monospace;font-weight:700;color:#be123c;">{$contactId}</td>
                </tr>
                <tr>
                  <td style="padding:10px 14px;border-bottom:1px solid #f5ece5;width:155px;font-size:13px;font-weight:600;color:#78716c;">Họ và tên</td>
                  <td style="padding:10px 14px;border-bottom:1px solid #f5ece5;font-size:13px;font-weight:700;color:#1c1917;">{$name}</td>
                </tr>
                <tr>
                  <td style="padding:10px 14px;border-bottom:1px solid #f5ece5;font-size:13px;font-weight:600;color:#78716c;">Email phản hồi</td>
                  <td style="padding:10px 14px;border-bottom:1px solid #f5ece5;font-size:13px;"><a href="mailto:{$email}" style="color:#be123c;text-decoration:none;font-weight:600;">{$email}</a></td>
                </tr>
                <tr>
                  <td style="padding:10px 14px;border-bottom:1px solid #f5ece5;font-size:13px;font-weight:600;color:#78716c;">Số điện thoại</td>
                  <td style="padding:10px 14px;border-bottom:1px solid #f5ece5;font-size:13px;color:#1c1917;">{$phone}</td>
                </tr>
                <tr>
                  <td style="padding:10px 14px;border-bottom:1px solid #f5ece5;font-size:13px;font-weight:600;color:#78716c;">Chủ đề</td>
                  <td style="padding:10px 14px;border-bottom:1px solid #f5ece5;font-size:13px;">
                    <span style="display:inline-block;background:#fff1f2;color:#be123c;border:1px solid #fecdd3;padding:3px 10px;border-radius:999px;font-size:12px;font-weight:700;">{$subject}</span>
                  </td>
                </tr>
                <tr>
                  <td style="padding:10px 14px;border-bottom:1px solid #f5ece5;font-size:13px;font-weight:600;color:#78716c;">Mã đơn hàng</td>
                  <td style="padding:10px 14px;border-bottom:1px solid #f5ece5;font-size:13px;font-family:Consolas,monospace;color:#1c1917;">{$orderCode}</td>
                </tr>
                <tr>
                  <td style="padding:10px 14px;font-size:13px;font-weight:600;color:#78716c;">Thời gian gửi</td>
                  <td style="padding:10px 14px;font-size:13px;color:#57534e;">{$timeStr}</td>
                </tr>
              </table>

              <div style="font-size:13px;font-weight:700;color:#1c1917;margin-bottom:8px;">Nội dung liên hệ:</div>
              <div style="background:#fdfbf8;border:1px solid #eadfd6;border-left:4px solid #be123c;border-radius:10px;padding:14px 16px;font-size:14px;line-height:1.65;color:#292524;">
                {$msgHtml}
              </div>
            </td>
          </tr>
          <tr>
            <td style="background:#faf6f2;padding:14px 28px;border-top:1px solid #f0e6de;font-size:11px;color:#78716c;text-align:center;">
              Email được gửi tự động từ hệ thống chăm sóc khách hàng Bloomora Florist.
            </td>
          </tr>
        </table>
      </td>
    </tr>
  </table>
</body>
</html>
HTML;
    }
}
