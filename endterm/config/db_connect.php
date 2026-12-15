<?php
// db_connect.php — Database connection using PDO

$db_host = 'localhost';
$db_name = 'neocraft_market';
$db_user = 'root';
$db_pass = '';

try {
    $pdo = new PDO(
        "mysql:host=$db_host;dbname=$db_name;charset=utf8mb4",
        $db_user,
        $db_pass,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false
        ]
    );
} catch (PDOException $ex) {
    error_log('DB connect error: ' . $ex->getMessage());
    http_response_code(500);
    if (!empty($is_api)) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    } else {
        echo 'Database connection failed. Please try again later.';
    }
    exit;
}