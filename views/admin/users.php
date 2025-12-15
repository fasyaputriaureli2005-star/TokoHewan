<?php
session_start();
include '../../config/database.php';
include '../../config/functions.php';

checkRole(['Admin']);

$pageTitle = 'Kelola User';
$action = isset($_GET['action']) ? sanitize($_GET['action']) : 'list';
$user_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Handle DELETE
if ($action === 'delete' && $user_id > 0) {
    $user = getUserById($user_id, $conn);
    if ($user && isset($_POST['confirm_delete'])) {
        $query = "DELETE FROM users WHERE id = $user_id";
        if ($conn->query($query)) {
            setMessage('User berhasil dihapus!', 'success');
            redirect('users.php');
        }
    }
}

// Handle CREATE/UPDATE
if ($action === 'create' || $action === 'edit') {
    $user = $action === 'edit' && $user_id > 0 ? getUserById($user_id, $conn) : null;
    
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $name = sanitize($_POST['name'] ?? '');
        $email = sanitize($_POST['email'] ?? '');
        $phone = sanitize($_POST['phone'] ?? '');
        $address = sanitize($_POST['address'] ?? '');
        $city = sanitize($_POST['city'] ?? '');
        $postal_code = sanitize($_POST['postal_code'] ?? '');
        $role = sanitize($_POST['role'] ?? 'Customer');
        $password = $_POST['password'] ?? '';
        $password_confirm = $_POST['password_confirm'] ?? '';
        
        $errors = [];
        
        if (empty($name)) $errors[] = 'Nama harus diisi!';
        if (empty($email)) $errors[] = 'Email harus diisi!';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Format email tidak valid!';
        if (!in_array($role, ['Manager', 'Admin', 'Customer'])) $errors[] = 'Role tidak valid!';
        
        // Check email uniqueness
        if ($action === 'create') {
            $checkEmail = $conn->query("SELECT id FROM users WHERE email = '$email'");
            if ($checkEmail->num_rows > 0) {
                $errors[] = 'Email sudah terdaftar!';
            }
            if (empty($password)) $errors[] = 'Password harus diisi untuk user baru!';
        } else {
            // Check email if changed
            $checkEmail = $conn->query("SELECT id FROM users WHERE email = '$email' AND id != $user_id");
            if ($checkEmail->num_rows > 0) {
                $errors[] = 'Email sudah terdaftar!';
            }
        }
        
        // Password validation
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
            
            if ($action === 'create') {
                $hashedPassword = hashPassword($password);
                $query = "INSERT INTO users (name, email, password, role, phone, address, city, postal_code) 
                          VALUES ('$name', '$email', '$hashedPassword', '$role', '$phone', '$address', '$city', '$postal_code')";
                if ($conn->query($query)) {
                    setMessage('User berhasil ditambahkan!', 'success');
                    redirect('users.php');
                } else {
                    $errors[] = 'Error: ' . $conn->error;
                }
            } else {
                $passwordUpdate = !empty($password) ? ", password = '" . hashPassword($password) . "'" : '';
                $query = "UPDATE users SET name = '$name', email = '$email', role = '$role', 
                          phone = '$phone', address = '$address', city = '$city', postal_code = '$postal_code' 
                          $passwordUpdate WHERE id = $user_id";
                if ($conn->query($query)) {
                    setMessage('User berhasil diperbarui!', 'success');
                    redirect('users.php');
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
            <h1 class="text-4xl font-bold text-gray-900">Kelola User</h1>
            <p class="text-gray-600">Tambah, edit, atau hapus user</p>
        </div>
        <?php if ($action === 'list'): ?>
            <a href="?action=create" class="bg-blue-600 text-white px-6 py-3 rounded-lg hover:bg-blue-700 transition font-bold">
                <i class="fas fa-user-plus mr-2"></i> Tambah User
            </a>
        <?php endif; ?>
    </div>

    <?php displayMessage(); ?>

    <?php if ($action === 'list'): ?>
        <!-- Users List -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <?php
            $query = "SELECT * FROM users ORDER BY created_at DESC";
            $result = $conn->query($query);
            ?>
            
            <?php if ($result->num_rows > 0): ?>
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gray-50 border-b">
                            <tr>
                                <th class="px-6 py-4 text-left text-sm font-semibold text-gray-700">Nama</th>
                                <th class="px-6 py-4 text-left text-sm font-semibold text-gray-700">Email</th>
                                <th class="px-6 py-4 text-left text-sm font-semibold text-gray-700">Role</th>
                                <th class="px-6 py-4 text-left text-sm font-semibold text-gray-700">Telepon</th>
                                <th class="px-6 py-4 text-left text-sm font-semibold text-gray-700">Kota</th>
                                <th class="px-6 py-4 text-left text-sm font-semibold text-gray-700">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <?php while ($u = $result->fetch_assoc()): ?>
                                <tr class="hover:bg-gray-50">
                                    <td class="px-6 py-4">
                                        <p class="font-semibold"><?php echo htmlspecialchars($u['name']); ?></p>
                                        <p class="text-sm text-gray-500">#<?php echo $u['id']; ?></p>
                                    </td>
                                    <td class="px-6 py-4"><?php echo htmlspecialchars($u['email']); ?></td>
                                    <td class="px-6 py-4">
                                        <span class="px-3 py-1 rounded-full text-sm font-semibold 
                                            <?php 
                                                $roleClass = [
                                                    'Manager' => 'bg-purple-100 text-purple-800',
                                                    'Admin' => 'bg-red-100 text-red-800',
                                                    'Customer' => 'bg-blue-100 text-blue-800',
                                                ];
                                                echo $roleClass[$u['role']] ?? 'bg-gray-100 text-gray-800';
                                            ?>">
                                            <?php echo $u['role']; ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4"><?php echo htmlspecialchars($u['phone'] ?? '-'); ?></td>
                                    <td class="px-6 py-4"><?php echo htmlspecialchars($u['city'] ?? '-'); ?></td>
                                    <td class="px-6 py-4 space-x-2">
                                        <a href="?action=edit&id=<?php echo $u['id']; ?>" class="inline-block bg-yellow-500 text-white px-3 py-2 rounded hover:bg-yellow-600 transition">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <?php if ($u['id'] !== $_SESSION['user_id']): ?>
                                            <a href="?action=delete&id=<?php echo $u['id']; ?>" class="inline-block bg-red-500 text-white px-3 py-2 rounded hover:bg-red-600 transition">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="p-12 text-center">
                    <i class="fas fa-users text-6xl text-gray-300 mb-4"></i>
                    <h2 class="text-2xl font-bold text-gray-800 mb-2">Belum Ada User</h2>
                    <p class="text-gray-600 mb-6">Mulai dengan menambahkan user baru</p>
                    <a href="?action=create" class="inline-block bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700 transition">
                        <i class="fas fa-user-plus mr-2"></i> Tambah User
                    </a>
                </div>
            <?php endif; ?>
        </div>

    <?php elseif ($action === 'delete' && $user_id > 0 && $user): ?>
        <!-- Delete Confirmation -->
        <div class="bg-white rounded-lg shadow p-8 max-w-md mx-auto">
            <div class="text-center mb-6">
                <i class="fas fa-exclamation-triangle text-6xl text-red-500 mb-4"></i>
                <h2 class="text-2xl font-bold text-gray-900 mb-2">Hapus User?</h2>
                <p class="text-gray-600">Anda yakin ingin menghapus user berikut?</p>
            </div>
            
            <div class="bg-gray-50 p-4 rounded-lg mb-6">
                <p class="font-semibold text-gray-900"><?php echo htmlspecialchars($user['name']); ?></p>
                <p class="text-sm text-gray-600"><?php echo htmlspecialchars($user['email']); ?></p>
                <p class="text-sm text-gray-600 mt-2 px-3 py-1 bg-blue-100 text-blue-800 rounded inline-block"><?php echo $user['role']; ?></p>
            </div>

            <form method="POST" class="space-y-4">
                <input type="hidden" name="confirm_delete" value="1">
                <button type="submit" class="w-full bg-red-600 text-white font-bold py-3 rounded-lg hover:bg-red-700 transition">
                    <i class="fas fa-trash mr-2"></i> Ya, Hapus User
                </button>
                <a href="users.php" class="w-full block bg-gray-400 text-white font-bold py-3 rounded-lg hover:bg-gray-500 transition text-center">
                    Batal
                </a>
            </form>
        </div>

    <?php elseif ($action === 'create' || ($action === 'edit' && $user)): ?>
        <!-- Form Create/Edit -->
        <div class="bg-white rounded-lg shadow p-8 max-w-2xl mx-auto">
            <h2 class="text-2xl font-bold mb-6">
                <?php echo $action === 'create' ? 'Tambah User Baru' : 'Edit User'; ?>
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

            <form method="POST" class="space-y-6">
                <!-- Nama -->
                <div>
                    <label class="block font-semibold text-gray-700 mb-2">Nama *</label>
                    <input type="text" name="name" required 
                           value="<?php echo htmlspecialchars($user['name'] ?? ''); ?>"
                           class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent outline-none">
                </div>

                <!-- Email -->
                <div>
                    <label class="block font-semibold text-gray-700 mb-2">Email *</label>
                    <input type="email" name="email" required 
                           value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>"
                           class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent outline-none">
                </div>

                <!-- Role -->
                <div>
                    <label class="block font-semibold text-gray-700 mb-2">Role *</label>
                    <select name="role" required class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent outline-none">
                        <option value="Customer" <?php echo ($user['role'] ?? '') === 'Customer' ? 'selected' : ''; ?>>Customer</option>
                        <option value="Admin" <?php echo ($user['role'] ?? '') === 'Admin' ? 'selected' : ''; ?>>Admin</option>
                        <option value="Manager" <?php echo ($user['role'] ?? '') === 'Manager' ? 'selected' : ''; ?>>Manager</option>
                    </select>
                </div>

                <!-- Telepon -->
                <div>
                    <label class="block font-semibold text-gray-700 mb-2">Telepon</label>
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

                <!-- Password -->
                <div class="pt-4 border-t">
                    <p class="text-gray-600 text-sm mb-4">
                        <?php echo $action === 'create' ? 'Password harus diisi untuk user baru' : 'Kosongkan password jika tidak ingin mengubahnya'; ?>
                    </p>
                    
                    <div class="grid grid-cols-2 gap-6">
                        <div>
                            <label class="block font-semibold text-gray-700 mb-2">Password <?php echo $action === 'create' ? '*' : ''; ?></label>
                            <input type="password" name="password" <?php echo $action === 'create' ? 'required' : ''; ?>
                                   class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent outline-none">
                        </div>
                        <div>
                            <label class="block font-semibold text-gray-700 mb-2">Konfirmasi Password <?php echo $action === 'create' ? '*' : ''; ?></label>
                            <input type="password" name="password_confirm" <?php echo $action === 'create' ? 'required' : ''; ?>
                                   class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent outline-none">
                        </div>
                    </div>
                </div>

                <!-- Buttons -->
                <div class="flex space-x-4 pt-6 border-t">
                    <button type="submit" class="flex-1 bg-blue-600 text-white font-bold py-3 rounded-lg hover:bg-blue-700 transition">
                        <i class="fas fa-save mr-2"></i> Simpan User
                    </button>
                    <a href="users.php" class="flex-1 bg-gray-400 text-white font-bold py-3 rounded-lg hover:bg-gray-500 transition text-center">
                        Batal
                    </a>
                </div>
            </form>
        </div>
    <?php endif; ?>
</div>

<?php include '../../views/layouts/footer.php'; ?>
