<?php
// Security & Helper Functions

// Check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Check user role
function checkRole($allowedRoles) {
    if (!isLoggedIn()) {
        redirect('login.php');
    }
    
    if (!in_array($_SESSION['role'], $allowedRoles)) {
        die("Anda tidak memiliki akses ke halaman ini!");
    }
}

// Redirect function
function redirect($page) {
    header("Location: $page");
    exit();
}

// Sanitize input
function sanitize($data) {
    return htmlspecialchars(strip_tags(trim($data)), ENT_QUOTES, 'UTF-8');
}

// Escape for database
function escape($str, $conn) {
    return $conn->real_escape_string($str);
}

// Format currency to IDR
function formatCurrency($amount) {
    return "Rp " . number_format($amount, 0, ',', '.');
}

// Format date
function formatDate($date) {
    return date('d-m-Y H:i', strtotime($date));
}

// Get user data by ID
function getUserById($id, $conn) {
    $query = "SELECT * FROM users WHERE id = $id";
    $result = $conn->query($query);
    return $result->fetch_assoc();
}

// Get product by ID
function getProductById($id, $conn) {
    $query = "SELECT * FROM products WHERE id = $id";
    $result = $conn->query($query);
    return $result->fetch_assoc();
}

// Get cart count for user
function getCartCount($user_id, $conn) {
    $query = "SELECT COUNT(*) as count FROM cart WHERE user_id = $user_id";
    $result = $conn->query($query);
    $row = $result->fetch_assoc();
    return $row['count'];
}

// Hash password
function hashPassword($password) {
    return password_hash($password, PASSWORD_BCRYPT);
}

// Verify password
function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

// Generate message
function setMessage($message, $type = 'success') {
    $_SESSION['message'] = $message;
    $_SESSION['message_type'] = $type;
}

// Display message
function displayMessage() {
    if (isset($_SESSION['message'])) {
        $type = isset($_SESSION['message_type']) ? $_SESSION['message_type'] : 'success';
        $bgColor = $type === 'success' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700';
        echo "<div class='mb-4 p-4 rounded $bgColor' id='message'>
                {$_SESSION['message']}
                <button onclick='document.getElementById(\"message\").remove()' class='float-right ml-4'>×</button>
              </div>";
        unset($_SESSION['message']);
        unset($_SESSION['message_type']);
    }
}

// Check if product exists in cart
function isProductInCart($user_id, $product_id, $conn) {
    $query = "SELECT id FROM cart WHERE user_id = $user_id AND product_id = $product_id";
    $result = $conn->query($query);
    return $result->num_rows > 0;
}

// Get cart total
function getCartTotal($user_id, $conn) {
    $query = "SELECT SUM(c.quantity * p.price) as total FROM cart c 
              JOIN products p ON c.product_id = p.id 
              WHERE c.user_id = $user_id";
    $result = $conn->query($query);
    $row = $result->fetch_assoc();
    return $row['total'] ?? 0;
}

// ==================== CASHIER FUNCTIONS ====================

// Check if user is cashier
function isCashier() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'Cashier';
}

// Generate transaction ID
function generateTransactionId($conn) {
    $date = date('Ymd');
    $query = "SELECT COUNT(*) as count FROM cashier_transactions WHERE DATE(created_at) = CURDATE()";
    $result = $conn->query($query);
    $row = $result->fetch_assoc();
    $count = $row['count'] + 1;
    return 'TRX-' . $date . '-' . str_pad($count, 5, '0', STR_PAD_LEFT);
}

// Get all products for POS search
function getAllProducts($conn, $search = '') {
    $search = $search ? escape($search, $conn) : '';
    $query = "SELECT id, name, price, stock, image, category FROM products ";
    if ($search) {
        $query .= "WHERE name LIKE '%$search%' OR category LIKE '%$search%' ";
    }
    $query .= "ORDER BY name ASC LIMIT 100";
    $result = $conn->query($query);
    $products = [];
    while ($row = $result->fetch_assoc()) {
        $products[] = $row;
    }
    return $products;
}

// Get products by category
function getProductsByCategory($category, $conn) {
    $category = escape($category, $conn);
    $query = "SELECT id, name, price, stock, image, category FROM products WHERE category = '$category' ORDER BY name ASC";
    $result = $conn->query($query);
    $products = [];
    while ($row = $result->fetch_assoc()) {
        $products[] = $row;
    }
    return $products;
}

// Save cashier transaction
function saveCashierTransaction($cashier_id, $items, $subtotal, $discount, $total_price, $payment_method, $amount_paid, $change, $conn, $customer_name = '', $customer_phone = '', $order_id = null) {
    $items_json = json_encode($items);
    $customer_name = escape($customer_name, $conn);
    $customer_phone = escape($customer_phone, $conn);
    $payment_method = escape($payment_method, $conn);
    
    $query = "INSERT INTO cashier_transactions (cashier_id, order_id, customer_name, customer_phone, items, subtotal, discount, total_price, payment_method, amount_paid, change_amount, created_at) 
              VALUES ('$cashier_id', " . ($order_id ? "'$order_id'" : "NULL") . ", '$customer_name', '$customer_phone', '$items_json', '$subtotal', '$discount', '$total_price', '$payment_method', '$amount_paid', '$change', NOW())";
    
    return $conn->query($query);
}

