<?php
session_start();
include 'config/database.php';
include 'config/functions.php';

$pageTitle = 'Produk';

// Get filter parameters
$category = isset($_GET['category']) ? sanitize($_GET['category']) : '';
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$sort = isset($_GET['sort']) ? sanitize($_GET['sort']) : 'newest';

// Build query
$query = "SELECT * FROM products WHERE 1=1";

if (!empty($category)) {
    $category = escape($category, $conn);
    $query .= " AND category = '$category'";
}

if (!empty($search)) {
    $search = escape($search, $conn);
    $query .= " AND (name LIKE '%$search%' OR description LIKE '%$search%')";
}

// Sort
switch ($sort) {
    case 'price_asc':
        $query .= " ORDER BY price ASC";
        break;
    case 'price_desc':
        $query .= " ORDER BY price DESC";
        break;
    case 'name':
        $query .= " ORDER BY name ASC";
        break;
    default:
        $query .= " ORDER BY created_at DESC";
}

$result = $conn->query($query);
$products = [];
while ($row = $result->fetch_assoc()) {
    $products[] = $row;
}

// Get categories for filter
$categoryQuery = "SELECT DISTINCT category FROM products ORDER BY category ASC";
$categoryResult = $conn->query($categoryQuery);
?>
<?php include 'views/layouts/header.php'; ?>

<!-- Breadcrumb -->
<div style="background-color: var(--secondary-bg); border-bottom: 1px solid var(--border-color);" class="px-4 py-4">
    <div class="max-w-7xl mx-auto">
        <nav style="color: var(--secondary-text);" class="flex text-sm">
            <a href="index.php" style="color: var(--accent-primary);" class="hover:opacity-75">Home</a>
            <span class="mx-2">/</span>
            <span style="color: var(--primary-text);" class="font-semibold">Produk</span>
        </nav>
    </div>
</div>

