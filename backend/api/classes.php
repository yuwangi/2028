<?php
/**
 * 班级管理接口
 * GET /api/classes.php - 获取班级列表
 * POST /api/classes.php - 创建班级
 * DELETE /api/classes.php?id={id} - 删除班级
 */

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../utils/response.php';

$method = $_SERVER['REQUEST_METHOD'];

try {
    $pdo = getDBConnection();
    
    // 获取班级列表(不需要登录,前端也需要)
    if ($method === 'GET') {
        $stmt = $pdo->query("
            SELECT c.id, c.name, c.created_at, COUNT(s.id) as student_count
            FROM classes c
            LEFT JOIN students s ON c.id = s.class_id
            GROUP BY c.id
            ORDER BY c.id ASC
        ");
        $classes = $stmt->fetchAll();
        success($classes);
    }
    
    // 创建班级(需要登录)
    else if ($method === 'POST') {
        require_once __DIR__ . '/../utils/auth.php';
        requireLogin();
        
        $data = getPostData();
        validateRequired($data, ['name']);
        
        $name = trim($data['name']);
        
        // 检查班级名是否已存在
        $stmt = $pdo->prepare("SELECT id FROM classes WHERE name = ?");
        $stmt->execute([$name]);
        if ($stmt->fetch()) {
            error('班级名已存在');
        }
        
        $stmt = $pdo->prepare("INSERT INTO classes (name) VALUES (?)");
        $stmt->execute([$name]);
        
        success(['id' => $pdo->lastInsertId()], '创建成功');
    }
    
    // 删除班级(需要登录)
    else if ($method === 'DELETE') {
        require_once __DIR__ . '/../utils/auth.php';
        requireLogin();
        
        $id = $_GET['id'] ?? null;
        if (!$id) {
            error('缺少参数 id');
        }
        
        // 删除班级(会级联删除学生和抽选记录)
        $stmt = $pdo->prepare("DELETE FROM classes WHERE id = ?");
        $stmt->execute([$id]);
        
        success(null, '删除成功');
    }
    
    else {
        error('请求方法错误', 405);
    }
    
} catch (Exception $e) {
    error($e->getMessage(), 500);
}
