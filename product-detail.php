<?php
session_start();
include 'config/database.php';
include 'config/functions.php';

$product_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($product_id === 0) {
    header('Location: products.php');
    exit();
}

// Get product
$query = "SELECT * FROM products WHERE id = $product_id";
$result = $conn->query($query);

if ($result->num_rows === 0) {
    header('Location: products.php');
    exit();
}

$product = $result->fetch_assoc();
$pageTitle = $product['name'];

// Handle Add to Cart
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_cart'])) {
    if (!isLoggedIn()) {
        $message = '<div class="mb-4 p-4 bg-red-100 text-red-700 rounded-lg"><i class="fas fa-exclamation-circle mr-2"></i> Silakan login untuk menambah ke keranjang!</div>';
    } else {
        if ($_SESSION['role'] !== 'Customer') {
            $message = '<div class="mb-4 p-4 bg-red-100 text-red-700 rounded-lg"><i class="fas fa-exclamation-circle mr-2"></i> Hanya customer yang bisa berbelanja!</div>';
        } else {
            $quantity = intval($_POST['quantity'] ?? 1);
            $user_id = $_SESSION['user_id'];

            if ($quantity <= 0 || $quantity > $product['stock']) {
                $message = '<div class="mb-4 p-4 bg-red-100 text-red-700 rounded-lg"><i class="fas fa-exclamation-circle mr-2"></i> Jumlah tidak valid!</div>';
            } else {
                // Check if product already in cart
                if (isProductInCart($user_id, $product_id, $conn)) {
                    // Update quantity
                    $query = "UPDATE cart SET quantity = quantity + $quantity WHERE user_id = $user_id AND product_id = $product_id";
                } else {
                    // Add to cart
                    $query = "INSERT INTO cart (user_id, product_id, quantity) VALUES ($user_id, $product_id, $quantity)";
                }

                if ($conn->query($query)) {
                    $message = '<div class="mb-4 p-4 bg-green-100 text-green-700 rounded-lg"><i class="fas fa-check-circle mr-2"></i> Produk berhasil ditambahkan ke keranjang!</div>';
                } else {
                    $message = '<div class="mb-4 p-4 bg-red-100 text-red-700 rounded-lg"><i class="fas fa-exclamation-circle mr-2"></i> Gagal menambahkan ke keranjang!</div>';
                }
            }
        }
    }
}

// Get related products
$query = "SELECT * FROM products WHERE category = '{$product['category']}' AND id != $product_id LIMIT 4";
$relatedResult = $conn->query($query);
?>
<?php include 'views/layouts/header.php'; ?>

<!-- Breadcrumb -->
<div class="bg-gray-50 px-4 py-4 border-b">
    <div class="max-w-7xl mx-auto">
        <nav class="flex text-sm text-gray-600">
            <a href="index.php" class="hover:text-blue-600">Home</a>
            <span class="mx-2">/</span>
            <a href="products.php" class="hover:text-blue-600">Produk</a>
            <span class="mx-2">/</span>
            <span class="text-gray-900 font-semibold"><?php echo htmlspecialchars($product['name']); ?></span>
        </nav>
    </div>
</div>

