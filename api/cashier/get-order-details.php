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
$order_id = isset($data['order_id']) ? (int)$data['order_id'] : 0;

if (!$order_id) {
    echo json_encode(['success' => false, 'message' => 'Order ID tidak ditemukan']);
    exit;
}

// Get order using prepared statement
$query = "SELECT o.*, u.name as customer_name, u.email, u.phone FROM orders o 
          JOIN users u ON o.user_id = u.id 
          WHERE o.id = ?";

$stmt = $conn->prepare($query);
if (!$stmt) {
    echo json_encode(['success' => false, 'message' => 'Error preparing statement: ' . $conn->error]);
    exit;
}

$stmt->bind_param('i', $order_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'Order tidak ditemukan']);
    exit;
}

$order = $result->fetch_assoc();
$stmt->close();

// Get order items using prepared statement
$items_query = "SELECT oi.*, p.name as product_name FROM order_items oi 
                JOIN products p ON oi.product_id = p.id 
                WHERE oi.order_id = ?";

$items_stmt = $conn->prepare($items_query);
if (!$items_stmt) {
    echo json_encode(['success' => false, 'message' => 'Error preparing items statement: ' . $conn->error]);
    exit;
}

$items_stmt->bind_param('i', $order_id);
$items_stmt->execute();
$items_result = $items_stmt->get_result();
$items = [];

while ($row = $items_result->fetch_assoc()) {
    $items[] = $row;
}
$items_stmt->close();

echo json_encode([
    'success' => true,
    'order' => $order,
    'items' => $items
]);
?>
