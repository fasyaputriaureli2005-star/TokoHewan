<?php
session_start();
include '../../config/database.php';
include '../../config/functions.php';

// Check if user is cashier
checkRole(['Cashier']);

$pageTitle = 'Verifikasi Pesanan Online';
$cashier_id = $_SESSION['user_id'];

// Handle order confirmation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_order'])) {
    $order_id = (int)$_POST['order_id'];
    $status = sanitize($_POST['status']);
    
    // Use prepared statement to prevent SQL injection
    $query = "UPDATE orders SET status = ?, updated_at = NOW() WHERE id = ?";
    $stmt = $conn->prepare($query);
    
    if ($stmt) {
        $stmt->bind_param('si', $status, $order_id);
        
        if ($stmt->execute()) {
            // Log action
            setMessage('Pesanan berhasil diperbarui', 'success');
        } else {
            setMessage('Gagal memperbarui pesanan: ' . $stmt->error, 'error');
        }
        $stmt->close();
    } else {
        setMessage('Gagal mempersiapkan query: ' . $conn->error, 'error');
    }
}

// Get all orders
$query = "SELECT o.id, o.user_id, u.name as customer_name, u.email, u.phone, 
                 o.total_price, o.status, o.created_at, o.shipping_address,
                 COUNT(oi.id) as item_count
          FROM orders o 
          JOIN users u ON o.user_id = u.id 
          LEFT JOIN order_items oi ON o.id = oi.order_id
          GROUP BY o.id
          ORDER BY o.created_at DESC";

$result = $conn->query($query);
$orders = [];
while ($row = $result->fetch_assoc()) {
    $orders[] = $row;
}

// Filter by status
$status_filter = isset($_GET['status']) ? sanitize($_GET['status']) : '';
if ($status_filter) {
    $orders = array_filter($orders, function($order) use ($status_filter) {
        return $order['status'] === $status_filter;
    });
}
?>
<?php include '../layouts/header.php'; ?>

