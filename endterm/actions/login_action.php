<?php
// actions/login_action.php — Authenticate user strictly with bcrypt password_verify()
require_once '../config/db_connect.php';
require_once '../includes/session_auth.php';
require_once '../includes/validators.php';

requirePost('../login.php');

$email    = strtolower(trim($_POST['email'] ?? ''));
$password = $_POST['password'] ?? '';

$errors = [];
validateEmailField($errors, $email);
validatePasswordField($errors, 'password', $password);

if (!empty($errors)) {
    redirectWithErrors('../login.php', $errors, ['email' => $email]);
}

$stmt = $pdo->prepare('SELECT * FROM users WHERE LOWER(email) = ?');
$stmt->execute([$email]);
$user = $stmt->fetch();

if (!$user || !password_verify($password, $user['password_hash'])) {
    redirectWithErrors('../login.php', ['email' => 'Invalid email or password'], ['email' => $email]);
}

session_regenerate_id(true);
$_SESSION['user_id']   = (int)$user['id'];
$_SESSION['user_name'] = $user['first_name'] . ' ' . $user['last_name'];
$_SESSION['role']      = $user['role'];
$_SESSION['photo']     = !empty($user['photo']) ? $user['photo'] : 'images/avatar.jpg';

setFlash('success', 'Welcome back, ' . $user['first_name'] . '!');
redirectTo($user['role'] === 'admin' ? '../admin.php' : '../index.php');