<?php
session_start();
include '../../config/database.php';
include '../../config/functions.php';

checkRole(['Manager']);

$pageTitle = 'Dashboard Manager';
$manager_name = $_SESSION['name'];

// Get statistics
$totalSales = $conn->query("SELECT SUM(total_price) as total FROM orders WHERE status IN ('Confirmed', 'Shipped', 'Delivered')")->fetch_assoc()['total'] ?? 0;
$totalOrders = $conn->query("SELECT COUNT(*) as count FROM orders")->fetch_assoc()['count'];
$totalProducts = $conn->query("SELECT COUNT(*) as count FROM products")->fetch_assoc()['count'];
$totalCustomers = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'Customer'")->fetch_assoc()['count'];

// Get monthly sales data
$monthlySales = [];
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-01', strtotime("-$i month"));
    $nextDate = date('Y-m-01', strtotime("+1 month", strtotime($date)));
    $query = "SELECT SUM(total_price) as total FROM orders 
              WHERE created_at >= '$date' AND created_at < '$nextDate' 
              AND status IN ('Confirmed', 'Shipped', 'Delivered')";
    $result = $conn->query($query)->fetch_assoc();
    $monthlySales[] = [
        'month' => date('M', strtotime($date)),
        'total' => $result['total'] ?? 0
    ];
}

// Get order status breakdown
$pendingOrders = $conn->query("SELECT COUNT(*) as count FROM orders WHERE status = 'Pending'")->fetch_assoc()['count'];
$confirmedOrders = $conn->query("SELECT COUNT(*) as count FROM orders WHERE status = 'Confirmed'")->fetch_assoc()['count'];
$shippedOrders = $conn->query("SELECT COUNT(*) as count FROM orders WHERE status = 'Shipped'")->fetch_assoc()['count'];
$deliveredOrders = $conn->query("SELECT COUNT(*) as count FROM orders WHERE status = 'Delivered'")->fetch_assoc()['count'];

