<?php
// actions/update_profile_action.php — Update user profile details
require_once '../config/db_connect.php';
require_once '../includes/session_auth.php';
require_once '../includes/validators.php';

requireLogin('../login.php');
requirePost('../profile.php');

$first_name = trim($_POST['first_name'] ?? '');
$last_name  = trim($_POST['last_name'] ?? '');
$phone      = trim($_POST['phone'] ?? '');
$birth_date = trim($_POST['birth_date'] ?? '');

$errors = [];
validateNameField($errors, 'first_name', $first_name, 'First Name');
validateNameField($errors, 'last_name', $last_name, 'Last Name');
validatePhoneField($errors, $phone, false);
validateBirthDateField($errors, $birth_date);

if (!empty($errors)) {
    redirectWithErrors('../profile.php', $errors, $_POST);
}

$stmt = $pdo->prepare(
    'UPDATE users SET first_name = ?, last_name = ?, phone = ?, birth_date = ? WHERE id = ?'
);
$stmt->execute([
    $first_name,
    $last_name,
    $phone !== '' ? $phone : null,
    $birth_date !== '' ? $birth_date : null,
    currentUserId()
]);

$_SESSION['user_name'] = $first_name . ' ' . $last_name;
setFlash('success', 'Profile updated successfully!');
redirectTo('../profile.php');