<!-- Main Content -->
<div class="max-w-7xl mx-auto px-4 py-8">
    <div class="flex flex-col lg:flex-row gap-8">
        <!-- Sidebar Filters -->
        <div class="lg:w-64 flex-shrink-0">
            <div style="background-color: var(--secondary-bg); border: 1px solid var(--border-color); box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);" class="rounded-xl p-6 sticky top-24 filter-card">
                <h3 style="color: var(--primary-text);" class="font-bold text-xl mb-6 flex items-center space-x-3 pb-4 border-b border-current border-opacity-10">
                    <div style="background: var(--gradient-primary); padding: 8px; border-radius: 8px; display: flex; align-items: center; justify-content: center; width: 40px; height: 40px;" class="flex-shrink-0">
                        <i class="fas fa-filter text-white text-lg"></i>
                    </div>
                    <span>Filter Produk</span>
                </h3>

                <!-- Search -->
                <form method="GET" class="mb-8">
                    <label style="color: var(--primary-text);" class="block text-sm font-semibold mb-3 flex items-center space-x-2">
                        <i class="fas fa-search" style="color: var(--accent-primary); opacity: 0.7;"></i>
                        <span>Cari Produk</span>
                    </label>
                    <div class="relative">
                        <input type="text" name="search" placeholder="Ketik nama produk..." 
                               value="<?php echo $search; ?>"
                               style="background-color: var(--tertiary-bg); color: var(--primary-text); border-color: var(--border-color);"
                               class="w-full px-4 py-3 border rounded-lg focus:ring-2 focus:ring-offset-0 focus:outline-none focus:border-transparent transition duration-300 placeholder-opacity-50">
                        <button type="submit" style="background: var(--gradient-primary);" class="absolute right-1 top-1/2 transform -translate-y-1/2 text-white px-3 py-2 rounded-md hover:opacity-90 transition duration-200">
                            <i class="fas fa-arrow-right text-sm"></i>
                        </button>
                    </div>
                </form>

                <!-- Category Filter -->
                <div class="mb-8">
                    <label style="color: var(--primary-text);" class="block text-sm font-semibold mb-3 flex items-center space-x-2">
                        <i class="fas fa-list" style="color: var(--accent-primary); opacity: 0.7;"></i>
                        <span>Kategori</span>
                    </label>
                    <div class="space-y-2 max-h-64 overflow-y-auto category-filter">
                        <a href="products.php" style="<?php echo empty($category) ? 'background: var(--gradient-primary); color: white;' : 'background-color: var(--tertiary-bg); color: var(--primary-text);'; ?>" class="filter-category-btn flex items-center justify-between px-4 py-3 rounded-lg font-medium hover:translate-x-1 transition duration-200">
                            <span class="flex items-center space-x-2">
                                <i class="fas fa-th"></i>
                                <span>Semua Kategori</span>
                            </span>
                            <?php if (empty($category)): ?><i class="fas fa-check text-sm"></i><?php endif; ?>
                        </a>
                        <?php while ($cat = $categoryResult->fetch_assoc()): ?>
                            <a href="products.php?category=<?php echo urlencode($cat['category']); ?>" 
                               style="<?php echo $category === $cat['category'] ? 'background: var(--gradient-primary); color: white;' : 'background-color: var(--tertiary-bg); color: var(--primary-text);'; ?>"
                               class="filter-category-btn flex items-center justify-between px-4 py-3 rounded-lg font-medium hover:translate-x-1 transition duration-200">
                                <span class="flex items-center space-x-2">
                                    <i class="fas fa-tag text-sm"></i>
                                    <span><?php echo $cat['category']; ?></span>
                                </span>
                                <?php if ($category === $cat['category']): ?><i class="fas fa-check text-sm"></i><?php endif; ?>
                            </a>
                        <?php endwhile; ?>
                    </div>
                </div>

                <!-- Sort -->
                <div class="mb-2">
                    <label style="color: var(--primary-text);" class="block text-sm font-semibold mb-3 flex items-center space-x-2">
                        <i class="fas fa-sort" style="color: var(--accent-primary); opacity: 0.7;"></i>
                        <span>Urutkan Berdasarkan</span>
                    </label>
                    <form method="GET">
                        <input type="hidden" name="category" value="<?php echo $category; ?>">
                        <input type="hidden" name="search" value="<?php echo $search; ?>">
                        <div class="relative">
                            <select name="sort" onchange="this.form.submit()" style="background-color: var(--tertiary-bg); color: var(--primary-text); border-color: var(--border-color); background-image: url('data:image/svg+xml;charset=UTF-8,%3csvg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 24 24%22 fill=%22none%22 stroke=%22currentColor%22 stroke-width=%222%22 stroke-linecap=%22round%22 stroke-linejoin=%22round%22%3e%3cpolyline points=%226 9 12 15 18 9%22%3e%3c/polyline%3e%3c/svg%3e'); background-repeat: no-repeat; background-position: right 0.7rem center; background-size: 1.5em 1.5em; padding-right: 2.5rem;" class="w-full px-4 py-3 border rounded-lg focus:ring-2 focus:ring-offset-0 focus:outline-none focus:border-transparent transition duration-300 appearance-none cursor-pointer">
                                <option value="newest" <?php echo $sort === 'newest' ? 'selected' : ''; ?>>Terbaru Ditambahkan</option>
                                <option value="name" <?php echo $sort === 'name' ? 'selected' : ''; ?>>Nama (A-Z)</option>
                                <option value="price_asc" <?php echo $sort === 'price_asc' ? 'selected' : ''; ?>>Harga Terendah</option>
                                <option value="price_desc" <?php echo $sort === 'price_desc' ? 'selected' : ''; ?>>Harga Tertinggi</option>
                            </select>
                        </div>
                    </form>
                </div>

                <!-- Clear Filters Button -->
                <?php if (!empty($search) || !empty($category)): ?>
                    <div class="mt-8 pt-6 border-t border-current border-opacity-10">
                        <a href="products.php" style="background-color: var(--tertiary-bg); border: 1px solid var(--border-color); color: var(--primary-text);" class="block w-full text-center px-4 py-2 rounded-lg font-medium hover:opacity-75 transition duration-200 text-sm">
                            <i class="fas fa-times mr-2"></i> Reset Filter
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Products Grid -->
        <div class="flex-1">
            <div class="flex justify-between items-center mb-6">
                <h1 style="color: var(--primary-text);" class="text-3xl font-bold">
                    <?php 
                    if (!empty($search)) {
                        echo "Hasil Pencarian: " . htmlspecialchars($search);
                    } elseif (!empty($category)) {
                        echo "Kategori: " . htmlspecialchars($category);
                    } else {
                        echo "Semua Produk";
                    }
                    ?>
                </h1>
                <p style="color: var(--secondary-text);">
                    <i class="fas fa-box mr-2"></i> <?php echo count($products); ?> produk
                </p>
            </div>

            <?php if (count($products) > 0): ?>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                    <?php foreach ($products as $product): ?>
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
                                    <div>
                                        <?php 
                                            $original_price = $product['price'];
                                            $discount_percent = $product['discount_percent'] ?? 0;
                                            $discounted_price = $original_price * (1 - $discount_percent / 100);
                                        ?>
                                        <?php if ($discount_percent > 0): ?>
                                            <span class="product-price" style="text-decoration: line-through; font-size: 0.9em; color: var(--tertiary-text);">
                                                <?php echo formatCurrency($original_price); ?>
                                            </span><br>
                                            <span class="product-price">
                                                <?php echo formatCurrency($discounted_price); ?>
                                            </span>
                                            <br>
                                            <span style="background-color: #ff4444; color: white; padding: 4px 8px; border-radius: 4px; font-size: 0.85em; font-weight: bold; display: inline-block; margin-top: 4px;">
                                                Diskon <?php echo $discount_percent; ?>%
                                            </span>
                                        <?php else: ?>
                                            <span class="product-price">
                                                <?php echo formatCurrency($original_price); ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                    <?php if ($product['stock'] > 0): ?>
                                        <button class="btn btn-primary">
                                            <i class="fas fa-arrow-right"></i>
                                        </button>
                                    <?php else: ?>
                                        <span style="color: var(--accent-secondary);" class="font-semibold text-sm">Habis</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div style="background-color: var(--secondary-bg); border: 1px solid var(--border-color);" class="text-center py-12 rounded-lg">
                    <i class="fas fa-inbox text-6xl" style="color: var(--tertiary-text);" class="mb-4 block"></i>
                    <h2 style="color: var(--primary-text);" class="text-2xl font-bold mb-2">Produk Tidak Ditemukan</h2>
                    <p style="color: var(--secondary-text);" class="mb-6">Coba ubah filter atau pencarian Anda</p>
                    <a href="products.php" style="background: var(--gradient-primary);" class="inline-block text-white px-6 py-2 rounded-lg hover:opacity-90 transition">
                        <i class="fas fa-undo mr-2"></i> Lihat Semua Produk
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include 'views/layouts/footer.php'; ?>
