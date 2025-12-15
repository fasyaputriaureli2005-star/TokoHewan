<?php
session_start();
include 'config/database.php';
include 'config/functions.php';

$pageTitle = 'Halaman Contoh';
?>
<?php include 'views/layouts/header.php'; ?>

<!-- Breadcrumb -->
<div style="background-color: var(--secondary-bg); border-bottom: 1px solid var(--border-color);" class="px-4 py-4">
    <div class="max-w-7xl mx-auto">
        <nav style="color: var(--secondary-text);" class="flex text-sm">
            <a href="index.php" style="color: var(--accent-primary);" class="hover:opacity-75">Home</a>
            <span class="mx-2">/</span>
            <span style="color: var(--primary-text);" class="font-semibold">Halaman Contoh</span>
        </nav>
    </div>
</div>

<!-- Main Content -->
<div style="background-color: var(--primary-bg);" class="min-h-screen">
    <div class="max-w-7xl mx-auto px-4 py-12">
        
        <!-- Page Title -->
        <h1 style="color: var(--primary-text);" class="text-4xl font-bold mb-4">Halaman Contoh dengan Dark Mode</h1>
        <p style="color: var(--secondary-text);" class="text-lg mb-8">Contoh lengkap implementasi dark mode di halaman baru</p>

        <!-- Two Column Layout -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 mb-8">
            
            <!-- Main Content Column -->
            <div class="lg:col-span-2">
                
                <!-- Section 1: Card -->
                <div style="background-color: var(--secondary-bg); border: 1px solid var(--border-color);" class="card rounded-lg mb-8">
                    <div class="card-header">
                        <h2 style="color: var(--primary-text);" class="text-2xl font-bold">
                            <i class="fas fa-lightbulb" style="color: var(--accent-primary);"></i>
                            Fitur Utama
                        </h2>
                    </div>
                    <div class="card-body">
                        <p style="color: var(--secondary-text);" class="mb-4">
                            Lorem ipsum dolor sit amet, consectetur adipiscing elit. Sed do eiusmod tempor incididunt ut labore et dolore magna aliqua.
                        </p>
                        <ul class="space-y-3">
                            <li style="color: var(--secondary-text);" class="flex items-start">
                                <span style="color: var(--accent-success);" class="mr-3 mt-1">✓</span>
                                <span>Feature 1 dengan dark mode support</span>
                            </li>
                            <li style="color: var(--secondary-text);" class="flex items-start">
                                <span style="color: var(--accent-success);" class="mr-3 mt-1">✓</span>
                                <span>Feature 2 dengan CSS variables</span>
                            </li>
                            <li style="color: var(--secondary-text);" class="flex items-start">
                                <span style="color: var(--accent-success);" class="mr-3 mt-1">✓</span>
                                <span>Feature 3 dengan smooth transitions</span>
                            </li>
                        </ul>
                    </div>
                </div>

                <!-- Section 2: Alerts -->
                <div class="mb-8">
                    <h3 style="color: var(--primary-text);" class="text-xl font-bold mb-4">Contoh Alerts</h3>
                    
                    <div style="background-color: rgba(16, 185, 129, 0.1); color: var(--accent-success); border-left: 4px solid var(--accent-success);" class="alert p-4 rounded-lg mb-4">
                        <i class="fas fa-check-circle mr-2"></i>
                        <strong>Success!</strong> Ini adalah alert success dengan dark mode support
                    </div>

                    <div style="background-color: rgba(239, 68, 68, 0.1); color: var(--accent-secondary); border-left: 4px solid var(--accent-secondary);" class="alert p-4 rounded-lg mb-4">
                        <i class="fas fa-exclamation-circle mr-2"></i>
                        <strong>Error!</strong> Ini adalah alert error dengan dark mode support
                    </div>

                    <div style="background-color: rgba(245, 158, 11, 0.1); color: var(--accent-warning); border-left: 4px solid var(--accent-warning);" class="alert p-4 rounded-lg mb-4">
                        <i class="fas fa-exclamation-triangle mr-2"></i>
                        <strong>Warning!</strong> Ini adalah alert warning dengan dark mode support
                    </div>

                    <div style="background-color: rgba(6, 182, 212, 0.1); color: var(--accent-info); border-left: 4px solid var(--accent-info);" class="alert p-4 rounded-lg">
                        <i class="fas fa-info-circle mr-2"></i>
                        <strong>Info!</strong> Ini adalah alert info dengan dark mode support
                    </div>
                </div>

                <!-- Section 3: Buttons -->
                <div class="mb-8">
                    <h3 style="color: var(--primary-text);" class="text-xl font-bold mb-4">Contoh Buttons</h3>
                    <div class="flex flex-wrap gap-4">
                        <button style="background: var(--gradient-primary);" class="btn btn-primary text-white">
                            <i class="fas fa-check mr-2"></i> Primary Button
                        </button>
                        <button style="background-color: var(--secondary-bg); color: var(--primary-text); border: 1px solid var(--border-color);" class="btn">
                            <i class="fas fa-gear mr-2"></i> Secondary Button
                        </button>
                        <button style="background-color: var(--accent-danger); color: white;" class="btn">
                            <i class="fas fa-trash mr-2"></i> Danger Button
                        </button>
                        <button style="background-color: var(--accent-success); color: white;" class="btn">
                            <i class="fas fa-save mr-2"></i> Success Button
                        </button>
                    </div>
                </div>

                <!-- Section 4: Form Example -->
                <div style="background-color: var(--secondary-bg); border: 1px solid var(--border-color);" class="card rounded-lg">
                    <div class="card-header">
                        <h3 style="color: var(--primary-text);" class="text-xl font-bold">
                            <i class="fas fa-edit" style="color: var(--accent-primary);"></i>
                            Contoh Form
                        </h3>
                    </div>
                    <div class="card-body">
                        <form>
                            <div class="mb-4">
                                <label style="color: var(--primary-text);" class="block font-semibold mb-2">
                                    <i class="fas fa-user mr-2" style="color: var(--accent-primary);"></i>
                                    Nama Lengkap
                                </label>
                                <input type="text" 
                                       style="background-color: var(--tertiary-bg); color: var(--primary-text); border-color: var(--border-color);"
                                       class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-offset-0 focus:outline-none transition"
                                       placeholder="Masukkan nama Anda">
                            </div>

                            <div class="mb-4">
                                <label style="color: var(--primary-text);" class="block font-semibold mb-2">
                                    <i class="fas fa-envelope mr-2" style="color: var(--accent-primary);"></i>
                                    Email
                                </label>
                                <input type="email" 
                                       style="background-color: var(--tertiary-bg); color: var(--primary-text); border-color: var(--border-color);"
                                       class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-offset-0 focus:outline-none transition"
                                       placeholder="email@example.com">
                            </div>

                            <div class="mb-6">
                                <label style="color: var(--primary-text);" class="block font-semibold mb-2">
                                    <i class="fas fa-comment mr-2" style="color: var(--accent-primary);"></i>
                                    Pesan
                                </label>
                                <textarea rows="4"
                                          style="background-color: var(--tertiary-bg); color: var(--primary-text); border-color: var(--border-color);"
                                          class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-offset-0 focus:outline-none transition"
                                          placeholder="Tulis pesan Anda di sini..."></textarea>
                            </div>

                            <button type="submit" style="background: var(--gradient-primary);" class="btn btn-primary text-white w-full">
                                <i class="fas fa-paper-plane mr-2"></i> Kirim Pesan
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Sidebar -->
            <div class="lg:col-span-1">
                
                <!-- Info Box -->
                <div style="background-color: var(--secondary-bg); border: 1px solid var(--border-color);" class="rounded-lg p-6 mb-6">
                    <h4 style="color: var(--primary-text);" class="font-bold text-lg mb-4">
                        <i class="fas fa-info-circle" style="color: var(--accent-info);"></i>
                        Informasi Penting
                    </h4>
                    <p style="color: var(--secondary-text);" class="text-sm">
                        Semua elemen di halaman ini support dark mode dan white mode otomatis!
                    </p>
                </div>

                <!-- Statistics Box -->
                <div style="background-color: var(--secondary-bg); border: 1px solid var(--border-color);" class="rounded-lg p-6 mb-6">
                    <h4 style="color: var(--primary-text);" class="font-bold text-lg mb-4">
                        <i class="fas fa-chart-bar" style="color: var(--accent-primary);"></i>
                        Statistik
                    </h4>
                    <div class="space-y-3">
                        <div class="flex justify-between">
                            <span style="color: var(--secondary-text);">Total Users</span>
                            <strong style="color: var(--accent-primary);">1,234</strong>
                        </div>
                        <div class="border-b" style="border-color: var(--border-color);"></div>
                        <div class="flex justify-between">
                            <span style="color: var(--secondary-text);">Orders</span>
                            <strong style="color: var(--accent-success);">5,678</strong>
                        </div>
                        <div class="border-b" style="border-color: var(--border-color);"></div>
                        <div class="flex justify-between">
                            <span style="color: var(--secondary-text);">Revenue</span>
                            <strong style="color: var(--accent-warning);">$90,000</strong>
                        </div>
                    </div>
                </div>

                <!-- Badges Example -->
                <div style="background-color: var(--secondary-bg); border: 1px solid var(--border-color);" class="rounded-lg p-6">
                    <h4 style="color: var(--primary-text);" class="font-bold text-lg mb-4">
                        <i class="fas fa-tag" style="color: var(--accent-primary);"></i>
                        Contoh Badges
                    </h4>
                    <div class="flex flex-wrap gap-2">
                        <span style="background: var(--gradient-primary); color: white;" class="badge px-3 py-1 rounded text-xs font-bold">
                            Primary
                        </span>
                        <span style="background-color: rgba(16, 185, 129, 0.2); color: var(--accent-success);" class="badge px-3 py-1 rounded text-xs font-bold">
                            Success
                        </span>
                        <span style="background-color: rgba(239, 68, 68, 0.2); color: var(--accent-secondary);" class="badge px-3 py-1 rounded text-xs font-bold">
                            Danger
                        </span>
                        <span style="background-color: rgba(245, 158, 11, 0.2); color: var(--accent-warning);" class="badge px-3 py-1 rounded text-xs font-bold">
                            Warning
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Table Example -->
        <div style="background-color: var(--secondary-bg); border: 1px solid var(--border-color);" class="rounded-lg overflow-hidden">
            <div style="background-color: var(--tertiary-bg); padding: 1.5rem;">
                <h3 style="color: var(--primary-text);" class="font-bold text-lg">
                    <i class="fas fa-table" style="color: var(--accent-primary);"></i>
                    Contoh Tabel
                </h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr style="background-color: var(--tertiary-bg); border-bottom: 2px solid var(--border-color);">
                            <th style="color: var(--primary-text);" class="px-6 py-3 text-left font-bold">No</th>
                            <th style="color: var(--primary-text);" class="px-6 py-3 text-left font-bold">Nama</th>
                            <th style="color: var(--primary-text);" class="px-6 py-3 text-left font-bold">Status</th>
                            <th style="color: var(--primary-text);" class="px-6 py-3 text-left font-bold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr style="border-bottom: 1px solid var(--border-color);">
                            <td style="color: var(--secondary-text);" class="px-6 py-3">1</td>
                            <td style="color: var(--secondary-text);" class="px-6 py-3">John Doe</td>
                            <td class="px-6 py-3"><span style="background-color: rgba(16, 185, 129, 0.2); color: var(--accent-success);" class="px-3 py-1 rounded text-xs font-bold">Active</span></td>
                            <td class="px-6 py-3">
                                <button style="color: var(--accent-primary);" class="hover:opacity-75">Edit</button>
                                <span style="color: var(--border-color);" class="mx-2">|</span>
                                <button style="color: var(--accent-secondary);" class="hover:opacity-75">Delete</button>
                            </td>
                        </tr>
                        <tr style="border-bottom: 1px solid var(--border-color);">
                            <td style="color: var(--secondary-text);" class="px-6 py-3">2</td>
                            <td style="color: var(--secondary-text);" class="px-6 py-3">Jane Smith</td>
                            <td class="px-6 py-3"><span style="background-color: rgba(239, 68, 68, 0.2); color: var(--accent-secondary);" class="px-3 py-1 rounded text-xs font-bold">Inactive</span></td>
                            <td class="px-6 py-3">
                                <button style="color: var(--accent-primary);" class="hover:opacity-75">Edit</button>
                                <span style="color: var(--border-color);" class="mx-2">|</span>
                                <button style="color: var(--accent-secondary);" class="hover:opacity-75">Delete</button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include 'views/layouts/footer.php'; ?>
