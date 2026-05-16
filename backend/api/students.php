<?php
/**
 * 学生管理接口
 * GET /api/students.php?class_id={id} - 获取班级学生列表
 * POST /api/students.php - 添加学生(单个/批量)
 * PUT /api/students.php - 更新学生信息
 * DELETE /api/students.php?id={id} - 删除学生
 */

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../utils/auth.php';
require_once __DIR__ . '/../utils/response.php';

$method = $_SERVER['REQUEST_METHOD'];

try {
    $pdo = getDBConnection();
    
    // 获取学生列表
    if ($method === 'GET') {
        $classId = $_GET['class_id'] ?? null;
        
        if ($classId) {
            $stmt = $pdo->prepare("
                SELECT s.*, c.name as class_name
                FROM students s
                LEFT JOIN classes c ON s.class_id = c.id
                WHERE s.class_id = ?
                ORDER BY s.id ASC
            ");
            $stmt->execute([$classId]);
        } else {
            $stmt = $pdo->query("
                SELECT s.*, c.name as class_name
                FROM students s
                LEFT JOIN classes c ON s.class_id = c.id
                ORDER BY s.class_id ASC, s.id ASC
            ");
        }
        
        $students = $stmt->fetchAll();
        success($students);
    }
    
    // 添加学生(需要登录)
    else if ($method === 'POST') {
        requireLogin();
        
        $data = getPostData();
        
        // 批量添加
        if (isset($data['students']) && is_array($data['students'])) {
            validateRequired($data, ['class_id']);
            $classId = $data['class_id'];
            
            // 预先检查所有提交的学号是否已存在
            $studentNos = [];
            foreach ($data['students'] as $student) {
                if (!empty($student['student_no'])) {
                    $studentNos[] = $student['student_no'];
                }
            }
            
            if (!empty($studentNos)) {
                $placeholders = str_repeat('?,', count($studentNos) - 1) . '?';
                $stmt = $pdo->prepare("SELECT student_no FROM students WHERE student_no IN ($placeholders)");
                $stmt->execute($studentNos);
                $existing = $stmt->fetchAll(PDO::FETCH_COLUMN);
                
                if (!empty($existing)) {
                    error('以下学号已存在: ' . implode(', ', $existing));
                }
            }
            
            $stmt = $pdo->prepare("INSERT INTO students (class_id, name, student_no) VALUES (?, ?, ?)");
            
            $pdo->beginTransaction();
            foreach ($data['students'] as $student) {
                $name = trim($student['name'] ?? '');
                $studentNo = trim($student['student_no'] ?? '');

                if (empty($name)) {
                    $pdo->rollBack();
                    error('学生姓名不能为空');
                }
                
                if (empty($studentNo)) {
                    $pdo->rollBack();
                    error('学生学号不能为空');
                }
                
                $stmt->execute([$classId, $name, $studentNo]);
            }
            $pdo->commit();
            
            success(null, '批量添加成功');
        }
        // 单个添加
        else {
            validateRequired($data, ['class_id', 'name', 'student_no']);
            
            $classId = $data['class_id'];
            $name = trim($data['name']);
            $studentNo = trim($data['student_no']);
            
            // 检查学号是否已存在
            $stmt = $pdo->prepare("SELECT id FROM students WHERE student_no = ?");
            $stmt->execute([$studentNo]);
            if ($stmt->fetch()) {
                error("学号 {$studentNo} 已存在");
            }
            
            $stmt = $pdo->prepare("INSERT INTO students (class_id, name, student_no) VALUES (?, ?, ?)");
            $stmt->execute([$classId, $name, $studentNo]);
            
            success(['id' => $pdo->lastInsertId()], '添加成功');
        }
    }
    
    // 更新学生信息(需要登录)
    else if ($method === 'PUT') {
        requireLogin();
        
        $data = getPostData();
        validateRequired($data, ['id', 'name', 'student_no', 'class_id']);
        
        $id = $data['id'];
        $classId = $data['class_id'];
        $name = trim($data['name']);
        $studentNo = trim($data['student_no']);
        
        // 检查学号是否已存在(排除自己)
        $stmt = $pdo->prepare("SELECT id FROM students WHERE student_no = ? AND id != ?");
        $stmt->execute([$studentNo, $id]);
        if ($stmt->fetch()) {
            error("学号 {$studentNo} 已存在");
        }
        
        $stmt = $pdo->prepare("UPDATE students SET name = ?, student_no = ?, class_id = ? WHERE id = ?");
        $stmt->execute([$name, $studentNo, $classId, $id]);
        
        success(null, '更新成功');
    }
    
    // 删除学生(需要登录)
    else if ($method === 'DELETE') {
        requireLogin();
        
        $id = $_GET['id'] ?? null;
        if (!$id) {
            error('缺少参数 id');
        }
        
        $stmt = $pdo->prepare("DELETE FROM students WHERE id = ?");
        $stmt->execute([$id]);
        
        success(null, '删除成功');
    }
    
    else {
        error('请求方法错误', 405);
    }
    
} catch (Exception $e) {
    error($e->getMessage(), 500);
}
