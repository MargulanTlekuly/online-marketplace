<?php
// validators.php — Server-side validation functions

function validateNameField(&$errors, $field, $value, $label) {
    if ($value === '') {
        $errors[$field] = $label . ' is required';
    } elseif (!preg_match('/^[\p{L}\s\'-]{2,50}$/u', $value)) {
        $errors[$field] = $label . ' must contain only letters (2-50 characters)';
    }
}

function validateEmailField(&$errors, $value) {
    if ($value === '') {
        $errors['email'] = 'Email is required';
    } elseif (!filter_var($value, FILTER_VALIDATE_EMAIL) || strlen($value) > 120) {
        $errors['email'] = 'Please enter a valid email address';
    }
}

function validatePasswordField(&$errors, $field, $value) {
    if ($value === '') {
        $errors[$field] = 'Password is required';
    } elseif (strlen($value) < 6) {
        $errors[$field] = 'Password must be at least 6 characters long';
    }
}

function validatePhoneField(&$errors, $value, $required = false) {
    if ($value === '') {
        if ($required) $errors['phone'] = 'Phone number is required';
        return;
    }
    $clean = preg_replace('/[\s()-]/', '', $value);
    if (!preg_match('/^\+?[0-9]{10,12}$/', $clean)) {
        $errors['phone'] = 'Invalid phone format (e.g. +77011234567)';
    }
}

function validateBirthDateField(&$errors, $value) {
    if ($value === '') return;
    $date = DateTime::createFromFormat('Y-m-d', $value);
    if (!$date || $date->format('Y-m-d') !== $value) {
        $errors['birth_date'] = 'Invalid date format';
        return;
    }
    $age = (new DateTime())->diff($date)->y;
    if ($date > new DateTime() || $age < 14 || $age > 120) {
        $errors['birth_date'] = 'Age must be between 14 and 120 years';
    }
}

function validateProductData(&$errors, $pdo, $data) {
    $len = mb_strlen($data['name']);
    if ($len < 3 || $len > 150) $errors['name'] = 'Product name must be between 3 and 150 characters';

    $stmt = $pdo->prepare('SELECT COUNT(*) FROM categories WHERE id = ?');
    $stmt->execute([(int)$data['category_id']]);
    if ($stmt->fetchColumn() == 0) $errors['category_id'] = 'Please select a valid category';

    if (!is_numeric($data['price']) || $data['price'] <= 0 || $data['price'] > 100000) {
        $errors['price'] = 'Price must be greater than 0 and up to 100,000';
    }
    if (filter_var($data['stock'], FILTER_VALIDATE_INT) === false || $data['stock'] < 0 || $data['stock'] > 10000) {
        $errors['stock'] = 'Stock must be a whole number between 0 and 10,000';
    }
    if (!preg_match('/^images\/products\/[A-Za-z0-9_\-]+\.(jpg|jpeg|png|webp)$/i', $data['image'])) {
        $errors['image'] = 'Image path must follow images/products/name.jpg format';
    }
    if (mb_strlen($data['description']) < 10) {
        $errors['description'] = 'Description must be at least 10 characters long';
    }
}