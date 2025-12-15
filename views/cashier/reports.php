<?php
session_start();
include '../../config/database.php';
include '../../config/functions.php';

// Check if user is cashier
checkRole(['Cashier']);

$pageTitle = 'Laporan & Rekon Kas';
$cashier_id = $_SESSION['user_id'];

// Get date range
$start_date = isset($_GET['start_date']) ? sanitize($_GET['start_date']) : date('Y-m-d');
$end_date = isset($_GET['end_date']) ? sanitize($_GET['end_date']) : date('Y-m-d');

// Get transactions
$transactions = getCashierTransactions($cashier_id, $conn, $start_date, $end_date);

// Calculate summary
$summary = [
    'total_transactions' => count($transactions),
    'total_sales' => 0,
    'total_discount' => 0,
    'total_cash_paid' => 0,
    'payment_methods' => []
];

foreach ($transactions as $transaction) {
    $summary['total_sales'] += $transaction['total_price'];
    $summary['total_discount'] += $transaction['discount'];
    $summary['total_cash_paid'] += $transaction['amount_paid'];

    $method = $transaction['payment_method'];
    if (!isset($summary['payment_methods'][$method])) {
        $summary['payment_methods'][$method] = ['count' => 0, 'total' => 0];
    }
    $summary['payment_methods'][$method]['count']++;
    $summary['payment_methods'][$method]['total'] += $transaction['total_price'];
}

// Get top selling products for this date range
$top_products_query = "SELECT 
                        SUM(JSON_EXTRACT(items, '$[*].quantity')) as total_qty,
                        COUNT(*) as transaction_count,
                        SUM(total_price) as revenue
                        FROM cashier_transactions 
                        WHERE cashier_id = '$cashier_id' 
                        AND DATE(created_at) BETWEEN '$start_date' AND '$end_date'";
$top_products_result = $conn->query($top_products_query);
$top_products_stats = $top_products_result->fetch_assoc();

// Get hourly breakdown
$hourly_query = "SELECT 
                    HOUR(created_at) as hour,
                    COUNT(*) as count,
                    SUM(total_price) as total
                    FROM cashier_transactions 
                    WHERE cashier_id = '$cashier_id' 
                    AND DATE(created_at) BETWEEN '$start_date' AND '$end_date'
                    GROUP BY HOUR(created_at)
                    ORDER BY hour ASC";
$hourly_result = $conn->query($hourly_query);
$hourly_data = [];
while ($row = $hourly_result->fetch_assoc()) {
    $hourly_data[] = $row;
}
?>
<?php include '../layouts/header.php'; ?>

