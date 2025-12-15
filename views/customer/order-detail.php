<?php
session_start();
include '../../config/database.php';
include '../../config/functions.php';

checkRole(['Customer']);

$pageTitle = 'Detail Pesanan';
$order_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($order_id === 0) {
    redirect('orders.php');
}

// Get order
$query = "SELECT * FROM orders WHERE id = $order_id AND user_id = {$_SESSION['user_id']}";
$result = $conn->query($query);

if ($result->num_rows === 0) {
    redirect('orders.php');
}

$order = $result->fetch_assoc();

// Handle cancel order
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_order'])) {
    // Check if order status is Pending
    if ($order['status'] === 'Pending') {
        // Check if created less than 5 minutes ago
        $createdTime = strtotime($order['created_at']);
        $currentTime = time();
        $diffMinutes = ($currentTime - $createdTime) / 60;
        
        if ($diffMinutes <= 5) {
            // Update order status to Cancelled
            $updateQuery = "UPDATE orders SET status = 'Cancelled' WHERE id = $order_id";
            
            if ($conn->query($updateQuery)) {
                // Refund stock - return items to product stock
                $itemsQuery = "SELECT product_id, quantity FROM order_items WHERE order_id = $order_id";
                $itemsRes = $conn->query($itemsQuery);
                
                while ($item = $itemsRes->fetch_assoc()) {
                    $restockQuery = "UPDATE products SET stock = stock + {$item['quantity']} WHERE id = {$item['product_id']}";
                    $conn->query($restockQuery);
                }
                
                setMessage('Pesanan berhasil dibatalkan!', 'success');
                // Refresh order data to show updated status
                $query = "SELECT * FROM orders WHERE id = $order_id AND user_id = {$_SESSION['user_id']}";
                $result = $conn->query($query);
                $order = $result->fetch_assoc();
            } else {
                setMessage('Gagal membatalkan pesanan. Silakan coba lagi.', 'error');
            }
        } else {
            setMessage('Pesanan tidak dapat dibatalkan. Waktu pembatalan hanya 5 menit setelah pemesanan.', 'error');
        }
    } else {
        setMessage('Pesanan dengan status ' . $order['status'] . ' tidak dapat dibatalkan.', 'error');
    }
}

// Get order items
$itemsQuery = "SELECT oi.*, p.name, p.image FROM order_items oi 
               JOIN products p ON oi.product_id = p.id 
               WHERE oi.order_id = $order_id";
$itemsResult = $conn->query($itemsQuery);

// Calculate if cancellation is still available
$createdTime = strtotime($order['created_at']);
$currentTime = time();
$diffSeconds = $currentTime - $createdTime;
$diffMinutes = $diffSeconds / 60;
$canCancel = ($order['status'] === 'Pending' && $diffMinutes <= 5);
$remainingSeconds = max(0, 300 - $diffSeconds); // 5 minutes = 300 seconds
?>
<?php include '../layouts/header.php'; ?>

