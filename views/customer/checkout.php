<?php
error_reporting(E_ALL);
ini_set('display_errors', 0);
session_start();
include '../../config/database.php';
include '../../config/functions.php';

// Redirect if not logged in or not customer
if (!isLoggedIn() || $_SESSION['role'] !== 'Customer') {
    redirect(BASE_URL . 'views/auth/login.php');
}

$pageTitle = 'Checkout';
$user_id = $_SESSION['user_id'];

// Get user info
$user = getUserById($user_id, $conn);

// Get cart items
$query = "SELECT c.*, p.name, p.price FROM cart c 
          JOIN products p ON c.product_id = p.id 
          WHERE c.user_id = $user_id";
$result = $conn->query($query);
$cart_items = [];
$total = 0;

while ($item = $result->fetch_assoc()) {
    $cart_items[] = $item;
    $total += $item['price'] * $item['quantity'];
}

// If cart is empty, redirect
if (count($cart_items) === 0) {
    redirect('cart.php');
}

// Handle checkout
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $shipping_address = sanitize($_POST['shipping_address'] ?? '');
    $payment_method = sanitize($_POST['payment_method'] ?? '');
    $notes = sanitize($_POST['notes'] ?? '');
    
    $errors = [];
    
    if (empty($shipping_address)) $errors[] = 'Alamat pengiriman harus diisi!';
    if (empty($payment_method)) $errors[] = 'Metode pembayaran harus dipilih!';
    
    if (empty($errors)) {
        // Escape for database
        $shipping_address = escape($shipping_address, $conn);
        $payment_method = escape($payment_method, $conn);
        $notes = escape($notes, $conn);
        
        // Create order
        $query = "INSERT INTO orders (user_id, total_price, shipping_address, payment_method, notes, status) 
                  VALUES ($user_id, $total, '$shipping_address', '$payment_method', '$notes', 'Pending')";
        
        if ($conn->query($query)) {
            $order_id = $conn->insert_id;
            
            // Add order items and update stock
            $success = true;
            $error_detail = '';
            foreach ($cart_items as $item) {
                $price = $item['price'];
                $quantity = $item['quantity'];
                $product_id = $item['product_id'];
                $subtotal = $price * $quantity;
                
                // Insert order item dengan subtotal (quantity * price)
                $query = "INSERT INTO order_items (order_id, product_id, quantity, price, subtotal) 
                          VALUES ($order_id, $product_id, $quantity, $price, $subtotal)";
                if (!$conn->query($query)) {
                    $success = false;
                    $error_detail = $conn->error;
                    error_log('Order items insert error: ' . $conn->error);
                    break;
                }
                
                // Update product stock
                $query = "UPDATE products SET stock = stock - $quantity WHERE id = $product_id";
                if (!$conn->query($query)) {
                    $success = false;
                    $error_detail = $conn->error;
                    error_log('Stock update error: ' . $conn->error);
                    break;
                }
            }
            
            if ($success) {
                // Clear cart
                $query = "DELETE FROM cart WHERE user_id = $user_id";
                $conn->query($query);
                
                setMessage('Pesanan berhasil dibuat! Silakan tunggu konfirmasi dari admin.', 'success');
                redirect('order-confirmation.php?id=' . $order_id);
            } else {
                // Rollback order jika ada error - delete order dan order items
                $deleteItemsQuery = "DELETE FROM order_items WHERE order_id = $order_id";
                $conn->query($deleteItemsQuery);
                $deleteOrderQuery = "DELETE FROM orders WHERE id = $order_id";
                $conn->query($deleteOrderQuery);
                $errors[] = 'Gagal membuat pesanan. Error: ' . $error_detail;
            }
        } else {
            $errors[] = 'Error: ' . $conn->error;
        }
    }
}
?>
<?php include '../layouts/header.php'; ?>

