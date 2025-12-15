<?php
session_start();
include '../../config/database.php';
include '../../config/functions.php';

// Check if user is cashier
checkRole(['Cashier']);

$pageTitle = 'Struk Transaksi';

// Get transaction ID from URL
$transaction_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$transaction_id) {
    redirect(BASE_URL . 'views/cashier/pos.php');
}

// Get transaction details
$query = "SELECT * FROM cashier_transactions WHERE id = '$transaction_id' AND cashier_id = '{$_SESSION['user_id']}'";
$result = $conn->query($query);

if ($result->num_rows === 0) {
    die('Transaksi tidak ditemukan');
}

$transaction = $result->fetch_assoc();
$items = json_decode($transaction['items'], true);

// Get store info (you can add this to a settings table later)
$store_name = "Toko Hewan";
$store_address = "Jln. Hewan No. 123, Jakarta";
$store_phone = "0812-3456-7890";

// Get cashier name
$cashier = getUserById($transaction['cashier_id'], $conn);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Struk Transaksi</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Courier New', monospace;
            background-color: #f5f5f5;
            padding: 20px;
        }

        .receipt-container {
            max-width: 400px;
            margin: 0 auto;
            background-color: white;
            padding: 20px;
            border: 1px solid #ddd;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }

        .receipt-header {
            text-align: center;
            border-bottom: 2px dashed #333;
            padding-bottom: 15px;
            margin-bottom: 15px;
        }

        .store-name {
            font-size: 18px;
            font-weight: bold;
            margin-bottom: 5px;
        }

        .store-info {
            font-size: 12px;
            color: #666;
            line-height: 1.4;
        }

        .transaction-info {
            font-size: 11px;
            border-bottom: 2px dashed #333;
            padding: 10px 0;
            margin-bottom: 10px;
        }

        .transaction-info div {
            display: flex;
            justify-content: space-between;
            margin-bottom: 5px;
        }

        .transaction-info label {
            font-weight: bold;
        }

        .items-section {
            border-bottom: 2px dashed #333;
            padding: 10px 0;
            margin-bottom: 10px;
        }

        .item-header {
            display: flex;
            justify-content: space-between;
            font-size: 11px;
            font-weight: bold;
            margin-bottom: 5px;
            border-bottom: 1px solid #ddd;
        }

        .item {
            display: flex;
            justify-content: space-between;
            font-size: 11px;
            margin-bottom: 5px;
            padding-bottom: 5px;
        }

        .item-name {
            flex: 1;
            word-break: break-word;
        }

        .item-qty {
            width: 40px;
            text-align: center;
        }

        .item-price {
            width: 70px;
            text-align: right;
        }

        .summary-section {
            font-size: 12px;
            border-bottom: 2px dashed #333;
            padding: 10px 0;
            margin-bottom: 10px;
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 8px;
        }

        .summary-row.total {
            font-weight: bold;
            font-size: 14px;
            border-top: 1px solid #333;
            padding-top: 8px;
            margin-bottom: 0;
        }

        .summary-row.subtotal,
        .summary-row.discount {
            color: #666;
        }

        .payment-section {
            font-size: 12px;
            margin-bottom: 10px;
            padding: 10px;
            background-color: #f9f9f9;
            border: 1px solid #ddd;
            border-radius: 4px;
        }

        .payment-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 5px;
        }

        .payment-row.change {
            font-weight: bold;
            border-top: 1px solid #ddd;
            padding-top: 5px;
            margin-top: 5px;
        }

        .footer {
            text-align: center;
            font-size: 11px;
            color: #666;
            margin-top: 15px;
            padding-top: 10px;
            border-top: 2px dashed #333;
        }

        .thank-you {
            font-size: 13px;
            font-weight: bold;
            text-align: center;
            margin: 10px 0;
        }

        .button-group {
            display: flex;
            gap: 10px;
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid #ddd;
        }

        button {
            flex: 1;
            padding: 10px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
            font-weight: bold;
            transition: all 0.2s;
        }

        .btn-print {
            background-color: #4CAF50;
            color: white;
        }

        .btn-print:hover {
            background-color: #45a049;
        }

        .btn-new-transaction {
            background-color: #2196F3;
            color: white;
        }

        .btn-new-transaction:hover {
            background-color: #0b7dda;
        }

        .status-success {
            text-align: center;
            color: #4CAF50;
            font-weight: bold;
            margin: 10px 0;
            padding: 10px;
            background-color: #e8f5e9;
            border-radius: 4px;
            margin-bottom: 20px;
        }

        @media print {
            body {
                background-color: white;
                padding: 0;
            }

            .receipt-container {
                box-shadow: none;
                border: none;
                padding: 0;
                max-width: 80mm;
            }

            .button-group {
                display: none;
            }

            .status-success {
                display: none;
            }
        }

        @page {
            size: 80mm auto;
            margin: 0;
        }
    </style>
