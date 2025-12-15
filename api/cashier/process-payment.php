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

if (!$data || empty($data['items'])) {
    echo json_encode(['success' => false, 'message' => 'Data tidak lengkap']);
    exit;
}

$cashier_id = $_SESSION['user_id'];
$items = $data['items'];
$subtotal = $data['subtotal'];
$discount = $data['discount'];
$total = $data['total'];
$payment_method = escape($data['payment_method'], $conn);
$amount_paid = $data['amount_paid'];
$change = $amount_paid - $total;
$customer_name = escape($data['customer_name'], $conn);
$customer_phone = escape($data['customer_phone'], $conn);
$notes = escape($data['notes'], $conn);

$items_json = json_encode($items);

// Start transaction
$conn->begin_transaction();

try {
    // 1. Save cashier transaction
    $query = "INSERT INTO cashier_transactions 
              (cashier_id, customer_name, customer_phone, items, subtotal, discount, total_price, payment_method, amount_paid, change_amount, notes, created_at) 
              VALUES 
              ('$cashier_id', '$customer_name', '$customer_phone', '$items_json', '$subtotal', '$discount', '$total', '$payment_method', '$amount_paid', '$change', '$notes', NOW())";

    if (!$conn->query($query)) {
        throw new Exception('Gagal menyimpan transaksi');
    }

    $transaction_id = $conn->insert_id;

    // 2. Update product stock for each item
    foreach ($items as $item) {
        $product_id = $item['id'];
        $quantity = $item['quantity'];

        // Check stock first
        $check_query = "SELECT stock FROM products WHERE id = '$product_id'";
        $result = $conn->query($check_query);
        $product = $result->fetch_assoc();

        if ($product['stock'] < $quantity) {
            throw new Exception("Stok produk ID $product_id tidak cukup");
        }

        // Update stock
        $update_query = "UPDATE products SET stock = stock - $quantity WHERE id = '$product_id'";
        if (!$conn->query($update_query)) {
            throw new Exception('Gagal update stok');
        }
    }

    // 3. Log audit trail
    $action = 'TRANSACTION_COMPLETED';
    $details = "Total: Rp $total | Items: " . count($items) . " | Payment: $payment_method";
    $details = escape($details, $conn);
    $query = "INSERT INTO audit_logs (cashier_id, action, details, created_at) 
              VALUES ('$cashier_id', '$action', '$details', NOW())";
    $conn->query($query);

    // Commit transaction
    $conn->commit();

    // Return success with transaction details
    echo json_encode([
        'success' => true,
        'message' => 'Transaksi berhasil diproses',
        'transaction' => [
            'id' => $transaction_id,
            'cashier_id' => $cashier_id,
            'customer_name' => $customer_name,
            'customer_phone' => $customer_phone,
            'items' => $items,
            'subtotal' => $subtotal,
            'discount' => $discount,
            'total' => $total,
            'payment_method' => $payment_method,
            'amount_paid' => $amount_paid,
            'change' => $change,
            'notes' => $notes,
            'created_at' => date('Y-m-d H:i:s')
        ]
    ]);

} catch (Exception $e) {
    // Rollback on error
    $conn->rollback();
    
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}

$conn->close();
?>
