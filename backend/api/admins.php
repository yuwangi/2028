<?php
/**
 * 管理员管理接口
 * GET /api/admins.php - 获取管理员列表
 * POST /api/admins.php - 添加管理员
 * DELETE /api/admins.php?id={id} - 删除管理员
 */

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../utils/auth.php';
require_once __DIR__ . '/../utils/response.php';

// 需要登录
requireLogin();

$method = $_SERVER['REQUEST_METHOD'];

try {
    $pdo = getDBConnection();
    
    // 获取管理员列表
    if ($method === 'GET') {
        $stmt = $pdo->query("SELECT id, username, created_at FROM admins ORDER BY id ASC");
        $admins = $stmt->fetchAll();
        success($admins);
    }
    
    // 添加管理员
    else if ($method === 'POST') {
        $data = getPostData();
        validateRequired($data, ['username', 'password']);
        
        $username = trim($data['username']);
        $password = trim($data['password']);
        
        // 检查用户名是否已存在
        $stmt = $pdo->prepare("SELECT id FROM admins WHERE username = ?");
        $stmt->execute([$username]);
        if ($stmt->fetch()) {
            error('用户名已存在');
        }
        
        // 插入新管理员
        $hashedPassword = hashPassword($password);
        $stmt = $pdo->prepare("INSERT INTO admins (username, password) VALUES (?, ?)");
        $stmt->execute([$username, $hashedPassword]);
        
        success(['id' => $pdo->lastInsertId()], '添加成功');
    }
    
    // 删除管理员
    else if ($method === 'DELETE') {
        $id = $_GET['id'] ?? null;
        if (!$id) {
            error('缺少参数 id');
        }
        
        // 不能删除自己
        if ($id == getCurrentAdminId()) {
            error('不能删除当前登录的管理员');
        }

        // 不能删除默认 admin 账号
        $stmt = $pdo->prepare("SELECT username FROM admins WHERE id = ?");
        $stmt->execute([$id]);
        $targetAdmin = $stmt->fetch();
        if ($targetAdmin && $targetAdmin['username'] === 'admin') {
            error('默认 admin 账号不允许删除');
        }
        
        // 至少保留一个管理员
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM admins");
        $count = $stmt->fetch()['count'];
        if ($count <= 1) {
            error('至少需要保留一个管理员');
        }
        
        $stmt = $pdo->prepare("DELETE FROM admins WHERE id = ?");
        $stmt->execute([$id]);
        
        success(null, '删除成功');
    }
    
    else {
        error('请求方法错误', 405);
    }
    
} catch (Exception $e) {
    error($e->getMessage(), 500);
}