<div class="max-w-7xl mx-auto px-4 py-8">
    <div class="mb-6">
        <h1 class="text-3xl font-bold" style="color: var(--primary-text);">
            <i class="fas fa-check-circle mr-3"></i> Verifikasi Pesanan Online
        </h1>
        <p style="color: var(--tertiary-text);">Konfirmasi dan kelola status pesanan dari pelanggan online</p>
    </div>

    <?php displayMessage(); ?>

    <!-- STATUS FILTER -->
    <div style="background-color: var(--secondary-bg); border: 1px solid var(--border-color);" class="rounded-lg shadow-lg p-6 mb-6">
        <h2 class="text-lg font-bold mb-4" style="color: var(--primary-text);">
            <i class="fas fa-filter mr-2"></i> Filter Status
        </h2>

        <div class="flex flex-wrap gap-2">
            <a href="verify-orders.php" class="px-4 py-2 rounded font-bold <?php echo !$status_filter ? 'bg-blue-500 text-white' : 'bg-gray-300 text-gray-700'; ?> hover:opacity-90 transition">
                <i class="fas fa-list mr-1"></i> Semua (<?php echo count($orders) + (empty($orders) && $status_filter ? count($orders) : 0); ?>)
            </a>
            <a href="verify-orders.php?status=Pending" class="px-4 py-2 rounded font-bold <?php echo $status_filter === 'Pending' ? 'bg-yellow-500 text-white' : 'bg-gray-300 text-gray-700'; ?> hover:opacity-90 transition">
                <i class="fas fa-clock mr-1"></i> Pending
            </a>
            <a href="verify-orders.php?status=Confirmed" class="px-4 py-2 rounded font-bold <?php echo $status_filter === 'Confirmed' ? 'bg-blue-500 text-white' : 'bg-gray-300 text-gray-700'; ?> hover:opacity-90 transition">
                <i class="fas fa-check mr-1"></i> Confirmed
            </a>
            <a href="verify-orders.php?status=Shipped" class="px-4 py-2 rounded font-bold <?php echo $status_filter === 'Shipped' ? 'bg-green-500 text-white' : 'bg-gray-300 text-gray-700'; ?> hover:opacity-90 transition">
                <i class="fas fa-truck mr-1"></i> Shipped
            </a>
            <a href="verify-orders.php?status=Delivered" class="px-4 py-2 rounded font-bold <?php echo $status_filter === 'Delivered' ? 'bg-green-600 text-white' : 'bg-gray-300 text-gray-700'; ?> hover:opacity-90 transition">
                <i class="fas fa-home mr-1"></i> Delivered
            </a>
            <a href="verify-orders.php?status=Cancelled" class="px-4 py-2 rounded font-bold <?php echo $status_filter === 'Cancelled' ? 'bg-red-500 text-white' : 'bg-gray-300 text-gray-700'; ?> hover:opacity-90 transition">
                <i class="fas fa-ban mr-1"></i> Cancelled
            </a>
        </div>
    </div>

    <!-- ORDERS LIST -->
    <div style="background-color: var(--secondary-bg); border: 1px solid var(--border-color);" class="rounded-lg shadow-lg overflow-hidden">
        <?php if (empty($orders)): ?>
            <div class="p-12 text-center">
                <i class="fas fa-inbox text-4xl mb-4" style="color: var(--tertiary-text);"></i>
                <p style="color: var(--tertiary-text);" class="text-lg">Tidak ada pesanan</p>
            </div>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead style="background-color: var(--primary-bg); color: var(--primary-text);">
                        <tr>
                            <th class="px-6 py-3 text-left font-bold">No. Pesanan</th>
                            <th class="px-6 py-3 text-left font-bold">Pelanggan</th>
                            <th class="px-6 py-3 text-left font-bold">Tanggal</th>
                            <th class="px-6 py-3 text-center font-bold">Item</th>
                            <th class="px-6 py-3 text-right font-bold">Total</th>
                            <th class="px-6 py-3 text-center font-bold">Status</th>
                            <th class="px-6 py-3 text-center font-bold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orders as $order): 
                            $status_colors = [
                                'Pending' => 'bg-yellow-100 text-yellow-800',
                                'Confirmed' => 'bg-blue-100 text-blue-800',
                                'Shipped' => 'bg-green-100 text-green-800',
                                'Delivered' => 'bg-green-600 text-white',
                                'Cancelled' => 'bg-red-100 text-red-800'
                            ];
                            $status_class = $status_colors[$order['status']] ?? 'bg-gray-100 text-gray-800';
                        ?>
                        <tr style="border-bottom: 1px solid var(--border-color);" class="hover:bg-opacity-50">
                            <td class="px-6 py-4">
                                <span style="color: var(--primary-text);" class="font-bold">
                                    #<?php echo str_pad($order['id'], 6, '0', STR_PAD_LEFT); ?>
                                </span>
                            </td>
                            <td class="px-6 py-4">
                                <div style="color: var(--primary-text);" class="font-bold">
                                    <?php echo htmlspecialchars($order['customer_name']); ?>
                                </div>
                                <div style="color: var(--tertiary-text);" class="text-xs">
                                    <i class="fas fa-envelope mr-1"></i> <?php echo htmlspecialchars($order['email']); ?>
                                </div>
                                <div style="color: var(--tertiary-text);" class="text-xs">
                                    <i class="fas fa-phone mr-1"></i> <?php echo $order['phone'] ?? 'N/A'; ?>
                                </div>
                            </td>
                            <td class="px-6 py-4" style="color: var(--tertiary-text);">
                                <?php echo formatDate($order['created_at']); ?>
                            </td>
                            <td class="px-6 py-4 text-center" style="color: var(--primary-text); font-bold;">
                                <?php echo $order['item_count']; ?> item
                            </td>
                            <td class="px-6 py-4 text-right" style="color: var(--primary-text); font-bold;">
                                Rp <?php echo number_format($order['total_price'], 0, ',', '.'); ?>
                            </td>
                            <td class="px-6 py-4 text-center">
                                <span class="px-3 py-1 rounded text-xs font-bold <?php echo $status_class; ?>">
                                    <?php echo $order['status']; ?>
                                </span>
                            </td>
                            <td class="px-6 py-4 text-center">
                                <button class="bg-blue-500 text-white px-3 py-1 rounded text-xs font-bold hover:bg-blue-600 transition edit-btn" 
                                        data-order-id="<?php echo $order['id']; ?>" 
                                        data-order-status="<?php echo htmlspecialchars($order['status'], ENT_QUOTES, 'UTF-8'); ?>">
                                    <i class="fas fa-edit mr-1"></i> Lihat / Edit
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- MODAL: Order Details & Status Update -->
<div id="orderModal" class="hidden fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
    <div style="background-color: var(--secondary-bg);" class="rounded-lg p-8 max-w-2xl w-full max-h-96 overflow-y-auto shadow-2xl">
        <div class="flex justify-between items-center mb-4">
            <h2 id="orderNumber" class="text-2xl font-bold" style="color: var(--primary-text);"></h2>
            <button onclick="closeOrderModal()" class="text-2xl leading-none" style="color: var(--tertiary-text);">
                ×
            </button>
        </div>

        <div id="orderDetails" class="mb-6 p-4 rounded" style="background-color: var(--primary-bg);">
            <!-- Order details will be loaded here -->
        </div>

        <form method="POST" class="mb-6">
            <input type="hidden" name="confirm_order" value="1">
            <input type="hidden" id="modalOrderId" name="order_id">

            <label style="color: var(--primary-text);" class="block text-sm font-bold mb-2">Perbarui Status</label>
            <select name="status" id="statusSelect" style="background-color: var(--primary-bg); border: 1px solid var(--border-color); color: var(--primary-text);" class="w-full px-4 py-2 rounded mb-4">
                <option value="Pending">Pending</option>
                <option value="Confirmed">Confirmed</option>
                <option value="Shipped">Shipped</option>
                <option value="Delivered">Delivered</option>
                <option value="Cancelled">Cancelled</option>
            </select>

            <div class="flex gap-3">
                <button type="button" onclick="closeOrderModal()" class="flex-1 bg-gray-500 text-white py-2 rounded hover:bg-gray-600 transition">
                    Tutup
                </button>
                <button type="submit" class="flex-1 bg-green-600 text-white py-2 rounded hover:bg-green-700 transition font-bold">
                    <i class="fas fa-save mr-2"></i> Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function openOrderModal(data) {
    const orderId = data.id;
    const currentStatus = data.status;
    
    document.getElementById('modalOrderId').value = orderId;
    document.getElementById('orderNumber').textContent = '#' + String(orderId).padStart(6, '0');
    document.getElementById('statusSelect').value = currentStatus;

    // Fetch order details
    fetch('../../api/cashier/get-order-details.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({ order_id: orderId })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            displayOrderDetails(data.order, data.items);
            document.getElementById('orderModal').classList.remove('hidden');
        } else {
            alert('Error: ' + (data.message || 'Gagal memuat detail pesanan'));
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Error: Gagal memuat detail pesanan');
    });
}