// Update product stock after transaction
function updateProductStock($product_id, $quantity, $conn) {
    $query = "UPDATE products SET stock = stock - $quantity WHERE id = $product_id AND stock >= $quantity";
    return $conn->query($query);
}

// Get low stock products
function getLowStockProducts($conn, $threshold = 10) {
    $query = "SELECT id, name, stock, price FROM products WHERE stock <= $threshold ORDER BY stock ASC";
    $result = $conn->query($query);
    $products = [];
    while ($row = $result->fetch_assoc()) {
        $products[] = $row;
    }
    return $products;
}

// Get pending orders from customers
function getPendingOrders($conn) {
    $query = "SELECT o.id, o.user_id, u.name as customer_name, u.phone, o.total_price, o.status, o.created_at 
              FROM orders o 
              JOIN users u ON o.user_id = u.id 
              WHERE o.status = 'Pending' OR o.status = 'Confirmed'
              ORDER BY o.created_at DESC";
    $result = $conn->query($query);
    $orders = [];
    while ($row = $result->fetch_assoc()) {
        $orders[] = $row;
    }
    return $orders;
}

// Get order details with items
function getOrderDetails($order_id, $conn) {
    $order_id = escape($order_id, $conn);
    $query = "SELECT o.*, u.name as customer_name, u.email, u.phone FROM orders o 
              JOIN users u ON o.user_id = u.id 
              WHERE o.id = '$order_id'";
    $order = $conn->query($query)->fetch_assoc();
    
    $items_query = "SELECT oi.*, p.name as product_name FROM order_items oi 
                    JOIN products p ON oi.product_id = p.id 
                    WHERE oi.order_id = '$order_id'";
    $items_result = $conn->query($items_query);
    $items = [];
    while ($row = $items_result->fetch_assoc()) {
        $items[] = $row;
    }
    
    $order['items'] = $items;
    return $order;
}

// Get cashier daily sales
function getCashierDailySales($cashier_id, $conn, $date = null) {
    $date = $date ? $date : date('Y-m-d');
    $query = "SELECT COUNT(*) as transaction_count, SUM(total_price) as total_sales, 
              SUM(discount) as total_discount, COUNT(DISTINCT customer_name) as unique_customers 
              FROM cashier_transactions 
              WHERE cashier_id = '$cashier_id' AND DATE(created_at) = '$date'";
    $result = $conn->query($query);
    return $result->fetch_assoc();
}

// Get all cashier transactions for date range
function getCashierTransactions($cashier_id, $conn, $start_date = null, $end_date = null) {
    $start_date = $start_date ? $start_date : date('Y-m-d');
    $end_date = $end_date ? $end_date : date('Y-m-d');
    
    $query = "SELECT * FROM cashier_transactions 
              WHERE cashier_id = '$cashier_id' 
              AND DATE(created_at) BETWEEN '$start_date' AND '$end_date'
              ORDER BY created_at DESC";
    
    $result = $conn->query($query);
    $transactions = [];
    while ($row = $result->fetch_assoc()) {
        $transactions[] = $row;
    }
    return $transactions;
}

// Get top selling products
function getTopSellingProducts($conn, $start_date = null, $end_date = null) {
    $start_date = $start_date ? $start_date : date('Y-m-d');
    $end_date = $end_date ? $end_date : date('Y-m-d');
    
    $query = "SELECT p.id, p.name, SUM(JSON_EXTRACT(ct.items, '$[*].quantity')) as total_sold, 
              COUNT(*) as transaction_count, SUM(ct.total_price) as revenue
              FROM cashier_transactions ct
              JOIN products p
              WHERE DATE(ct.created_at) BETWEEN '$start_date' AND '$end_date'
              GROUP BY p.id, p.name
              ORDER BY total_sold DESC
              LIMIT 10";
    
    $result = $conn->query($query);
    $products = [];
    while ($row = $result->fetch_assoc()) {
        $products[] = $row;
    }
    return $products;
}

// Get payment methods
function getPaymentMethods() {
    return [
        'Tunai' => 'Tunai',
        'Kartu Debit' => 'Kartu Debit',
        'Kartu Kredit' => 'Kartu Kredit',
        'E-Wallet' => 'E-Wallet (GCash, OVO, Dana, dll)',
        'Transfer Bank' => 'Transfer Bank',
        'Kombinasi' => 'Kombinasi Pembayaran'
    ];
}

// Calculate low stock status
function getStockStatus($stock) {
    if ($stock <= 5) {
        return ['status' => 'Kritis', 'color' => 'text-white', 'badge' => 'bg-red-600'];
    } elseif ($stock <= 10) {
        return ['status' => 'Rendah', 'color' => 'text-white', 'badge' => 'bg-orange-500'];
    } else {
        return ['status' => 'Normal', 'color' => 'text-white', 'badge' => 'bg-green-600'];
    }
}
?>