<!-- Product Detail -->
<div class="max-w-7xl mx-auto px-4 py-8">
    <?php echo $message; ?>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-12">
        <!-- Product Image -->
        <div class="bg-gray-100 rounded-lg p-8 flex items-center justify-center min-h-96">
            <?php if ($product['image'] && file_exists('assets/images/products/' . $product['image'])): ?>
                <img src="assets/images/products/<?php echo $product['image']; ?>" 
                     alt="<?php echo htmlspecialchars($product['name']); ?>" 
                     class="max-w-full max-h-96 object-contain">
            <?php else: ?>
                <i class="fas fa-image text-9xl text-gray-300"></i>
            <?php endif; ?>
        </div>

        <!-- Product Info -->
        <div>
            <div class="mb-4">
                <span class="bg-blue-100 text-blue-700 text-sm font-bold px-4 py-2 rounded-full">
                    <?php echo $product['category']; ?>
                </span>
            </div>

            <h1 class="text-4xl font-bold text-gray-900 mb-4">
                <?php echo htmlspecialchars($product['name']); ?>
            </h1>

            <!-- Rating & Reviews -->
            <div class="flex items-center space-x-4 mb-6 pb-6 border-b">
                <div class="flex items-center">
                    <i class="fas fa-star text-yellow-400 mr-1"></i>
                    <i class="fas fa-star text-yellow-400 mr-1"></i>
                    <i class="fas fa-star text-yellow-400 mr-1"></i>
                    <i class="fas fa-star text-yellow-400 mr-1"></i>
                    <i class="fas fa-star-half-alt text-yellow-400 mr-2"></i>
                    <span class="text-gray-600">(245 ulasan)</span>
                </div>
            </div>

            <!-- Price -->
            <div class="mb-6">
                <?php 
                    $original_price = $product['price'];
                    $discount_percent = $product['discount_percent'] ?? 0;
                    $discounted_price = $original_price * (1 - $discount_percent / 100);
                ?>
                <?php if ($discount_percent > 0): ?>
                    <div class="mb-3">
                        <span class="text-5xl font-bold text-blue-600 mr-4">
                            <?php echo formatCurrency($discounted_price); ?>
                        </span>
                        <span class="text-lg text-gray-500 line-through">
                            <?php echo formatCurrency($original_price); ?>
                        </span>
                    </div>
                    <div class="inline-block bg-red-500 text-white px-4 py-2 rounded-lg font-bold text-lg">
                        <i class="fas fa-tag mr-2"></i> Diskon <?php echo $discount_percent; ?>%
                    </div>
                <?php else: ?>
                    <span class="text-5xl font-bold text-blue-600 mr-4">
                        <?php echo formatCurrency($original_price); ?>
                    </span>
                    <span class="text-lg text-gray-500 line-through">
                        <?php echo formatCurrency($original_price * 1.1); ?>
                    </span>
                <?php endif; ?>
            </div>

            <!-- Stock Status -->
            <div class="mb-6">
                <?php if ($product['stock'] > 0): ?>
                    <div class="inline-flex items-center space-x-2 bg-green-100 text-green-700 px-4 py-2 rounded-lg">
                        <i class="fas fa-check-circle"></i>
                        <span><strong><?php echo $product['stock']; ?> stok tersedia</strong></span>
                    </div>
                <?php else: ?>
                    <div class="inline-flex items-center space-x-2 bg-red-100 text-red-700 px-4 py-2 rounded-lg">
                        <i class="fas fa-times-circle"></i>
                        <span><strong>Stok Habis</strong></span>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Description -->
            <div class="mb-8 pb-8 border-b">
                <h3 class="font-bold text-lg mb-3">Deskripsi Produk</h3>
                <p class="text-gray-700 leading-relaxed">
                    <?php echo nl2br(htmlspecialchars($product['description'])); ?>
                </p>
            </div>

            <!-- Add to Cart Form -->
            <?php if ($product['stock'] > 0): ?>
                <form method="POST" class="space-y-4">
                    <div class="flex items-center space-x-4">
                        <div class="flex items-center border border-gray-300 rounded-lg">
                            <button type="button" class="px-4 py-2 text-gray-600 hover:bg-gray-100" onclick="decreaseQty()">
                                <i class="fas fa-minus"></i>
                            </button>
                            <input type="number" name="quantity" id="quantity" value="1" min="1" max="<?php echo $product['stock']; ?>" 
                                   class="w-16 text-center border-l border-r border-gray-300 focus:outline-none">
                            <button type="button" class="px-4 py-2 text-gray-600 hover:bg-gray-100" onclick="increaseQty(<?php echo $product['stock']; ?>)">
                                <i class="fas fa-plus"></i>
                            </button>
                        </div>
                        <span class="text-gray-600">Max: <?php echo $product['stock']; ?> item</span>
                    </div>

                    <button type="submit" name="add_to_cart" class="w-full bg-blue-600 text-white font-bold py-4 rounded-lg hover:bg-blue-700 transition text-lg">
                        <i class="fas fa-shopping-cart mr-2"></i> Tambah ke Keranjang
                    </button>

                    <?php if (!isLoggedIn()): ?>
                        <a href="login.php" class="w-full block bg-gray-600 text-white font-bold py-3 rounded-lg hover:bg-gray-700 transition text-center">
                            <i class="fas fa-sign-in-alt mr-2"></i> Login Untuk Membeli
                        </a>
                    <?php endif; ?>
                </form>
            <?php else: ?>
                <button disabled class="w-full bg-gray-400 text-white font-bold py-4 rounded-lg cursor-not-allowed text-lg">
                    <i class="fas fa-times mr-2"></i> Stok Habis
                </button>
                <p class="text-center text-gray-600 mt-4">Produk saat ini tidak tersedia. Klik tombol di bawah untuk notifikasi saat tersedia kembali.</p>
                <button class="w-full bg-yellow-500 text-white font-bold py-3 rounded-lg hover:bg-yellow-600 transition mt-2">
                    <i class="fas fa-bell mr-2"></i> Beritahu Saya Saat Tersedia
                </button>
            <?php endif; ?>

            <!-- Additional Info -->
            <div class="mt-8 pt-8 border-t space-y-4">
                <div class="flex items-center space-x-4">
                    <i class="fas fa-shipping-fast text-blue-600 text-2xl"></i>
                    <div>
                        <h4 class="font-bold">Pengiriman Gratis</h4>
                        <p class="text-sm text-gray-600">Untuk pembelian di atas Rp 500.000</p>
                    </div>
                </div>
                <div class="flex items-center space-x-4">
                    <i class="fas fa-undo text-blue-600 text-2xl"></i>
                    <div>
                        <h4 class="font-bold">Pengembalian 30 Hari</h4>
                        <p class="text-sm text-gray-600">Jika produk tidak sesuai atau cacat</p>
                    </div>
                </div>
                <div class="flex items-center space-x-4">
                    <i class="fas fa-lock text-blue-600 text-2xl"></i>
                    <div>
                        <h4 class="font-bold">Pembayaran Aman</h4>
                        <p class="text-sm text-gray-600">Transaksi terenkripsi dan terjamin</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Related Products -->
    <?php if ($relatedResult->num_rows > 0): ?>
        <div class="mt-16 pt-8 border-t">
            <h2 class="text-3xl font-bold mb-8">Produk Serupa</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                <?php while ($related = $relatedResult->fetch_assoc()): ?>
                    <a href="product-detail.php?id=<?php echo $related['id']; ?>" class="bg-white rounded-lg shadow hover:shadow-xl transition overflow-hidden group">
                        <div class="bg-gray-200 h-48 flex items-center justify-center overflow-hidden">
                            <?php if ($related['image'] && file_exists('assets/images/products/' . $related['image'])): ?>
                                <img src="assets/images/products/<?php echo $related['image']; ?>" alt="<?php echo $related['name']; ?>" class="w-full h-full object-cover group-hover:scale-110 transition">
                            <?php else: ?>
                                <i class="fas fa-image text-6xl text-gray-400"></i>
                            <?php endif; ?>
                        </div>
                        <div class="p-4">
                            <h3 class="font-bold text-lg text-gray-800 line-clamp-2 mb-2">
                                <?php echo $related['name']; ?>
                            </h3>
                            <span class="text-2xl font-bold text-blue-600">
                                <?php echo formatCurrency($related['price']); ?>
                            </span>
                        </div>
                    </a>
                <?php endwhile; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
function decreaseQty() {
    const input = document.getElementById('quantity');
    if (input.value > 1) {
        input.value = parseInt(input.value) - 1;
    }
}

function increaseQty(max) {
    const input = document.getElementById('quantity');
    if (parseInt(input.value) < max) {
        input.value = parseInt(input.value) + 1;
    }
}
</script>

<?php include 'views/layouts/footer.php'; ?>
