<?php
session_start();
include '../../config/database.php';
include '../../config/functions.php';

checkRole(['Manager']);

$pageTitle = 'Laporan Penjualan';

// Get statistics
$totalSales = $conn->query("SELECT SUM(total_price) as total FROM orders WHERE status IN ('Confirmed', 'Shipped', 'Delivered')")->fetch_assoc()['total'] ?? 0;
$totalOrders = $conn->query("SELECT COUNT(*) as count FROM orders")->fetch_assoc()['count'];
$pendingOrders = $conn->query("SELECT COUNT(*) as count FROM orders WHERE status = 'Pending'")->fetch_assoc()['count'];
$completedOrders = $conn->query("SELECT COUNT(*) as count FROM orders WHERE status = 'Delivered'")->fetch_assoc()['count'];

// Get filter parameters
$filterMonth = isset($_GET['month']) ? $_GET['month'] : date('Y-m');
$filterYear = date('Y', strtotime($filterMonth . '-01'));

// Sales by month (last 12 months)
$monthlySales = [];
for ($i = 11; $i >= 0; $i--) {
    $date = date('Y-m-01', strtotime("-$i month"));
    $nextDate = date('Y-m-01', strtotime("+1 month", strtotime($date)));
    $query = "SELECT SUM(total_price) as total FROM orders 
              WHERE created_at >= '$date' AND created_at < '$nextDate' 
              AND status IN ('Confirmed', 'Shipped', 'Delivered')";
    $result = $conn->query($query)->fetch_assoc();
    $monthlySales[] = [
        'month' => date('M Y', strtotime($date)),
        'total' => $result['total'] ?? 0
    ];
}

