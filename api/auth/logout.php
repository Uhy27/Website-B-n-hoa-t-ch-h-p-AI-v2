<?php
declare(strict_types=1);
/** POST /api/auth/logout.php */
require_once __DIR__ . '/../../core/bootstrap.php';
init_secure_session();
api_only_method('POST');
require_csrf_token();
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
}
session_destroy();
json_response(['success' => true, 'message' => 'Đăng xuất thành công.']);
