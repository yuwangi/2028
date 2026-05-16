<?php
/**
 * API 响应工具类
 */

/**
 * 返回成功响应
 * @param mixed $data 数据
 * @param string $message 消息
 */
function success($data = null, $message = '操作成功') {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'success' => true,
        'message' => $message,
        'data' => $data
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * 返回错误响应
 * @param string $message 错误消息
 * @param int $code HTTP 状态码
 */
function error($message = '操作失败', $code = 400) {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'success' => false,
        'message' => $message
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * 验证必填字段
 * @param array $data 数据
 * @param array $required 必填字段列表
 * @return bool
 */
function validateRequired($data, $required) {
    foreach ($required as $field) {
        if (!isset($data[$field])) {
            error("字段 {$field} 不能为空");
            return false;
        }

        $value = $data[$field];
        if (is_string($value)) {
            if (trim($value) === '') {
                error("字段 {$field} 不能为空");
                return false;
            }
        } elseif (is_array($value)) {
            if (empty($value)) {
                error("字段 {$field} 不能为空");
                return false;
            }
        }
    }
    return true;
}

/**
 * 获取 POST 数据(支持 JSON)
 * @return array
 */
function getPostData() {
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
    
    if (strpos($contentType, 'application/json') !== false) {
        $json = file_get_contents('php://input');
        return json_decode($json, true) ?? [];
    }
    
    return $_POST;
}
