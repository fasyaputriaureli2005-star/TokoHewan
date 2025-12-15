<?php
session_start();
include '../../config/database.php';
include '../../config/functions.php';

checkRole(['Customer']);

$pageTitle = 'Profil Saya';
$user_id = $_SESSION['user_id'];
$user = getUserById($user_id, $conn);

$message = '';

// Handle update profile
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitize($_POST['name'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $phone = sanitize($_POST['phone'] ?? '');
    $address = sanitize($_POST['address'] ?? '');
    $city = sanitize($_POST['city'] ?? '');
    $postal_code = sanitize($_POST['postal_code'] ?? '');
    $password = $_POST['password'] ?? '';
    $password_confirm = $_POST['password_confirm'] ?? '';
    
    $errors = [];
    
    if (empty($name)) $errors[] = 'Nama harus diisi!';
    if (empty($email)) $errors[] = 'Email harus diisi!';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Format email tidak valid!';
    
    // Check email if changed
    if ($email !== $user['email']) {
        $checkEmail = $conn->query("SELECT id FROM users WHERE email = '$email'");
        if ($checkEmail->num_rows > 0) {
            $errors[] = 'Email sudah digunakan!';
        }
    }
    
    // Validate password if changing
    if (!empty($password)) {
        if ($password !== $password_confirm) {
            $errors[] = 'Password tidak cocok!';
        } elseif (strlen($password) < 6) {
            $errors[] = 'Password minimal 6 karakter!';
        }
    }
    
    if (empty($errors)) {
        $name = escape($name, $conn);
        $email = escape($email, $conn);
        $phone = escape($phone, $conn);
        $address = escape($address, $conn);
        $city = escape($city, $conn);
        $postal_code = escape($postal_code, $conn);
        
        $passwordUpdate = !empty($password) ? ", password = '" . hashPassword($password) . "'" : '';
        
        $query = "UPDATE users SET name = '$name', email = '$email', phone = '$phone', 
                  address = '$address', city = '$city', postal_code = '$postal_code' 
                  $passwordUpdate WHERE id = $user_id";
        
        if ($conn->query($query)) {
            $_SESSION['name'] = $name;
            $_SESSION['email'] = $email;
            $user = getUserById($user_id, $conn);
            $message = '<div class="mb-6 p-4 bg-green-100 text-green-700 rounded-lg"><i class="fas fa-check-circle mr-2"></i> Profil berhasil diperbarui!</div>';
        } else {
            $message = '<div class="mb-6 p-4 bg-red-100 text-red-700 rounded-lg"><i class="fas fa-exclamation-circle mr-2"></i> Gagal memperbarui profil!</div>';
        }
    } else {
        $errText = implode('<br>', $errors);
        $message = "<div class='mb-6 p-4 bg-red-100 text-red-700 rounded-lg'><i class='fas fa-exclamation-circle mr-2'></i> $errText</div>";
    }
}

// Get order stats
$totalOrders = $conn->query("SELECT COUNT(*) as count FROM orders WHERE user_id = $user_id")->fetch_assoc()['count'];
$totalSpent = $conn->query("SELECT SUM(total_price) as total FROM orders WHERE user_id = $user_id AND status IN ('Confirmed', 'Shipped', 'Delivered')")->fetch_assoc()['total'] ?? 0;
?>
<?php include '../layouts/header.php'; ?>

<div class="max-w-5xl mx-auto px-4 py-8">
    <!-- Page Header -->
    <div class="mb-8">
        <h1 class="text-4xl font-bold text-gray-900">Profil Saya</h1>
        <p class="text-gray-600">Kelola informasi pribadi dan pesanan Anda</p>
    </div>

    <?php echo $message; ?>

    <!-- Stats Grid -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-gray-600 text-sm font-semibold mb-2">Total Pesanan</p>
                    <p class="text-4xl font-bold text-gray-900"><?php echo $totalOrders; ?></p>
                </div>
                <div class="bg-blue-100 text-blue-600 w-16 h-16 rounded-lg flex items-center justify-center text-3xl">
                    <i class="fas fa-file-invoice"></i>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-gray-600 text-sm font-semibold mb-2">Total Pengeluaran</p>
                    <p class="text-3xl font-bold text-gray-900"><?php echo formatCurrency($totalSpent); ?></p>
                </div>
                <div class="bg-green-100 text-green-600 w-16 h-16 rounded-lg flex items-center justify-center text-3xl">
                    <i class="fas fa-money-bill-wave"></i>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-gray-600 text-sm font-semibold mb-2">Member Sejak</p>
                    <p class="text-lg font-bold text-gray-900"><?php echo date('d M Y', strtotime($user['created_at'])); ?></p>
                </div>
                <div class="bg-yellow-100 text-yellow-600 w-16 h-16 rounded-lg flex items-center justify-center text-3xl">
                    <i class="fas fa-calendar"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Profile Form -->
    <div class="bg-white rounded-lg shadow p-8">
        <h2 class="text-2xl font-bold text-gray-900 mb-6">Informasi Pribadi</h2>

        <form method="POST" class="space-y-6">
            <!-- Name -->
            <div>
                <label class="block font-semibold text-gray-700 mb-2">Nama Lengkap</label>
                <input type="text" name="name" required 
                       value="<?php echo htmlspecialchars($user['name']); ?>"
                       class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent outline-none">
            </div>

            <!-- Email -->
            <div>
                <label class="block font-semibold text-gray-700 mb-2">Email</label>
                <input type="email" name="email" required 
                       value="<?php echo htmlspecialchars($user['email']); ?>"
                       class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent outline-none">
            </div>

            <!-- Phone -->
            <div>
                <label class="block font-semibold text-gray-700 mb-2">Nomor Telepon</label>
                <input type="tel" name="phone"
                       value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>"
                       class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent outline-none">
            </div>

            <!-- Address -->
            <div>
                <label class="block font-semibold text-gray-700 mb-2">Alamat</label>
                <textarea name="address" rows="3"
                          class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent outline-none"><?php echo htmlspecialchars($user['address'] ?? ''); ?></textarea>
            </div>

            <!-- City & Postal Code -->
            <div class="grid grid-cols-2 gap-6">
                <div>
                    <label class="block font-semibold text-gray-700 mb-2">Kota</label>
                    <input type="text" name="city"
                           value="<?php echo htmlspecialchars($user['city'] ?? ''); ?>"
                           class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent outline-none">
                </div>
                <div>
                    <label class="block font-semibold text-gray-700 mb-2">Kode Pos</label>
                    <input type="text" name="postal_code"
                           value="<?php echo htmlspecialchars($user['postal_code'] ?? ''); ?>"
                           class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent outline-none">
                </div>
            </div>

            <!-- Password Section -->
            <div class="pt-6 border-t">
                <p class="text-gray-600 text-sm mb-4">Kosongkan jika tidak ingin mengubah password</p>
                
                <div class="grid grid-cols-2 gap-6">
                    <div>
                        <label class="block font-semibold text-gray-700 mb-2">Password Baru</label>
                        <input type="password" name="password"
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent outline-none">
                    </div>
                    <div>
                        <label class="block font-semibold text-gray-700 mb-2">Konfirmasi Password</label>
                        <input type="password" name="password_confirm"
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent outline-none">
                    </div>
                </div>
            </div>

            <!-- Buttons -->
            <div class="flex gap-4 pt-6 border-t">
                <button type="submit" class="flex-1 bg-blue-600 text-white font-bold py-3 rounded-lg hover:bg-blue-700 transition">
                    <i class="fas fa-save mr-2"></i> Simpan Perubahan
                </button>
                <a href="../../index.php" class="flex-1 bg-gray-400 text-white font-bold py-3 rounded-lg hover:bg-gray-500 transition text-center">
                    Batal
                </a>
            </div>
        </form>
    </div>

    <!-- Quick Links -->
    <div class="mt-8 grid grid-cols-1 md:grid-cols-2 gap-6">
        <a href="orders.php" class="bg-gradient-to-br from-blue-500 to-blue-600 text-white rounded-lg shadow p-6 hover:shadow-lg transition text-center">
            <i class="fas fa-history text-3xl mb-2 block"></i>
            <span class="font-bold">Riwayat Pesanan</span>
        </a>
        <a href="cart.php" class="bg-gradient-to-br from-green-500 to-green-600 text-white rounded-lg shadow p-6 hover:shadow-lg transition text-center">
            <i class="fas fa-shopping-cart text-3xl mb-2 block"></i>
            <span class="font-bold">Keranjang</span>
        </a>
    </div>
</div>

<?php include '../../views/layouts/footer.php'; ?>
