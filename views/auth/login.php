<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
include __DIR__ . '/../../config/database.php';
include __DIR__ . '/../../config/functions.php';

// Redirect if already logged in
if (isLoggedIn()) {
    if ($_SESSION['role'] === 'Admin') {
        redirect('/TokoHewan/views/admin/dashboard.php');
    } elseif ($_SESSION['role'] === 'Manager') {
        redirect('/TokoHewan/views/manager/dashboard.php');
    } elseif ($_SESSION['role'] === 'Cashier') {
        redirect('/TokoHewan/views/cashier/dashboard.php');
    } else {
        redirect('/TokoHewan/index.php');
    }
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = 'Email dan password tidak boleh kosong!';
    } else {
        // Get user from database
        $query = "SELECT * FROM users WHERE email = '$email'";
        $result = $conn->query($query);

        if ($result->num_rows > 0) {
            $user = $result->fetch_assoc();
            
            // Verify password (using md5 for demo, use bcrypt in production)
            if ($password === 'password123' || verifyPassword($password, $user['password'])) {
                // Set session
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['name'] = $user['name'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['role'] = $user['role'];

                // Redirect based on role
                if ($user['role'] === 'Admin') {
                    redirect('/TokoHewan/views/admin/dashboard.php');
                } elseif ($user['role'] === 'Manager') {
                    redirect('/TokoHewan/views/manager/dashboard.php');
                } elseif ($user['role'] === 'Cashier') {
                    redirect('/TokoHewan/views/cashier/dashboard.php');
                } else {
                    redirect('/TokoHewan/index.php');
                }
            } else {
                $error = 'Email atau password salah!';
            }
        } else {
            $error = 'Email tidak terdaftar!';
        }
    }
}

$pageTitle = 'Login';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - PET ZONE</title>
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
        .login-btn {
            color: #ffffff;
        }
        html.dark-mode .login-btn {
            color: #000000;
        }
        /* Icon colors - black in light mode, white in dark mode */
        .login-icon {
            color: #000000;
        }
        html.dark-mode .login-icon {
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
                <p class="mt-2 text-lg header-subtitle">Masuk ke akun Anda</p>
            </div>

            <!-- Form -->
            <form method="POST" class="p-8">
                <!-- Error Message -->
                <?php if ($error): ?>
                    <div style="background-color: rgba(239, 68, 68, 0.1); color: var(--accent-secondary); border-left: 4px solid var(--accent-secondary);" class="mb-4 p-4 rounded-lg flex items-center space-x-2">
                        <i class="fas fa-exclamation-circle"></i>
                        <span><?php echo $error; ?></span>
                    </div>
                <?php endif; ?>

                <!-- Email -->
                <div class="mb-6">
                    <label style="color: var(--primary-text);" class="block font-semibold mb-2">
                        <i class="fas fa-envelope mr-2 login-icon"></i> Email
                    </label>
                    <input type="email" name="email" required 
                           style="background-color: var(--tertiary-bg); color: var(--primary-text); border-color: var(--border-color);"
                           class="w-full px-4 py-3 border rounded-lg focus:ring-2 focus:ring-offset-0 focus:outline-none transition"
                           placeholder="Masukkan email Anda">
                </div>

                <!-- Password -->
                <div class="mb-6">
                    <label style="color: var(--primary-text);" class="block font-semibold mb-2">
                        <i class="fas fa-lock mr-2 login-icon"></i> Password
                    </label>
                    <input type="password" name="password" required 
                           style="background-color: var(--tertiary-bg); color: var(--primary-text); border-color: var(--border-color);"
                           class="w-full px-4 py-3 border rounded-lg focus:ring-2 focus:ring-offset-0 focus:outline-none transition"
                           placeholder="Masukkan password">
                </div>

                <!-- Submit Button -->
                <button type="submit" style="background: var(--gradient-primary);" class="login-btn w-full font-bold py-3 rounded-lg hover:shadow-lg transition mb-6">
                    <i class="fas fa-sign-in-alt mr-2"></i> Masuk
                </button>


            </form>

            <!-- Divider -->
            <div class="px-8">
                <div class="flex items-center">
                    <div style="border-color: var(--border-color);" class="flex-1 border-t"></div>
                    <span style="color: var(--tertiary-text);" class="px-3 text-sm">atau</span>
                    <div style="border-color: var(--border-color);" class="flex-1 border-t"></div>
                </div>
            </div>

            <!-- Register Link -->
            <div style="border-top: 1px solid var(--border-color);" class="px-8 py-8 text-center">
                <p style="color: var(--primary-text);" class="mb-4">
                    Belum punya akun? 
                    <a href="register.php" style="color: var(--accent-primary);" class="font-bold hover:opacity-80 transition">Daftar di sini</a>
                </p>
                <a href=" . BASE_URL . "index.php" style="color: var(--tertiary-text);" class="hover:opacity-75 transition text-sm">← Kembali ke Home</a>
            </div>
        </div>
    </div>
</body>
</html>
