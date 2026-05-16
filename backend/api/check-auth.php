<?php
/**
 * 检查登录状态接口
 * GET /api/check-auth.php
 */

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

require_once __DIR__ . '/../utils/auth.php';
require_once __DIR__ . '/../utils/response.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    error('请求方法错误', 405);
}

try {
    if (isLoggedIn()) {
        success([
            'id' => getCurrentAdminId(),
            'username' => getCurrentAdminUsername()
        ], '已登录');
    } else {
        error('未登录', 401);
    }
} catch (Exception $e) {
    error($e->getMessage(), 500);
}
