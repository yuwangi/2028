<?php
/**
 * 学生批量导入接口(CSV/Excel)
 * POST /api/students/import.php
 */

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

// 尝试加载 Composer autoload (支持容器外挂载和容器内构建两种路径)
$autoloadPath = __DIR__ . '/../../vendor/autoload.php';
if (!file_exists($autoloadPath)) {
    // Docker 容器内构建路径 (/var/www/vendor/autoload.php)
    $autoloadPath = '/var/www/vendor/autoload.php';
}

if (file_exists($autoloadPath)) {
    require_once $autoloadPath;
} else {
    // 降级处理: 如果找不到依赖, 仅支持 CSV
    // 但由于 prompt 要求支持 XLSX, 这里我们假设环境已正确配置
    // 为开发调试方便, 可以记录错误日志
    error_log("Composer autoload not found at: " . $autoloadPath);
}
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../utils/auth.php';
require_once __DIR__ . '/../../utils/response.php';

use PhpOffice\PhpSpreadsheet\IOFactory;

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    error('请求方法错误', 405);
}

// 需要登录
requireLogin();

try {
    // 检查是否有上传文件
    if (!isset($_FILES['file'])) {
        error('请上传文件');
    }
    
    $file = $_FILES['file'];
    $classId = $_POST['class_id'] ?? null;
    
    if (!$classId) {
        error('缺少参数 class_id');
    }
    
    // 检查文件错误
    if ($file['error'] !== UPLOAD_ERR_OK) {
        error('文件上传失败');
    }
    
    // 检查文件类型
    $fileExt = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowedExts = ['csv', 'txt', 'xls', 'xlsx'];
    if (!in_array($fileExt, $allowedExts)) {
        error('只支持 CSV, XLS, XLSX 格式文件');
    }
    
    $students = [];
    
    // 根据文件类型处理
    if (in_array($fileExt, ['csv', 'txt'])) {
        // CSV 处理逻辑
        $handle = fopen($file['tmp_name'], 'r');
        if (!$handle) {
            error('无法读取文件');
        }
        
        $rowIndex = 0;
        while (($row = fgetcsv($handle)) !== false) {
            $rowIndex++;
            // 跳过表头
            if ($rowIndex === 1) continue;
            // 跳过空行
            if (empty($row[0])) continue;
            
            $name = trim($row[0]);
            $studentNo = isset($row[1]) ? trim($row[1]) : '';
            
            if (empty($name)) { 
                fclose($handle); 
                error("第 {$rowIndex} 行:姓名不能为空"); 
            }
            if (empty($studentNo)) { 
                fclose($handle); 
                error("第 {$rowIndex} 行:学号不能为空"); 
            }
            
            $students[] = ['name' => $name, 'student_no' => $studentNo];
        }
        fclose($handle);
    } else {
        // Excel 处理逻辑 (xls/xlsx)
        try {
            $spreadsheet = IOFactory::load($file['tmp_name']);
            $worksheet = $spreadsheet->getActiveSheet();
            $rows = $worksheet->toArray();
            
            foreach ($rows as $index => $row) {
                // 跳过表头
                if ($index === 0) continue;
                // 跳过空行
                if (empty($row[0])) continue;
                
                $name = trim($row[0] ?? '');
                $studentNo = trim($row[1] ?? ''); // 确保转为字符串
                
                if (empty($name)) error("第 " . ($index + 1) . " 行:姓名不能为空");
                if (empty($studentNo)) error("第 " . ($index + 1) . " 行:学号不能为空");
                
                $students[] = ['name' => $name, 'student_no' => $studentNo];
            }
        } catch (\Exception $e) {
            error('Excel 文件解析失败: ' . $e->getMessage());
        }
    }
    
    if (empty($students)) {
        error('文件中没有有效的学生数据');
    }

    // 检查导入文件内是否有重复学号
    $studentNos = array_filter(array_column($students, 'student_no'));
    $uniqueStudentNos = array_unique($studentNos);
    if (count($studentNos) !== count($uniqueStudentNos)) {
        // 找出重复的学号
        $counts = array_count_values($studentNos);
        $duplicates = array_keys(array_filter($counts, function($count) { return $count > 1; }));
        error('文件中存在重复的学号: ' . implode(', ', $duplicates));
    }

    // 检查数据库中是否已存在这些学号
    $pdo = getDBConnection();
    if (!empty($uniqueStudentNos)) {
        $placeholders = str_repeat('?,', count($uniqueStudentNos) - 1) . '?';
        $stmt = $pdo->prepare("SELECT student_no FROM students WHERE student_no IN ($placeholders)");
        $stmt->execute(array_values($uniqueStudentNos));
        $existing = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        if (!empty($existing)) {
            error('以下学号已存在于数据库中: ' . implode(', ', $existing));
        }
    }
    
    // 批量插入数据库
    $stmt = $pdo->prepare("INSERT INTO students (class_id, name, student_no) VALUES (?, ?, ?)");
    
    $pdo->beginTransaction();
    foreach ($students as $student) {
        $stmt->execute([
            $classId,
            $student['name'],
            $student['student_no'] ?: null
        ]);
    }
    $pdo->commit();
    
    success([
        'count' => count($students)
    ], "成功导入 " . count($students) . " 名学生");
    
} catch (Exception $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error($e->getMessage(), 500);
}
