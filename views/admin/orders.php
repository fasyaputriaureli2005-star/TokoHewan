<?php
session_start();
include '../../config/database.php';
include '../../config/functions.php';

checkRole(['Admin']);

$pageTitle = 'Kelola Pesanan';

// Get filter
$status_filter = isset($_GET['status']) ? sanitize($_GET['status']) : '';

// Get orders
$query = "SELECT o.*, u.name, u.email, u.phone, u.address, u.city FROM orders o 
          JOIN users u ON o.user_id = u.id";

if (!empty($status_filter)) {
    $status_filter = $conn->real_escape_string($status_filter);
    $query .= " WHERE o.status = '$status_filter'";
}

$query .= " ORDER BY o.created_at DESC";
$result = $conn->query($query);

if (!$result) {
    die("Error loading orders: " . $conn->error);
}

// Get detailed order info if viewing specific order
$order_detail = null;
if (isset($_GET['id'])) {
    $order_id = intval($_GET['id']);
    $detailQuery = "SELECT o.*, u.name, u.email, u.phone, u.address, u.city FROM orders o 
                    JOIN users u ON o.user_id = u.id WHERE o.id = $order_id";
    $detailResult = $conn->query($detailQuery);
    if (!$detailResult) {
        die("Error loading order details: " . $conn->error);
    }
    if ($detailResult->num_rows > 0) {
        $order_detail = $detailResult->fetch_assoc();
    }
}

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $order_id = intval($_POST['order_id']);
    $new_status = $conn->real_escape_string(sanitize($_POST['status']));
    
    $allowedStatus = ['Pending', 'Confirmed', 'Shipped', 'Delivered', 'Cancelled'];
    if (in_array($new_status, $allowedStatus)) {
        $query = "UPDATE orders SET status = '$new_status' WHERE id = $order_id";
        if ($conn->query($query)) {
            setMessage('Status pesanan berhasil diperbarui!', 'success');
            header('Refresh: 1');
        } else {
            setMessage('Gagal memperbarui status: ' . $conn->error, 'error');
        }
    }
}
?>
<?php include '../../views/layouts/header.php'; ?>