// Get top products
$topProducts = $conn->query("SELECT p.name, SUM(oi.quantity) as total_sold, SUM(oi.subtotal) as revenue
                            FROM order_items oi
                            JOIN products p ON oi.product_id = p.id
                            GROUP BY p.id
                            ORDER BY total_sold DESC
                            LIMIT 5");

// Get recent orders
$recentOrders = $conn->query("SELECT o.*, u.name, u.email FROM orders o 
                             JOIN users u ON o.user_id = u.id 
                             ORDER BY o.created_at DESC LIMIT 10");

// Get this month's stats
$monthQuery = "SELECT COUNT(*) as count, SUM(total_price) as total FROM orders WHERE MONTH(created_at) = MONTH(NOW()) AND YEAR(created_at) = YEAR(NOW())";
$monthStats = $conn->query($monthQuery)->fetch_assoc();
?>
<?php include '../../views/layouts/header.php'; ?>

<div class="max-w-7xl mx-auto px-4 py-8">
    <!-- PAGE HEADER -->
    <div class="mb-8">
        <div class="flex justify-between items-start mb-4">
            <div>
                <h1 class="text-4xl font-bold" style="color: var(--primary-text);">
                    <i class="fas fa-chart-line mr-3"></i> Dashboard Manager
                </h1>
                <p style="color: var(--tertiary-text);" class="mt-2">Laporan penjualan dan keuangan toko - <span class="font-bold"><?php echo htmlspecialchars($manager_name); ?></span></p>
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
        <!-- TOTAL SALES -->
        <div style="background-color: var(--secondary-bg); border: 1px solid var(--border-color); border-left: 4px solid #9C27B0;" class="rounded-lg shadow-lg p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p style="color: var(--tertiary-text);" class="text-sm font-bold mb-2">TOTAL PENJUALAN</p>
                    <p class="text-3xl font-bold text-purple-600">
                        Rp <?php echo number_format($totalSales, 0, ',', '.'); ?>
                    </p>
                    <p style="color: var(--tertiary-text);" class="text-xs mt-2">
                        <i class="fas fa-money-bill-wave mr-1"></i> Sepanjang waktu
                    </p>
                </div>
                <div style="background-color: var(--primary-bg);" class="p-4 rounded-lg">
                    <i class="fas fa-money-bill-wave text-3xl text-purple-600"></i>
                </div>
            </div>
        </div>

        <!-- TOTAL ORDERS -->
        <div style="background-color: var(--secondary-bg); border: 1px solid var(--border-color); border-left: 4px solid #FF9800;" class="rounded-lg shadow-lg p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p style="color: var(--tertiary-text);" class="text-sm font-bold mb-2">TOTAL PESANAN</p>
                    <p class="text-3xl font-bold text-orange-600">
                        <?php echo $totalOrders; ?>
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

        <!-- TOTAL PRODUCTS -->
        <div style="background-color: var(--secondary-bg); border: 1px solid var(--border-color); border-left: 4px solid #4CAF50;" class="rounded-lg shadow-lg p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p style="color: var(--tertiary-text);" class="text-sm font-bold mb-2">TOTAL PRODUK</p>
                    <p class="text-3xl font-bold text-green-600">
                        <?php echo $totalProducts; ?>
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

        <!-- TOTAL CUSTOMERS -->
        <div style="background-color: var(--secondary-bg); border: 1px solid var(--border-color); border-left: 4px solid #2196F3;" class="rounded-lg shadow-lg p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p style="color: var(--tertiary-text);" class="text-sm font-bold mb-2">TOTAL CUSTOMER</p>
                    <p class="text-3xl font-bold text-blue-600">
                        <?php echo $totalCustomers; ?>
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
    </div>

    <!-- MAIN CONTENT: CHARTS & STATUS -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
        <!-- LEFT: MONTHLY SALES CHART -->
        <div style="background-color: var(--secondary-bg); border: 1px solid var(--border-color);" class="rounded-lg shadow-lg p-6 lg:col-span-2">
            <h2 class="text-lg font-bold mb-6" style="color: var(--primary-text);">
                <i class="fas fa-chart-bar mr-2"></i> Penjualan Bulanan (7 Bulan Terakhir)
            </h2>
            <div class="space-y-4">
                <?php foreach ($monthlySales as $sale): ?>
                    <div>
                        <div class="flex justify-between mb-2">
                            <span style="color: var(--primary-text);" class="font-semibold"><?php echo $sale['month']; ?></span>
                            <span class="font-bold text-purple-600">Rp <?php echo number_format($sale['total'], 0, ',', '.'); ?></span>
                        </div>
                        <div style="background-color: var(--primary-bg);" class="w-full rounded-full h-3">
                            <div class="bg-gradient-to-r from-purple-600 to-indigo-600 h-3 rounded-full" 
                                 style="width: <?php echo $totalSales > 0 ? ($sale['total'] / $totalSales * 100) : 0; ?>%"></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- RIGHT: MONTHLY SUMMARY -->
        <div style="background-color: var(--secondary-bg); border: 1px solid var(--border-color);" class="rounded-lg shadow-lg p-6">
            <h2 class="text-lg font-bold mb-4" style="color: var(--primary-text);">
                <i class="fas fa-calendar-check mr-2"></i> Ringkasan Bulan Ini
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
            </div>
        </div>
    </div>

    <!-- ORDER STATUS BREAKDOWN -->
    <div style="background-color: var(--secondary-bg); border: 1px solid var(--border-color);" class="rounded-lg shadow-lg p-6 mb-8">
        <h2 class="text-lg font-bold mb-4" style="color: var(--primary-text);">
            <i class="fas fa-clipboard-list mr-2"></i> Status Pesanan
        </h2>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
            <!-- Pending -->
            <div style="background-color: var(--primary-bg); border-left: 4px solid #FFC107;" class="p-4 rounded">
                <div class="flex items-center justify-between">
                    <div>
                        <p style="color: var(--tertiary-text);" class="text-sm font-bold">Menunggu Konfirmasi</p>
                        <p style="color: var(--primary-text);" class="text-2xl font-bold mt-2"><?php echo $pendingOrders; ?></p>
                    </div>
                    <div class="text-4xl text-yellow-500 opacity-20">
                        <i class="fas fa-hourglass-half"></i>
                    </div>
                </div>
            </div>

            <!-- Confirmed -->
            <div style="background-color: var(--primary-bg); border-left: 4px solid #2196F3;" class="p-4 rounded">
                <div class="flex items-center justify-between">
                    <div>
                        <p style="color: var(--tertiary-text);" class="text-sm font-bold">Dikonfirmasi</p>
                        <p style="color: var(--primary-text);" class="text-2xl font-bold mt-2"><?php echo $confirmedOrders; ?></p>
                    </div>
                    <div class="text-4xl text-blue-600 opacity-20">
                        <i class="fas fa-check-square"></i>
                    </div>
                </div>
            </div>

            <!-- Shipped -->
            <div style="background-color: var(--primary-bg); border-left: 4px solid #9C27B0;" class="p-4 rounded">
                <div class="flex items-center justify-between">
                    <div>
                        <p style="color: var(--tertiary-text);" class="text-sm font-bold">Dikirim</p>
                        <p style="color: var(--primary-text);" class="text-2xl font-bold mt-2"><?php echo $shippedOrders; ?></p>
                    </div>
                    <div class="text-4xl text-purple-600 opacity-20">
                        <i class="fas fa-truck"></i>
                    </div>
                </div>
            </div>

            <!-- Delivered -->
            <div style="background-color: var(--primary-bg); border-left: 4px solid #4CAF50;" class="p-4 rounded">
                <div class="flex items-center justify-between">
                    <div>
                        <p style="color: var(--tertiary-text);" class="text-sm font-bold">Terkirim</p>
                        <p style="color: var(--primary-text);" class="text-2xl font-bold mt-2"><?php echo $deliveredOrders; ?></p>
                    </div>
                    <div class="text-4xl text-green-600 opacity-20">
                        <i class="fas fa-box-open"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- TOP PRODUCTS TABLE -->
    <div style="background-color: var(--secondary-bg); border: 1px solid var(--border-color);" class="rounded-lg shadow-lg p-6 mb-8 overflow-hidden">
        <h2 class="text-lg font-bold mb-6" style="color: var(--primary-text);">
            <i class="fas fa-star mr-2"></i> Produk Terlaris
        </h2>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead style="background-color: var(--primary-bg); border-bottom: 1px solid var(--border-color);">
                    <tr>
                        <th class="px-6 py-4 text-left text-sm font-bold" style="color: var(--primary-text);">Nama Produk</th>
                        <th class="px-6 py-4 text-center text-sm font-bold" style="color: var(--primary-text);">Terjual</th>
                        <th class="px-6 py-4 text-right text-sm font-bold" style="color: var(--primary-text);">Revenue</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($product = $topProducts->fetch_assoc()): ?>
                        <tr style="border-bottom: 1px solid var(--border-color);" class="hover:opacity-80 transition">
                            <td class="px-6 py-4 font-semibold" style="color: var(--primary-text);"><?php echo htmlspecialchars($product['name']); ?></td>
                            <td class="px-6 py-4 text-center">
                                <span class="inline-flex items-center justify-center bg-blue-600 text-white px-3 py-1 rounded-full text-sm font-semibold">
                                    <?php echo $product['total_sold']; ?> pcs
                                </span>
                            </td>
                            <td class="px-6 py-4 text-right font-bold text-purple-600">Rp <?php echo number_format($product['revenue'], 0, ',', '.'); ?></td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- RECENT ORDERS TABLE -->
    <div style="background-color: var(--secondary-bg); border: 1px solid var(--border-color);" class="rounded-lg shadow-lg overflow-hidden">
    <div style="background-color: var(--secondary-bg); border: 1px solid var(--border-color);" class="rounded-lg shadow-lg overflow-hidden">
        <div class="p-6 border-b" style="border-color: var(--border-color);">
            <h2 class="text-lg font-bold" style="color: var(--primary-text);">
                <i class="fas fa-history mr-2"></i> Pesanan Terbaru
            </h2>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full">
                <thead style="background-color: var(--primary-bg); border-bottom: 1px solid var(--border-color);">
                    <tr>
                        <th class="px-6 py-4 text-left text-sm font-bold" style="color: var(--primary-text);">ID</th>
                        <th class="px-6 py-4 text-left text-sm font-bold" style="color: var(--primary-text);">Customer</th>
                        <th class="px-6 py-4 text-left text-sm font-bold" style="color: var(--primary-text);">Total</th>
                        <th class="px-6 py-4 text-left text-sm font-bold" style="color: var(--primary-text);">Status</th>
                        <th class="px-6 py-4 text-left text-sm font-bold" style="color: var(--primary-text);">Tanggal</th>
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
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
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
