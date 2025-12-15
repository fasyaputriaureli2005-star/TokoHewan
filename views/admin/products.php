<?php
session_start();
include '../../config/database.php';
include '../../config/functions.php';

checkRole(['Admin']);

$pageTitle = 'Kelola Produk';
$action = isset($_GET['action']) ? sanitize($_GET['action']) : 'list';
$product_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Handle DELETE
if ($action === 'delete' && $product_id > 0) {
    $product = getProductById($product_id, $conn);
    if ($product && isset($_POST['confirm_delete'])) {
        // Delete product image if exists
        $uploadDir = __DIR__ . '/../../assets/images/products/';
        if ($product['image'] && file_exists($uploadDir . $product['image'])) {
            unlink($uploadDir . $product['image']);
        }
        
        $query = "DELETE FROM products WHERE id = $product_id";
        if ($conn->query($query)) {
            setMessage('Produk berhasil dihapus!', 'success');
            redirect('products.php');
        }
    }
}

// Handle CREATE/UPDATE
if ($action === 'create' || $action === 'edit') {
    $product = $action === 'edit' && $product_id > 0 ? getProductById($product_id, $conn) : null;
    
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $name = sanitize($_POST['name'] ?? '');
        $description = sanitize($_POST['description'] ?? '');
        $price = floatval($_POST['price'] ?? 0);
        $stock = intval($_POST['stock'] ?? 0);
        $category = sanitize($_POST['category'] ?? '');
        $discount_percent = floatval($_POST['discount_percent'] ?? 0);
        
        $errors = [];
        
        if (empty($name)) $errors[] = 'Nama produk harus diisi!';
        if ($price <= 0) $errors[] = 'Harga harus lebih dari 0!';
        if ($stock < 0) $errors[] = 'Stok tidak boleh negatif!';
        if (empty($category)) $errors[] = 'Kategori harus diisi!';
        if ($discount_percent < 0 || $discount_percent > 100) $errors[] = 'Diskon harus antara 0-100%!';
        
        // Handle image upload
        $image = null;
        if (isset($_FILES['image']) && $_FILES['image']['size'] > 0) {
            $file = $_FILES['image'];
            $allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];
            $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif'];
            
            // Get file extension
            $fileExtension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            
            if (!in_array($file['type'], $allowedTypes) || !in_array($fileExtension, $allowedExtensions)) {
                $errors[] = 'Format gambar harus JPG, PNG, atau GIF!';
            } elseif ($file['size'] > 5 * 1024 * 1024) { // 5MB
                $errors[] = 'Ukuran gambar maksimal 5MB!';
            } else {
                // Use absolute path
                $uploadDir = __DIR__ . '/../../assets/images/products/';
                
                // Create directory if it doesn't exist
                if (!is_dir($uploadDir)) {
                    if (!mkdir($uploadDir, 0777, true)) {
                        $errors[] = 'Gagal membuat folder upload!';
                    }
                }
                
                // Ensure directory has write permissions
                if (!is_writable($uploadDir)) {
                    chmod($uploadDir, 0777);
                }
                
                $fileName = time() . '_' . bin2hex(random_bytes(8)) . '.' . $fileExtension;
                $uploadPath = $uploadDir . $fileName;
                
                if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
                    // Set file permissions
                    chmod($uploadPath, 0644);
                    $image = $fileName;
                    // Delete old image if editing
                    if ($action === 'edit' && $product['image'] && file_exists($uploadDir . $product['image'])) {
                        unlink($uploadDir . $product['image']);
                    }
                } else {
                    // Debug information
                    $debugInfo = "Folder writable: " . (is_writable($uploadDir) ? 'Yes' : 'No') . ". ";
                    $debugInfo .= "Temp file: " . ($file['tmp_name'] ? 'exists' : 'missing') . ". ";
                    $debugInfo .= "File size: " . $file['size'] . " bytes.";
                    $errors[] = 'Gagal upload gambar! ' . $debugInfo;
                }
            }
        } elseif ($action === 'edit') {
            $image = $product['image'];
        }
        
        if (empty($errors)) {
            $name = escape($name, $conn);
            $description = escape($description, $conn);
            $category = escape($category, $conn);
            
            if ($action === 'create') {
                $query = "INSERT INTO products (name, description, price, stock, category, discount_percent, image) 
                          VALUES ('$name', '$description', $price, $stock, '$category', $discount_percent, '$image')";
                if ($conn->query($query)) {
                    setMessage('Produk berhasil ditambahkan!', 'success');
                    redirect('products.php');
                } else {
                    $errors[] = 'Error: ' . $conn->error;
                }
            } else {
                $imageUpdate = $image ? ", image = '$image'" : '';
                $query = "UPDATE products SET name = '$name', description = '$description', 
                          price = $price, stock = $stock, category = '$category', discount_percent = $discount_percent $imageUpdate 
                          WHERE id = $product_id";
                if ($conn->query($query)) {
                    setMessage('Produk berhasil diperbarui!', 'success');
                    redirect('products.php');
                } else {
                    $errors[] = 'Error: ' . $conn->error;
                }
            }
        }
    }
}
?>
<?php include '../../views/layouts/header.php'; ?>

