<?php
declare(strict_types=1);
/** POST /api/auth/login.php */
require_once __DIR__ . '/../../core/bootstrap.php';

init_secure_session();
api_only_method('POST');

const LOGIN_RL_MAX_ATTEMPTS = 10;
const LOGIN_RL_WINDOW_SEC = 600; // 10 phút
const LOGIN_RL_LOCK_SEC = 600;   // 10 phút

function login_rl_keys(string $ip, string $normalizedEmail): array
{
    $keys = ['ip:' . hash('sha256', trim($ip) !== '' ? trim($ip) : '127.0.0.1')];
    if ($normalizedEmail !== '') {
        $keys[] = 'email:' . hash('sha256', $normalizedEmail);
    }
    return $keys;
}

function login_rl_is_locked(PDO $pdo, array $keys): bool
{
    $placeholders = implode(',', array_fill(0, count($keys), '?'));
    $st = $pdo->prepare("SELECT rate_key, locked_until FROM login_rate_limits WHERE rate_key IN ($placeholders) AND locked_until IS NOT NULL AND locked_until > NOW()");
    $st->execute($keys);
    return (bool)$st->fetch(PDO::FETCH_ASSOC);
}

function login_rl_record_failure(PDO $pdo, array $keys): bool
{
    $lockedNow = false;
    $pdo->beginTransaction();
    try {
        foreach ($keys as $key) {
            $sel = $pdo->prepare("SELECT attempts, UNIX_TIMESTAMP(first_attempt_at) AS first_ts, UNIX_TIMESTAMP(NOW()) AS now_ts FROM login_rate_limits WHERE rate_key = :k FOR UPDATE");
            $sel->execute([':k' => $key]);
            $row = $sel->fetch(PDO::FETCH_ASSOC);

            if (!$row) {
                $ins = $pdo->prepare("INSERT INTO login_rate_limits (rate_key, attempts, first_attempt_at, locked_until) VALUES (:k, 1, NOW(), NULL)");
                $ins->execute([':k' => $key]);
                continue;
            }

            $nowTs = (int)$row['now_ts'];
            $firstTs = (int)$row['first_ts'];
            $attempts = ($nowTs - $firstTs) >= LOGIN_RL_WINDOW_SEC ? 1 : ((int)$row['attempts'] + 1);
            $firstExpr = ($nowTs - $firstTs) >= LOGIN_RL_WINDOW_SEC ? 'NOW()' : 'first_attempt_at';

            if ($attempts >= LOGIN_RL_MAX_ATTEMPTS) {
                $lockedNow = true;
                $upd = $pdo->prepare("UPDATE login_rate_limits SET attempts = :a, first_attempt_at = $firstExpr, locked_until = DATE_ADD(NOW(), INTERVAL " . LOGIN_RL_LOCK_SEC . " SECOND) WHERE rate_key = :k");
                $upd->execute([':a' => $attempts, ':k' => $key]);
            } else {
                $upd = $pdo->prepare("UPDATE login_rate_limits SET attempts = :a, first_attempt_at = $firstExpr, locked_until = NULL WHERE rate_key = :k");
                $upd->execute([':a' => $attempts, ':k' => $key]);
            }
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('[Login RL Error] ' . $e->getMessage());
    }
    return $lockedNow;
}

function login_rl_reset(PDO $pdo, array $keys): void
{
    if (empty($keys)) {
        return;
    }
    $placeholders = implode(',', array_fill(0, count($keys), '?'));
    $st = $pdo->prepare("DELETE FROM login_rate_limits WHERE rate_key IN ($placeholders)");
    $st->execute($keys);
}

try {
    $pdo = getDBConnection();
    $in = get_json_input();
    require_csrf_token($in);

    $email = strtolower(trim((string)($in['email'] ?? '')));
    $password = (string)($in['password'] ?? '');
    $requireAdmin = !empty($in['require_admin']);

    if ($email === '' || $password === '') {
        json_response(['success' => false, 'message' => 'Vui lòng nhập email và mật khẩu.'], 400);
    }

    $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1');
    $rlKeys = login_rl_keys($ip, $email);

    if (login_rl_is_locked($pdo, $rlKeys)) {
        json_response([
            'success' => false,
            'message' => 'Bạn đã thử đăng nhập sai quá nhiều lần. Vui lòng thử lại sau 10 phút.'
        ], 429);
    }

    $st = $pdo->prepare("SELECT u.id,u.role_id,u.email,u.password_hash,u.full_name,u.phone,u.avatar,u.status,r.name AS role_name
                       FROM users u INNER JOIN roles r ON u.role_id=r.id WHERE LOWER(u.email)=:email LIMIT 1");
    $st->execute([':email' => $email]);
    $user = $st->fetch(PDO::FETCH_ASSOC);

    if (!$user || !password_verify($password, (string)$user['password_hash'])) {
        $lockedNow = login_rl_record_failure($pdo, $rlKeys);
        if ($lockedNow) {
            json_response([
                'success' => false,
                'message' => 'Bạn đã thử đăng nhập sai quá nhiều lần. Vui lòng thử lại sau 10 phút.'
            ], 429);
        }
        json_response(['success' => false, 'message' => 'Email hoặc mật khẩu không chính xác.'], 401);
    }

    if (($user['status'] ?? '') !== 'active') {
        json_response(['success' => false, 'message' => 'Tài khoản đang bị khóa hoặc chưa kích hoạt.'], 403);
    }

    $staffRoles = ['admin', 'staff', 'manager', 'florist', 'shipper', 'warehouse'];
    if ($requireAdmin && !in_array($user['role_name'], $staffRoles, true)) {
        json_response(['success' => false, 'message' => 'Tài khoản không có quyền truy cập quản trị.'], 403);
    }

    login_rl_reset($pdo, $rlKeys);

    $csrf = csrf_token();
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int)$user['id'];
    $_SESSION['role_name'] = $user['role_name'];
    $_SESSION['full_name'] = $user['full_name'];
    $_SESSION['email'] = $user['email'];
    $_SESSION['phone'] = $user['phone'] ?? '';
    $_SESSION['csrf_token'] = $csrf;

    json_response([
        'success'    => true,
        'message'    => 'Đăng nhập thành công.',
        'csrf_token' => $csrf,
        'data'       => [
            'id'       => (int)$user['id'],
            'email'    => $user['email'],
            'fullName' => $user['full_name'],
            'phone'    => $user['phone'],
            'avatar'   => $user['avatar'],
            'role'     => $user['role_name'],
        ],
    ]);
} catch (Throwable $e) {
    error_log('[Auth Login] ' . $e->getMessage());
    json_response(['success' => false, 'message' => 'Lỗi máy chủ khi đăng nhập.'], 500);
}
