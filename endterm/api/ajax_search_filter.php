<?php
// api/ajax_search_filter.php — Asynchronous search, filter, and sort endpoint returning JSON
$is_api = true;
require_once '../config/db_connect.php';
require_once '../includes/session_auth.php';

$search   = trim($_GET['search'] ?? '');
$category = trim($_GET['category'] ?? 'all');
$price    = trim($_GET['price'] ?? 'all');
$sort     = trim($_GET['sort'] ?? 'default');

$sql = 'SELECT p.id, p.name, p.description, p.price, p.stock, p.image,
               c.name AS category_name,
               COALESCE(ROUND(AVG(r.rating), 1), 5.0) AS avg_rating,
               COUNT(r.id) AS reviews_count
        FROM products p
        JOIN categories c ON c.id = p.category_id
        LEFT JOIN reviews r ON r.product_id = p.id
        WHERE 1=1';

$params = [];

if ($search !== '') {
    $sql .= ' AND (p.name LIKE ? OR p.description LIKE ?)';
    $params[] = '%' . $search . '%';
    $params[] = '%' . $search . '%';
}

if ($category !== '' && $category !== 'all') {
    $sql .= ' AND c.name = ?';
    $params[] = $category;
}

if ($price !== '' && $price !== 'all' && strpos($price, '-') !== false) {
    [$min, $max] = explode('-', $price);
    $sql .= ' AND p.price BETWEEN ? AND ?';
    $params[] = (float)$min;
    $params[] = (float)$max;
}

$sql .= ' GROUP BY p.id';

switch ($sort) {
    case 'price-asc':  $sql .= ' ORDER BY p.price ASC'; break;
    case 'price-desc': $sql .= ' ORDER BY p.price DESC'; break;
    case 'rating':     $sql .= ' ORDER BY avg_rating DESC, p.id DESC'; break;
    default:           $sql .= ' ORDER BY p.id ASC'; break;
}

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

jsonResponse([
    'success'  => true,
    'count'    => count($products),
    'products' => $products
]);