// Top products
$topProducts = $conn->query("SELECT p.id, p.name, p.price, SUM(oi.quantity) as total_sold, SUM(oi.subtotal) as revenue
                            FROM order_items oi
                            JOIN products p ON oi.product_id = p.id
                            JOIN orders o ON oi.order_id = o.id
                            WHERE o.status IN ('Confirmed', 'Shipped', 'Delivered')
                            GROUP BY p.id
                            ORDER BY total_sold DESC
                            LIMIT 10");

// Orders by status in selected month
$query = "SELECT status, COUNT(*) as count FROM orders 
          WHERE YEAR(created_at) = $filterYear AND MONTH(created_at) = " . date('m', strtotime($filterMonth . '-01')) . "
          GROUP BY status";
$statusBreakdown = $conn->query($query);

// Recent orders
$recentOrders = $conn->query("SELECT o.*, u.name, u.email FROM orders o 
                             JOIN users u ON o.user_id = u.id 
                             ORDER BY o.created_at DESC LIMIT 15");

// Monthly details for selected month
$monthStart = date('Y-m-01', strtotime($filterMonth . '-01'));
$monthEnd = date('Y-m-t', strtotime($filterMonth . '-01'));
$monthlyDetail = $conn->query("SELECT DATE(created_at) as date, COUNT(*) as count, SUM(total_price) as total FROM orders 
                              WHERE created_at >= '$monthStart' AND created_at <= DATE_ADD('$monthEnd', INTERVAL 1 DAY)
                              AND status IN ('Confirmed', 'Shipped', 'Delivered')
                              GROUP BY DATE(created_at)
                              ORDER BY date DESC");
?>
<?php include '../../views/layouts/header.php'; ?>

<div class="max-w-7xl mx-auto px-4 py-8">
    <!-- Page Header -->
    <div class="mb-8">
        <div class="flex justify-between items-center">
            <div>
                <h1 class="text-4xl font-bold text-gray-900">Laporan Penjualan</h1>
                <p class="text-gray-600">Analisis dan data penjualan toko</p>
            </div>
            <a href="dashboard.php" class="text-blue-600 hover:text-blue-700 font-medium">
                <i class="fas fa-arrow-left mr-2"></i> Kembali ke Dashboard
            </a>
        </div>
    </div>

    <!-- Key Metrics -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-gray-600 text-sm font-semibold mb-2">Total Penjualan</p>
                    <p class="text-3xl font-bold text-gray-900"><?php echo formatCurrency($totalSales); ?></p>
                </div>
                <div class="bg-blue-100 text-blue-600 w-16 h-16 rounded-lg flex items-center justify-center text-3xl">
                    <i class="fas fa-money-bill-wave"></i>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-gray-600 text-sm font-semibold mb-2">Total Pesanan</p>
                    <p class="text-3xl font-bold text-gray-900"><?php echo $totalOrders; ?></p>
                </div>
                <div class="bg-green-100 text-green-600 w-16 h-16 rounded-lg flex items-center justify-center text-3xl">
                    <i class="fas fa-file-invoice"></i>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-gray-600 text-sm font-semibold mb-2">Menunggu Konfirmasi</p>
                    <p class="text-3xl font-bold text-yellow-600"><?php echo $pendingOrders; ?></p>
                </div>
                <div class="bg-yellow-100 text-yellow-600 w-16 h-16 rounded-lg flex items-center justify-center text-3xl">
                    <i class="fas fa-clock"></i>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-gray-600 text-sm font-semibold mb-2">Selesai</p>
                    <p class="text-3xl font-bold text-green-600"><?php echo $completedOrders; ?></p>
                </div>
                <div class="bg-green-100 text-green-600 w-16 h-16 rounded-lg flex items-center justify-center text-3xl">
                    <i class="fas fa-check-circle"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Charts Section -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-8">
        <!-- Monthly Sales Chart -->
        <div class="bg-white rounded-lg shadow p-6">
            <h2 class="text-2xl font-bold text-gray-900 mb-4">Penjualan 12 Bulan Terakhir</h2>
            <div class="space-y-4">
                <?php
                $maxSales = max(array_column($monthlySales, 'total'));
                if ($maxSales > 0) {
                    foreach ($monthlySales as $sales) {
                        $percentage = ($sales['total'] / $maxSales) * 100;
                        ?>
                        <div class="flex items-center">
                            <span class="text-sm font-medium text-gray-600 w-16"><?php echo $sales['month']; ?></span>
                            <div class="flex-1 bg-gray-200 rounded-full h-8 mx-2">
                                <div class="bg-blue-600 h-8 rounded-full" style="width: <?php echo $percentage; ?>%"></div>
                            </div>
                            <span class="text-sm font-bold text-gray-900"><?php echo formatCurrency($sales['total']); ?></span>
                        </div>
                        <?php
                    }
                } else {
                    echo '<p class="text-gray-600 text-center py-8">Belum ada data penjualan</p>';
                }
                ?>
            </div>
        </div>

        <!-- Status Breakdown -->
        <div class="bg-white rounded-lg shadow p-6">
            <h2 class="text-2xl font-bold text-gray-900 mb-4">Status Pesanan (<?php echo date('M Y', strtotime($filterMonth . '-01')); ?>)</h2>
            <div class="space-y-4">
                <?php
                $statusColors = [
                    'Pending' => 'bg-yellow-500',
                    'Confirmed' => 'bg-blue-500',
                    'Shipped' => 'bg-purple-500',
                    'Delivered' => 'bg-green-500',
                    'Cancelled' => 'bg-red-500'
                ];
                $totalStatusOrders = 0;
                
                // Count total for percentage
                $statusCounts = [];
                while ($row = $statusBreakdown->fetch_assoc()) {
                    $statusCounts[$row['status']] = $row['count'];
                    $totalStatusOrders += $row['count'];
                }
                
                foreach ($statusCounts as $status => $count) {
                    $percentage = $totalStatusOrders > 0 ? ($count / $totalStatusOrders) * 100 : 0;
                    $color = $statusColors[$status] ?? 'bg-gray-500';
                    ?>
                    <div class="flex items-center">
                        <span class="text-sm font-medium text-gray-600 w-24"><?php echo $status; ?></span>
                        <div class="flex-1 bg-gray-200 rounded-full h-6 mx-2">
                            <div class="<?php echo $color; ?> h-6 rounded-full" style="width: <?php echo $percentage; ?>%"></div>
                        </div>
                        <span class="text-sm font-bold text-gray-900 w-12"><?php echo $count; ?></span>
                    </div>
                    <?php
                }
                
                if ($totalStatusOrders === 0) {
                    echo '<p class="text-gray-600 text-center py-8">Belum ada pesanan bulan ini</p>';
                }
                ?>
            </div>
        </div>
    </div>

    <!-- Filter Section -->
    <div class="bg-white rounded-lg shadow p-6 mb-8">
        <h2 class="text-2xl font-bold text-gray-900 mb-4">Filter Laporan & Export</h2>
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <form method="GET" class="flex gap-4">
                <div class="flex-1">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Pilih Bulan</label>
                    <input type="month" name="month" value="<?php echo $filterMonth; ?>" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                </div>
                <div class="flex items-end gap-2">
                    <button type="submit" class="px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition">
                        <i class="fas fa-filter mr-2"></i> Filter
                    </button>
                    <a href="reports.php" class="px-6 py-2 bg-gray-300 text-gray-700 rounded-lg hover:bg-gray-400 transition">
                        <i class="fas fa-redo mr-2"></i> Reset
                    </a>
                </div>
            </form>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Export Laporan</label>
                <div class="flex gap-2 flex-wrap">
                    <a href="../../config/export-csv.php?type=monthly_summary" class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition text-sm">
                        <i class="fas fa-download mr-1"></i> Ringkasan
                    </a>
                    <a href="../../config/export-csv.php?type=top_products" class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition text-sm">
                        <i class="fas fa-download mr-1"></i> Top Produk
                    </a>
                    <a href="../../config/export-csv.php?type=daily_sales&month=<?php echo $filterMonth; ?>" class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition text-sm">
                        <i class="fas fa-download mr-1"></i> Harian
                    </a>
                    <a href="../../config/export-csv.php?type=recent_orders" class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition text-sm">
                        <i class="fas fa-download mr-1"></i> Pesanan
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Top Products -->
    <div class="bg-white rounded-lg shadow p-6 mb-8">
        <div class="flex justify-between items-center mb-4">
            <h2 class="text-2xl font-bold text-gray-900">Top 10 Produk Terlaris</h2>
            <a href="../../config/export-csv.php?type=top_products" class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition text-sm font-medium">
                <i class="fas fa-download mr-2"></i> Export CSV
            </a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 border-b-2 border-gray-200">
                    <tr>
                        <th class="px-6 py-3 text-left text-gray-700 font-bold">Produk</th>
                        <th class="px-6 py-3 text-center text-gray-700 font-bold">Harga Satuan</th>
                        <th class="px-6 py-3 text-center text-gray-700 font-bold">Terjual</th>
                        <th class="px-6 py-3 text-right text-gray-700 font-bold">Total Revenue</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    if ($topProducts->num_rows > 0) {
                        while ($product = $topProducts->fetch_assoc()) {
                            ?>
                            <tr class="border-b border-gray-200 hover:bg-gray-50">
                                <td class="px-6 py-4 text-gray-900 font-medium">
                                    <a href=" . BASE_URL . "product-detail.php?id=<?php echo $product['id']; ?>" class="text-blue-600 hover:underline">
                                        <?php echo htmlspecialchars($product['name']); ?>
                                    </a>
                                </td>
                                <td class="px-6 py-4 text-center text-gray-700"><?php echo formatCurrency($product['price']); ?></td>
                                <td class="px-6 py-4 text-center text-gray-700"><?php echo $product['total_sold']; ?> unit</td>
                                <td class="px-6 py-4 text-right text-gray-900 font-bold"><?php echo formatCurrency($product['revenue']); ?></td>
                            </tr>
                            <?php
                        }
                    } else {
                        echo '<tr><td colspan="4" class="px-6 py-8 text-center text-gray-600">Belum ada data produk terjual</td></tr>';
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Daily Sales Detail -->
    <div class="bg-white rounded-lg shadow p-6 mb-8">
        <div class="flex justify-between items-center mb-4">
            <h2 class="text-2xl font-bold text-gray-900">Detail Penjualan Harian - <?php echo date('F Y', strtotime($filterMonth . '-01')); ?></h2>
            <a href="../../config/export-csv.php?type=daily_sales&month=<?php echo $filterMonth; ?>" class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition text-sm font-medium">
                <i class="fas fa-download mr-2"></i> Export CSV
            </a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 border-b-2 border-gray-200">
                    <tr>
                        <th class="px-6 py-3 text-left text-gray-700 font-bold">Tanggal</th>
                        <th class="px-6 py-3 text-center text-gray-700 font-bold">Jumlah Pesanan</th>
                        <th class="px-6 py-3 text-right text-gray-700 font-bold">Total Penjualan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    if ($monthlyDetail->num_rows > 0) {
                        while ($daily = $monthlyDetail->fetch_assoc()) {
                            ?>
                            <tr class="border-b border-gray-200 hover:bg-gray-50">
                                <td class="px-6 py-4 text-gray-900 font-medium"><?php echo date('d M Y', strtotime($daily['date'])); ?></td>
                                <td class="px-6 py-4 text-center text-gray-700"><?php echo $daily['count']; ?> pesanan</td>
                                <td class="px-6 py-4 text-right text-gray-900 font-bold"><?php echo formatCurrency($daily['total']); ?></td>
                            </tr>
                            <?php
                        }
                    } else {
                        echo '<tr><td colspan="3" class="px-6 py-8 text-center text-gray-600">Belum ada penjualan di bulan ini</td></tr>';
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Recent Orders -->
    <div class="bg-white rounded-lg shadow p-6 mb-8">
        <div class="flex justify-between items-center mb-4">
            <h2 class="text-2xl font-bold text-gray-900">Pesanan Terbaru</h2>
            <a href="../../config/export-csv.php?type=recent_orders" class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition text-sm font-medium">
                <i class="fas fa-download mr-2"></i> Export CSV
            </a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 border-b-2 border-gray-200">
                    <tr>
                        <th class="px-6 py-3 text-left text-gray-700 font-bold">ID Pesanan</th>
                        <th class="px-6 py-3 text-left text-gray-700 font-bold">Customer</th>
                        <th class="px-6 py-3 text-center text-gray-700 font-bold">Status</th>
                        <th class="px-6 py-3 text-center text-gray-700 font-bold">Tanggal</th>
                        <th class="px-6 py-3 text-right text-gray-700 font-bold">Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    if ($recentOrders->num_rows > 0) {
                        while ($order = $recentOrders->fetch_assoc()) {
                            $statusColors = [
                                'Pending' => 'bg-yellow-100 text-yellow-800',
                                'Confirmed' => 'bg-blue-100 text-blue-800',
                                'Shipped' => 'bg-purple-100 text-purple-800',
                                'Delivered' => 'bg-green-100 text-green-800',
                                'Cancelled' => 'bg-red-100 text-red-800'
                            ];
                            $statusColor = $statusColors[$order['status']] ?? 'bg-gray-100 text-gray-800';
                            ?>
                            <tr class="border-b border-gray-200 hover:bg-gray-50">
                                <td class="px-6 py-4 text-gray-900 font-medium">
                                    <a href=" . BASE_URL . "views/customer/order-detail.php?id=<?php echo $order['id']; ?>" class="text-blue-600 hover:underline">
                                        #<?php echo str_pad($order['id'], 6, '0', STR_PAD_LEFT); ?>
                                    </a>
                                </td>
                                <td class="px-6 py-4 text-gray-700"><?php echo htmlspecialchars($order['name']); ?></td>
                                <td class="px-6 py-4 text-center">
                                    <span class="px-3 py-1 rounded-full text-xs font-bold <?php echo $statusColor; ?>">
                                        <?php echo $order['status']; ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-center text-gray-700"><?php echo formatDate($order['created_at']); ?></td>
                                <td class="px-6 py-4 text-right text-gray-900 font-bold"><?php echo formatCurrency($order['total_price']); ?></td>
                            </tr>
                            <?php
                        }
                    } else {
                        echo '<tr><td colspan="5" class="px-6 py-8 text-center text-gray-600">Belum ada pesanan</td></tr>';
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<?php include '../../views/layouts/footer.php'; ?>