<div class="max-w-7xl mx-auto px-4 py-8">
    <div class="mb-6">
        <h1 class="text-3xl font-bold" style="color: var(--primary-text);">
            <i class="fas fa-chart-bar mr-3"></i> Laporan & Rekon Kas
        </h1>
        <p style="color: var(--tertiary-text);">Analisis penjualan dan penyesuaian kas harian</p>
    </div>

    <?php displayMessage(); ?>

    <!-- DATE RANGE FILTER -->
    <div style="background-color: var(--secondary-bg); border: 1px solid var(--border-color);" class="rounded-lg shadow-lg p-6 mb-6">
        <h2 class="text-lg font-bold mb-4" style="color: var(--primary-text);">
            <i class="fas fa-filter mr-2"></i> Filter Periode
        </h2>

        <form method="GET" class="flex flex-wrap gap-4 items-end">
            <div>
                <label style="color: var(--primary-text);" class="block text-sm font-bold mb-2">Tanggal Mulai</label>
                <input type="date" name="start_date" value="<?php echo $start_date; ?>" 
                       style="background-color: var(--primary-bg); border: 1px solid var(--border-color); color: var(--primary-text);"
                       class="px-4 py-2 rounded">
            </div>
            <div>
                <label style="color: var(--primary-text);" class="block text-sm font-bold mb-2">Tanggal Selesai</label>
                <input type="date" name="end_date" value="<?php echo $end_date; ?>" 
                       style="background-color: var(--primary-bg); border: 1px solid var(--border-color); color: var(--primary-text);"
                       class="px-4 py-2 rounded">
            </div>
            <button type="submit" class="bg-blue-500 text-white px-6 py-2 rounded font-bold hover:bg-blue-600 transition">
                <i class="fas fa-search mr-2"></i> Tampilkan
            </button>
        </form>
    </div>

    <!-- SUMMARY STATS -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
        <div style="background-color: var(--secondary-bg); border: 1px solid var(--border-color); border-left: 4px solid #4CAF50;" class="rounded-lg shadow-lg p-6">
            <p style="color: var(--tertiary-text);" class="text-sm font-bold mb-2">TOTAL PENJUALAN</p>
            <p class="text-3xl font-bold text-green-600">
                Rp <?php echo number_format($summary['total_sales'], 0, ',', '.'); ?>
            </p>
            <p style="color: var(--tertiary-text);" class="text-xs mt-2">
                <?php echo $summary['total_transactions']; ?> transaksi
            </p>
        </div>

        <div style="background-color: var(--secondary-bg); border: 1px solid var(--border-color); border-left: 4px solid #f44336;" class="rounded-lg shadow-lg p-6">
            <p style="color: var(--tertiary-text);" class="text-sm font-bold mb-2">TOTAL DISKON</p>
            <p class="text-3xl font-bold text-red-600">
                Rp <?php echo number_format($summary['total_discount'], 0, ',', '.'); ?>
            </p>
            <p style="color: var(--tertiary-text);" class="text-xs mt-2">
                <?php echo number_format(($summary['total_discount'] / $summary['total_sales'] * 100), 1); ?>% dari penjualan
            </p>
        </div>

        <div style="background-color: var(--secondary-bg); border: 1px solid var(--border-color); border-left: 4px solid #2196F3;" class="rounded-lg shadow-lg p-6">
            <p style="color: var(--tertiary-text);" class="text-sm font-bold mb-2">KAS DITERIMA</p>
            <p class="text-3xl font-bold text-blue-600">
                Rp <?php echo number_format($summary['total_cash_paid'], 0, ',', '.'); ?>
            </p>
            <p style="color: var(--tertiary-text);" class="text-xs mt-2">
                Termasuk semua metode pembayaran
            </p>
        </div>

        <div style="background-color: var(--secondary-bg); border: 1px solid var(--border-color); border-left: 4px solid #9C27B0;" class="rounded-lg shadow-lg p-6">
            <p style="color: var(--tertiary-text);" class="text-sm font-bold mb-2">RATA-RATA TRANSAKSI</p>
            <p class="text-3xl font-bold text-purple-600">
                Rp <?php echo number_format($summary['total_sales'] / max(1, $summary['total_transactions']), 0, ',', '.'); ?>
            </p>
            <p style="color: var(--tertiary-text);" class="text-xs mt-2">
                Per transaksi
            </p>
        </div>
    </div>

    <!-- MAIN CONTENT -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- LEFT: PAYMENT BREAKDOWN -->
        <div class="lg:col-span-1">
            <div style="background-color: var(--secondary-bg); border: 1px solid var(--border-color);" class="rounded-lg shadow-lg p-6">
                <h2 class="text-lg font-bold mb-4" style="color: var(--primary-text);">
                    <i class="fas fa-wallet mr-2"></i> Ringkasan Pembayaran
                </h2>

                <div class="space-y-3">
                    <?php foreach ($summary['payment_methods'] as $method => $data): ?>
                    <div style="background-color: var(--primary-bg);" class="p-4 rounded">
                        <div class="flex justify-between items-start mb-2">
                            <p style="color: var(--primary-text);" class="font-bold text-sm">
                                <?php echo htmlspecialchars($method); ?>
                            </p>
                            <span style="background-color: var(--secondary-bg);" class="text-xs px-2 py-1 rounded font-bold" style="color: var(--primary-text);">
                                <?php echo $data['count']; ?>x
                            </span>
                        </div>
                        <p style="color: var(--primary-text);" class="font-bold">
                            Rp <?php echo number_format($data['total'], 0, ',', '.'); ?>
                        </p>
                        <p style="color: var(--tertiary-text);" class="text-xs mt-1">
                            <?php echo number_format(($data['total'] / $summary['total_sales'] * 100), 1); ?>% dari total
                        </p>
                    </div>
                    <?php endforeach; ?>
                </div>

                <div style="background-color: var(--primary-bg); border-top: 2px solid var(--border-color);" class="mt-4 pt-4">
                    <p style="color: var(--tertiary-text);" class="text-sm mb-2">NET SALES (Penjualan Bersih)</p>
                    <p class="text-2xl font-bold text-green-600">
                        Rp <?php echo number_format($summary['total_sales'] - $summary['total_discount'], 0, ',', '.'); ?>
                    </p>
                </div>
            </div>
        </div>

        <!-- MIDDLE: TRANSACTIONS LIST -->
        <div class="lg:col-span-2">
            <div style="background-color: var(--secondary-bg); border: 1px solid var(--border-color);" class="rounded-lg shadow-lg p-6">
                <h2 class="text-lg font-bold mb-4" style="color: var(--primary-text);">
                    <i class="fas fa-list mr-2"></i> Detail Transaksi
                </h2>

                <?php if (empty($transactions)): ?>
                    <p style="color: var(--tertiary-text);" class="text-center py-8">
                        <i class="fas fa-inbox text-3xl mb-2"></i>
                        <br>Tidak ada transaksi dalam periode ini
                    </p>
                <?php else: ?>
                    <div class="overflow-x-auto max-h-96 overflow-y-auto">
                        <table class="w-full text-sm">
                            <thead style="background-color: var(--primary-bg); color: var(--primary-text);" class="sticky top-0">
                                <tr>
                                    <th class="px-3 py-2 text-left font-bold">Waktu</th>
                                    <th class="px-3 py-2 text-left font-bold">Pelanggan</th>
                                    <th class="px-3 py-2 text-center font-bold">Qty</th>
                                    <th class="px-3 py-2 text-right font-bold">Total</th>
                                    <th class="px-3 py-2 text-center font-bold">Metode</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($transactions as $transaction): 
                                    $items = json_decode($transaction['items'], true);
                                    $total_qty = array_sum(array_column($items, 'quantity'));
                                ?>
                                <tr style="border-bottom: 1px solid var(--border-color);">
                                    <td class="px-3 py-2" style="color: var(--tertiary-text); font-size: 11px;">
                                        <?php echo date('H:i', strtotime($transaction['created_at'])); ?>
                                    </td>
                                    <td class="px-3 py-2" style="color: var(--primary-text); font-size: 11px;">
                                        <?php echo htmlspecialchars(substr($transaction['customer_name'], 0, 15)); ?>
                                    </td>
                                    <td class="px-3 py-2 text-center" style="color: var(--primary-text); font-bold;">
                                        <?php echo $total_qty; ?>
                                    </td>
                                    <td class="px-3 py-2 text-right" style="color: var(--primary-text); font-bold;">
                                        Rp <?php echo number_format($transaction['total_price'], 0, ',', '.'); ?>
                                    </td>
                                    <td class="px-3 py-2 text-center">
                                        <span class="text-xs px-2 py-1 rounded" style="background-color: var(--primary-bg); color: var(--primary-text);">
                                            <?php echo htmlspecialchars(substr($transaction['payment_method'], 0, 8)); ?>
                                        </span>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- EXPORT SECTION -->
    <div style="background-color: var(--secondary-bg); border: 1px solid var(--border-color);" class="rounded-lg shadow-lg p-6 mt-6">
        <h2 class="text-lg font-bold mb-4" style="color: var(--primary-text);">
            <i class="fas fa-download mr-2"></i> Export Laporan
        </h2>

        <div class="flex flex-wrap gap-3">
            <form method="POST" action="../../api/cashier/export-report.php" target="_blank" style="display: inline;">
                <input type="hidden" name="start_date" value="<?php echo $start_date; ?>">
                <input type="hidden" name="end_date" value="<?php echo $end_date; ?>">
                <button type="submit" class="bg-green-600 text-white px-6 py-2 rounded font-bold hover:bg-green-700 transition">
                    <i class="fas fa-file-csv mr-2"></i> Export CSV
                </button>
            </form>

            <button onclick="window.print()" class="bg-blue-600 text-white px-6 py-2 rounded font-bold hover:bg-blue-700 transition">
                <i class="fas fa-print mr-2"></i> Cetak Laporan
            </button>
        </div>
    </div>
</div>

<style>
    @media print {
        .bg-gradient-to-br,
        .shadow-lg,
        .rounded-lg {
            page-break-inside: avoid;
        }
    }
</style>

<?php include '../layouts/footer.php'; ?>
