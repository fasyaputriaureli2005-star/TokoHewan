<?php
session_start();
include '../../config/database.php';
include '../../config/functions.php';

// Check if user is cashier
checkRole(['Cashier']);

$pageTitle = 'Manajemen Stok';
$cashier_id = $_SESSION['user_id'];

// Handle return/refund
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['process_return'])) {
    $product_id = (int)$_POST['product_id'];
    $quantity = (int)$_POST['quantity'];
    $reason = sanitize($_POST['reason']);
    
    $query = "UPDATE products SET stock = stock + $quantity WHERE id = '$product_id'";
    
    if ($conn->query($query)) {
        // Log action
        $reason_escaped = escape($reason, $conn);
        setMessage('Pengembalian stok berhasil diproses', 'success');
    } else {
        setMessage('Gagal memproses pengembalian stok', 'error');
    }
}

// Get all products with stock info
$query = "SELECT id, name, price, stock, category, image FROM products ORDER BY name ASC";
$result = $conn->query($query);
$products = [];
while ($row = $result->fetch_assoc()) {
    $products[] = $row;
}

// Get low stock products
$low_stock = getLowStockProducts($conn, 10);
?>
<?php include '../layouts/header.php'; ?>

<div class="max-w-7xl mx-auto px-4 py-8">
    <div class="mb-6">
        <h1 class="text-3xl font-bold" style="color: var(--primary-text);">
            <i class="fas fa-boxes mr-3"></i> Manajemen Stok & Return Barang
        </h1>
        <p style="color: var(--tertiary-text);">Lihat status stok dan proses pengembalian barang</p>
    </div>

    <?php displayMessage(); ?>

    <!-- STATS CARDS -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
        <div style="background-color: var(--secondary-bg); border: 1px solid var(--border-color); border-left: 4px solid #4CAF50;" class="rounded-lg shadow-lg p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p style="color: var(--tertiary-text);" class="text-sm font-bold mb-2">TOTAL PRODUK</p>
                    <p class="text-3xl font-bold text-green-600"><?php echo count($products); ?></p>
                </div>
                <i class="fas fa-cube text-3xl text-green-600 opacity-30"></i>
            </div>
        </div>

        <div style="background-color: var(--secondary-bg); border: 1px solid var(--border-color); border-left: 4px solid #f44336;" class="rounded-lg shadow-lg p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p style="color: var(--tertiary-text);" class="text-sm font-bold mb-2">STOK RENDAH</p>
                    <p class="text-3xl font-bold text-red-600"><?php echo count($low_stock); ?></p>
                </div>
                <i class="fas fa-exclamation-triangle text-3xl text-red-600 opacity-30"></i>
            </div>
        </div>

        <div style="background-color: var(--secondary-bg); border: 1px solid var(--border-color); border-left: 4px solid #2196F3;" class="rounded-lg shadow-lg p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p style="color: var(--tertiary-text);" class="text-sm font-bold mb-2">TOTAL NILAI STOK</p>
                    <p class="text-2xl font-bold text-blue-600">
                        Rp <?php echo number_format(array_sum(array_map(fn($p) => $p['price'] * $p['stock'], $products)), 0, ',', '.'); ?>
                    </p>
                </div>
                <i class="fas fa-coins text-3xl text-blue-600 opacity-30"></i>
            </div>
        </div>
    </div>

    <!-- MAIN CONTENT -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- LEFT: RETURN FORM -->
        <div class="lg:col-span-1">
            <div style="background-color: var(--secondary-bg); border: 1px solid var(--border-color);" class="rounded-lg shadow-lg p-6 sticky top-20">
                <h2 class="text-lg font-bold mb-4" style="color: var(--primary-text);">
                    <i class="fas fa-undo mr-2"></i> Pengembalian Barang
                </h2>

                <form method="POST">
                    <input type="hidden" name="process_return" value="1">

                    <label style="color: var(--primary-text);" class="block text-sm font-bold mb-2">Pilih Produk</label>
                    <select name="product_id" id="returnProductId" style="background-color: var(--primary-bg); border: 1px solid var(--border-color); color: var(--primary-text);" class="w-full px-4 py-2 rounded mb-4" required>
                        <option value="">-- Pilih Produk --</option>
                        <?php foreach ($products as $product): ?>
                        <option value="<?php echo $product['id']; ?>" data-stock="<?php echo $product['stock']; ?>">
                            <?php echo htmlspecialchars($product['name']); ?> (Stok: <?php echo $product['stock']; ?>)
                        </option>
                        <?php endforeach; ?>
                    </select>

                    <label style="color: var(--primary-text);" class="block text-sm font-bold mb-2">Jumlah Pengembalian</label>
                    <input type="number" name="quantity" id="returnQuantity" min="1" placeholder="0" 
                           style="background-color: var(--primary-bg); border: 1px solid var(--border-color); color: var(--primary-text);"
                           class="w-full px-4 py-2 rounded mb-4" required>
                    <small style="color: var(--tertiary-text);" id="maxQuantityWarning" class="block mb-4"></small>

                    <label style="color: var(--primary-text);" class="block text-sm font-bold mb-2">Alasan Pengembalian</label>
                    <select name="reason" style="background-color: var(--primary-bg); border: 1px solid var(--border-color); color: var(--primary-text);" class="w-full px-4 py-2 rounded mb-4" required>
                        <option value="">-- Pilih Alasan --</option>
                        <option value="Rusak">Rusak / Defect</option>
                        <option value="Kadaluarsa">Kadaluarsa</option>
                        <option value="Kesalahan Pemesanan">Kesalahan Pemesanan</option>
                        <option value="Pelanggan Menolak">Pelanggan Menolak</option>
                        <option value="Stok Lama">Stok Lama</option>
                        <option value="Lainnya">Lainnya</option>
                    </select>

                    <button type="submit" class="w-full bg-orange-600 text-white py-3 rounded font-bold hover:bg-orange-700 transition">
                        <i class="fas fa-check mr-2"></i> Proses Pengembalian
                    </button>
                </form>
            </div>
        </div>

        <!-- RIGHT: STOCK LIST -->
        <div class="lg:col-span-2">
            <!-- SEARCH & FILTER -->
            <div style="background-color: var(--secondary-bg); border: 1px solid var(--border-color);" class="rounded-lg shadow-lg p-6 mb-6">
                <h2 class="text-lg font-bold mb-4" style="color: var(--primary-text);">
                    <i class="fas fa-search mr-2"></i> Cari Produk
                </h2>

                <div class="mb-4">
                    <input type="text" id="stockSearch" placeholder="Cari nama produk atau kategori..." 
                           style="background-color: var(--primary-bg); border: 1px solid var(--border-color); color: var(--primary-text);"
                           class="w-full px-4 py-2 rounded">
                </div>

                <div class="flex gap-2">
                    <button class="filter-btn px-4 py-2 rounded font-bold active" data-filter="all" style="background-color: var(--primary-accent); color: white;">
                        <i class="fas fa-list mr-1"></i> Semua
                    </button>
                    <button class="filter-btn px-4 py-2 rounded font-bold" data-filter="low" style="background-color: var(--primary-bg); color: var(--primary-text); border: 1px solid var(--border-color);">
                        <i class="fas fa-exclamation-triangle mr-1"></i> Stok Rendah
                    </button>
                    <button class="filter-btn px-4 py-2 rounded font-bold" data-filter="empty" style="background-color: var(--primary-bg); color: var(--primary-text); border: 1px solid var(--border-color);">
                        <i class="fas fa-ban mr-1"></i> Habis
                    </button>
                </div>
            </div>

            <!-- STOCK TABLE -->
            <div style="background-color: var(--secondary-bg); border: 1px solid var(--border-color);" class="rounded-lg shadow-lg overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm" id="stockTable">
                        <thead style="background-color: var(--primary-bg); color: var(--primary-text);">
                            <tr>
                                <th class="px-6 py-3 text-left font-bold">Produk</th>
                                <th class="px-6 py-3 text-left font-bold">Kategori</th>
                                <th class="px-6 py-3 text-center font-bold">Stok</th>
                                <th class="px-6 py-3 text-right font-bold">Harga</th>
                                <th class="px-6 py-3 text-center font-bold">Nilai Stok</th>
                                <th class="px-6 py-3 text-center font-bold">Status</th>
                            </tr>
                        </thead>
                        <tbody id="stockTableBody">
                            <?php foreach ($products as $product): 
                                $status = getStockStatus($product['stock']);
                                $value = $product['price'] * $product['stock'];
                            ?>
                            <tr class="stock-row border-b" style="border-color: var(--border-color);" data-name="<?php echo strtolower($product['name']); ?>" data-category="<?php echo strtolower($product['category']); ?>" data-stock="<?php echo $product['stock']; ?>">
                                <td class="px-6 py-4" style="color: var(--primary-text); font-bold;">
                                    <?php echo htmlspecialchars($product['name']); ?>
                                </td>
                                <td class="px-6 py-4" style="color: var(--tertiary-text);">
                                    <span class="px-3 py-1 rounded text-xs" style="background-color: var(--primary-bg);">
                                        <?php echo $product['category']; ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-center">
                                    <span class="px-3 py-1 rounded font-bold" style="<?php echo $product['stock'] === 0 ? 'background-color: #f44336; color: white;' : 'background-color: var(--primary-bg); color: var(--primary-text);'; ?>">
                                        <?php echo $product['stock']; ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-right" style="color: var(--primary-text);">
                                    Rp <?php echo number_format($product['price'], 0, ',', '.'); ?>
                                </td>
                                <td class="px-6 py-4 text-center font-bold" style="color: var(--primary-text);">
                                    Rp <?php echo number_format($value, 0, ',', '.'); ?>
                                </td>
                                <td class="px-6 py-4 text-center">
                                    <span class="px-3 py-1 rounded text-xs font-bold <?php echo $status['badge']; ?> <?php echo $status['color']; ?>">
                                        <?php echo $status['status']; ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Update max quantity warning