<div class="max-w-7xl mx-auto px-4 py-8">
    <!-- Page Header -->
    <div class="mb-8">
        <h1 class="text-4xl font-bold text-gray-900">Kelola Pesanan</h1>
        <p class="text-gray-600">Lihat dan kelola semua pesanan pelanggan</p>
    </div>

    <?php displayMessage(); ?>

    <?php if ($order_detail): ?>
        <!-- Order Detail View -->
        <div class="bg-white rounded-lg shadow p-8 mb-6">
            <a href="orders.php" class="text-blue-600 hover:text-blue-800 font-semibold mb-6 inline-block">
                <i class="fas fa-arrow-left mr-2"></i> Kembali
            </a>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                <!-- Left Column: Order Info -->
                <div class="lg:col-span-2">
                    <!-- Order Header -->
                    <div class="border-b pb-6 mb-6">
                        <div class="flex justify-between items-start mb-4">
                            <div>
                                <h2 class="text-3xl font-bold text-gray-900 mb-2">Pesanan #<?php echo $order_detail['id']; ?></h2>
                                <p class="text-gray-600"><?php echo formatDate($order_detail['created_at']); ?></p>
                            </div>
                            <span class="px-4 py-2 rounded-full text-sm font-semibold 
                                <?php 
                                    $statusClass = [
                                        'Pending' => 'bg-yellow-100 text-yellow-800',
                                        'Confirmed' => 'bg-blue-100 text-blue-800',
                                        'Shipped' => 'bg-purple-100 text-purple-800',
                                        'Delivered' => 'bg-green-100 text-green-800',
                                        'Cancelled' => 'bg-red-100 text-red-800',
                                    ];
                                    echo $statusClass[$order_detail['status']] ?? 'bg-gray-100 text-gray-800';
                                ?>">
                                <?php echo $order_detail['status']; ?>
                            </span>
                        </div>
                    </div>

                    <!-- Customer Info -->
                    <div class="mb-8">
                        <h3 class="text-lg font-bold text-gray-900 mb-4">Informasi Pelanggan</h3>
                        <div class="bg-gray-50 p-4 rounded-lg space-y-3">
                            <div>
                                <p class="text-sm text-gray-600">Nama</p>
                                <p class="font-semibold"><?php echo htmlspecialchars($order_detail['name']); ?></p>
                            </div>
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <p class="text-sm text-gray-600">Email</p>
                                    <p class="font-semibold"><?php echo htmlspecialchars($order_detail['email']); ?></p>
                                </div>
                                <div>
                                    <p class="text-sm text-gray-600">Telepon</p>
                                    <p class="font-semibold"><?php echo htmlspecialchars($order_detail['phone']); ?></p>
                                </div>
                            </div>
                            <div>
                                <p class="text-sm text-gray-600">Alamat Pengiriman</p>
                                <p class="font-semibold">
                                    <?php echo htmlspecialchars($order_detail['shipping_address'] ?? $order_detail['address']); ?>, 
                                    <?php echo htmlspecialchars($order_detail['city'] ?? ''); ?>
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Order Items -->
                    <div class="mb-8">
                        <h3 class="text-lg font-bold text-gray-900 mb-4">Item Pesanan</h3>
                        <div class="border rounded-lg overflow-hidden">
                            <?php
                            $itemsQuery = "SELECT oi.*, p.name FROM order_items oi 
                                          JOIN products p ON oi.product_id = p.id 
                                          WHERE oi.order_id = {$order_detail['id']}";
                            $itemsResult = $conn->query($itemsQuery);
                            if (!$itemsResult) {
                                die("Error loading order items: " . $conn->error);
                            }
                            ?>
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
                                        <tr class="hover:bg-gray-50">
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
                </div>

                <!-- Right Column: Actions -->
                <div>
                    <!-- Status Update -->
                    <div class="bg-gray-50 p-6 rounded-lg mb-6">
                        <h3 class="font-bold text-lg mb-4">Perbarui Status</h3>
                        <form method="POST" class="space-y-4">
                            <input type="hidden" name="order_id" value="<?php echo $order_detail['id']; ?>">
                            <select name="status" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent outline-none">
                                <?php
                                $statuses = ['Pending', 'Confirmed', 'Shipped', 'Delivered', 'Cancelled'];
                                foreach ($statuses as $s):
                                ?>
                                    <option value="<?php echo $s; ?>" <?php echo $order_detail['status'] === $s ? 'selected' : ''; ?>>
                                        <?php echo $s; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" name="update_status" class="w-full bg-blue-600 text-white font-bold py-2 rounded-lg hover:bg-blue-700 transition">
                                <i class="fas fa-save mr-2"></i> Simpan Status
                            </button>
                        </form>
                    </div>

                    <!-- Total -->
                    <div class="bg-blue-50 p-6 rounded-lg border-2 border-blue-200">
                        <p class="text-gray-600 text-sm mb-2">Total Pesanan</p>
                        <p class="text-4xl font-bold text-blue-600 mb-4"><?php echo formatCurrency($order_detail['total_price']); ?></p>
                        <a href="orders.php" class="block text-center bg-blue-600 text-white font-bold py-2 rounded-lg hover:bg-blue-700 transition">
                            Kembali
                        </a>
                    </div>
                </div>
            </div>
        </div>

    <?php else: ?>
        <!-- Orders List View -->
        
        <!-- Filter -->
        <div class="mb-6 flex gap-2">
            <a href="orders.php" class="px-4 py-2 rounded-lg font-semibold <?php echo empty($status_filter) ? 'bg-blue-600 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300'; ?>">
                Semua
            </a>
            <?php
            $statuses = ['Pending', 'Confirmed', 'Shipped', 'Delivered', 'Cancelled'];
            foreach ($statuses as $s):
            ?>
                <a href="?status=<?php echo $s; ?>" class="px-4 py-2 rounded-lg font-semibold <?php echo $status_filter === $s ? 'bg-blue-600 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300'; ?>">
                    <?php echo $s; ?>
                </a>
            <?php endforeach; ?>
        </div>

        <!-- Orders Table -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <?php if ($result->num_rows > 0): ?>
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gray-50 border-b">
                            <tr>
                                <th class="px-6 py-4 text-left text-sm font-semibold text-gray-700">ID Pesanan</th>
                                <th class="px-6 py-4 text-left text-sm font-semibold text-gray-700">Pelanggan</th>
                                <th class="px-6 py-4 text-left text-sm font-semibold text-gray-700">Total</th>
                                <th class="px-6 py-4 text-left text-sm font-semibold text-gray-700">Status</th>
                                <th class="px-6 py-4 text-left text-sm font-semibold text-gray-700">Tanggal</th>
                                <th class="px-6 py-4 text-left text-sm font-semibold text-gray-700">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <?php while ($order = $result->fetch_assoc()): ?>
                                <tr class="hover:bg-gray-50">
                                    <td class="px-6 py-4 font-semibold">#<?php echo $order['id']; ?></td>
                                    <td class="px-6 py-4">
                                        <div>
                                            <p class="font-semibold"><?php echo htmlspecialchars($order['name']); ?></p>
                                            <p class="text-sm text-gray-500"><?php echo htmlspecialchars($order['email']); ?></p>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 font-bold text-blue-600"><?php echo formatCurrency($order['total_price']); ?></td>
                                    <td class="px-6 py-4">
                                        <span class="px-3 py-1 rounded-full text-sm font-semibold 
                                            <?php 
                                                $statusClass = [
                                                    'Pending' => 'bg-yellow-100 text-yellow-800',
                                                    'Confirmed' => 'bg-blue-100 text-blue-800',
                                                    'Shipped' => 'bg-purple-100 text-purple-800',
                                                    'Delivered' => 'bg-green-100 text-green-800',
                                                    'Cancelled' => 'bg-red-100 text-red-800',
                                                ];
                                                echo $statusClass[$order['status']] ?? 'bg-gray-100 text-gray-800';
                                            ?>">
                                            <?php echo $order['status']; ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-gray-600"><?php echo formatDate($order['created_at']); ?></td>
                                    <td class="px-6 py-4">
                                        <a href="?id=<?php echo $order['id']; ?>" class="text-blue-600 hover:text-blue-800 font-semibold">
                                            <i class="fas fa-eye mr-1"></i> Lihat
                                        </a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="p-12 text-center">
                    <i class="fas fa-inbox text-6xl text-gray-300 mb-4"></i>
                    <h2 class="text-2xl font-bold text-gray-800 mb-2">Belum Ada Pesanan</h2>
                    <p class="text-gray-600">Tidak ada pesanan dengan status ini</p>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<?php include '../../views/layouts/footer.php'; ?>
