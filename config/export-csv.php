<?php
session_start();
include 'database.php';
include 'functions.php';

checkRole(['Manager']);

if (!isset($_GET['type']) || empty($_GET['type'])) {
    die("Jenis export tidak valid");
}

$exportType = $_GET['type'];

// Set headers untuk download file
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="laporan_' . $exportType . '_' . date('Y-m-d_H-i-s') . '.csv"');

$output = fopen('php://output', 'w');

// BOM untuk Excel agar UTF-8 terbaca dengan benar
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

if ($exportType === 'top_products') {
    exportTopProducts($output, $conn);
} elseif ($exportType === 'daily_sales') {
    exportDailySales($output, $conn);
} elseif ($exportType === 'recent_orders') {
    exportRecentOrders($output, $conn);
} elseif ($exportType === 'monthly_summary') {
    exportMonthlySummary($output, $conn);
} else {
    die("Jenis export tidak dikenal");
}

fclose($output);
exit;

/**
 * Export Top 10 Produk Terlaris
 */
function exportTopProducts($output, $conn) {
    // Header
    fputcsv($output, ['Produk', 'Harga Satuan (Rp)', 'Terjual (Unit)', 'Total Revenue (Rp)'], ';');
    
    $topProducts = $conn->query("SELECT p.id, p.name, p.price, SUM(oi.quantity) as total_sold, SUM(oi.subtotal) as revenue
                                FROM order_items oi
                                JOIN products p ON oi.product_id = p.id
                                JOIN orders o ON oi.order_id = o.id
                                WHERE o.status IN ('Confirmed', 'Shipped', 'Delivered')
                                GROUP BY p.id
                                ORDER BY total_sold DESC
                                LIMIT 10");
    
    $totalRevenue = 0;
    $totalUnits = 0;
    
    if ($topProducts->num_rows > 0) {
        while ($product = $topProducts->fetch_assoc()) {
            fputcsv($output, [
                htmlspecialchars_decode($product['name']),
                $product['price'],
                $product['total_sold'],
                $product['revenue']
            ], ';');
            
            $totalRevenue += $product['revenue'];
            $totalUnits += $product['total_sold'];
        }
    }
    
    // Footer dengan total
    fputcsv($output, [''], ';');
    fputcsv($output, ['TOTAL', '', $totalUnits, $totalRevenue], ';');
}

/**
 * Export Detail Penjualan Harian
 */
function exportDailySales($output, $conn) {
    $filterMonth = isset($_GET['month']) ? $_GET['month'] : date('Y-m');
    
    // Header
    fputcsv($output, ['Tanggal', 'Jumlah Pesanan', 'Total Penjualan (Rp)'], ';');
    fputcsv($output, ['Laporan: ' . date('F Y', strtotime($filterMonth . '-01'))], ';');
    fputcsv($output, [''], ';');
    
    $monthStart = date('Y-m-01', strtotime($filterMonth . '-01'));
    $monthEnd = date('Y-m-t', strtotime($filterMonth . '-01'));
    
    $monthlyDetail = $conn->query("SELECT DATE(created_at) as date, COUNT(*) as count, SUM(total_price) as total FROM orders 
                                  WHERE created_at >= '$monthStart' AND created_at <= DATE_ADD('$monthEnd', INTERVAL 1 DAY)
                                  AND status IN ('Confirmed', 'Shipped', 'Delivered')
                                  GROUP BY DATE(created_at)
                                  ORDER BY date DESC");
    
    $totalOrders = 0;
    $totalSales = 0;
    
    if ($monthlyDetail->num_rows > 0) {
        while ($daily = $monthlyDetail->fetch_assoc()) {
            fputcsv($output, [
                date('d-m-Y', strtotime($daily['date'])),
                $daily['count'],
                $daily['total']
            ], ';');
            
            $totalOrders += $daily['count'];
            $totalSales += $daily['total'];
        }
    }
    
    // Footer dengan total
    fputcsv($output, [''], ';');
    fputcsv($output, ['TOTAL', $totalOrders, $totalSales], ';');
}

/**
 * Export Pesanan Terbaru
 */
function exportRecentOrders($output, $conn) {
    // Header
    fputcsv($output, ['ID Pesanan', 'Nama Customer', 'Email', 'Status', 'Tanggal', 'Total (Rp)'], ';');
    
    $recentOrders = $conn->query("SELECT o.*, u.name, u.email FROM orders o 
                                 JOIN users u ON o.user_id = u.id 
                                 ORDER BY o.created_at DESC LIMIT 100");
    
    if ($recentOrders->num_rows > 0) {
        while ($order = $recentOrders->fetch_assoc()) {
            fputcsv($output, [
                str_pad($order['id'], 6, '0', STR_PAD_LEFT),
                $order['name'],
                $order['email'],
                $order['status'],
                date('d-m-Y H:i', strtotime($order['created_at'])),
                $order['total_price']
            ], ';');
        }
    }
}

/**
 * Export Ringkasan Bulanan
 */
function exportMonthlySummary($output, $conn) {
    // Header
    fputcsv($output, ['Ringkasan Laporan Penjualan', date('d-m-Y')], ';');
    fputcsv($output, [''], ';');
    
    // Statistics
    $stats = [];
    
    $totalSales = $conn->query("SELECT SUM(total_price) as total FROM orders WHERE status IN ('Confirmed', 'Shipped', 'Delivered')")->fetch_assoc()['total'] ?? 0;
    $stats['Total Penjualan'] = $totalSales;
    
    $totalOrders = $conn->query("SELECT COUNT(*) as count FROM orders")->fetch_assoc()['count'];
    $stats['Total Pesanan'] = $totalOrders;
    
    $pendingOrders = $conn->query("SELECT COUNT(*) as count FROM orders WHERE status = 'Pending'")->fetch_assoc()['count'];
    $stats['Pesanan Menunggu'] = $pendingOrders;
    
    $completedOrders = $conn->query("SELECT COUNT(*) as count FROM orders WHERE status = 'Delivered'")->fetch_assoc()['count'];
    $stats['Pesanan Selesai'] = $completedOrders;
    
    fputcsv($output, ['Metrik', 'Nilai'], ';');
    foreach ($stats as $label => $value) {
        if ($label === 'Total Penjualan') {
            fputcsv($output, [$label, $value . ' (Rp)'], ';');
        } else {
            fputcsv($output, [$label, $value], ';');
        }
    }
    
    fputcsv($output, [''], ';');
    fputcsv($output, [''], ';');
    
    // Monthly breakdown (12 bulan terakhir)
    fputcsv($output, ['Penjualan 12 Bulan Terakhir'], ';');
    fputcsv($output, ['Bulan', 'Total Penjualan (Rp)'], ';');
    
    for ($i = 11; $i >= 0; $i--) {
        $date = date('Y-m-01', strtotime("-$i month"));
        $nextDate = date('Y-m-01', strtotime("+1 month", strtotime($date)));
        $query = "SELECT SUM(total_price) as total FROM orders 
                  WHERE created_at >= '$date' AND created_at < '$nextDate' 
                  AND status IN ('Confirmed', 'Shipped', 'Delivered')";
        $result = $conn->query($query)->fetch_assoc();
        
        fputcsv($output, [
            date('M Y', strtotime($date)),
            $result['total'] ?? 0
        ], ';');
    }
}
?>
