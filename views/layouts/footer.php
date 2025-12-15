    </main>

    <!-- Footer -->
    <footer style="background-color: var(--secondary-bg); color: var(--primary-text); border-top: 1px solid var(--border-color);" class="mt-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-8 mb-8">
                <!-- About -->
                <div>
                    <h3 style="color: var(--primary-text);" class="font-bold text-lg mb-4 flex items-center space-x-2">
                        <i class="fas fa-paw" style="color: var(--accent-primary);"></i>
                        <span>PET ZONE</span>
                    </h3>
                    <p style="color: var(--tertiary-text);" class="text-sm">
                        Toko online terpercaya untuk semua kebutuhan hewan peliharaan Anda dengan produk berkualitas dan harga terjangkau.
                    </p>
                </div>

                <!-- Links -->
                <div>
                    <h4 style="color: var(--primary-text);" class="font-bold mb-4">Navigasi</h4>
                    <ul style="color: var(--tertiary-text);" class="space-y-2 text-sm">
                        <li><a href=" . BASE_URL . "index.php" style="color: var(--tertiary-text);" class="hover:text-accent-primary transition">Home</a></li>
                        <li><a href=" . BASE_URL . "products.php" style="color: var(--tertiary-text);" class="hover:text-accent-primary transition">Produk</a></li>
                        <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'Customer'): ?>
                            <li><a href=" . BASE_URL . "views/customer/cart.php" style="color: var(--tertiary-text);" class="hover:text-accent-primary transition">Keranjang</a></li>
                            <li><a href=" . BASE_URL . "views/customer/orders.php" style="color: var(--tertiary-text);" class="hover:text-accent-primary transition">Pesanan</a></li>
                        <?php endif; ?>
                    </ul>
                </div>

                <!-- Categories -->
                <div>
                    <h4 style="color: var(--primary-text);" class="font-bold mb-4">Kategori</h4>
                    <ul style="color: var(--tertiary-text);" class="space-y-2 text-sm">
                        <li><a href=" . BASE_URL . "products.php?category=Makanan" style="color: var(--tertiary-text);" class="hover:text-accent-primary transition">Makanan</a></li>
                        <li><a href=" . BASE_URL . "products.php?category=Mainan" style="color: var(--tertiary-text);" class="hover:text-accent-primary transition">Mainan</a></li>
                        <li><a href=" . BASE_URL . "products.php?category=Kandang" style="color: var(--tertiary-text);" class="hover:text-accent-primary transition">Kandang</a></li>
                        <li><a href=" . BASE_URL . "products.php?category=Perawatan" style="color: var(--tertiary-text);" class="hover:text-accent-primary transition">Perawatan</a></li>
                    </ul>
                </div>

                <!-- Contact -->
                <div>
                    <h4 style="color: var(--primary-text);" class="font-bold mb-4">Kontak</h4>
                    <ul style="color: var(--tertiary-text);" class="space-y-2 text-sm">
                        <li class="flex items-center space-x-2">
                            <i class="fas fa-phone w-4"></i>
                            <span>+62 812-3456-7890</span>
                        </li>
                        <li class="flex items-center space-x-2">
                            <i class="fas fa-envelope w-4"></i>
                            <span>petzone@gmail.com</span>
                        </li>
                        <li class="flex items-center space-x-2">
                            <i class="fas fa-map-marker-alt w-4"></i>
                            <span>Pamulang, Tangerang Selatan</span>
                        </li>
                    </ul>
                </div>
            </div>

            <!-- Divider -->
            <div style="border-top: 1px solid var(--border-color);" class="pt-8">
                <div class="flex flex-col md:flex-row justify-between items-center">
                    <p style="color: var(--tertiary-text);" class="text-sm">
                        &copy; 2025 PET ZONE. Semua hak dilindungi.
                    </p>
                </div>
            </div>
        </div>
    </footer>

    <script>
        // Auto-hide alert messages after 5 seconds
        document.addEventListener('DOMContentLoaded', function() {
            const message = document.getElementById('message');
            if (message) {
                setTimeout(() => {
                    message.style.transition = 'opacity 0.3s';
                    message.style.opacity = '0';
                    setTimeout(() => message.remove(), 300);
                }, 5000);
            }
        });
    </script>
</body>
</html>
