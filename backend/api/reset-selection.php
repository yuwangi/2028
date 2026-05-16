<?php
/**
 * 重置抽选记录接口
 * POST /api/reset-selection.php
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

// 需要登录
requireLogin();

try {
    $data = getPostData();
    validateRequired($data, ['class_id']);
    
    $classId = $data['class_id'];
    $pdo = getDBConnection();
    
    // 删除抽选记录
    $stmt = $pdo->prepare("DELETE FROM selection_records WHERE class_id = ?");
    $stmt->execute([$classId]);
    
    // 删除下次抽选设置
    $stmt = $pdo->prepare("DELETE FROM next_selection WHERE class_id = ?");
    $stmt->execute([$classId]);
    
    success(null, '重置成功');
    
} catch (Exception $e) {
    error($e->getMessage(), 500);
}
