<?php
// Check if user is logged in
$isLoggedIn = isset($_SESSION['user_id']);
$userRole = isset($_SESSION['role']) ? $_SESSION['role'] : null;
$cartCount = 0;

if ($isLoggedIn && $userRole === 'Customer') {
    $cartCount = getCartCount($_SESSION['user_id'], $conn);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle ?? 'Toko Hewan'; ?> - Toko Hewan Online</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?php echo ASSETS_URL; ?>css/theme.css">
    <script src="<?php echo ASSETS_URL; ?>js/theme.js"></script>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar-custom sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-16">
                <!-- Logo -->
                <div class="flex items-center">
                    <a href="<?php echo BASE_URL; ?>index.php" class="flex items-center space-x-2 hover:opacity-80 transition">
                        <i class="fas fa-paw text-2xl" style="color: var(--accent-primary);"></i>
                        <span class="font-bold text-xl" style="color: var(--primary-text);">PET ZONE</span>
                    </a>
                </div>

                <!-- Main Navigation -->
                <div class="hidden md:flex space-x-6">
                    <a href="<?php echo BASE_URL; ?>index.php" style="color: var(--secondary-text);" class="hover:text-accent-primary transition">Home</a>
                    <a href="<?php echo BASE_URL; ?>products.php" style="color: var(--secondary-text);" class="hover:text-accent-primary transition">Produk</a>
                    
                    <?php if ($isLoggedIn): ?>
                        <!-- Admin/Manager/Cashier Menu -->
                        <?php if ($userRole === 'Admin'): ?>
                            <a href="<?php echo BASE_URL; ?>views/admin/dashboard.php" style="color: var(--secondary-text);" class="hover:text-accent-primary transition">Dashboard</a>
                        <?php elseif ($userRole === 'Manager'): ?>
                            <a href="<?php echo BASE_URL; ?>views/manager/dashboard.php" style="color: var(--secondary-text);" class="hover:text-accent-primary transition">Dashboard</a>
                            <a href="<?php echo BASE_URL; ?>views/manager/reports.php" style="color: var(--secondary-text);" class="hover:text-accent-primary transition">Laporan</a>
                        <?php elseif ($userRole === 'Cashier'): ?>
                            <a href="<?php echo BASE_URL; ?>views/cashier/dashboard.php" style="color: var(--secondary-text);" class="hover:text-accent-primary transition">Dashboard</a>
                            <a href="<?php echo BASE_URL; ?>views/cashier/pos.php" style="color: var(--secondary-text);" class="hover:text-accent-primary transition">POS</a>
                        <?php elseif ($userRole === 'Customer'): ?>
                            <a href="<?php echo BASE_URL; ?>views/customer/profile.php" style="color: var(--secondary-text);" class="hover:text-accent-primary transition">Profil</a>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>

                <!-- Right Side Icons & Auth -->
                <div class="flex items-center space-x-4">
                    <?php if ($isLoggedIn && $userRole === 'Customer'): ?>
                        <!-- Cart Icon -->
                        <a href="<?php echo BASE_URL; ?>views/customer/cart.php" class="relative transition" style="color: var(--secondary-text);">
                            <i class="fas fa-shopping-cart text-xl"></i>
                            <?php if ($cartCount > 0): ?>
                                <span style="background-color: var(--accent-secondary);" class="absolute -top-2 -right-2 text-white text-xs rounded-full w-5 h-5 flex items-center justify-center">
                                    <?php echo $cartCount; ?>
                                </span>
                            <?php endif; ?>
                        </a>
                    <?php endif; ?>

                    <!-- Theme Toggle Button -->
                    <button data-theme-toggle class="theme-toggle" title="Toggle Dark/Light Mode">
                        <i class="fas fa-moon"></i>
                    </button>

                    <!-- User Dropdown -->
                    <?php if ($isLoggedIn): ?>
                        <div class="relative" x-data="{ open: false }">
                            <button @click="open = !open" class="flex items-center space-x-2 transition" style="color: var(--secondary-text);">
                                <i class="fas fa-user-circle text-xl"></i>
                                <span class="hidden sm:inline text-sm font-medium"><?php echo ucfirst($_SESSION['role']); ?></span>
                                <i class="fas fa-chevron-down text-xs"></i>
                            </button>
                            
                            <div x-show="open" @click.away="open = false" style="background-color: var(--secondary-bg); border: 1px solid var(--border-color); box-shadow: 0 10px 15px -3px var(--shadow-color);" class="absolute right-0 mt-2 w-48 rounded-lg py-2 z-50">
                                <div style="color: var(--secondary-text); border-bottom: 1px solid var(--border-color);" class="px-4 py-2 text-sm">
                                    <?php echo $_SESSION['name'] ?? 'User'; ?>
                                </div>
                                
                                <?php if ($userRole === 'Customer'): ?>
                                    <a href="<?php echo BASE_URL; ?>views/customer/profile.php" style="color: var(--primary-text);" class="block px-4 py-2 transition hover:opacity-75">
                                        <i class="fas fa-user mr-2"></i> Profil
                                    </a>
                                    <a href="<?php echo BASE_URL; ?>views/customer/orders.php" style="color: var(--primary-text);" class="block px-4 py-2 transition hover:opacity-75">
                                        <i class="fas fa-history mr-2"></i> Riwayat Pesanan
                                    </a>
                                <?php elseif ($userRole === 'Admin'): ?>
                                    <a href="<?php echo BASE_URL; ?>views/admin/dashboard.php" style="color: var(--primary-text);" class="block px-4 py-2 transition hover:opacity-75">
                                        <i class="fas fa-chart-bar mr-2"></i> Dashboard
                                    </a>
                                    <a href="<?php echo BASE_URL; ?>views/admin/products.php" style="color: var(--primary-text);" class="block px-4 py-2 transition hover:opacity-75">
                                        <i class="fas fa-box mr-2"></i> Produk
                                    </a>
                                    <a href="<?php echo BASE_URL; ?>views/admin/users.php" style="color: var(--primary-text);" class="block px-4 py-2 transition hover:opacity-75">
                                        <i class="fas fa-users mr-2"></i> User
                                    </a>
                                    <a href="<?php echo BASE_URL; ?>views/admin/orders.php" style="color: var(--primary-text);" class="block px-4 py-2 transition hover:opacity-75">
                                        <i class="fas fa-file-invoice mr-2"></i> Pesanan
                                    </a>
                                <?php elseif ($userRole === 'Manager'): ?>
                                    <a href="<?php echo BASE_URL; ?>views/manager/dashboard.php" style="color: var(--primary-text);" class="block px-4 py-2 transition hover:opacity-75">
                                        <i class="fas fa-chart-bar mr-2"></i> Dashboard
                                    </a>
                                    <a href="<?php echo BASE_URL; ?>views/manager/reports.php" style="color: var(--primary-text);" class="block px-4 py-2 transition hover:opacity-75">
                                        <i class="fas fa-file-pdf mr-2"></i> Laporan
                                    </a>
                                <?php elseif ($userRole === 'Cashier'): ?>
                                    <a href="<?php echo BASE_URL; ?>views/cashier/dashboard.php" style="color: var(--primary-text);" class="block px-4 py-2 transition hover:opacity-75">
                                        <i class="fas fa-tachometer-alt mr-2"></i> Dashboard
                                    </a>
                                    <a href="<?php echo BASE_URL; ?>views/cashier/pos.php" style="color: var(--primary-text);" class="block px-4 py-2 transition hover:opacity-75">
                                        <i class="fas fa-cash-register mr-2"></i> POS
                                    </a>
                                    <a href="<?php echo BASE_URL; ?>views/cashier/verify-orders.php" style="color: var(--primary-text);" class="block px-4 py-2 transition hover:opacity-75">
                                        <i class="fas fa-check-circle mr-2"></i> Verifikasi Pesanan
                                    </a>
                                    <a href="<?php echo BASE_URL; ?>views/cashier/stock-management.php" style="color: var(--primary-text);" class="block px-4 py-2 transition hover:opacity-75">
                                        <i class="fas fa-boxes mr-2"></i> Manajemen Stok
                                    </a>
                                    <a href="<?php echo BASE_URL; ?>views/cashier/reports.php" style="color: var(--primary-text);" class="block px-4 py-2 transition hover:opacity-75">
                                        <i class="fas fa-chart-bar mr-2"></i> Laporan
                                    </a>
                                <?php endif; ?>
                                
                                <div style="border-top: 1px solid var(--border-color);" class="mt-2 pt-2">
                                    <a href="<?php echo BASE_URL; ?>logout.php" style="color: var(--accent-secondary);" class="block px-4 py-2 transition hover:opacity-75">
                                        <i class="fas fa-sign-out-alt mr-2"></i> Logout
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php else: ?>
                        <!-- Login/Register Buttons -->
                        <a href="<?php echo BASE_URL; ?>views/auth/login.php" style="color: var(--secondary-text);" class="transition font-medium hover:opacity-75">
                            <i class="fas fa-sign-in-alt mr-1"></i> Login
                        </a>
                        <a href="<?php echo BASE_URL; ?>views/auth/register.php" style="background: var(--gradient-primary); color: white;" class="px-4 py-2 rounded-lg transition hover:opacity-90">
                            Daftar
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <main class="min-h-screen">
