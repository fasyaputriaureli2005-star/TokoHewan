<?php
session_start();
include '../../config/database.php';
include '../../config/functions.php';

// Check if user is cashier
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Cashier') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$search = isset($data['search']) ? sanitize($data['search']) : '';
$category = isset($data['category']) ? sanitize($data['category']) : '';

// Get products
$query = "SELECT id, name, price, stock, image, category FROM products WHERE 1=1";

if ($search) {
    $search = escape($search, $conn);
    $query .= " AND (name LIKE '%$search%' OR category LIKE '%$search%')";
}

if ($category && $category !== 'all') {
    $category = escape($category, $conn);
    $query .= " AND category = '$category'";
}

$query .= " ORDER BY name ASC LIMIT 100";

$result = $conn->query($query);

if (!$result) {
    echo json_encode(['success' => false, 'message' => 'Database error']);
    exit;
}

$products = [];
while ($row = $result->fetch_assoc()) {
    $products[] = $row;
}

echo json_encode([
    'success' => true,
    'products' => $products
]);
?>
