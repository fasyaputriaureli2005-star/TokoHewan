<?php
session_start();
include '../../config/database.php';
include '../../config/functions.php';

// Check if user is cashier
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Cashier') {
    http_response_code(403);
    die('Unauthorized');
}

$cashier_id = $_SESSION['user_id'];
$cashier_name = $_SESSION['name'];
$start_date = isset($_POST['start_date']) ? sanitize($_POST['start_date']) : date('Y-m-d');
$end_date = isset($_POST['end_date']) ? sanitize($_POST['end_date']) : date('Y-m-d');

// Get transactions
$query = "SELECT * FROM cashier_transactions 
          WHERE cashier_id = '$cashier_id' 
          AND DATE(created_at) BETWEEN '$start_date' AND '$end_date'
          ORDER BY created_at DESC";

$result = $conn->query($query);

// Set headers for CSV download
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="Laporan_Kasir_' . date('Y-m-d_H-i-s') . '.csv"');

// Create CSV file
$output = fopen('php://output', 'w');

// BOM for UTF-8 in Excel
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

// Header row
fputcsv($output, [
    'No. Transaksi',
    'Tanggal & Waktu',
    'Pelanggan',
    'Telepon',
    'Jumlah Item',
    'Subtotal',
    'Diskon',
    'Total Penjualan',
    'Metode Pembayaran',
    'Jumlah Diterima',
    'Kembalian'
], ';');

// Data rows
$counter = 1;
while ($row = $result->fetch_assoc()) {
    $items = json_decode($row['items'], true);
    $total_qty = array_sum(array_column($items, 'quantity'));

    fputcsv($output, [
        $counter,
        $row['created_at'],
        $row['customer_name'],
        $row['customer_phone'],
        $total_qty,
        $row['subtotal'],
        $row['discount'],
        $row['total_price'],
        $row['payment_method'],
        $row['amount_paid'],
        $row['change_amount']
    ], ';');

    $counter++;
}

// Summary rows
fputcsv($output, [], ';');
fputcsv($output, ['RINGKASAN'], ';');

// Calculate summary
$summary_query = "SELECT 
                    COUNT(*) as count,
                    SUM(total_price) as total_sales,
                    SUM(discount) as total_discount,
                    SUM(amount_paid) as total_paid
                    FROM cashier_transactions 
                    WHERE cashier_id = '$cashier_id' 
                    AND DATE(created_at) BETWEEN '$start_date' AND '$end_date'";

$summary_result = $conn->query($summary_query);
$summary = $summary_result->fetch_assoc();

fputcsv($output, ['Total Transaksi', $summary['count']], ';');
fputcsv($output, ['Total Penjualan', 'Rp ' . number_format($summary['total_sales'], 0, ',', '.')], ';');
fputcsv($output, ['Total Diskon', 'Rp ' . number_format($summary['total_discount'], 0, ',', '.')], ';');
fputcsv($output, ['Total Kas Diterima', 'Rp ' . number_format($summary['total_paid'], 0, ',', '.')], ';');

fputcsv($output, [], ';');
fputcsv($output, ['Kasir: ' . $cashier_name], ';');
fputcsv($output, ['Periode: ' . $start_date . ' s/d ' . $end_date], ';');
fputcsv($output, ['Tanggal Export: ' . date('Y-m-d H:i:s')], ';');

fclose($output);
$conn->close();
exit;
?>
