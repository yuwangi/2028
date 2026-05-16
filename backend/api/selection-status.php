<?php
/**
 * 获取抽选状态接口
 * GET /api/selection-status.php?class_id={id}
 */

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../utils/auth.php';
require_once __DIR__ . '/../utils/response.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    error('请求方法错误', 405);
}

// 需要登录
requireLogin();

try {
    $classId = $_GET['class_id'] ?? null;
    if (!$classId) {
        error('缺少参数 class_id');
    }
    
    $pdo = getDBConnection();
    
    // 获取所有学生
    $stmt = $pdo->prepare("SELECT id, name, student_no FROM students WHERE class_id = ? ORDER BY id ASC");
    $stmt->execute([$classId]);
    $allStudents = $stmt->fetchAll();
    
    // 获取已抽选的学生ID
    $stmt = $pdo->prepare("
        SELECT DISTINCT sr.student_id, s.name, s.student_no, sr.selected_at, sr.is_manual
        FROM selection_records sr
        LEFT JOIN students s ON sr.student_id = s.id
        WHERE sr.class_id = ?
        ORDER BY sr.selected_at DESC
    ");
    $stmt->execute([$classId]);
    $selectedStudents = $stmt->fetchAll();
    $selectedIds = array_column($selectedStudents, 'student_id');
    
    // 过滤出未抽选的学生
    $unselectedStudents = array_filter($allStudents, function($student) use ($selectedIds) {
        return !in_array($student['id'], $selectedIds);
    });
    $unselectedStudents = array_values($unselectedStudents);
    
    // 获取下次抽选设置
    $stmt = $pdo->prepare("
        SELECT ns.student_id, ns.order_index, s.name, s.student_no
        FROM next_selection ns
        LEFT JOIN students s ON ns.student_id = s.id
        WHERE ns.class_id = ?
        ORDER BY ns.order_index ASC
    ");
    $stmt->execute([$classId]);
    $nextSelections = $stmt->fetchAll();
    
    success([
        'total' => count($allStudents),
        'selected_count' => count($selectedStudents),
        'unselected_count' => count($unselectedStudents),
        'selected' => $selectedStudents,
        'unselected' => $unselectedStudents,
        'next_selections' => $nextSelections
    ]);
    
} catch (Exception $e) {
    error($e->getMessage(), 500);
}