function displayOrderDetails(order, items) {
    let html = `
        <div class="mb-3">
            <p style="color: var(--tertiary-text);" class="text-sm mb-2"><strong>Pelanggan:</strong> ${order.customer_name}</p>
            <p style="color: var(--tertiary-text);" class="text-sm mb-2"><strong>Email:</strong> ${order.email}</p>
            <p style="color: var(--tertiary-text);" class="text-sm mb-2"><strong>Telepon:</strong> ${order.phone || 'N/A'}</p>
            <p style="color: var(--tertiary-text);" class="text-sm mb-2"><strong>Tanggal:</strong> ${order.created_at}</p>
        </div>

        <div class="mb-3">
            <p style="color: var(--tertiary-text);" class="text-sm font-bold mb-2">Alamat Pengiriman:</p>
            <p style="color: var(--tertiary-text);" class="text-sm">${order.shipping_address || 'N/A'}</p>
        </div>

        <div class="mb-3">
            <p style="color: var(--tertiary-text);" class="text-sm font-bold mb-2">Item Pesanan:</p>
            <ul class="text-sm" style="color: var(--tertiary-text);">
    `;

    items.forEach(item => {
        html += `<li>- ${item.product_name} x${item.quantity} = Rp ${parseInt(item.subtotal).toLocaleString('id-ID')}</li>`;
    });

    html += `
            </ul>
        </div>

        <div class="p-3 rounded" style="background-color: var(--secondary-bg);">
            <p style="color: var(--primary-text);" class="font-bold">Total: Rp ${parseInt(order.total_price).toLocaleString('id-ID')}</p>
            <p style="color: var(--tertiary-text);" class="text-sm">Status: ${order.status}</p>
        </div>
    `;

    document.getElementById('orderDetails').innerHTML = html;
}

function closeOrderModal() {
    document.getElementById('orderModal').classList.add('hidden');
}

// Event listener untuk tombol edit
document.querySelectorAll('.edit-btn').forEach(button => {
    button.addEventListener('click', function() {
        const data = {
            id: parseInt(this.getAttribute('data-order-id')),
            status: this.getAttribute('data-order-status')
        };
        openOrderModal(data);
    });
});

// Close modal on ESC
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeOrderModal();
    }
});
</script>

<?php include '../layouts/footer.php'; ?>
