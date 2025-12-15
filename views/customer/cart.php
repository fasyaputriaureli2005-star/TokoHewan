<?php
error_reporting(E_ALL);
ini_set('display_errors', 0);
session_start();
include '../../config/database.php';
include '../../config/functions.php';

// Redirect if not logged in or not customer
if (!isLoggedIn() || $_SESSION['role'] !== 'Customer') {
    redirect('/TokoHewan/views/auth/login.php');
}

$pageTitle = 'Keranjang Belanja';
$user_id = $_SESSION['user_id'];

// Handle remove from cart
if (isset($_POST['remove_item'])) {
    $product_id = intval($_POST['product_id']);
    $query = "DELETE FROM cart WHERE user_id = $user_id AND product_id = $product_id";
    if ($conn->query($query)) {
        setMessage('Produk dihapus dari keranjang!', 'success');
    }
}

// Handle update quantity
if (isset($_POST['update_quantity'])) {
    $product_id = intval($_POST['product_id']);
    $quantity = intval($_POST['quantity']);
    
    if ($quantity > 0) {
        $query = "UPDATE cart SET quantity = $quantity WHERE user_id = $user_id AND product_id = $product_id";
        $conn->query($query);
    }
}

// Get cart items
$query = "SELECT c.*, p.name, p.price, p.stock, p.image, p.discount_percent FROM cart c 
          JOIN products p ON c.product_id = p.id 
          WHERE c.user_id = $user_id ORDER BY c.id DESC";
$result = $conn->query($query);

if (!$result) {
    error_log('Cart Query Error: ' . $conn->error);
    $cart_items = [];
    $total = 0;
} else {
    $cart_items = [];
    $total = 0;
    $total_discount = 0;

    while ($item = $result->fetch_assoc()) {
        $cart_items[] = $item;
        $discounted_price = $item['price'] * (1 - $item['discount_percent'] / 100);
        $total += $discounted_price * $item['quantity'];
        $total_discount += ($item['price'] - $discounted_price) * $item['quantity'];
    }
}
?>
<?php include '../layouts/header.php'; ?>

