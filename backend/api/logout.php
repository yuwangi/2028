<?php
/**
 * 管理员登出接口
 * POST /api/logout.php
 */

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

require_once __DIR__ . '/../utils/auth.php';
require_once __DIR__ . '/../utils/response.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    error('请求方法错误', 405);
}

try {
    clearLoginSession();
    success(null, '登出成功');
} catch (Exception $e) {
    error($e->getMessage(), 500);
}
