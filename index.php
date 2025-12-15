<?php
session_start();
include 'config/database.php';
include 'config/functions.php';

$pageTitle = 'Home';
?>
<?php include 'views/layouts/header.php'; ?>

<!-- Hero Section -->
<section class="hero-section py-20 px-4">
    <div class="max-w-7xl mx-auto text-center">
        <h1 class="text-5xl font-bold mb-6 hero-title">Selamat Datang di PET ZONE</h1>
        <p class="text-xl mb-8 hero-subtitle">Belanja kebutuhan hewan peliharaan Anda dengan harga terbaik dan kualitas terjamin</p>
        <div class="flex gap-4 justify-center">
            <a href="products.php" class="hero-btn-primary px-8 py-3 rounded-lg font-bold hover:shadow-lg transition">
                <i class="fas fa-shopping-bag mr-2"></i> Belanja Sekarang
            </a>
            <?php if (!isLoggedIn()): ?>
                <a href="<?php echo BASE_URL; ?>views/auth/register.php" class="hero-btn-secondary px-8 py-3 rounded-lg font-bold hover:opacity-80 transition">
                    <i class="fas fa-user-plus mr-2"></i> Daftar Gratis
                </a>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- Categories Section -->
<section style="background-color: var(--primary-bg);" class="py-16 px-4">
    <div class="max-w-7xl mx-auto">
        <h2 style="color: var(--primary-text);" class="text-4xl font-bold text-center mb-12">Kategori Produk</h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
            <!-- Makanan -->
            <a href="products.php?category=Makanan" style="background-color: var(--secondary-bg); border: 1px solid var(--border-color);" class="rounded-lg shadow hover:shadow-lg transition overflow-hidden group">
                <div class="bg-gradient-to-br from-orange-400 to-orange-500 h-32 flex items-center justify-center">
                    <i class="fas fa-utensils text-5xl text-white group-hover:scale-110 transition"></i>
                </div>
                <div class="p-4 text-center">
                    <h3 style="color: var(--primary-text);" class="font-bold text-lg">Makanan</h3>
                    <p style="color: var(--tertiary-text);" class="text-sm">Nutrisi terbaik untuk hewan</p>
                </div>
            </a>

            <!-- Mainan -->
            <a href="products.php?category=Mainan" style="background-color: var(--secondary-bg); border: 1px solid var(--border-color);" class="rounded-lg shadow hover:shadow-lg transition overflow-hidden group">
                <div class="bg-gradient-to-br from-pink-400 to-pink-500 h-32 flex items-center justify-center">
                    <i class="fas fa-baseball-ball text-5xl text-white group-hover:scale-110 transition"></i>
                </div>
                <div class="p-4 text-center">
                    <h3 style="color: var(--primary-text);" class="font-bold text-lg">Mainan</h3>
                    <p style="color: var(--tertiary-text);" class="text-sm">Hiburan & keseruan</p>
                </div>
            </a>

            <!-- Kandang -->
            <a href="products.php?category=Kandang" style="background-color: var(--secondary-bg); border: 1px solid var(--border-color);" class="rounded-lg shadow hover:shadow-lg transition overflow-hidden group">
                <div class="bg-gradient-to-br from-yellow-400 to-yellow-500 h-32 flex items-center justify-center">
                    <i class="fas fa-home text-5xl text-white group-hover:scale-110 transition"></i>
                </div>
                <div class="p-4 text-center">
                    <h3 style="color: var(--primary-text);" class="font-bold text-lg">Kandang</h3>
                    <p style="color: var(--tertiary-text);" class="text-sm">Rumah nyaman</p>
                </div>
            </a>

            <!-- Perawatan -->
            <a href="products.php?category=Perawatan" style="background-color: var(--secondary-bg); border: 1px solid var(--border-color);" class="rounded-lg shadow hover:shadow-lg transition overflow-hidden group">
                <div class="bg-gradient-to-br from-green-400 to-green-500 h-32 flex items-center justify-center">
                    <i class="fas fa-spa text-5xl text-white group-hover:scale-110 transition"></i>
                </div>
                <div class="p-4 text-center">
                    <h3 style="color: var(--primary-text);" class="font-bold text-lg">Perawatan</h3>
                    <p style="color: var(--tertiary-text);" class="text-sm">Kebersihan & kesehatan</p>
                </div>
            </a>
        </div>
    </div>
</section>

