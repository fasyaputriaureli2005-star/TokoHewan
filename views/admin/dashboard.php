<?php
session_start();
include '../../config/database.php';
include '../../config/functions.php';

checkRole(['Admin']);

$pageTitle = 'Dashboard Admin';
$admin_name = $_SESSION['name'];

// Get statistics
$userCount = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'Customer'")->fetch_assoc()['count'];
$productCount = $conn->query("SELECT COUNT(*) as count FROM products")->fetch_assoc()['count'];
$orderCount = $conn->query("SELECT COUNT(*) as count FROM orders")->fetch_assoc()['count'];
$totalRevenue = $conn->query("SELECT SUM(total_price) as total FROM orders WHERE status IN ('Confirmed', 'Shipped', 'Delivered')")->fetch_assoc()['total'] ?? 0;

// Get pending orders
$pendingOrders = $conn->query("SELECT o.*, u.name as customer_name, u.phone FROM orders o JOIN users u ON o.user_id = u.id WHERE o.status = 'Pending' ORDER BY o.created_at DESC LIMIT 5");

// Get low stock products
$lowStockProducts = $conn->query("SELECT * FROM products WHERE stock <= 10 ORDER BY stock ASC LIMIT 10");

// Get this month's stats
$monthQuery = "SELECT COUNT(*) as count, SUM(total_price) as total FROM orders WHERE MONTH(created_at) = MONTH(NOW()) AND YEAR(created_at) = YEAR(NOW())";
$monthStats = $conn->query($monthQuery)->fetch_assoc();

// Recent orders
$recentOrders = $conn->query("SELECT o.*, u.name, u.email FROM orders o JOIN users u ON o.user_id = u.id ORDER BY o.created_at DESC LIMIT 5");
?>
<?php include '../../views/layouts/header.php'; ?>