document.getElementById('returnProductId')?.addEventListener('change', function() {
    const maxQty = this.options[this.selectedIndex]?.dataset.stock || 0;
    document.getElementById('maxQuantityWarning').textContent = `Jumlah maksimal: ${maxQty}`;
    document.getElementById('returnQuantity').max = maxQty;
    document.getElementById('returnQuantity').value = '';
});

// Search and filter
document.getElementById('stockSearch')?.addEventListener('input', filterTable);

document.querySelectorAll('.filter-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        document.querySelectorAll('.filter-btn').forEach(b => {
            b.style.backgroundColor = 'var(--primary-bg)';
            b.style.color = 'var(--primary-text)';
            b.style.border = '1px solid var(--border-color)';
        });
        this.style.backgroundColor = 'var(--primary-accent)';
        this.style.color = 'white';
        this.style.border = 'none';
        
        filterTable();
    });
});

function filterTable() {
    const searchValue = document.getElementById('stockSearch').value.toLowerCase();
    const filterValue = document.querySelector('.filter-btn[style*="primary-accent"]')?.dataset.filter || 'all';
    const rows = document.querySelectorAll('.stock-row');

    rows.forEach(row => {
        const name = row.dataset.name;
        const category = row.dataset.category;
        const stock = parseInt(row.dataset.stock);
        
        let searchMatch = name.includes(searchValue) || category.includes(searchValue);
        let filterMatch = true;

        if (filterValue === 'low') {
            filterMatch = stock > 0 && stock <= 10;
        } else if (filterValue === 'empty') {
            filterMatch = stock === 0;
        }

        row.style.display = searchMatch && filterMatch ? '' : 'none';
    });
}
</script>

<?php include '../layouts/footer.php'; ?>
