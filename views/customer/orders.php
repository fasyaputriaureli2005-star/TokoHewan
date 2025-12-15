<?php
session_start();
include '../../config/database.php';
include '../../config/functions.php';

checkRole(['Customer']);

$pageTitle = 'Riwayat Pesanan';
$user_id = $_SESSION['user_id'];

// Get all orders
$query = "SELECT * FROM orders WHERE user_id = $user_id ORDER BY created_at DESC";
$result = $conn->query($query);
?>
<?php include '../layouts/header.php'; ?>

<div class="max-w-7xl mx-auto px-4 py-8">
    <!-- Page Header -->
    <div class="mb-8">
        <h1 class="text-4xl font-bold text-gray-900">Riwayat Pesanan</h1>
        <p class="text-gray-600">Lihat semua pesanan Anda</p>
    </div>

    <?php displayMessage(); ?>

    <?php if ($result->num_rows > 0): ?>
        <div class="space-y-4">
            <?php while ($order = $result->fetch_assoc()): ?>
                <div class="bg-white rounded-lg shadow hover:shadow-lg transition overflow-hidden">
                    <div class="p-6">
                        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                            <!-- Order Info -->
                            <div class="flex-1">
                                <h3 class="text-lg font-bold text-gray-900 mb-2">
                                    Pesanan #<?php echo $order['id']; ?>
                                </h3>
                                <p class="text-sm text-gray-600 mb-3">
                                    <i class="fas fa-calendar mr-2"></i>
                                    <?php echo formatDate($order['created_at']); ?>
                                </p>
                                <div class="flex flex-wrap gap-2">
                                    <span class="text-sm px-3 py-1 bg-gray-100 text-gray-800 rounded-full">
                                        <i class="fas fa-credit-card mr-1"></i> <?php echo htmlspecialchars($order['payment_method']); ?>
                                    </span>
                                    <?php if (!empty($order['notes'])): ?>
                                        <span class="text-sm px-3 py-1 bg-blue-100 text-blue-800 rounded-full">
                                            <i class="fas fa-sticky-note mr-1"></i> Ada catatan
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <!-- Total & Status -->
                            <div class="flex-shrink-0 text-right">
                                <p class="text-2xl font-bold text-blue-600 mb-3">
                                    <?php echo formatCurrency($order['total_price']); ?>
                                </p>
                                <div class="flex gap-2 items-center justify-end mb-3">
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
                                </div>
                                <a href="order-detail.php?id=<?php echo $order['id']; ?>" class="inline-block text-blue-600 hover:text-blue-800 font-semibold text-sm">
                                    Lihat Detail <i class="fas fa-arrow-right ml-1"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>

    <?php else: ?>
        <!-- No Orders -->
        <div class="bg-white rounded-lg shadow p-12 text-center">
            <i class="fas fa-inbox text-8xl text-gray-300 mb-6"></i>
            <h2 class="text-3xl font-bold text-gray-900 mb-3">Belum Ada Pesanan</h2>
            <p class="text-gray-600 mb-8">Anda belum melakukan pemesanan apapun</p>
            <a href="../../products.php" class="inline-block bg-blue-600 text-white px-8 py-3 rounded-lg font-bold hover:bg-blue-700 transition">
                <i class="fas fa-shopping-bag mr-2"></i> Mulai Belanja
            </a>
        </div>
    <?php endif; ?>
</div>

<?php include '../../views/layouts/footer.php'; ?>