<div class="max-w-7xl mx-auto px-4 py-8">
    <!-- PAGE HEADER -->
    <div class="mb-8">
        <div class="flex justify-between items-start mb-4">
            <div>
                <h1 class="text-4xl font-bold" style="color: var(--primary-text);">
                    <i class="fas fa-tachometer-alt mr-3"></i> Dashboard Admin
                </h1>
                <p style="color: var(--tertiary-text);" class="mt-2">Selamat datang, <span class="font-bold"><?php echo htmlspecialchars($admin_name); ?></span></p>
            </div>
            <div class="text-right">
                <div style="color: var(--tertiary-text);" class="text-sm">
                    <i class="fas fa-calendar-alt mr-2"></i> <?php echo date('d M Y'); ?>
                </div>
                <div class="text-sm mt-1">
                    <i class="fas fa-clock mr-2"></i> <span id="currentTime"></span>
                </div>
            </div>
        </div>
    </div>

    <?php displayMessage(); ?>

    <!-- STATS CARDS -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
        <!-- TOTAL CUSTOMERS -->
        <div style="background-color: var(--secondary-bg); border: 1px solid var(--border-color); border-left: 4px solid #2196F3;" class="rounded-lg shadow-lg p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p style="color: var(--tertiary-text);" class="text-sm font-bold mb-2">TOTAL CUSTOMER</p>
                    <p class="text-3xl font-bold text-blue-600">
                        <?php echo $userCount; ?>
                    </p>
                    <p style="color: var(--tertiary-text);" class="text-xs mt-2">
                        <i class="fas fa-users mr-1"></i> Pelanggan terdaftar
                    </p>
                </div>
                <div style="background-color: var(--primary-bg);" class="p-4 rounded-lg">
                    <i class="fas fa-users text-3xl text-blue-600"></i>
                </div>
            </div>
        </div>

        <!-- TOTAL PRODUCTS -->
        <div style="background-color: var(--secondary-bg); border: 1px solid var(--border-color); border-left: 4px solid #4CAF50;" class="rounded-lg shadow-lg p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p style="color: var(--tertiary-text);" class="text-sm font-bold mb-2">TOTAL PRODUK</p>
                    <p class="text-3xl font-bold text-green-600">
                        <?php echo $productCount; ?>
                    </p>
                    <p style="color: var(--tertiary-text);" class="text-xs mt-2">
                        <i class="fas fa-box mr-1"></i> Produk tersedia
                    </p>
                </div>
                <div style="background-color: var(--primary-bg);" class="p-4 rounded-lg">
                    <i class="fas fa-box text-3xl text-green-600"></i>
                </div>
            </div>
        </div>

        <!-- TOTAL ORDERS -->
        <div style="background-color: var(--secondary-bg); border: 1px solid var(--border-color); border-left: 4px solid #FF9800;" class="rounded-lg shadow-lg p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p style="color: var(--tertiary-text);" class="text-sm font-bold mb-2">TOTAL PESANAN</p>
                    <p class="text-3xl font-bold text-orange-600">
                        <?php echo $orderCount; ?>
                    </p>
                    <p style="color: var(--tertiary-text);" class="text-xs mt-2">
                        <i class="fas fa-file-invoice mr-1"></i> Pesanan masuk
                    </p>
                </div>
                <div style="background-color: var(--primary-bg);" class="p-4 rounded-lg">
                    <i class="fas fa-file-invoice text-3xl text-orange-600"></i>
                </div>
            </div>
        </div>

        <!-- TOTAL REVENUE -->
        <div style="background-color: var(--secondary-bg); border: 1px solid var(--border-color); border-left: 4px solid #9C27B0;" class="rounded-lg shadow-lg p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p style="color: var(--tertiary-text);" class="text-sm font-bold mb-2">TOTAL PENJUALAN</p>
                    <p class="text-3xl font-bold text-purple-600">
                        Rp <?php echo number_format($totalRevenue, 0, ',', '.'); ?>
                    </p>
                    <p style="color: var(--tertiary-text);" class="text-xs mt-2">
                        <i class="fas fa-chart-line mr-1"></i> Bulan <?php echo date('M'); ?>
                    </p>
                </div>
                <div style="background-color: var(--primary-bg);" class="p-4 rounded-lg">
                    <i class="fas fa-money-bill-wave text-3xl text-purple-600"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- MAIN CONTENT -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- LEFT: QUICK ACTIONS & LOW STOCK ALERT -->
        <div class="lg:col-span-1">
            <!-- QUICK ACTIONS -->
            <div style="background-color: var(--secondary-bg); border: 1px solid var(--border-color);" class="rounded-lg shadow-lg p-6 mb-6">
                <h2 class="text-lg font-bold mb-4" style="color: var(--primary-text);">
                    <i class="fas fa-bolt mr-2"></i> Aksi Cepat
                </h2>

                <div class="space-y-3">
                    <a href="products.php" class="block w-full bg-blue-600 text-white py-3 rounded font-bold hover:bg-blue-700 text-center transition">
                        <i class="fas fa-box mr-2"></i> Kelola Produk
                    </a>
                    <a href="users.php" class="block w-full bg-green-600 text-white py-3 rounded font-bold hover:bg-green-700 text-center transition">
                        <i class="fas fa-users mr-2"></i> Kelola User
                    </a>
                    <a href="orders.php" class="block w-full bg-orange-600 text-white py-3 rounded font-bold hover:bg-orange-700 text-center transition">
                        <i class="fas fa-file-invoice mr-2"></i> Lihat Pesanan
                    </a>
                    <a href="products.php?action=create" class="block w-full bg-purple-600 text-white py-3 rounded font-bold hover:bg-purple-700 text-center transition">
                        <i class="fas fa-plus-circle mr-2"></i> Tambah Produk
                    </a>
                </div>
            </div>

            <!-- LOW STOCK ALERT -->
            <div style="background-color: var(--secondary-bg); border: 1px solid var(--border-color); border-left: 4px solid #f44336;" class="rounded-lg shadow-lg p-6">
                <h2 class="text-lg font-bold mb-4" style="color: var(--primary-text);">
                    <i class="fas fa-exclamation-triangle mr-2 text-orange-600"></i> Stok Rendah
                </h2>

                <?php $lowStockCount = $lowStockProducts->num_rows; ?>
                <?php if ($lowStockCount == 0): ?>
                    <p style="color: var(--tertiary-text);" class="text-sm text-center py-6">
                        <i class="fas fa-check-circle text-green-600 text-2xl mb-2"></i>
                        <br>Semua stok dalam kondisi baik
                    </p>
                <?php else: ?>
                    <div class="space-y-3 max-h-96 overflow-y-auto">
                        <?php while ($product = $lowStockProducts->fetch_assoc()): 
                            $stockStatus = 'Normal';
                            $stockBadge = '#e8f5e9';
                            if ($product['stock'] <= 5) {
                                $stockStatus = 'Kritis';
                                $stockBadge = '#ffebee';
                            } elseif ($product['stock'] <= 10) {
                                $stockStatus = 'Rendah';
                                $stockBadge = '#fff3e0';
                            }
                        ?>
                        <div style="background-color: var(--primary-bg); border-left: 3px solid #f44336;" class="p-3 rounded">
                            <div class="flex justify-between items-start mb-2">
                                <span style="color: var(--primary-text);" class="font-bold text-sm">
                                    <?php echo htmlspecialchars($product['name']); ?>
                                </span>
                                <span class="text-xs px-2 py-1 rounded font-semibold" style="background-color: <?php echo $stockBadge; ?>; color: #d32f2f;">
                                    <?php echo $stockStatus; ?>
                                </span>
                            </div>
                            <div class="flex justify-between items-end">
                                <div style="color: var(--tertiary-text);" class="text-xs">
                                    Stok: <span class="font-bold"><?php echo $product['stock']; ?></span>
                                </div>
                                <div style="color: var(--primary-text);" class="font-bold text-sm">
                                    Rp <?php echo number_format($product['price'], 0, ',', '.'); ?>
                                </div>
                            </div>
                        </div>
                        <?php endwhile; ?>
                    </div>
                    <a href="products.php" class="block w-full text-center mt-4 py-2 bg-orange-500 text-white rounded hover:bg-orange-600 font-bold transition">
                        <i class="fas fa-arrow-right mr-2"></i> Kelola Stok
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <!-- RIGHT: PENDING ORDERS & MONTHLY SUMMARY -->
        <div class="lg:col-span-2">
            <!-- PENDING ORDERS -->
            <div style="background-color: var(--secondary-bg); border: 1px solid var(--border-color);" class="rounded-lg shadow-lg p-6 mb-6">
                <div class="flex justify-between items-center mb-4">
                    <h2 class="text-lg font-bold" style="color: var(--primary-text);">
                        <i class="fas fa-hourglass-half mr-2"></i> Pesanan Pending
                    </h2>
                    <span class="bg-red-500 text-white px-3 py-1 rounded text-sm font-bold">
                        <?php echo $pendingOrders->num_rows; ?>
                    </span>
                </div>

                <?php if ($pendingOrders->num_rows == 0): ?>
                    <p style="color: var(--tertiary-text);" class="text-sm text-center py-8">
                        <i class="fas fa-inbox text-2xl text-gray-400 mb-2"></i>
                        <br>Tidak ada pesanan pending
                    </p>
                <?php else: ?>
                    <div class="space-y-3 max-h-96 overflow-y-auto">
                        <?php while ($order = $pendingOrders->fetch_assoc()): ?>
                        <div style="background-color: var(--primary-bg); border: 1px solid var(--border-color);" class="p-4 rounded hover:shadow-md transition">
                            <div class="flex justify-between items-start mb-2">
                                <div>
                                    <p style="color: var(--primary-text);" class="font-bold">
                                        Order #<?php echo $order['id']; ?>
                                    </p>
                                    <p style="color: var(--tertiary-text);" class="text-sm">
                                        <?php echo htmlspecialchars($order['customer_name']); ?>
                                    </p>
                                </div>
                                <span class="text-xs px-3 py-1 rounded font-bold bg-yellow-500 text-white">
                                    Pending
                                </span>
                            </div>
                            <div class="flex justify-between items-end">
                                <div style="color: var(--tertiary-text);" class="text-xs">
                                    <i class="fas fa-phone mr-1"></i> <?php echo $order['phone'] ?? 'N/A'; ?>
                                </div>
                                <a href="orders.php?id=<?php echo $order['id']; ?>" class="text-blue-600 hover:text-blue-800 font-bold text-sm">
                                    <i class="fas fa-arrow-right mr-1"></i> Lihat
                                </a>
                            </div>
                        </div>
                        <?php endwhile; ?>
                    </div>
                    <a href="orders.php" class="block w-full text-center mt-4 py-2 bg-blue-500 text-white rounded hover:bg-blue-600 font-bold transition">
                        <i class="fas fa-arrow-right mr-2"></i> Lihat Semua Pesanan
                    </a>
                <?php endif; ?>
            </div>

            <!-- MONTHLY SUMMARY -->
            <div style="background-color: var(--secondary-bg); border: 1px solid var(--border-color);" class="rounded-lg shadow-lg p-6">
                <h2 class="text-lg font-bold mb-4" style="color: var(--primary-text);">
                    <i class="fas fa-chart-bar mr-2"></i> Ringkasan Bulan Ini
                </h2>

                <div class="space-y-3">
                    <div class="flex justify-between p-3 rounded" style="background-color: var(--primary-bg);">
                        <span style="color: var(--primary-text);">Total Pesanan</span>
                        <span class="font-bold" style="color: var(--primary-text);">
                            <?php echo $monthStats['count'] ?? 0; ?> pesanan
                        </span>
                    </div>
                    <div class="flex justify-between p-3 rounded" style="background-color: var(--primary-bg);">
                        <span style="color: var(--primary-text);">Total Penjualan</span>
                        <span class="font-bold text-purple-600">
                            Rp <?php echo number_format($monthStats['total'] ?? 0, 0, ',', '.'); ?>
                        </span>
                    </div>
                    <div class="flex justify-between p-3 rounded" style="background-color: var(--primary-bg);">
                        <span style="color: var(--primary-text);">Rata-rata Per Pesanan</span>
                        <span class="font-bold text-blue-600">
                            Rp <?php echo $monthStats['count'] > 0 ? number_format($monthStats['total'] / $monthStats['count'], 0, ',', '.') : '0'; ?>
                        </span>
                    </div>
                    <div class="flex justify-between p-3 rounded" style="background-color: var(--primary-bg);">
                        <span style="color: var(--primary-text);">Status</span>
                        <span class="font-bold text-green-600">
                            <i class="fas fa-check-circle mr-1"></i> Aktif
                        </span>
                    </div>
                </div>

                <a href="products.php" class="block w-full text-center mt-4 py-2 bg-green-500 text-white rounded hover:bg-green-600 font-bold transition">
                    <i class="fas fa-arrow-right mr-2"></i> Lihat Detail Lengkap
                </a>
            </div>
        </div>
    </div>

    <!-- RECENT ORDERS TABLE -->
    <div style="background-color: var(--secondary-bg); border: 1px solid var(--border-color);" class="rounded-lg shadow-lg mt-8 overflow-hidden">
        <div class="p-6 border-b" style="border-color: var(--border-color);">
            <h2 class="text-lg font-bold" style="color: var(--primary-text);">
                <i class="fas fa-history mr-2"></i> Pesanan Terbaru
            </h2>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full">
                <thead style="background-color: var(--primary-bg); border-bottom: 1px solid var(--border-color);">
                    <tr>
                        <th class="px-6 py-4 text-left text-sm font-semibold" style="color: var(--primary-text);">ID</th>
                        <th class="px-6 py-4 text-left text-sm font-semibold" style="color: var(--primary-text);">Customer</th>
                        <th class="px-6 py-4 text-left text-sm font-semibold" style="color: var(--primary-text);">Total</th>
                        <th class="px-6 py-4 text-left text-sm font-semibold" style="color: var(--primary-text);">Status</th>
                        <th class="px-6 py-4 text-left text-sm font-semibold" style="color: var(--primary-text);">Tanggal</th>
                        <th class="px-6 py-4 text-left text-sm font-semibold" style="color: var(--primary-text);">Aksi</th>
                    </tr>
                </thead>
                <tbody style="border-color: var(--border-color);">
                    <?php while ($order = $recentOrders->fetch_assoc()): ?>
                        <tr style="border-bottom: 1px solid var(--border-color); background-color: var(--secondary-bg);" class="hover:opacity-80 transition">
                            <td class="px-6 py-4 font-bold" style="color: var(--primary-text);">#<?php echo $order['id']; ?></td>
                            <td class="px-6 py-4">
                                <div>
                                    <p style="color: var(--primary-text);" class="font-semibold"><?php echo htmlspecialchars($order['name']); ?></p>
                                    <p style="color: var(--tertiary-text);" class="text-sm"><?php echo htmlspecialchars($order['email']); ?></p>
                                </div>
                            </td>
                            <td class="px-6 py-4 font-bold text-purple-600">Rp <?php echo number_format($order['total_price'], 0, ',', '.'); ?></td>
                            <td class="px-6 py-4">
                                <span class="px-3 py-1 rounded-full text-sm font-semibold 
                                    <?php 
                                        $statusClass = [
                                            'Pending' => 'bg-yellow-500 text-white',
                                            'Confirmed' => 'bg-blue-500 text-white',
                                            'Shipped' => 'bg-purple-500 text-white',
                                            'Delivered' => 'bg-green-500 text-white',
                                            'Cancelled' => 'bg-red-500 text-white',
                                        ];
                                        echo $statusClass[$order['status']] ?? 'bg-gray-500 text-white';
                                    ?>">
                                    <?php echo $order['status']; ?>
                                </span>
                            </td>
                            <td class="px-6 py-4 text-sm" style="color: var(--tertiary-text);"><?php echo date('d-m-Y', strtotime($order['created_at'])); ?></td>
                            <td class="px-6 py-4">
                                <a href="orders.php?id=<?php echo $order['id']; ?>" class="text-blue-600 hover:text-blue-800 font-semibold transition">
                                    <i class="fas fa-eye mr-1"></i> Lihat
                                </a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <div class="p-6 border-t text-center" style="border-color: var(--border-color);">
            <a href="orders.php" class="text-blue-600 hover:text-blue-800 font-semibold transition">
                Lihat Semua Pesanan <i class="fas fa-arrow-right ml-2"></i>
            </a>
        </div>
    </div>
</div>

<script>
// Update clock
function updateClock() {
    const now = new Date();
    const time = now.toLocaleTimeString('id-ID');
    document.getElementById('currentTime').textContent = time;
}

updateClock();
setInterval(updateClock, 1000);

// Auto refresh dashboard every 30 seconds
setTimeout(() => {
    location.reload();
}, 30000);
</script>

<?php include '../../views/layouts/footer.php'; ?>
