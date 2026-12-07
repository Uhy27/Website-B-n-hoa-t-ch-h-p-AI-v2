<?php
declare(strict_types=1);
/** GET /api/auth/csrf.php */
require_once __DIR__ . '/../../core/bootstrap.php';

api_only_method('GET');
json_response([
    'success'    => true,
    'csrf_token' => csrf_token(),
]);