<div class="max-w-7xl mx-auto px-4 py-8">
    <!-- Page Header -->
    <div class="mb-8">
        <h1 class="text-4xl font-bold text-gray-900">Keranjang Belanja</h1>
        <p class="text-gray-600">Tinjau dan checkout produk Anda</p>
    </div>

    <?php displayMessage(); ?>

    <?php if (count($cart_items) > 0): ?>
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Cart Items -->
            <div class="lg:col-span-2">
                <div class="bg-white rounded-lg shadow overflow-hidden">
                    <div class="p-6 border-b font-bold text-lg">
                        <i class="fas fa-shopping-cart mr-2"></i> Produk di Keranjang (<?php echo count($cart_items); ?>)
                    </div>

                    <div class="divide-y">
                        <?php foreach ($cart_items as $item): ?>
                            <div class="p-6 hover:bg-gray-50 transition">
                                <div class="flex gap-4">
                                    <!-- Product Image -->
                                    <div class="w-24 h-24 bg-gray-200 rounded-lg flex items-center justify-center flex-shrink-0">
                                        <?php if (!empty($item['image']) && isset($item['image']) && file_exists(__DIR__ . '/../../assets/images/products/' . $item['image'])): ?>
                                            <img src=" . BASE_URL . "assets/images/products/<?php echo htmlspecialchars($item['image']); ?>" class="w-full h-full object-cover rounded-lg" alt="<?php echo htmlspecialchars($item['name']); ?>">
                                        <?php else: ?>
                                            <i class="fas fa-image text-3xl text-gray-400"></i>
                                        <?php endif; ?>
                                    </div>

                                    <!-- Product Info -->
                                    <div class="flex-1 min-w-0">
                                        <h3 class="font-bold text-lg text-gray-900 mb-2">
                                            <?php echo htmlspecialchars($item['name']); ?>
                                        </h3>
                                        <?php 
                                            $original_price = $item['price'];
                                            $discount_percent = $item['discount_percent'] ?? 0;
                                            $discounted_price = $original_price * (1 - $discount_percent / 100);
                                        ?>
                                        <div class="mb-4">
                                            <?php if ($discount_percent > 0): ?>
                                                <p class="text-gray-500 line-through text-sm mb-1">
                                                    <?php echo formatCurrency($original_price); ?>
                                                </p>
                                                <p class="text-blue-600 font-bold text-xl">
                                                    <?php echo formatCurrency($discounted_price); ?>
                                                </p>
                                                <span class="inline-block bg-red-100 text-red-800 text-xs font-bold px-2 py-1 rounded mt-1">
                                                    Diskon <?php echo $discount_percent; ?>%
                                                </span>
                                            <?php else: ?>
                                                <p class="text-blue-600 font-bold text-xl mb-4">
                                                    <?php echo formatCurrency($original_price); ?>
                                                </p>
                                            <?php endif; ?>
                                        </div>

                                        <!-- Quantity Control -->
                                        <form method="POST" class="flex items-center space-x-2 mb-4">
                                            <input type="hidden" name="product_id" value="<?php echo $item['product_id']; ?>">
                                            <input type="hidden" name="update_quantity" value="1">
                                            
                                            <button type="button" onclick="decreaseQty(this)" class="px-2 py-1 border border-gray-300 rounded hover:bg-gray-100">
                                                <i class="fas fa-minus text-sm"></i>
                                            </button>
                                            
                                            <input type="number" name="quantity" value="<?php echo $item['quantity']; ?>" min="1" max="<?php echo $item['stock']; ?>" 
                                                   class="w-12 text-center border border-gray-300 rounded" onchange="this.form.submit()">
                                            
                                            <button type="button" onclick="increaseQty(this, <?php echo $item['stock']; ?>)" class="px-2 py-1 border border-gray-300 rounded hover:bg-gray-100">
                                                <i class="fas fa-plus text-sm"></i>
                                            </button>

                                            <span class="text-sm text-gray-500 ml-4">
                                                Stok: <?php echo $item['stock']; ?>
                                            </span>
                                        </form>

                                        <!-- Subtotal & Remove -->
                                        <div class="flex justify-between items-center">
                                            <p class="text-gray-600">
                                                Subtotal: <span class="font-bold text-lg text-blue-600">
                                                    <?php 
                                                        $subtotal = $discounted_price * $item['quantity'];
                                                        echo formatCurrency($subtotal); 
                                                    ?>
                                                </span>
                                            </p>
                                            <form method="POST">
                                                <input type="hidden" name="product_id" value="<?php echo $item['product_id']; ?>">
                                                <button type="submit" name="remove_item" class="text-red-600 hover:text-red-800 font-semibold">
                                                    <i class="fas fa-trash mr-1"></i> Hapus
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Continue Shopping -->
                <div class="mt-6">
                    <a href=" . BASE_URL . "products.php" class="text-blue-600 hover:text-blue-800 font-semibold">
                        <i class="fas fa-arrow-left mr-2"></i> Lanjut Belanja
                    </a>
                </div>
            </div>

            <!-- Order Summary -->
            <div class="lg:col-span-1">
                <div class="bg-white rounded-lg shadow p-6 sticky top-24">
                    <h3 class="font-bold text-lg mb-6">Ringkasan Pesanan</h3>

                    <!-- Price Breakdown -->
                    <div class="space-y-3 mb-6 pb-6 border-b">
                        <div class="flex justify-between text-gray-600">
                            <span>Subtotal</span>
                            <span><?php echo formatCurrency($total + $total_discount); ?></span>
                        </div>
                        <div class="flex justify-between text-gray-600">
                            <span>Ongkos Kirim</span>
                            <span class="text-green-600 font-semibold">GRATIS</span>
                        </div>
                        <?php if ($total_discount > 0): ?>
                            <div class="flex justify-between text-red-600 font-semibold">
                                <span>Diskon</span>
                                <span>-<?php echo formatCurrency($total_discount); ?></span>
                            </div>
                        <?php else: ?>
                            <div class="flex justify-between text-gray-600">
                                <span>Diskon</span>
                                <span>Rp 0</span>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Total -->
                    <div class="mb-6 pb-6 border-b">
                        <div class="flex justify-between text-xl font-bold">
                            <span>Total</span>
                            <span class="text-blue-600"><?php echo formatCurrency($total); ?></span>
                        </div>
                    </div>

                    <!-- Checkout Button -->
                    <a href=" . BASE_URL . "views/customer/checkout.php" class="w-full block text-center bg-gradient-to-r from-blue-600 to-indigo-600 text-white font-bold py-3 rounded-lg hover:shadow-lg transition mb-3">
                        <i class="fas fa-credit-card mr-2"></i> Lanjut Checkout
                    </a>

                    <!-- Promo Code -->
                    <div class="bg-gray-50 p-4 rounded-lg">
                        <p class="text-sm text-gray-600 mb-2 font-semibold">Punya kode promo?</p>
                        <div class="flex gap-2">
                            <input type="text" placeholder="Masukkan kode" class="flex-1 px-3 py-2 border border-gray-300 rounded-lg text-sm">
                            <button class="bg-gray-300 text-gray-700 px-3 py-2 rounded-lg text-sm font-semibold hover:bg-gray-400">Terapkan</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    <?php else: ?>
        <!-- Empty Cart -->
        <div class="bg-white rounded-lg shadow p-12 text-center">
            <i class="fas fa-shopping-cart text-8xl text-gray-300 mb-6"></i>
            <h2 class="text-3xl font-bold text-gray-900 mb-3">Keranjang Kosong</h2>
            <p class="text-gray-600 mb-8">Anda belum menambahkan produk apapun ke keranjang</p>
            <a href=" . BASE_URL . "products.php" class="inline-block bg-blue-600 text-white px-8 py-3 rounded-lg font-bold hover:bg-blue-700 transition">
                <i class="fas fa-shopping-bag mr-2"></i> Mulai Belanja
            </a>
        </div>
    <?php endif; ?>
</div>

<script>
function decreaseQty(btn) {
    const input = btn.nextElementSibling;
    if (input.value > 1) {
        input.value = parseInt(input.value) - 1;
    }
}

function increaseQty(btn, max) {
    const input = btn.previousElementSibling;
    if (parseInt(input.value) < max) {
        input.value = parseInt(input.value) + 1;
    }
}
</script>

<?php include '../layouts/footer.php'; ?>
