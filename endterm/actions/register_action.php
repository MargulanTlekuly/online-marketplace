<?php
// actions/register_action.php — Handle user registration
require_once '../config/db_connect.php';
require_once '../includes/session_auth.php';
require_once '../includes/validators.php';

requirePost('../register.php');

$first_name = trim($_POST['first_name'] ?? '');
$last_name  = trim($_POST['last_name'] ?? '');
$email      = trim($_POST['email'] ?? '');
$password   = $_POST['password'] ?? '';
$confirm    = $_POST['confirm_password'] ?? '';
$phone      = trim($_POST['phone'] ?? '');
$birth_date = trim($_POST['birth_date'] ?? '');
$terms      = isset($_POST['terms']);

$errors = [];
validateNameField($errors, 'first_name', $first_name, 'First Name');
validateNameField($errors, 'last_name', $last_name, 'Last Name');
validateEmailField($errors, $email);
validatePasswordField($errors, 'password', $password);

if ($password !== $confirm) {
    $errors['confirm_password'] = 'Passwords do not match';
}
validatePhoneField($errors, $phone, false);
validateBirthDateField($errors, $birth_date);

if (!$terms) {
    $errors['terms'] = 'You must agree to the Terms & Conditions';
}

if (!isset($errors['email'])) {
    $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ?');
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        $errors['email'] = 'An account with this email already exists';
    }
}

if (!empty($errors)) {
    redirectWithErrors('../register.php', $errors, $_POST);
}

$password_hash = password_hash($password, PASSWORD_DEFAULT);
$photo_path    = 'images/avatar.jpg';

if (!empty($_FILES['photo']['name']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
    $allowed = ['jpg', 'jpeg', 'png', 'webp'];
    $ext = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));
    if (in_array($ext, $allowed, true) && $_FILES['photo']['size'] <= 512000) {
        $new_name = 'avatar_' . time() . '_' . rand(100, 999) . '.' . $ext;
        $dest = '../images/' . $new_name;
        if (move_uploaded_file($_FILES['photo']['tmp_name'], $dest)) {
            $photo_path = 'images/' . $new_name;
        }
    }
}

$stmt = $pdo->prepare(
    'INSERT INTO users (first_name, last_name, email, password_hash, phone, birth_date, photo, role)
     VALUES (?, ?, ?, ?, ?, ?, ?, "buyer")'
);
$stmt->execute([
    $first_name,
    $last_name,
    $email,
    $password_hash,
    $phone !== '' ? $phone : null,
    $birth_date !== '' ? $birth_date : null,
    $photo_path
]);

$_SESSION['user_id']   = (int)$pdo->lastInsertId();
$_SESSION['user_name'] = $first_name . ' ' . $last_name;
$_SESSION['role']      = 'buyer';
$_SESSION['photo']     = $photo_path;

setFlash('success', 'Registration successful! Welcome to NeoCraft Market.');
redirectTo('../index.php');