<div class="max-w-7xl mx-auto px-4 py-8">
    <!-- Page Header -->
    <div class="flex justify-between items-center mb-8">
        <div>
            <h1 class="text-4xl font-bold text-gray-900">Kelola Produk</h1>
            <p class="text-gray-600">Tambah, edit, atau hapus produk</p>
        </div>
        <?php if ($action === 'list'): ?>
            <a href="?action=create" class="bg-blue-600 text-white px-6 py-3 rounded-lg hover:bg-blue-700 transition font-bold">
                <i class="fas fa-plus mr-2"></i> Tambah Produk
            </a>
        <?php endif; ?>
    </div>

    <?php displayMessage(); ?>

    <?php if ($action === 'list'): ?>
        <!-- Products List -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <?php
            $query = "SELECT * FROM products ORDER BY created_at DESC";
            $result = $conn->query($query);
            ?>
            
            <?php if ($result->num_rows > 0): ?>
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gray-50 border-b">
                            <tr>
                                <th class="px-6 py-4 text-left text-sm font-semibold text-gray-700">Produk</th>
                                <th class="px-6 py-4 text-left text-sm font-semibold text-gray-700">Kategori</th>
                                <th class="px-6 py-4 text-left text-sm font-semibold text-gray-700">Harga</th>
                                <th class="px-6 py-4 text-left text-sm font-semibold text-gray-700">Diskon</th>
                                <th class="px-6 py-4 text-left text-sm font-semibold text-gray-700">Stok</th>
                                <th class="px-6 py-4 text-left text-sm font-semibold text-gray-700">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <?php while ($prod = $result->fetch_assoc()): ?>
                                <tr class="hover:bg-gray-50">
                                    <td class="px-6 py-4">
                                        <div class="flex items-center space-x-4">
                                            <div class="w-12 h-12 bg-gray-200 rounded flex items-center justify-center">
                                                <?php if ($prod['image'] && file_exists('../../assets/images/products/' . $prod['image'])): ?>
                                                    <img src="../../assets/images/products/<?php echo $prod['image']; ?>" class="w-full h-full object-cover rounded" alt="<?php echo $prod['name']; ?>">
                                                <?php else: ?>
                                                    <i class="fas fa-image text-gray-400"></i>
                                                <?php endif; ?>
                                            </div>
                                            <div>
                                                <p class="font-semibold"><?php echo htmlspecialchars($prod['name']); ?></p>
                                                <p class="text-sm text-gray-500">#<?php echo $prod['id']; ?></p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4">
                                        <span class="bg-blue-100 text-blue-800 px-3 py-1 rounded-full text-sm">
                                            <?php echo $prod['category']; ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 font-bold text-blue-600"><?php echo formatCurrency($prod['price']); ?></td>
                                    <td class="px-6 py-4">
                                        <?php if ($prod['discount_percent'] > 0): ?>
                                            <span class="bg-red-100 text-red-800 px-3 py-1 rounded-full text-sm font-semibold">
                                                -<?php echo $prod['discount_percent']; ?>%
                                            </span>
                                        <?php else: ?>
                                            <span class="text-gray-500">Tidak ada</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-6 py-4">
                                        <span class="<?php echo $prod['stock'] > 0 ? 'text-green-600' : 'text-red-600'; ?> font-semibold">
                                            <?php echo $prod['stock']; ?> pcs
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 space-x-2">
                                        <a href="?action=edit&id=<?php echo $prod['id']; ?>" class="inline-block bg-yellow-500 text-white px-3 py-2 rounded hover:bg-yellow-600 transition">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="?action=delete&id=<?php echo $prod['id']; ?>" class="inline-block bg-red-500 text-white px-3 py-2 rounded hover:bg-red-600 transition">
                                            <i class="fas fa-trash"></i>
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
                    <h2 class="text-2xl font-bold text-gray-800 mb-2">Belum Ada Produk</h2>
                    <p class="text-gray-600 mb-6">Mulai dengan menambahkan produk baru</p>
                    <a href="?action=create" class="inline-block bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700 transition">
                        <i class="fas fa-plus mr-2"></i> Tambah Produk
                    </a>
                </div>
            <?php endif; ?>
        </div>

    <?php elseif ($action === 'delete' && $product_id > 0 && $product): ?>
        <!-- Delete Confirmation -->
        <div class="bg-white rounded-lg shadow p-8 max-w-md mx-auto">
            <div class="text-center mb-6">
                <i class="fas fa-exclamation-triangle text-6xl text-red-500 mb-4"></i>
                <h2 class="text-2xl font-bold text-gray-900 mb-2">Hapus Produk?</h2>
                <p class="text-gray-600">Anda yakin ingin menghapus produk berikut?</p>
            </div>
            
            <div class="bg-gray-50 p-4 rounded-lg mb-6">
                <p class="font-semibold text-gray-900"><?php echo htmlspecialchars($product['name']); ?></p>
                <p class="text-sm text-gray-600"><?php echo formatCurrency($product['price']); ?></p>
            </div>

            <form method="POST" class="space-y-4">
                <input type="hidden" name="confirm_delete" value="1">
                <button type="submit" class="w-full bg-red-600 text-white font-bold py-3 rounded-lg hover:bg-red-700 transition">
                    <i class="fas fa-trash mr-2"></i> Ya, Hapus Produk
                </button>
                <a href="products.php" class="w-full block bg-gray-400 text-white font-bold py-3 rounded-lg hover:bg-gray-500 transition text-center">
                    Batal
                </a>
            </form>
        </div>

    <?php elseif ($action === 'create' || ($action === 'edit' && $product)): ?>
        <!-- Form Create/Edit -->
        <div class="bg-white rounded-lg shadow p-8 max-w-2xl mx-auto">
            <h2 class="text-2xl font-bold mb-6">
                <?php echo $action === 'create' ? 'Tambah Produk Baru' : 'Edit Produk'; ?>
            </h2>

            <?php if (!empty($errors)): ?>
                <div class="mb-6 p-4 bg-red-100 text-red-700 rounded-lg">
                    <p class="font-bold mb-2"><i class="fas fa-exclamation-circle mr-2"></i> Terjadi Kesalahan:</p>
                    <ul class="list-disc list-inside space-y-1">
                        <?php foreach ($errors as $error): ?>
                            <li><?php echo $error; ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data" class="space-y-6">
                <!-- Nama Produk -->
                <div>
                    <label class="block font-semibold text-gray-700 mb-2">Nama Produk *</label>
                    <input type="text" name="name" required 
                           value="<?php echo htmlspecialchars($product['name'] ?? ''); ?>"
                           class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent outline-none">
                </div>

                <!-- Kategori -->
                <div>
                    <label class="block font-semibold text-gray-700 mb-2">Kategori *</label>
                    <input type="text" name="category" required list="categories"
                           value="<?php echo htmlspecialchars($product['category'] ?? ''); ?>"
                           class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent outline-none"
                           placeholder="Pilih atau ketik kategori">
                    <datalist id="categories">
                        <option value="Makanan">
                        <option value="Mainan">
                        <option value="Kandang">
                        <option value="Perawatan">
                        <option value="Suplemen">
                        <option value="Peralatan">
                    </datalist>
                </div>

                <!-- Deskripsi -->
                <div>
                    <label class="block font-semibold text-gray-700 mb-2">Deskripsi Produk</label>
                    <textarea name="description" rows="5"
                              class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent outline-none"
                              placeholder="Jelaskan detail produk..."><?php echo htmlspecialchars($product['description'] ?? ''); ?></textarea>
                </div>

                <!-- Price & Stock -->
                <div class="grid grid-cols-2 gap-6">
                    <div>
                        <label class="block font-semibold text-gray-700 mb-2">Harga (Rp) *</label>
                        <input type="number" name="price" required min="0" step="1000"
                               value="<?php echo $product['price'] ?? ''; ?>"
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent outline-none">
                    </div>
                    <div>
                        <label class="block font-semibold text-gray-700 mb-2">Stok *</label>
                        <input type="number" name="stock" required min="0"
                               value="<?php echo $product['stock'] ?? ''; ?>"
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent outline-none">
                    </div>
                </div>

                <!-- Discount Percent -->
                <div>
                    <label class="block font-semibold text-gray-700 mb-2">Diskon (%)</label>
                    <div class="flex items-center space-x-4">
                        <div class="flex-1">
                            <input type="number" name="discount_percent" min="0" max="100" step="0.01"
                                   value="<?php echo $product['discount_percent'] ?? 0; ?>"
                                   class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent outline-none"
                                   placeholder="0"
                                   id="discountInput">
                        </div>
                        <span class="text-2xl font-bold text-gray-700">%</span>
                    </div>
                    <p class="text-sm text-gray-600 mt-2">
                        Harga diskon: <span class="font-bold text-blue-600" id="discountedPrice">
                            <?php 
                                $price = $product['price'] ?? 0;
                                $discount = $product['discount_percent'] ?? 0;
                                $discounted = $price - ($price * $discount / 100);
                                echo 'Rp ' . number_format($discounted, 0, ',', '.');
                            ?>
                        </span>
                    </p>
                </div>

                <!-- Image Upload -->
                <div>
                    <label class="block font-semibold text-gray-700 mb-2">Gambar Produk</label>
                    <div class="border-2 border-dashed border-gray-300 rounded-lg p-8 text-center hover:border-blue-500 transition" id="dropZone">
                        <?php if ($action === 'edit' && $product['image'] && file_exists('../../assets/images/products/' . $product['image'])): ?>
                            <img src="../../assets/images/products/<?php echo $product['image']; ?>" class="max-h-48 mx-auto mb-4" alt="Preview">
                        <?php else: ?>
                            <i class="fas fa-image text-5xl text-gray-300 mb-4"></i>
                        <?php endif; ?>
                        <p class="text-gray-600 font-semibold mb-2">Drag & drop gambar atau klik untuk pilih</p>
                        <p class="text-sm text-gray-500 mb-4">Format: JPG, PNG, GIF. Maks 5MB</p>
                        <input type="file" name="image" accept="image/*" class="hidden" id="imageInput">
                        <button type="button" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700 transition" onclick="document.getElementById('imageInput').click()">
                            Pilih Gambar
                        </button>
                    </div>
                </div>

                <!-- Buttons -->
                <div class="flex space-x-4 pt-6 border-t">
                    <button type="submit" class="flex-1 bg-blue-600 text-white font-bold py-3 rounded-lg hover:bg-blue-700 transition">
                        <i class="fas fa-save mr-2"></i> Simpan Produk
                    </button>
                    <a href="products.php" class="flex-1 bg-gray-400 text-white font-bold py-3 rounded-lg hover:bg-gray-500 transition text-center">
                        Batal
                    </a>
                </div>
            </form>
        </div>
    <?php endif; ?>
