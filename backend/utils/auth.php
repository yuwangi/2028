<?php
/**
 * 认证工具类
 */

// 启动 Session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * 检查用户是否已登录
 * @return bool
 */
function isLoggedIn() {
    return isset($_SESSION['admin_id']) && isset($_SESSION['admin_username']);
}

/**
 * 获取当前登录的管理员ID
 * @return int|null
 */
function getCurrentAdminId() {
    return $_SESSION['admin_id'] ?? null;
}

/**
 * 获取当前登录的管理员用户名
 * @return string|null
 */
function getCurrentAdminUsername() {
    return $_SESSION['admin_username'] ?? null;
}

/**
 * 设置登录状态
 * @param int $adminId
 * @param string $username
 */
function setLoginSession($adminId, $username) {
    $_SESSION['admin_id'] = $adminId;
    $_SESSION['admin_username'] = $username;
    $_SESSION['login_time'] = time();
}

/**
 * 清除登录状态
 */
function clearLoginSession() {
    session_unset();
    session_destroy();
}

/**
 * 验证密码
 * @param string $password 明文密码
 * @param string $hash 加密后的密码
 * @return bool
 */
function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

/**
 * 加密密码
 * @param string $password 明文密码
 * @return string
 */
function hashPassword($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

/**
 * 要求登录(用于需要认证的接口)
 */
function requireLogin() {
    if (!isLoggedIn()) {
        http_response_code(401);
        echo json_encode([
            'success' => false,
            'message' => '请先登录'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
}
