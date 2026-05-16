<?php
/**
 * 设置下次抽选接口
 * POST /api/set-next-selection.php
 */

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, DELETE, OPTIONS');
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
    
    // 设置下次抽选
    if ($method === 'POST') {
        $data = getPostData();
        validateRequired($data, ['class_id', 'selections']);
        
        $classId = $data['class_id'];
        $selections = $data['selections']; // [{student_id: 1}, {student_id: 2}, ...]
        
        if (!is_array($selections) || empty($selections)) {
            error('selections 必须是非空数组');
        }
        
        // 删除旧的设置
        $stmt = $pdo->prepare("DELETE FROM next_selection WHERE class_id = ?");
        $stmt->execute([$classId]);
        
        // 插入新的设置
        $stmt = $pdo->prepare("INSERT INTO next_selection (class_id, student_id, order_index) VALUES (?, ?, ?)");
        
        $pdo->beginTransaction();
        foreach ($selections as $index => $selection) {
            if (!isset($selection['student_id'])) {
                $pdo->rollBack();
                error('每个选择必须包含 student_id');
            }
            $stmt->execute([$classId, $selection['student_id'], $index + 1]);
        }
        $pdo->commit();
        
        success(null, '设置成功');
    }
    
    // 清除下次抽选设置
    else if ($method === 'DELETE') {
        $classId = $_GET['class_id'] ?? null;
        if (!$classId) {
            error('缺少参数 class_id');
        }
        
        $stmt = $pdo->prepare("DELETE FROM next_selection WHERE class_id = ?");
        $stmt->execute([$classId]);
        
        success(null, '清除成功');
    }
    
    else {
        error('请求方法错误', 405);
    }
    
} catch (Exception $e) {
    error($e->getMessage(), 500);
}
