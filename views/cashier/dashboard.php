<?php
session_start();
include '../../config/database.php';
include '../../config/functions.php';

// Check if user is cashier
checkRole(['Cashier']);

$pageTitle = 'Dashboard Kasir';
$cashier_id = $_SESSION['user_id'];
$cashier_name = $_SESSION['name'];

// Get today's sales
$today_sales = getCashierDailySales($cashier_id, $conn, date('Y-m-d'));

// Get pending orders
$pending_orders = getPendingOrders($conn);

// Get low stock products
$low_stock = getLowStockProducts($conn, 10);

// Get this month's sales
$month_query = "SELECT COUNT(*) as count, SUM(total_price) as total 
                FROM cashier_transactions 
                WHERE cashier_id = '$cashier_id' AND MONTH(created_at) = MONTH(NOW()) AND YEAR(created_at) = YEAR(NOW())";
$month_result = $conn->query($month_query);
$month_stats = $month_result->fetch_assoc();
?>
<?php include '../layouts/header.php'; ?>

<div class="max-w-7xl mx-auto px-4 py-8">
    <!-- PAGE HEADER -->
    <div class="mb-8">
        <div class="flex justify-between items-start mb-4">
            <div>
                <h1 class="text-4xl font-bold" style="color: var(--primary-text);">
                    <i class="fas fa-tachometer-alt mr-3"></i> Dashboard Kasir
                </h1>
                <p style="color: var(--tertiary-text);" class="mt-2">Selamat datang, <span class="font-bold"><?php echo htmlspecialchars($cashier_name); ?></span></p>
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
        <!-- TODAY SALES -->
        <div style="background-color: var(--secondary-bg); border: 1px solid var(--border-color); border-left: 4px solid #4CAF50;" class="rounded-lg shadow-lg p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p style="color: var(--tertiary-text);" class="text-sm font-bold mb-2">PENJUALAN HARI INI</p>
                    <p class="text-3xl font-bold text-green-600">
                        Rp <?php echo number_format($today_sales['total_sales'] ?? 0, 0, ',', '.'); ?>
                    </p>
                    <p style="color: var(--tertiary-text);" class="text-xs mt-2">
                        <i class="fas fa-arrow-up mr-1"></i> 
                        <?php echo ($today_sales['transaction_count'] ?? 0) . ' transaksi'; ?>
                    </p>
                </div>
                <div style="background-color: var(--primary-bg);" class="p-4 rounded-lg">
                    <i class="fas fa-coins text-3xl text-green-600"></i>
                </div>
            </div>
        </div>

        <!-- TRANSACTIONS -->
        <div style="background-color: var(--secondary-bg); border: 1px solid var(--border-color); border-left: 4px solid #2196F3;" class="rounded-lg shadow-lg p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p style="color: var(--tertiary-text);" class="text-sm font-bold mb-2">JUMLAH TRANSAKSI</p>
                    <p class="text-3xl font-bold text-blue-600">
                        <?php echo $today_sales['transaction_count'] ?? 0; ?>
                    </p>
                    <p style="color: var(--tertiary-text);" class="text-xs mt-2">
                        <i class="fas fa-receipt mr-1"></i> Hari ini
                    </p>
                </div>
                <div style="background-color: var(--primary-bg);" class="p-4 rounded-lg">
                    <i class="fas fa-receipt text-3xl text-blue-600"></i>
                </div>
            </div>
        </div>

        <!-- UNIQUE CUSTOMERS -->
        <div style="background-color: var(--secondary-bg); border: 1px solid var(--border-color); border-left: 4px solid #FF9800;" class="rounded-lg shadow-lg p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p style="color: var(--tertiary-text);" class="text-sm font-bold mb-2">PELANGGAN UNIK</p>
                    <p class="text-3xl font-bold text-orange-600">
                        <?php echo $today_sales['unique_customers'] ?? 0; ?>
                    </p>
                    <p style="color: var(--tertiary-text);" class="text-xs mt-2">
                        <i class="fas fa-users mr-1"></i> Hari ini
                    </p>
                </div>
                <div style="background-color: var(--primary-bg);" class="p-4 rounded-lg">
                    <i class="fas fa-users text-3xl text-orange-600"></i>
                </div>
            </div>
        </div>

        <!-- MONTH SALES -->
        <div style="background-color: var(--secondary-bg); border: 1px solid var(--border-color); border-left: 4px solid #9C27B0;" class="rounded-lg shadow-lg p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p style="color: var(--tertiary-text);" class="text-sm font-bold mb-2">PENJUALAN BULAN INI</p>
                    <p class="text-3xl font-bold text-purple-600">
                        Rp <?php echo number_format($month_stats['total'] ?? 0, 0, ',', '.'); ?>
                    </p>
                    <p style="color: var(--tertiary-text);" class="text-xs mt-2">
                        <i class="fas fa-calendar-alt mr-1"></i> 
                        <?php echo $month_stats['count'] ?? 0; ?> transaksi
                    </p>
                </div>
                <div style="background-color: var(--primary-bg);" class="p-4 rounded-lg">
                    <i class="fas fa-chart-line text-3xl text-purple-600"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- MAIN CONTENT -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- LEFT: QUICK ACTIONS & ALERTS -->
        <div class="lg:col-span-1">
            <!-- QUICK ACTIONS -->
            <div style="background-color: var(--secondary-bg); border: 1px solid var(--border-color);" class="rounded-lg shadow-lg p-6 mb-6">
                <h2 class="text-lg font-bold mb-4" style="color: var(--primary-text);">
                    <i class="fas fa-bolt mr-2"></i> Aksi Cepat
                </h2>

                <div class="space-y-3">
                    <a href="pos.php" class="block w-full bg-green-600 text-white py-3 rounded font-bold hover:bg-green-700 text-center transition">
                        <i class="fas fa-plus-circle mr-2"></i> Transaksi Baru
                    </a>
                    <a href="verify-orders.php" class="block w-full bg-blue-600 text-white py-3 rounded font-bold hover:bg-blue-700 text-center transition">
                        <i class="fas fa-check-circle mr-2"></i> Verifikasi Pesanan
                    </a>
                    <a href="stock-management.php" class="block w-full bg-orange-600 text-white py-3 rounded font-bold hover:bg-orange-700 text-center transition">
                        <i class="fas fa-boxes mr-2"></i> Manajemen Stok
                    </a>
                    <a href="reports.php" class="block w-full bg-purple-600 text-white py-3 rounded font-bold hover:bg-purple-700 text-center transition">
                        <i class="fas fa-file-alt mr-2"></i> Laporan
                    </a>
                </div>
            </div>

            <!-- LOW STOCK ALERT -->
            <div style="background-color: var(--secondary-bg); border: 1px solid var(--border-color); border-left: 4px solid #f44336;" class="rounded-lg shadow-lg p-6">
                <h2 class="text-lg font-bold mb-4" style="color: var(--primary-text);">
                    <i class="fas fa-exclamation-triangle mr-2 text-orange-600"></i> Stok Rendah
                </h2>

                <?php if (empty($low_stock)): ?>
                    <p style="color: var(--tertiary-text);" class="text-sm text-center py-6">
                        <i class="fas fa-check-circle text-green-600 text-2xl mb-2"></i>
                        <br>Semua stok dalam kondisi baik
                    </p>
                <?php else: ?>
                    <div class="space-y-3 max-h-96 overflow-y-auto">
                        <?php foreach ($low_stock as $product): 
                            $status = getStockStatus($product['stock']);
                        ?>
                        <div style="background-color: var(--primary-bg); border-left: 3px solid #f44336;" class="p-3 rounded">
                            <div class="flex justify-between items-start mb-2">
                                <span style="color: var(--primary-text);" class="font-bold text-sm">
                                    <?php echo htmlspecialchars($product['name']); ?>
                                </span>
                                <span class="text-xs px-2 py-1 rounded" style="background-color: <?php echo $status['badge']; ?>; color: #333;">
                                    <?php echo $status['status']; ?>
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
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- RIGHT: PENDING ORDERS & RECENT TRANSACTIONS -->
        <div class="lg:col-span-2">
            <!-- PENDING ORDERS -->
            <div style="background-color: var(--secondary-bg); border: 1px solid var(--border-color);" class="rounded-lg shadow-lg p-6 mb-6">
                <div class="flex justify-between items-center mb-4">
                    <h2 class="text-lg font-bold" style="color: var(--primary-text);">
                        <i class="fas fa-box-open mr-2"></i> Pesanan Online Pending
                    </h2>
                    <span class="bg-red-500 text-white px-3 py-1 rounded text-sm font-bold">
                        <?php echo count($pending_orders); ?>
                    </span>
                </div>

                <?php if (empty($pending_orders)): ?>
                    <p style="color: var(--tertiary-text);" class="text-sm text-center py-8">
                        <i class="fas fa-inbox text-2xl text-gray-400 mb-2"></i>
                        <br>Tidak ada pesanan pending
                    </p>
                <?php else: ?>
                    <div class="space-y-3 max-h-96 overflow-y-auto">
                        <?php foreach ($pending_orders as $order): ?>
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
                                    <?php echo $order['status']; ?>
                                </span>
                            </div>
                            <div class="flex justify-between items-end">
                                <div style="color: var(--tertiary-text);" class="text-xs">
                                    <i class="fas fa-phone mr-1"></i> <?php echo $order['phone'] ?? 'N/A'; ?>
                                </div>
                                <a href="verify-orders.php?id=<?php echo $order['id']; ?>" class="text-blue-600 hover:text-blue-800 font-bold text-sm">
                                    <i class="fas fa-arrow-right mr-1"></i> Lihat
                                </a>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <a href="verify-orders.php" class="block w-full text-center mt-4 py-2 bg-blue-500 text-white rounded hover:bg-blue-600 font-bold transition">
                        <i class="fas fa-arrow-right mr-2"></i> Lihat Semua Pesanan
                    </a>
                <?php endif; ?>
            </div>

            <!-- TODAY'S TRANSACTIONS SUMMARY -->
            <div style="background-color: var(--secondary-bg); border: 1px solid var(--border-color);" class="rounded-lg shadow-lg p-6">
                <h2 class="text-lg font-bold mb-4" style="color: var(--primary-text);">
                    <i class="fas fa-history mr-2"></i> Ringkasan Transaksi Hari Ini
                </h2>

                <div class="space-y-3">
                    <div class="flex justify-between p-3 rounded" style="background-color: var(--primary-bg);">
                        <span style="color: var(--primary-text);">Total Transaksi</span>
                        <span class="font-bold" style="color: var(--primary-text);">
                            <?php echo $today_sales['transaction_count'] ?? 0; ?> transaksi
                        </span>
                    </div>
                    <div class="flex justify-between p-3 rounded" style="background-color: var(--primary-bg);">
                        <span style="color: var(--primary-text);">Total Penjualan</span>
                        <span class="font-bold text-green-600">
                            Rp <?php echo number_format($today_sales['total_sales'] ?? 0, 0, ',', '.'); ?>
                        </span>
                    </div>
                    <div class="flex justify-between p-3 rounded" style="background-color: var(--primary-bg);">
                        <span style="color: var(--primary-text);">Total Diskon</span>
                        <span class="font-bold text-orange-600">
                            Rp <?php echo number_format($today_sales['total_discount'] ?? 0, 0, ',', '.'); ?>
                        </span>
                    </div>
                    <div class="flex justify-between p-3 rounded" style="background-color: var(--primary-bg);">
                        <span style="color: var(--primary-text);">Pelanggan Unik</span>
                        <span class="font-bold" style="color: var(--primary-text);">
                            <?php echo $today_sales['unique_customers'] ?? 0; ?> pelanggan
                        </span>
                    </div>
                </div>

                <a href="reports.php?tab=daily" class="block w-full text-center mt-4 py-2 bg-purple-500 text-white rounded hover:bg-purple-600 font-bold transition">
                    <i class="fas fa-chart-bar mr-2"></i> Lihat Laporan Detail
                </a>
            </div>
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

<?php include '../layouts/footer.php'; ?>