</head>
<body>
<div class="receipt-container">
    <div class="status-success">
        <i class="fas fa-check-circle mr-2"></i> Transaksi Berhasil
    </div>

    <!-- HEADER -->
    <div class="receipt-header">
        <div class="store-name"><?php echo $store_name; ?></div>
        <div class="store-info">
            <div><?php echo $store_address; ?></div>
            <div><?php echo $store_phone; ?></div>
        </div>
    </div>

    <!-- TRANSACTION INFO -->
    <div class="transaction-info">
        <div>
            <label>No. Transaksi:</label>
            <span><?php echo str_pad($transaction['id'], 6, '0', STR_PAD_LEFT); ?></span>
        </div>
        <div>
            <label>Waktu:</label>
            <span><?php echo formatDate($transaction['created_at']); ?></span>
        </div>
        <div>
            <label>Kasir:</label>
            <span><?php echo htmlspecialchars($cashier['name']); ?></span>
        </div>
        <?php if ($transaction['customer_name'] !== 'Walk-in'): ?>
        <div>
            <label>Pelanggan:</label>
            <span><?php echo htmlspecialchars($transaction['customer_name']); ?></span>
        </div>
        <?php endif; ?>
    </div>

    <!-- ITEMS -->
    <div class="items-section">
        <div class="item-header">
            <span class="item-name">Item</span>
            <span class="item-qty">Qty</span>
            <span class="item-price">Subtotal</span>
        </div>
        <?php foreach ($items as $item): ?>
        <div class="item">
            <span class="item-name"><?php echo htmlspecialchars($item['name']); ?></span>
            <span class="item-qty"><?php echo $item['quantity']; ?></span>
            <span class="item-price">Rp <?php echo number_format($item['price'] * $item['quantity'], 0, ',', '.'); ?></span>
        </div>
        <div style="font-size: 10px; color: #999; margin-bottom: 5px;">
            Rp <?php echo number_format($item['price'], 0, ',', '.'); ?> x <?php echo $item['quantity']; ?>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- SUMMARY -->
    <div class="summary-section">
        <div class="summary-row subtotal">
            <span>Subtotal:</span>
            <span>Rp <?php echo number_format($transaction['subtotal'], 0, ',', '.'); ?></span>
        </div>
        <?php if ($transaction['discount'] > 0): ?>
        <div class="summary-row discount">
            <span>Diskon:</span>
            <span>-Rp <?php echo number_format($transaction['discount'], 0, ',', '.'); ?></span>
        </div>
        <?php endif; ?>
        <div class="summary-row total">
            <span>TOTAL:</span>
            <span>Rp <?php echo number_format($transaction['total_price'], 0, ',', '.'); ?></span>
        </div>
    </div>

    <!-- PAYMENT -->
    <div class="payment-section">
        <div style="font-weight: bold; margin-bottom: 8px;">Pembayaran</div>
        <div class="payment-row">
            <span>Metode:</span>
            <span><?php echo htmlspecialchars($transaction['payment_method']); ?></span>
        </div>
        <div class="payment-row">
            <span>Diterima:</span>
            <span>Rp <?php echo number_format($transaction['amount_paid'], 0, ',', '.'); ?></span>
        </div>
        <?php if ($transaction['payment_method'] === 'Tunai'): ?>
        <div class="payment-row change">
            <span>Kembalian:</span>
            <span>Rp <?php echo number_format($transaction['change_amount'], 0, ',', '.'); ?></span>
        </div>
        <?php endif; ?>
    </div>

    <!-- FOOTER -->
    <div class="footer">
        <div class="thank-you">Terima Kasih!</div>
        <div style="margin-bottom: 10px;">Semoga binatang peliharaan Anda</div>
        <div style="margin-bottom: 10px;">sehat dan bahagia 🐾</div>
        <div style="border-top: 1px dashed #333; padding-top: 8px; margin-top: 8px;">
            <?php echo date('Y-m-d H:i:s'); ?>
        </div>
    </div>

    <!-- BUTTONS -->
    <div class="button-group">
        <button class="btn-print" onclick="window.print()">
            <i class="fas fa-print mr-2"></i> Cetak
        </button>
        <button class="btn-new-transaction" onclick="newTransaction()">
            <i class="fas fa-plus mr-2"></i> Transaksi Baru
        </button>
    </div>
</div>

<script>
function newTransaction() {
    // Clear session storage
    sessionStorage.removeItem('posCart');
    sessionStorage.removeItem('posDiscount');
    sessionStorage.removeItem('receiptData');
    
    // Redirect to POS
    window.location.href = 'pos.php';
}

// Auto print if needed
// Uncomment this line if you want automatic printing
// window.print();
</script>
</body>
</html>