<div class="max-w-6xl mx-auto px-4 py-8">
    <!-- Back Button -->
    <a href="orders.php" class="text-blue-600 hover:text-blue-800 font-semibold mb-6 inline-block">
        <i class="fas fa-arrow-left mr-2"></i> Kembali ke Riwayat
    </a>

    <!-- Order Header with Modern Status Badge -->
    <div class="bg-white rounded-lg shadow-lg p-8 mb-6 border-t-4 border-blue-600">
        <div class="flex justify-between items-start mb-8 pb-6 border-b">
            <div>
                <p class="text-sm font-semibold text-blue-600 mb-2 uppercase tracking-wide">
                    <i class="fas fa-receipt mr-2"></i> Nomor Pesanan
                </p>
                <h1 class="text-4xl font-bold text-gray-900 mb-3">#<?php echo str_pad($order['id'], 5, '0', STR_PAD_LEFT); ?></h1>
                <div class="flex flex-col gap-2">
                    <p class="text-gray-600 flex items-center">
                        <i class="fas fa-calendar-alt mr-3 text-blue-600"></i>
                        <?php echo formatDate($order['created_at']); ?>
                    </p>
                </div>
            </div>
            <!-- Status Badge -->
            <div class="flex flex-col items-end gap-3">
                <?php 
                    $statusConfig = [
                        'Pending' => ['bg' => 'bg-amber-50', 'border' => 'border-amber-200', 'badge' => 'bg-amber-100 text-amber-800', 'icon' => 'hourglass-half', 'label' => 'Menunggu Konfirmasi'],
                        'Confirmed' => ['bg' => 'bg-blue-50', 'border' => 'border-blue-200', 'badge' => 'bg-blue-100 text-blue-800', 'icon' => 'check-circle', 'label' => 'Terkonfirmasi'],
                        'Shipped' => ['bg' => 'bg-purple-50', 'border' => 'border-purple-200', 'badge' => 'bg-purple-100 text-purple-800', 'icon' => 'truck', 'label' => 'Dalam Pengiriman'],
                        'Delivered' => ['bg' => 'bg-green-50', 'border' => 'border-green-200', 'badge' => 'bg-green-100 text-green-800', 'icon' => 'box-open', 'label' => 'Terkirim'],
                        'Cancelled' => ['bg' => 'bg-red-50', 'border' => 'border-red-200', 'badge' => 'bg-red-100 text-red-800', 'icon' => 'times-circle', 'label' => 'Dibatalkan'],
                    ];
                    $config = $statusConfig[$order['status']] ?? $statusConfig['Pending'];
                ?>
                <span class="px-6 py-3 rounded-full text-sm font-bold <?php echo $config['badge']; ?> inline-flex items-center gap-2 shadow-md">
                    <i class="fas fa-<?php echo $config['icon']; ?>"></i>
                    <span><?php echo $config['label']; ?></span>
                </span>
            </div>
        </div>

        <!-- Modern Order Status Timeline -->
        <div class="mt-8">
            <h3 class="font-bold text-lg text-gray-900 mb-6 uppercase tracking-wide text-sm">
                <i class="fas fa-map-signs mr-2 text-blue-600"></i> Perjalanan Pesanan Anda
            </h3>
            
            <?php if ($order['status'] === 'Cancelled'): ?>
                <!-- Cancelled Status Display -->
                <div class="bg-gradient-to-r from-red-50 to-red-100 border-2 border-red-300 rounded-xl p-6 text-center">
                    <i class="fas fa-times-circle text-5xl text-red-600 mb-3"></i>
                    <p class="text-red-800 font-bold text-lg mb-2">Pesanan Dibatalkan</p>
                    <p class="text-red-700">Stok produk telah dikembalikan. Jika Anda memiliki pertanyaan, hubungi customer service kami.</p>
                </div>
            <?php else: ?>
                <!-- Active Status Timeline -->
                <div class="relative">
                    <div class="flex items-center justify-between">
                        <?php
                        $statuses = ['Pending', 'Confirmed', 'Shipped', 'Delivered'];
                        $statusColors = [
                            'Pending' => ['bg' => 'bg-amber-500', 'light' => 'bg-amber-100'],
                            'Confirmed' => ['bg' => 'bg-blue-500', 'light' => 'bg-blue-100'],
                            'Shipped' => ['bg' => 'bg-purple-500', 'light' => 'bg-purple-100'],
                            'Delivered' => ['bg' => 'bg-green-500', 'light' => 'bg-green-100'],
                        ];
                        
                        $statusIcons = [
                            'Pending' => 'hourglass-half',
                            'Confirmed' => 'check-circle',
                            'Shipped' => 'truck',
                            'Delivered' => 'box-open'
                        ];
                        
                        $statusLabels = [
                            'Pending' => 'Menunggu',
                            'Confirmed' => 'Dikonfirmasi',
                            'Shipped' => 'Dikirim',
                            'Delivered' => 'Diterima'
                        ];
                        
                        $currentStatus = $order['status'];
                        $statusIndex = array_search($currentStatus, $statuses);
                        
                        foreach ($statuses as $index => $status):
                            $isActive = $index <= $statusIndex;
                            $isCurrent = $status === $currentStatus;
                            $colorConfig = $statusColors[$status];
                        ?>
                            <div class="relative flex flex-col items-center flex-1">
                                <!-- Timeline Connector -->
                                <?php if ($index > 0): ?>
                                    <div class="absolute left-0 top-6 w-full h-1" style="margin-left: -50%; margin-right: 50%;">
                                        <div class="w-full h-full <?php echo $isActive ? 'bg-gradient-to-r from-blue-500 to-blue-600' : 'bg-gray-300'; ?> rounded-full"></div>
                                    </div>
                                <?php endif; ?>
                                
                                <!-- Status Circle -->
                                <div class="relative z-10 mb-4">
                                    <div class="<?php echo $isCurrent ? 'animate-pulse' : ''; ?>">
                                        <div class="w-16 h-16 rounded-full <?php echo $isActive ? $colorConfig['bg'] : 'bg-gray-300'; ?> text-white flex items-center justify-center shadow-lg relative group cursor-pointer transition-transform hover:scale-110">
                                            <i class="fas fa-<?php echo $statusIcons[$status]; ?> text-2xl"></i>
                                            <?php if ($isCurrent): ?>
                                                <div class="absolute inset-0 rounded-full border-4 border-transparent border-t-white border-r-white animate-spin" style="border-radius: 50%;"></div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Status Label -->
                                <div class="text-center">
                                    <p class="font-bold text-sm <?php echo $isActive ? 'text-gray-900' : 'text-gray-500'; ?> mb-1">
                                        <?php echo $statusLabels[$status]; ?>
                                    </p>
                                    <p class="text-xs <?php echo $isActive ? 'text-blue-600' : 'text-gray-400'; ?>">
                                        <?php echo $status; ?>
                                    </p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Cancel Order Section -->
    <?php if ($canCancel): ?>
    <div class="bg-yellow-50 border border-yellow-200 rounded-lg shadow p-6 mb-6">
        <div class="flex items-center justify-between">
            <div>
                <h3 class="font-bold text-lg text-yellow-900 mb-2">
                    <i class="fas fa-exclamation-triangle mr-2"></i> Batalkan Pesanan
                </h3>
                <p class="text-yellow-800 mb-4">
                    Anda dapat membatalkan pesanan ini dengan mengklik tombol di samping.
                </p>
            </div>
            <form method="POST" class="flex-shrink-0">
                <button type="submit" name="cancel_order" class="bg-red-600 text-white px-6 py-3 rounded-lg hover:bg-red-700 transition font-semibold"
                        onclick="return confirm('Apakah Anda yakin ingin membatalkan pesanan ini?')">
                    <i class="fas fa-times mr-2"></i> Batalkan Pesanan
                </button>
            </form>
        </div>
    </div>
    <?php elseif ($order['status'] === 'Cancelled'): ?>
    <div class="bg-gray-50 border border-gray-200 rounded-lg shadow p-6 mb-6">
        <p class="text-gray-800 font-semibold">
            <i class="fas fa-check-circle mr-2"></i> Pesanan ini telah dibatalkan. Stok produk telah dikembalikan.
        </p>
    </div>
    <?php endif; ?>

    <!-- Shipping Information & Additional Details (2 Column Layout) -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
        <!-- Left: Shipping Information -->
        <div class="bg-white rounded-lg shadow-lg p-6 border-t-4 border-green-600">
            <h3 class="font-bold text-lg text-gray-900 mb-4 flex items-center">
                <i class="fas fa-shipping-fast mr-2 text-green-600"></i> Pengiriman
            </h3>
            
            <!-- Shipping Address -->
            <div class="p-4 bg-green-50 rounded-lg border-2 border-green-200 mb-4">
                <p class="text-xs font-bold text-gray-600 uppercase tracking-wide mb-2">Alamat Tujuan</p>
                <p class="text-sm text-gray-900 font-medium leading-relaxed">
                    <?php echo htmlspecialchars($order['shipping_address']); ?>
                </p>
            </div>

            <!-- Shipping Status -->
            <div class="p-4 bg-blue-50 rounded-lg border-2 border-blue-200">
                <p class="text-xs font-bold text-gray-600 uppercase tracking-wide mb-2">Status</p>
                <?php 
                $shippingStatus = [
                    'Pending' => ['label' => 'Belum Dikirim', 'color' => 'text-amber-600'],
                    'Confirmed' => ['label' => 'Sedang Dipersiapkan', 'color' => 'text-blue-600'],
                    'Shipped' => ['label' => 'Dalam Perjalanan', 'color' => 'text-purple-600'],
                    'Delivered' => ['label' => 'Sudah Diterima', 'color' => 'text-green-600'],
                    'Cancelled' => ['label' => 'Pesanan Dibatalkan', 'color' => 'text-red-600']
                ];
                $shipStatus = $shippingStatus[$order['status']] ?? $shippingStatus['Pending'];
                ?>
                <p class="text-gray-900 font-bold text-base <?php echo $shipStatus['color']; ?>">
                    <?php echo $shipStatus['label']; ?>
                </p>
            </div>
        </div>

        <!-- Right: Order Details -->
        <div class="bg-white rounded-lg shadow-lg p-6 border-t-4 border-purple-600">
            <h3 class="font-bold text-lg text-gray-900 mb-4 flex items-center">
                <i class="fas fa-info-circle mr-2 text-purple-600"></i> Detail Pesanan
            </h3>
            
            <div class="space-y-3 text-sm">
                <!-- Payment Method -->
                <div class="p-3 bg-gray-50 rounded-lg">
                    <p class="text-xs font-bold text-gray-600 uppercase tracking-wide mb-1">Metode Pembayaran</p>
                    <p class="font-semibold text-gray-900"><?php echo htmlspecialchars($order['payment_method']); ?></p>
                </div>

                <!-- Order Date -->
                <div class="p-3 bg-gray-50 rounded-lg">
                    <p class="text-xs font-bold text-gray-600 uppercase tracking-wide mb-1">Tanggal Pemesanan</p>
                    <p class="font-semibold text-gray-900"><?php echo formatDate($order['created_at']); ?></p>
                </div>

                <!-- Order Notes -->
                <?php if (!empty($order['notes'])): ?>
                    <div class="p-3 bg-blue-50 rounded-lg border border-blue-200">
                        <p class="text-xs font-bold text-gray-600 uppercase tracking-wide mb-1">Catatan</p>
                        <p class="text-sm text-gray-800">
                            <?php echo htmlspecialchars($order['notes']); ?>
                        </p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Order Items & Price Breakdown (2 Column Layout) -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
        <!-- Left Column: Order Items -->
        <div class="lg:col-span-2 bg-white rounded-lg shadow-lg p-6 border-t-4 border-indigo-600">
            <h3 class="font-bold text-xl text-gray-900 mb-4 flex items-center">
                <i class="fas fa-box-open mr-3 text-indigo-600"></i> Item Pesanan
            </h3>
            
            <!-- Items List -->
            <div class="space-y-3">
                <?php 
                $totalSubtotal = 0;
                $itemsResult->data_seek(0);
                while ($item = $itemsResult->fetch_assoc()): 
                    $totalSubtotal += $item['subtotal'];
                ?>
                    <div class="p-4 bg-gray-50 rounded-lg hover:bg-indigo-50 transition border border-gray-200">
                        <div class="flex gap-3 items-start">
                            <!-- Product Image -->
                            <div class="w-16 h-16 bg-gray-100 rounded-lg flex items-center justify-center flex-shrink-0 overflow-hidden">
                                <?php if ($item['image'] && file_exists('../../assets/images/products/' . $item['image'])): ?>
                                    <img src="../../assets/images/products/<?php echo $item['image']; ?>" class="w-full h-full object-cover" alt="<?php echo $item['name']; ?>">
                                <?php else: ?>
                                    <i class="fas fa-image text-lg text-gray-400"></i>
                                <?php endif; ?>
                            </div>
                            
                            <!-- Product Info -->
                            <div class="flex-1 min-w-0">
                                <p class="font-semibold text-gray-900 text-sm"><?php echo htmlspecialchars($item['name']); ?></p>
                                <div class="flex items-center gap-2 mt-2">
                                    <span class="bg-blue-100 text-blue-700 px-2 py-1 rounded text-xs font-semibold">
                                        <?php echo $item['quantity']; ?> pcs
                                    </span>
                                    <span class="text-xs text-gray-600">
                                        @ <?php echo formatCurrency($item['price']); ?>
                                    </span>
                                </div>
                            </div>
                            
                            <!-- Subtotal -->
                            <div class="text-right flex-shrink-0">
                                <p class="font-bold text-indigo-600">
                                    <?php echo formatCurrency($item['subtotal']); ?>
                                </p>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        </div>

        <!-- Right Column: Price Breakdown -->
        <div class="bg-white rounded-lg shadow-lg p-6 border-t-4 border-blue-600 h-fit sticky top-4">
            <h3 class="font-bold text-lg text-gray-900 mb-4 flex items-center">
                <i class="fas fa-receipt mr-2 text-blue-600"></i> Ringkasan
            </h3>
            
            <div class="space-y-3 text-sm">
                <!-- Subtotal -->
                <div class="flex justify-between items-center py-2 px-3 bg-gray-50 rounded">
                    <span class="text-gray-700">Subtotal</span>
                    <span class="font-semibold text-gray-900">
                        <?php echo formatCurrency($totalSubtotal); ?>
                    </span>
                </div>

                <!-- Shipping Cost -->
                <div class="flex justify-between items-center py-2 px-3 bg-blue-50 rounded border border-blue-200">
                    <span class="text-gray-700">Ongkir</span>
                    <span class="text-blue-600 font-bold">GRATIS</span>
                </div>

                <!-- Discount -->
                <div class="flex justify-between items-center py-2 px-3 bg-green-50 rounded border border-green-200">
                    <span class="text-gray-700">Diskon</span>
                    <span class="text-green-600 font-semibold">Rp 0</span>
                </div>

                <!-- Divider -->
                <div class="border-t border-gray-300 my-2"></div>

                <!-- Grand Total -->
                <div class="flex justify-between items-center py-3 px-3 bg-gradient-to-r from-indigo-600 to-blue-600 text-white rounded-lg font-bold">
                    <span>Total</span>
                    <span class="text-xl">
                        <?php echo formatCurrency($order['total_price']); ?>
                    </span>
                </div>

                <!-- Payment Status -->
                <div class="py-2 px-3 bg-gray-50 rounded border border-gray-200">
                    <p class="text-xs text-gray-600 mb-1">Status</p>
                    <p class="text-xs font-bold">
                        <?php 
                        $paymentStatus = [
                            'Pending' => 'Menunggu',
                            'Confirmed' => 'Terkonfirmasi',
                            'Shipped' => 'Terkonfirmasi',
                            'Delivered' => 'Terkonfirmasi',
                            'Cancelled' => 'Dibatalkan'
                        ];
                        echo $paymentStatus[$order['status']] ?? 'Menunggu';
                        ?>
                    </p>
                </div>
            </div>
        </div>
    </div>

    <!-- Actions -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <a href="orders.php" class="text-center bg-blue-600 text-white font-bold py-3 rounded-lg hover:bg-blue-700 transition flex items-center justify-center gap-2">
            <i class="fas fa-arrow-left"></i> Kembali ke Riwayat
        </a>
        <?php if ($order['status'] !== 'Cancelled'): ?>
            <a href="../../products.php" class="text-center bg-indigo-600 text-white font-bold py-3 rounded-lg hover:bg-indigo-700 transition flex items-center justify-center gap-2">
                <i class="fas fa-shopping-bag"></i> Lanjut Belanja
            </a>
        <?php else: ?>
            <div class="text-center bg-gray-100 text-gray-600 font-bold py-3 rounded-lg flex items-center justify-center gap-2">
                <i class="fas fa-ban"></i> Pesanan Dibatalkan
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include '../layouts/footer.php'; ?>
