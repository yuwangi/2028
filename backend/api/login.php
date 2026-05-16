<?php
/**
 * 管理员登录接口
 * POST /api/login.php
 */

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../utils/auth.php';
require_once __DIR__ . '/../utils/response.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    error('请求方法错误', 405);
}

try {
    $data = getPostData();
    
    // 验证必填字段
    validateRequired($data, ['username', 'password']);
    
    $username = trim($data['username']);
    $password = trim($data['password']);
    
    // 查询管理员
    $pdo = getDBConnection();
    $stmt = $pdo->prepare("SELECT id, username, password FROM admins WHERE username = ?");
    $stmt->execute([$username]);
    $admin = $stmt->fetch();
    
    if (!$admin) {
        error('用户名或密码错误', 401);
    }
    
    // 验证密码
    if (!verifyPassword($password, $admin['password'])) {
        error('用户名或密码错误', 401);
    }
    
    // 设置登录状态
    setLoginSession($admin['id'], $admin['username']);
    
    success([
        'id' => $admin['id'],
        'username' => $admin['username']
    ], '登录成功');
    
} catch (Exception $e) {
    error($e->getMessage(), 500);
}
