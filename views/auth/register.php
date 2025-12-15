<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
include __DIR__ . '/../../config/database.php';
include __DIR__ . '/../../config/functions.php';

// Redirect if already logged in
if (isLoggedIn()) {
    redirect('/TokoHewan/index.php');
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitize($_POST['name'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $password_confirm = $_POST['password_confirm'] ?? '';
    $phone = sanitize($_POST['phone'] ?? '');

    // Validation
    if (empty($name) || empty($email) || empty($password) || empty($password_confirm)) {
        $error = 'Semua field harus diisi!';
    } elseif ($password !== $password_confirm) {
        $error = 'Password tidak cocok!';
    } elseif (strlen($password) < 6) {
        $error = 'Password minimal 6 karakter!';
    } else {
        // Check if email already exists
        $query = "SELECT id FROM users WHERE email = '$email'";
        $result = $conn->query($query);

        if ($result->num_rows > 0) {
            $error = 'Email sudah terdaftar!';
        } else {
            // Hash password
            $hashedPassword = hashPassword($password);

            // Insert new user
            $query = "INSERT INTO users (name, email, password, role, phone) VALUES 
                      ('$name', '$email', '$hashedPassword', 'Customer', '$phone')";

            if ($conn->query($query)) {
                $success = 'Registrasi berhasil! Silakan login.';
                // Redirect after 2 seconds
                header('Refresh: 2; url=/TokoHewan/views/auth/login.php');
            } else {
                $error = 'Terjadi kesalahan saat registrasi: ' . $conn->error;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrasi - PET ZONE</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/theme.css">
    <script src="<?php echo BASE_URL; ?>assets/js/theme.js"></script>
    <style>
        body {
            background: linear-gradient(135deg, var(--primary-bg) 0%, var(--secondary-bg) 100%);
        }
        .auth-card {
            background-color: var(--secondary-bg);
            border: 1px solid var(--border-color);
        }
        .auth-header {
            background: var(--gradient-primary);
        }
        /* Button text color - white in light mode, black in dark mode */
        .register-btn {
            color: #ffffff;
        }
        html.dark-mode .register-btn {
            color: #000000;
        }
        /* Icon colors - black in light mode, white in dark mode */
        .register-icon {
            color: #000000;
        }
        html.dark-mode .register-icon {
            color: #ffffff;
        }
        /* Header text - white in light mode, black in dark mode */
        .header-title {
            color: #ffffff;
        }
        html.dark-mode .header-title {
            color: #000000;
        }
        .header-subtitle {
            color: rgba(255, 255, 255, 0.9) !important;
        }
        html.dark-mode .header-subtitle {
            color: #000000 !important;
        }
        /* Header icon - white in light mode, black in dark mode */
        .header-icon {
            color: #ffffff;
        }
        html.dark-mode .header-icon {
            color: #000000;
        }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
    <div class="w-full max-w-md">
        <!-- Theme Toggle -->
        <div class="flex justify-end mb-4">
            <button data-theme-toggle class="theme-toggle" style="font-size: 1.5rem;">
                <i class="fas fa-moon"></i>
            </button>
        </div>

        <!-- Card -->
        <div class="auth-card rounded-2xl shadow-2xl overflow-hidden">
            <!-- Header -->
            <div class="auth-header px-8 py-10 text-center">
                <i class="fas fa-paw text-5xl mb-4 block header-icon"></i>
                <h1 class="text-3xl font-bold header-title">PET ZONE</h1>
                <p class="mt-2 text-lg header-subtitle">Buat akun baru</p>
            </div>

            <!-- Form -->
            <form method="POST" class="p-8">
                <!-- Success Message -->
                <?php if ($success): ?>
                    <div style="background-color: rgba(16, 185, 129, 0.1); color: var(--accent-success); border-left: 4px solid var(--accent-success);" class="mb-4 p-4 rounded-lg flex items-center space-x-2">
                        <i class="fas fa-check-circle"></i>
                        <span><?php echo $success; ?></span>
                    </div>
                <?php endif; ?>

                <!-- Error Message -->
                <?php if ($error): ?>
                    <div style="background-color: rgba(239, 68, 68, 0.1); color: var(--accent-secondary); border-left: 4px solid var(--accent-secondary);" class="mb-4 p-4 rounded-lg flex items-center space-x-2">
                        <i class="fas fa-exclamation-circle"></i>
                        <span><?php echo $error; ?></span>
                    </div>
                <?php endif; ?>

                <!-- Name -->
                <div class="mb-4">
                    <label style="color: var(--primary-text);" class="block font-semibold mb-2">
                        <i class="fas fa-user mr-2 register-icon"></i> Nama Lengkap
                    </label>
                    <input type="text" name="name" required 
                           style="background-color: var(--tertiary-bg); color: var(--primary-text); border-color: var(--border-color);"
                           class="w-full px-4 py-3 border rounded-lg focus:ring-2 focus:ring-offset-0 focus:outline-none transition"
                           placeholder="Nama lengkap Anda">
                </div>

                <!-- Email -->
                <div class="mb-4">
                    <label style="color: var(--primary-text);" class="block font-semibold mb-2">
                        <i class="fas fa-envelope mr-2 register-icon"></i> Email
                    </label>
                    <input type="email" name="email" required 
                           style="background-color: var(--tertiary-bg); color: var(--primary-text); border-color: var(--border-color);"
                           class="w-full px-4 py-3 border rounded-lg focus:ring-2 focus:ring-offset-0 focus:outline-none transition"
                           placeholder="Email Anda">
                </div>

                <!-- Phone -->
                <div class="mb-4">
                    <label style="color: var(--primary-text);" class="block font-semibold mb-2">
                        <i class="fas fa-phone mr-2 register-icon"></i> No. Telepon
                    </label>
                    <input type="tel" name="phone" 
                           style="background-color: var(--tertiary-bg); color: var(--primary-text); border-color: var(--border-color);"
                           class="w-full px-4 py-3 border rounded-lg focus:ring-2 focus:ring-offset-0 focus:outline-none transition"
                           placeholder="Nomor telepon (opsional)">
                </div>

                <!-- Password -->
                <div class="mb-4">
                    <label style="color: var(--primary-text);" class="block font-semibold mb-2">
                        <i class="fas fa-lock mr-2 register-icon"></i> Password
                    </label>
                    <input type="password" name="password" required 
                           style="background-color: var(--tertiary-bg); color: var(--primary-text); border-color: var(--border-color);"
                           class="w-full px-4 py-3 border rounded-lg focus:ring-2 focus:ring-offset-0 focus:outline-none transition"
                           placeholder="Minimal 6 karakter">
                </div>

                <!-- Confirm Password -->
                <div class="mb-6">
                    <label style="color: var(--primary-text);" class="block font-semibold mb-2">
                        <i class="fas fa-lock mr-2 register-icon"></i> Konfirmasi Password
                    </label>
                    <input type="password" name="password_confirm" required 
                           style="background-color: var(--tertiary-bg); color: var(--primary-text); border-color: var(--border-color);"
                           class="w-full px-4 py-3 border rounded-lg focus:ring-2 focus:ring-offset-0 focus:outline-none transition"
                           placeholder="Ulangi password">
                </div>

                <!-- Submit Button -->
                <button type="submit" style="background: var(--gradient-primary);" class="register-btn w-full font-bold py-3 rounded-lg hover:shadow-lg transition mb-6">
                    <i class="fas fa-user-plus mr-2"></i> Daftar
                </button>
            </form>

            <!-- Login Link -->
            <div style="border-top: 1px solid var(--border-color);" class="px-8 py-8 text-center">
                <p style="color: var(--primary-text);" class="mb-4">
                    Sudah punya akun? 
                    <a href="login.php" style="color: var(--accent-primary);" class="font-bold hover:opacity-80 transition">Login di sini</a>
                </p>
                <a href=" . BASE_URL . "index.php" style="color: var(--tertiary-text);" class="hover:opacity-75 transition text-sm">← Kembali ke Home</a>
            </div>
        </div>
    </div>
</body>
</html>
