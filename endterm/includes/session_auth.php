<?php
// session_auth.php — Session management, role-based access control, XSS protection

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// XSS protection helper
function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}
function currentUserId() {
    return isLoggedIn() ? (int)$_SESSION['user_id'] : 0;
}
function isAdmin() {
    return isLoggedIn() && $_SESSION['role'] === 'admin';
}

function setFlash($type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}
function getFlash() {
    if (!isset($_SESSION['flash'])) return null;
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

function redirectTo($url) {
    header('Location: ' . $url);
    exit;
}

function redirectWithErrors($url, $errors, $old = []) {
    unset($old['password'], $old['confirm_password'], $old['card_number']);
    $_SESSION['form_errors'] = $errors;
    $_SESSION['old_input'] = $old;
    redirectTo($url);
}

function requireLogin($redirect = '../login.php') {
    if (!isLoggedIn()) {
        setFlash('error', 'Please log in to continue');
        redirectTo($redirect);
    }
}
function requireAdmin($redirect = '../login.php') {
    requireLogin($redirect);
    if (!isAdmin()) {
        http_response_code(403);
        die('403 Forbidden — Access restricted to administrators only');
    }
}
function requirePost($redirect = '../index.php') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        redirectTo($redirect);
    }
}

function jsonResponse($data, $status = 200) {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}
function requireLoginJson() {
    if (!isLoggedIn()) {
        jsonResponse(['success' => false, 'message' => 'Please log in first'], 401);
    }
}
function requireAdminJson() {
    requireLoginJson();
    if (!isAdmin()) {
        jsonResponse(['success' => false, 'message' => 'Access denied'], 403);
    }
}
function getInput() {
    $json = json_decode(file_get_contents('php://input'), true);
    return is_array($json) ? $json : $_POST;
}