<div class="max-w-7xl mx-auto px-4 py-8">
    <!-- Page Header -->
    <div class="mb-8">
        <h1 class="text-4xl font-bold text-gray-900">Checkout</h1>
        <p class="text-gray-600">Lengkapi informasi pengiriman dan pembayaran</p>
    </div>

    <?php if (!empty($errors)): ?>
        <div class="mb-6 p-4 bg-red-100 text-red-700 rounded-lg">
            <p class="font-bold mb-2"><i class="fas fa-exclamation-circle mr-2"></i> Terjadi Kesalahan:</p>
            <ul class="list-disc list-inside space-y-1">
                <?php foreach ($errors as $error): ?>
                    <li><?php echo $error; ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <!-- Checkout Form -->
        <div class="lg:col-span-2">
            <form method="POST" class="space-y-8">
                <!-- Shipping Address -->
                <div class="bg-white rounded-lg shadow p-6">
                    <h3 class="text-xl font-bold text-gray-900 mb-6">
                        <i class="fas fa-map-marker-alt text-blue-600 mr-2"></i> Alamat Pengiriman
                    </h3>

                    <div class="space-y-4">
                        <div>
                            <label class="block font-semibold text-gray-700 mb-2">Nama Penerima</label>
                            <input type="text" value="<?php echo htmlspecialchars($user['name']); ?>" disabled 
                                   class="w-full px-4 py-3 border border-gray-300 rounded-lg bg-gray-100 cursor-not-allowed">
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block font-semibold text-gray-700 mb-2">Telepon</label>
                                <input type="tel" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" disabled 
                                       class="w-full px-4 py-3 border border-gray-300 rounded-lg bg-gray-100 cursor-not-allowed">
                            </div>
                            <div>
                                <label class="block font-semibold text-gray-700 mb-2">Kota</label>
                                <input type="text" value="<?php echo htmlspecialchars($user['city'] ?? ''); ?>" disabled 
                                       class="w-full px-4 py-3 border border-gray-300 rounded-lg bg-gray-100 cursor-not-allowed">
                            </div>
                        </div>

                        <div>
                            <label class="block font-semibold text-gray-700 mb-2">Alamat Lengkap *</label>
                            <textarea name="shipping_address" rows="4" required 
                                      placeholder="Jalan, nomor rumah, RT/RW, kelurahan, kecamatan..."
                                      class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent outline-none"><?php echo htmlspecialchars($user['address'] ?? ''); ?></textarea>
                        </div>

                        <div class="bg-blue-50 p-4 rounded-lg">
                            <p class="text-sm text-blue-800">
                                <i class="fas fa-info-circle mr-2"></i>
                                Pastikan alamat pengiriman sudah benar agar paket dapat sampai dengan selamat
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Payment Method -->
                <div class="bg-white rounded-lg shadow p-6">
                    <h3 class="text-xl font-bold text-gray-900 mb-6">
                        <i class="fas fa-credit-card text-blue-600 mr-2"></i> Metode Pembayaran
                    </h3>

                    <div class="space-y-3">
                        <label class="flex items-center p-4 border border-gray-300 rounded-lg cursor-pointer hover:bg-blue-50 transition">
                            <input type="radio" name="payment_method" value="Bank Transfer" required class="w-4 h-4 text-blue-600">
                            <div class="ml-4 flex-1">
                                <p class="font-semibold text-gray-900">Transfer Bank</p>
                                <p class="text-sm text-gray-600">Transfer ke rekening bank kami</p>
                            </div>
                            <i class="fas fa-university text-2xl text-gray-400"></i>
                        </label>

                        <label class="flex items-center p-4 border border-gray-300 rounded-lg cursor-pointer hover:bg-blue-50 transition">
                            <input type="radio" name="payment_method" value="E-Wallet" required class="w-4 h-4 text-blue-600">
                            <div class="ml-4 flex-1">
                                <p class="font-semibold text-gray-900">E-Wallet (GCash, OVO, Dana, dll)</p>
                                <p class="text-sm text-gray-600">Bayar dengan dompet digital</p>
                            </div>
                            <i class="fas fa-mobile-alt text-2xl text-gray-400"></i>
                        </label>

                        <label class="flex items-center p-4 border border-gray-300 rounded-lg cursor-pointer hover:bg-blue-50 transition">
                            <input type="radio" name="payment_method" value="COD" required class="w-4 h-4 text-blue-600">
                            <div class="ml-4 flex-1">
                                <p class="font-semibold text-gray-900">Bayar di Tempat (COD)</p>
                                <p class="text-sm text-gray-600">Bayar saat paket tiba</p>
                            </div>
                            <i class="fas fa-money-bill text-2xl text-gray-400"></i>
                        </label>
                    </div>
                </div>

                <!-- Special Notes -->
                <div class="bg-white rounded-lg shadow p-6">
                    <h3 class="text-xl font-bold text-gray-900 mb-6">
                        <i class="fas fa-sticky-note text-blue-600 mr-2"></i> Catatan Tambahan
                    </h3>

                    <textarea name="notes" rows="4" placeholder="Tambahkan catatan untuk pesanan Anda (opsional)"
                              class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent outline-none"></textarea>
                </div>

                <!-- Buttons -->
                <div class="flex gap-4">
                    <a href="cart.php" class="flex-1 bg-gray-400 text-white font-bold py-3 rounded-lg hover:bg-gray-500 transition text-center">
                        <i class="fas fa-arrow-left mr-2"></i> Kembali ke Keranjang
                    </a>
                    <button type="submit" class="flex-1 bg-gradient-to-r from-green-600 to-emerald-600 text-white font-bold py-3 rounded-lg hover:shadow-lg transition">
                        <i class="fas fa-check-circle mr-2"></i> Konfirmasi Pesanan
                    </button>
                </div>
            </form>
        </div>

        <!-- Order Summary -->
        <div class="lg:col-span-1">
            <div class="bg-white rounded-lg shadow p-6 sticky top-24">
                <h3 class="font-bold text-lg mb-6">Ringkasan Pesanan</h3>

                <!-- Items -->
                <div class="space-y-3 mb-6 pb-6 border-b max-h-96 overflow-y-auto">
                    <?php foreach ($cart_items as $item): ?>
                        <div class="flex justify-between text-sm">
                            <div class="flex-1">
                                <p class="font-semibold text-gray-900 line-clamp-1"><?php echo htmlspecialchars($item['name']); ?></p>
                                <p class="text-gray-600"><?php echo $item['quantity']; ?>x <?php echo formatCurrency($item['price']); ?></p>
                            </div>
                            <p class="font-semibold text-gray-900 whitespace-nowrap ml-2">
                                <?php echo formatCurrency($item['price'] * $item['quantity']); ?>
                            </p>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Price Breakdown -->
                <div class="space-y-3 mb-6 pb-6 border-b">
                    <div class="flex justify-between text-gray-600">
                        <span>Subtotal</span>
                        <span><?php echo formatCurrency($total); ?></span>
                    </div>
                    <div class="flex justify-between text-gray-600">
                        <span>Ongkos Kirim</span>
                        <span class="text-green-600 font-semibold">GRATIS</span>
                    </div>
                    <div class="flex justify-between text-gray-600">
                        <span>Pajak (0%)</span>
                        <span>Rp 0</span>
                    </div>
                </div>

                <!-- Total -->
                <div class="mb-6">
                    <div class="flex justify-between text-xl font-bold">
                        <span>Total</span>
                        <span class="text-blue-600"><?php echo formatCurrency($total); ?></span>
                    </div>
                    <p class="text-xs text-gray-500 mt-2">Termasuk semua biaya</p>
                </div>

                <!-- Info -->
                <div class="bg-blue-50 p-4 rounded-lg border border-blue-200">
                    <p class="text-xs text-blue-800">
                        <i class="fas fa-check-circle mr-2"></i>
                        Pesanan Anda akan diproses setelah kami mengonfirmasi pembayaran
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../../views/layouts/footer.php'; ?>
