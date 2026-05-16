<?php
/**
 * 随机抽选接口
 * POST /api/select.php
 */

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../utils/response.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    error('请求方法错误', 405);
}

try {
    $data = getPostData();
    validateRequired($data, ['class_id']);
    
    $classId = $data['class_id'];
    $pdo = getDBConnection();
    
    // 1. 检查是否有手动设置的下次抽选
    $stmt = $pdo->prepare("
        SELECT ns.student_id, s.name, s.student_no
        FROM next_selection ns
        LEFT JOIN students s ON ns.student_id = s.id
        WHERE ns.class_id = ?
        ORDER BY ns.order_index ASC
        LIMIT 1
    ");
    $stmt->execute([$classId]);
    $nextStudent = $stmt->fetch();
    
    if ($nextStudent) {
        // 使用手动设置的学生
        $selectedStudent = [
            'id' => $nextStudent['student_id'],
            'name' => $nextStudent['name'],
            'student_no' => $nextStudent['student_no']
        ];
        
        // 删除这条设置记录
        $stmt = $pdo->prepare("DELETE FROM next_selection WHERE class_id = ? AND student_id = ?");
        $stmt->execute([$classId, $selectedStudent['id']]);
        
        // 记录抽选结果(标记为手动)
        $stmt = $pdo->prepare("INSERT INTO selection_records (class_id, student_id, is_manual) VALUES (?, ?, 1)");
        $stmt->execute([$classId, $selectedStudent['id']]);
        
        success($selectedStudent, '抽选成功');
    }
    
    // 2. 获取所有学生
    $stmt = $pdo->prepare("SELECT id, name, student_no FROM students WHERE class_id = ?");
    $stmt->execute([$classId]);
    $allStudents = $stmt->fetchAll();
    
    if (empty($allStudents)) {
        error('该班级没有学生');
    }
    
    // 3. 获取已抽选的学生ID
    $stmt = $pdo->prepare("SELECT DISTINCT student_id FROM selection_records WHERE class_id = ?");
    $stmt->execute([$classId]);
    $selectedIds = array_column($stmt->fetchAll(), 'student_id');
    
    // 4. 过滤出未抽选的学生
    $unselectedStudents = array_filter($allStudents, function($student) use ($selectedIds) {
        return !in_array($student['id'], $selectedIds);
    });
    
    // 5. 如果所有学生都被抽过,重置抽选记录
    if (empty($unselectedStudents)) {
        $stmt = $pdo->prepare("DELETE FROM selection_records WHERE class_id = ?");
        $stmt->execute([$classId]);
        $unselectedStudents = $allStudents;
    }
    
    // 6. 随机选择一个学生
    $unselectedStudents = array_values($unselectedStudents);
    $randomIndex = array_rand($unselectedStudents);
    $selectedStudent = $unselectedStudents[$randomIndex];
    
    // 7. 记录抽选结果
    $stmt = $pdo->prepare("INSERT INTO selection_records (class_id, student_id, is_manual) VALUES (?, ?, 0)");
    $stmt->execute([$classId, $selectedStudent['id']]);
    
    success($selectedStudent, '抽选成功');
    
} catch (Exception $e) {
    error($e->getMessage(), 500);
}
