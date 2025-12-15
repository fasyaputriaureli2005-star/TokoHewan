<?php
session_start();
include '../../config/database.php';
include '../../config/functions.php';

checkRole(['Customer']);

$pageTitle = 'Konfirmasi Pesanan';

$order_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($order_id === 0) {
    redirect('../../index.php');
}

// Get order
$query = "SELECT o.*, u.name FROM orders o 
          JOIN users u ON o.user_id = u.id 
          WHERE o.id = $order_id AND o.user_id = {$_SESSION['user_id']}";
$result = $conn->query($query);

if ($result->num_rows === 0) {
    redirect('../../index.php');
}

$order = $result->fetch_assoc();

// Get order items
$itemsQuery = "SELECT oi.*, p.name FROM order_items oi 
               JOIN products p ON oi.product_id = p.id 
               WHERE oi.order_id = $order_id";
$itemsResult = $conn->query($itemsQuery);
?>
<?php include '../layouts/header.php'; ?>

<div class="max-w-3xl mx-auto px-4 py-8">
    <!-- Success Message -->
    <div class="mb-8 p-6 bg-green-50 border-2 border-green-500 rounded-lg text-center">
        <i class="fas fa-check-circle text-5xl text-green-600 mb-4"></i>
        <h1 class="text-3xl font-bold text-gray-900 mb-2">Pesanan Berhasil Dibuat!</h1>
        <p class="text-gray-600 text-lg">Terima kasih telah berbelanja di Toko Hewan</p>
    </div>

    <!-- Order Details -->
    <div class="bg-white rounded-lg shadow overflow-hidden mb-8">
        <!-- Header -->
        <div class="bg-gradient-to-r from-blue-600 to-indigo-600 text-white p-6">
            <h2 class="text-2xl font-bold mb-2">Pesanan #<?php echo $order['id']; ?></h2>
            <p class="text-blue-100"><?php echo formatDate($order['created_at']); ?></p>
        </div>

        <!-- Content -->
        <div class="p-6 space-y-6">
            <!-- Order Status -->
            <div class="flex items-center justify-center py-6 border-y">
                <div class="text-center">
                    <div class="inline-flex items-center justify-center w-16 h-16 bg-yellow-100 rounded-full mb-3">
                        <i class="fas fa-hourglass-half text-2xl text-yellow-600"></i>
                    </div>
                    <p class="font-bold text-gray-900">Status: Menunggu Konfirmasi</p>
                    <p class="text-sm text-gray-600">Admin akan mengonfirmasi pesanan Anda dalam waktu 24 jam</p>
                </div>
            </div>

            <!-- Shipping Info -->
            <div>
                <h3 class="font-bold text-lg text-gray-900 mb-4">Alamat Pengiriman</h3>
                <div class="bg-gray-50 p-4 rounded-lg">
                    <p class="font-semibold text-gray-900"><?php echo htmlspecialchars($order['name']); ?></p>
                    <p class="text-gray-600 mt-2"><?php echo htmlspecialchars($order['shipping_address']); ?></p>
                </div>
            </div>

            <!-- Payment Method -->
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <p class="text-sm text-gray-600 mb-2">Metode Pembayaran</p>
                    <p class="font-semibold text-gray-900"><?php echo htmlspecialchars($order['payment_method']); ?></p>
                </div>
                <div>
                    <p class="text-sm text-gray-600 mb-2">Total Pesanan</p>
                    <p class="font-bold text-2xl text-blue-600"><?php echo formatCurrency($order['total_price']); ?></p>
                </div>
            </div>

            <!-- Items -->
            <div>
                <h3 class="font-bold text-lg text-gray-900 mb-4">Item Pesanan</h3>
                <div class="border rounded-lg overflow-hidden">
                    <table class="w-full">
                        <thead class="bg-gray-50 border-b">
                            <tr>
                                <th class="px-4 py-3 text-left text-sm font-semibold">Produk</th>
                                <th class="px-4 py-3 text-right text-sm font-semibold">Harga</th>
                                <th class="px-4 py-3 text-center text-sm font-semibold">Qty</th>
                                <th class="px-4 py-3 text-right text-sm font-semibold">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <?php while ($item = $itemsResult->fetch_assoc()): ?>
                                <tr>
                                    <td class="px-4 py-3"><?php echo htmlspecialchars($item['name']); ?></td>
                                    <td class="px-4 py-3 text-right"><?php echo formatCurrency($item['price']); ?></td>
                                    <td class="px-4 py-3 text-center"><?php echo $item['quantity']; ?></td>
                                    <td class="px-4 py-3 text-right font-semibold text-blue-600"><?php echo formatCurrency($item['subtotal']); ?></td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Next Steps -->
            <div class="bg-blue-50 border border-blue-200 p-6 rounded-lg">
                <h4 class="font-bold text-gray-900 mb-3"><i class="fas fa-info-circle text-blue-600 mr-2"></i> Langkah Selanjutnya</h4>
                <ol class="space-y-2 text-gray-700 text-sm">
                    <li><strong>1. Tunggu Konfirmasi</strong> - Tim kami akan mengonfirmasi pesanan Anda</li>
                    <li><strong>2. Bayar Pesanan</strong> - Lakukan pembayaran sesuai metode yang dipilih</li>
                    <li><strong>3. Proses Pengiriman</strong> - Kami akan mengirimkan paket Anda</li>
                    <li><strong>4. Terima Pesanan</strong> - Produk akan tiba di tangan Anda</li>
                </ol>
            </div>
        </div>
    </div>

    <!-- Actions -->
    <div class="flex gap-4 mb-8">
        <a href="orders.php" class="flex-1 bg-blue-600 text-white font-bold py-3 rounded-lg hover:bg-blue-700 transition text-center">
            <i class="fas fa-history mr-2"></i> Lihat Riwayat Pesanan
        </a>
        <a href="../../products.php" class="flex-1 bg-gray-400 text-white font-bold py-3 rounded-lg hover:bg-gray-500 transition text-center">
            <i class="fas fa-shopping-bag mr-2"></i> Lanjut Belanja
        </a>
    </div>

    <!-- Help Section -->
    <div class="bg-gray-50 p-6 rounded-lg text-center">
        <p class="text-gray-700 mb-4">Punya pertanyaan tentang pesanan Anda?</p>
        <div class="space-y-2">
            <p class="text-sm text-gray-600">
                <i class="fas fa-envelope mr-2"></i>
                <strong>Email:</strong> support@tokohewan.com
            </p>
            <p class="text-sm text-gray-600">
                <i class="fas fa-phone mr-2"></i>
                <strong>Telepon:</strong> +62 812-3456-7890
            </p>
        </div>
    </div>
</div>

<?php include '../../views/layouts/footer.php'; ?>