</div>

<script>
// Image upload handling
const dropZone = document.getElementById('dropZone');
const imageInput = document.getElementById('imageInput');

const validImageTypes = ['image/jpeg', 'image/png', 'image/gif'];
const maxFileSize = 5 * 1024 * 1024; // 5MB

function validateAndPreviewImage(file) {
    if (!validImageTypes.includes(file.type)) {
        alert('Format gambar harus JPG, PNG, atau GIF!');
        return false;
    }
    
    if (file.size > maxFileSize) {
        alert('Ukuran gambar maksimal 5MB!');
        return false;
    }
    
    // Show preview
    const reader = new FileReader();
    reader.onload = (e) => {
        const img = document.querySelector('#dropZone img');
        if (img) {
            img.src = e.target.result;
        } else {
            const preview = document.createElement('img');
            preview.src = e.target.result;
            preview.className = 'max-h-48 mx-auto mb-4';
            dropZone.insertBefore(preview, dropZone.firstChild);
        }
    };
    reader.readAsDataURL(file);
    
    return true;
}

if (dropZone && imageInput) {
    // Drag and drop
    dropZone.addEventListener('dragover', (e) => {
        e.preventDefault();
        dropZone.classList.add('border-blue-500', 'bg-blue-50');
    });

    dropZone.addEventListener('dragleave', () => {
        dropZone.classList.remove('border-blue-500', 'bg-blue-50');
    });

    dropZone.addEventListener('drop', (e) => {
        e.preventDefault();
        dropZone.classList.remove('border-blue-500', 'bg-blue-50');
        
        const files = e.dataTransfer.files;
        if (files.length > 0) {
            if (validateAndPreviewImage(files[0])) {
                imageInput.files = files;
            }
        }
    });
    
    // File input change
    imageInput.addEventListener('change', (e) => {
        if (e.target.files.length > 0) {
            validateAndPreviewImage(e.target.files[0]);
        }
    });
}

// Discount calculation
const priceInput = document.querySelector('input[name="price"]');
const discountInput = document.getElementById('discountInput');
const discountedPriceSpan = document.getElementById('discountedPrice');

function updateDiscountedPrice() {
    const price = parseFloat(priceInput?.value || 0);
    const discount = parseFloat(discountInput?.value || 0);
    
    if (price > 0) {
        const discounted = price - (price * discount / 100);
        const formatter = new Intl.NumberFormat('id-ID', {
            style: 'currency',
            currency: 'IDR',
            minimumFractionDigits: 0
        });
        
        if (discountedPriceSpan) {
            discountedPriceSpan.textContent = formatter.format(discounted);
        }
    }
}

if (priceInput) priceInput.addEventListener('input', updateDiscountedPrice);
if (discountInput) discountInput.addEventListener('input', updateDiscountedPrice);

// Initialize on page load
updateDiscountedPrice();
</script>

<?php include '../../views/layouts/footer.php'; ?>