<!-- Featured Products Section -->
<section style="background-color: var(--secondary-bg);" class="py-16 px-4">
    <div class="max-w-7xl mx-auto">
        <h2 style="color: var(--primary-text);" class="text-4xl font-bold text-center mb-4">Produk Unggulan</h2>
        <p style="color: var(--secondary-text);" class="text-center mb-12">Pilihan terbaik dari ribuan produk tersedia</p>

        <?php
        // Get featured products
        $query = "SELECT * FROM products LIMIT 8";
        $result = $conn->query($query);
        ?>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
            <?php while ($product = $result->fetch_assoc()): ?>
                <a href="product-detail.php?id=<?php echo $product['id']; ?>" class="product-card">
                    <!-- Product Image -->
                    <div class="product-image">
                        <?php if ($product['image'] && file_exists('assets/images/products/' . $product['image'])): ?>
                            <img src="assets/images/products/<?php echo $product['image']; ?>" alt="<?php echo $product['name']; ?>">
                        <?php else: ?>
                            <i class="fas fa-image text-6xl" style="color: var(--tertiary-text);"></i>
                        <?php endif; ?>
                    </div>

                    <!-- Product Info -->
                    <div class="product-info">
                        <div class="flex items-start justify-between mb-2">
                            <span class="badge badge-primary">
                                <?php echo $product['category']; ?>
                            </span>
                            <span class="text-sm">
                                <?php 
                                if ($product['stock'] > 5) {
                                    echo '<span class="stock-available"><i class="fas fa-check-circle"></i> Tersedia</span>';
                                } elseif ($product['stock'] > 0) {
                                    echo '<span class="stock-low"><i class="fas fa-exclamation-circle"></i> Terbatas</span>';
                                } else {
                                    echo '<span class="stock-out"><i class="fas fa-times-circle"></i> Habis</span>';
                                }
                                ?>
                            </span>
                        </div>

                        <h3 class="product-name">
                            <?php echo $product['name']; ?>
                        </h3>

                        <p class="product-desc">
                            <?php echo substr($product['description'], 0, 50); ?>...
                        </p>

                        <div class="flex items-center justify-between">
                            <span class="product-price">
                                <?php echo formatCurrency($product['price']); ?>
                            </span>
                            <?php if ($product['stock'] > 0): ?>
                                <button class="btn btn-primary">
                                    <i class="fas fa-eye"></i>
                                </button>
                            <?php else: ?>
                                <button disabled class="btn" style="background-color: var(--tertiary-bg); cursor: not-allowed; opacity: 0.6;">
                                    <i class="fas fa-times"></i>
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </a>
            <?php endwhile; ?>
        </div>

        <div class="text-center mt-12">
            <a href="products.php" style="background: var(--gradient-primary);" class="inline-block text-white px-8 py-3 rounded-lg font-bold hover:opacity-90 transition">
                <i class="fas fa-arrow-right mr-2"></i> Lihat Semua Produk
            </a>
        </div>
    </div>
</section>

<!-- Why Choose Us Section -->
<section style="background-color: var(--primary-bg);" class="py-16 px-4">
    <div class="max-w-7xl mx-auto">
        <h2 style="color: var(--primary-text);" class="text-4xl font-bold text-center mb-12">Mengapa Memilih Kami?</h2>
        <div class="grid grid-cols-1 md:grid-cols-4 gap-8">
            <div class="text-center">
                <div style="background-color: rgba(59, 130, 246, 0.1); color: var(--accent-primary);" class="w-16 h-16 rounded-full flex items-center justify-center mx-auto mb-4 text-3xl">
                    <i class="fas fa-box"></i>
                </div>
                <h3 style="color: var(--primary-text);" class="font-bold text-lg mb-2">Produk Berkualitas</h3>
                <p style="color: var(--secondary-text);">Semua produk pilihan dari supplier terpercaya</p>
            </div>

            <div class="text-center">
                <div style="background-color: rgba(16, 185, 129, 0.1); color: var(--accent-success);" class="w-16 h-16 rounded-full flex items-center justify-center mx-auto mb-4 text-3xl">
                    <i class="fas fa-shipping-fast"></i>
                </div>
                <h3 style="color: var(--primary-text);" class="font-bold text-lg mb-2">Pengiriman Cepat</h3>
                <p style="color: var(--secondary-text);">Gratis ongkir untuk pembelian tertentu</p>
            </div>

            <div class="text-center">
                <div style="background-color: rgba(245, 158, 11, 0.1); color: var(--accent-warning);" class="w-16 h-16 rounded-full flex items-center justify-center mx-auto mb-4 text-3xl">
                    <i class="fas fa-headset"></i>
                </div>
                <h3 style="color: var(--primary-text);" class="font-bold text-lg mb-2">Customer Service</h3>
                <p style="color: var(--secondary-text);">Tim siap membantu 24/7</p>
            </div>

            <div class="text-center">
                <div style="background-color: rgba(239, 68, 68, 0.1); color: var(--accent-secondary);" class="w-16 h-16 rounded-full flex items-center justify-center mx-auto mb-4 text-3xl">
                    <i class="fas fa-undo"></i>
                </div>
                <h3 style="color: var(--primary-text);" class="font-bold text-lg mb-2">Garansi Uang Kembali</h3>
                <p style="color: var(--secondary-text);">Tidak puas? Uang kembali 100%</p>
            </div>
        </div>
    </div>
</section>

<?php include 'views/layouts/footer.php'; ?>
