<?php
session_start();
include '../../config/database.php';
include '../../config/functions.php';

// Check if user is cashier
checkRole(['Cashier']);

$pageTitle = 'POS - Transaksi Penjualan';
?>
<?php include '../layouts/header.php'; ?>

<div class="max-w-7xl mx-auto px-4 py-8">
    <div class="mb-6">
        <h1 class="text-3xl font-bold" style="color: var(--primary-text);">
            <i class="fas fa-cash-register mr-3"></i> POS - Transaksi Penjualan
        </h1>
        <p style="color: var(--tertiary-text);">Kelola penjualan dan transaksi dengan cepat</p>
    </div>

    <?php displayMessage(); ?>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- LEFT SIDE: PRODUCT SEARCH & CATALOG -->
        <div class="lg:col-span-2">
            <div style="background-color: var(--secondary-bg); border: 1px solid var(--border-color);" class="rounded-lg shadow-lg p-6 mb-6">
                <h2 class="text-xl font-bold mb-4" style="color: var(--primary-text);">
                    <i class="fas fa-search mr-2"></i> Cari & Tambah Produk
                </h2>

                <!-- SEARCH & BARCODE INPUT -->
                <div class="mb-6">
                    <label style="color: var(--primary-text);" class="block text-sm font-bold mb-2">Pencarian Produk / Barcode</label>
                    <div class="flex gap-2">
                        <input type="text" id="productSearch" placeholder="Ketik nama produk atau scan barcode..." 
                               style="background-color: var(--primary-bg); border: 1px solid var(--border-color); color: var(--primary-text);"
                               class="flex-1 px-4 py-2 rounded focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <button id="searchBtn" class="bg-blue-500 text-white px-6 py-2 rounded hover:bg-blue-600 transition">
                            <i class="fas fa-search"></i> Cari
                        </button>
                    </div>
                    <small style="color: var(--tertiary-text);" class="mt-2 block">💡 Tip: Mulai ketik untuk pencarian real-time atau scan barcode langsung</small>
                </div>

                <!-- CATEGORY TABS -->
                <div class="mb-6 border-b" style="border-color: var(--border-color);">
                    <div class="flex gap-2 overflow-x-auto pb-3">
                        <button class="category-btn px-4 py-2 rounded whitespace-nowrap active" data-category="all" style="background-color: var(--primary-bg); color: var(--primary-text);">
                            Semua Kategori
                        </button>
                        <button class="category-btn px-4 py-2 rounded whitespace-nowrap" data-category="Makanan" style="background-color: var(--primary-bg); color: var(--primary-text);">
                            🍖 Makanan
                        </button>
                        <button class="category-btn px-4 py-2 rounded whitespace-nowrap" data-category="Mainan" style="background-color: var(--primary-bg); color: var(--primary-text);">
                            🎾 Mainan
                        </button>
                        <button class="category-btn px-4 py-2 rounded whitespace-nowrap" data-category="Kandang" style="background-color: var(--primary-bg); color: var(--primary-text);">
                            🏠 Kandang
                        </button>
                        <button class="category-btn px-4 py-2 rounded whitespace-nowrap" data-category="Suplemen" style="background-color: var(--primary-bg); color: var(--primary-text);">
                            💊 Suplemen
                        </button>
                        <button class="category-btn px-4 py-2 rounded whitespace-nowrap" data-category="Perawatan" style="background-color: var(--primary-bg); color: var(--primary-text);">
                            🧴 Perawatan
                        </button>
                        <button class="category-btn px-4 py-2 rounded whitespace-nowrap" data-category="Peralatan" style="background-color: var(--primary-bg); color: var(--primary-text);">
                            🔧 Peralatan
                        </button>
                    </div>
                </div>

                <!-- PRODUCT LIST -->
                <div id="productList" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <!-- Products will be loaded here via AJAX -->
                    <div class="text-center py-8" style="color: var(--tertiary-text);">
                        <p><i class="fas fa-box-open mr-2"></i> Muat produk...</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- RIGHT SIDE: SHOPPING CART & CHECKOUT -->
        <div class="lg:col-span-1">
            <!-- CART ITEMS -->
            <div style="background-color: var(--secondary-bg); border: 1px solid var(--border-color);" class="rounded-lg shadow-lg p-6 sticky top-20">
                <h2 class="text-xl font-bold mb-4" style="color: var(--primary-text);">
                    <i class="fas fa-shopping-cart mr-2"></i> Keranjang
                </h2>

                <div id="cartItems" class="space-y-3 mb-6" style="max-height: 400px; overflow-y-auto;">
                    <!-- Cart items will be displayed here -->
                    <div class="text-center py-8" style="color: var(--tertiary-text);">
                        <i class="fas fa-inbox text-3xl mb-2"></i>
                        <p>Keranjang kosong</p>
                    </div>
                </div>

                <!-- CART SUMMARY -->
                <div style="border-top: 2px solid var(--border-color);" class="pt-4 space-y-3">
                    <div class="flex justify-between" style="color: var(--primary-text);">
                        <span>Subtotal:</span>
                        <span id="subtotalAmount" class="font-bold">Rp 0</span>
                    </div>
                    
                    <div class="flex justify-between items-center">
                        <label style="color: var(--primary-text);" class="text-sm font-bold">Diskon:</label>
                        <div class="flex gap-2">
                            <input type="number" id="discountAmount" placeholder="Rp" min="0" 
                                   style="background-color: var(--primary-bg); border: 1px solid var(--border-color); color: var(--primary-text);"
                                   class="w-24 px-2 py-1 rounded text-sm">
                            <button id="applyDiscountBtn" class="bg-amber-500 text-white px-3 py-1 rounded hover:bg-amber-600 text-sm transition">
                                Terapkan
                            </button>
                        </div>
                    </div>

                    <div id="discountInfo" class="text-sm" style="color: var(--tertiary-text); display: none;">
                        Diskon: <span id="discountDisplay" class="font-bold">Rp 0</span>
                    </div>

                    <div class="flex justify-between text-lg font-bold" style="color: var(--primary-text); border-top: 1px solid var(--border-color); padding-top: 8px;">
                        <span>Total:</span>
                        <span id="totalAmount" class="text-green-600">Rp 0</span>
                    </div>
                </div>

                <!-- ACTION BUTTONS -->
                <div class="mt-6 space-y-3">
                    <button id="checkoutBtn" disabled class="w-full bg-green-600 text-white py-3 rounded font-bold hover:bg-green-700 disabled:opacity-50 disabled:cursor-not-allowed transition">
                        <i class="fas fa-money-check mr-2"></i> Lanjut Pembayaran
                    </button>
                    <button id="resetBtn" class="w-full bg-gray-500 text-white py-2 rounded font-bold hover:bg-gray-600 transition">
                        <i class="fas fa-redo mr-2"></i> Reset Keranjang
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- MODAL: Quantity Input -->
<div id="quantityModal" class="hidden fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
    <div style="background-color: var(--secondary-bg);" class="rounded-lg p-8 max-w-sm w-full shadow-2xl">
        <h3 id="modalProductName" class="text-xl font-bold mb-4" style="color: var(--primary-text);"></h3>
        
        <div class="mb-4">
            <label style="color: var(--primary-text);" class="block text-sm font-bold mb-2">Jumlah:</label>
            <input type="number" id="quantityInput" value="1" min="1" 
                   style="background-color: var(--primary-bg); border: 1px solid var(--border-color); color: var(--primary-text);"
                   class="w-full px-4 py-2 rounded focus:outline-none focus:ring-2 focus:ring-blue-500">
            <small style="color: var(--tertiary-text);" id="stockWarning" class="mt-2 block"></small>
        </div>

        <div id="priceInfo" class="mb-6 p-3 rounded" style="background-color: var(--primary-bg);">
            <div class="flex justify-between mb-2">
                <span style="color: var(--tertiary-text);">Harga per item:</span>
                <span id="unitPrice" class="font-bold" style="color: var(--primary-text);">Rp 0</span>
            </div>
            <div class="flex justify-between">
                <span style="color: var(--tertiary-text);">Total item:</span>
                <span id="itemTotal" class="font-bold text-green-600">Rp 0</span>
            </div>
        </div>

        <div class="flex gap-3">
            <button id="cancelQuantityBtn" class="flex-1 bg-gray-500 text-white py-2 rounded hover:bg-gray-600 transition">
                Batal
            </button>
            <button id="confirmQuantityBtn" class="flex-1 bg-blue-500 text-white py-2 rounded hover:bg-blue-600 transition font-bold">
                <i class="fas fa-plus mr-2"></i> Tambah
            </button>
        </div>
    </div>
</div>

<style>
    #productList > div {
        transition: all 0.2s ease;
    }

    .product-btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 8px rgba(0,0,0,0.15);
    }

    .category-btn.active {
        background-color: var(--primary-accent) !important;
        color: white !important;
    }

    .cart-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 8px;
        border-radius: 6px;
        background-color: var(--primary-bg);
        border-left: 3px solid var(--primary-accent);
    }

    .qty-control {
        display: flex;
        gap: 2px;
    }

    .qty-control button {
        width: 24px;
        height: 24px;
        padding: 0;
        font-size: 12px;
    }
</style>

<script>
let cart = {};
let selectedProduct = null;
let currentProducts = [];

// Load products on page load
document.addEventListener('DOMContentLoaded', function() {
    loadProducts();
});

// Load products with search/filter
function loadProducts(search = '', category = 'all') {
    fetch('../../api/cashier/get-products.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            search: search,
            category: category
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            currentProducts = data.products;
            displayProducts(data.products);
        }
    })
    .catch(error => console.error('Error:', error));
}

function displayProducts(products) {
    const productList = document.getElementById('productList');
    
    if (products.length === 0) {
        productList.innerHTML = '<div class="col-span-full text-center py-8" style="color: var(--tertiary-text);"><i class="fas fa-search text-3xl mb-2"></i><p>Produk tidak ditemukan</p></div>';
        return;
    }

    productList.innerHTML = products.map(product => `
        <button class="product-btn p-4 rounded border transition" style="background-color: var(--primary-bg); border-color: var(--border-color); text-align: left; color: var(--primary-text);" onclick="selectProduct(${product.id})">
            <div class="font-bold text-sm truncate">${product.name}</div>
            <div style="color: var(--tertiary-text);" class="text-xs mb-2">${product.category}</div>
            <div class="flex justify-between items-center">
                <span class="text-green-600 font-bold">Rp ${product.price.toLocaleString('id-ID')}</span>
                <span style="background-color: var(--secondary-bg);" class="text-xs px-2 py-1 rounded">
                    ${product.stock} stok
                </span>
            </div>
        </button>
    `).join('');
}

// Select product and show quantity modal
function selectProduct(productId) {
    // Convert to number to ensure proper comparison
    productId = parseInt(productId);
    
    const product = currentProducts.find(p => parseInt(p.id) === productId);
    
    if (!product) {
        console.error('Product not found:', productId, 'Available products:', currentProducts);
        alert('Produk tidak ditemukan!');
        return;
    }

    selectedProduct = product;
    document.getElementById('modalProductName').textContent = product.name;
    document.getElementById('unitPrice').textContent = 'Rp ' + parseInt(product.price).toLocaleString('id-ID');
    document.getElementById('quantityInput').value = 1;
    document.getElementById('quantityInput').max = parseInt(product.stock);
    document.getElementById('stockWarning').textContent = `Stok tersedia: ${product.stock}`;

    updateItemTotal();
    document.getElementById('quantityModal').classList.remove('hidden');
}

// Update item total in modal
document.getElementById('quantityInput')?.addEventListener('input', updateItemTotal);

function updateItemTotal() {
    if (!selectedProduct) return;
    
    const quantity = parseInt(document.getElementById('quantityInput').value) || 1;
    const price = parseInt(selectedProduct.price) || 0;
    const total = price * quantity;
    document.getElementById('itemTotal').textContent = 'Rp ' + total.toLocaleString('id-ID');
}

// Confirm add to cart
document.getElementById('confirmQuantityBtn')?.addEventListener('click', function() {
    if (!selectedProduct) {
        alert('Produk tidak valid!');
        return;
    }
    
    const quantity = parseInt(document.getElementById('quantityInput').value) || 1;
    
    if (quantity > parseInt(selectedProduct.stock)) {
        alert('Jumlah melebihi stok tersedia!');
        return;
    }

    if (quantity <= 0) {
        alert('Jumlah harus lebih dari 0!');
        return;
    }

    const productId = parseInt(selectedProduct.id);
    
    if (!cart[productId]) {
        cart[productId] = {
            ...selectedProduct,
            quantity: 0
        };
    }

    cart[productId].quantity += quantity;
    updateCartDisplay();
    
    document.getElementById('quantityModal').classList.add('hidden');
    selectedProduct = null;
});

// Cancel quantity modal
document.getElementById('cancelQuantityBtn')?.addEventListener('click', function() {
    document.getElementById('quantityModal').classList.add('hidden');
});

// Close modal on ESC
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        document.getElementById('quantityModal').classList.add('hidden');
    }
});

// Search functionality
document.getElementById('productSearch')?.addEventListener('input', function(e) {
    loadProducts(e.target.value);
});

document.getElementById('searchBtn')?.addEventListener('click', function() {
    const search = document.getElementById('productSearch').value;
    loadProducts(search);
});

// Category filter
document.querySelectorAll('.category-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        document.querySelectorAll('.category-btn').forEach(b => b.classList.remove('active'));
        this.classList.add('active');
        
        const category = this.dataset.category;
        const search = document.getElementById('productSearch').value;
        
        if (category === 'all') {
            loadProducts(search);
        } else {
            fetch('../../api/cashier/get-products.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    search: search,
                    category: category
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    currentProducts = data.products;
                    displayProducts(data.products);
                }
            });
        }
    });
});

// Update cart display
function updateCartDisplay() {
    const cartItems = document.getElementById('cartItems');
    const items = Object.values(cart);

    if (items.length === 0) {
        cartItems.innerHTML = '<div class="text-center py-8" style="color: var(--tertiary-text);"><i class="fas fa-inbox text-3xl mb-2"></i><p>Keranjang kosong</p></div>';
        document.getElementById('checkoutBtn').disabled = true;
    } else {
        cartItems.innerHTML = items.map(item => `
            <div class="cart-item">
                <div style="color: var(--primary-text);" class="flex-1">
                    <div class="font-bold text-sm">${item.name}</div>
                    <div style="color: var(--tertiary-text);" class="text-xs">Rp ${item.price.toLocaleString('id-ID')}</div>
                </div>
                <div class="flex gap-2 items-center">
                    <div class="qty-control">
                        <button onclick="updateQty(${item.id}, -1)" class="bg-red-500 text-white rounded">−</button>
                        <span style="width: 30px; text-align: center; color: var(--primary-text);">${item.quantity}</span>
                        <button onclick="updateQty(${item.id}, 1)" class="bg-green-500 text-white rounded" ${item.quantity >= item.stock ? 'disabled' : ''}>+</button>
                    </div>
                    <button onclick="removeFromCart(${item.id})" class="bg-gray-500 text-white px-2 py-1 text-xs rounded hover:bg-gray-600">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
            </div>
        `).join('');
        document.getElementById('checkoutBtn').disabled = false;
    }

    updateSummary();
}

// Update quantity in cart
function updateQty(productId, change) {
    if (cart[productId]) {
        const newQty = cart[productId].quantity + change;
        if (newQty <= 0) {
            removeFromCart(productId);
        } else if (newQty <= cart[productId].stock) {
            cart[productId].quantity = newQty;
            updateCartDisplay();
        } else {
            alert('Stok tidak cukup!');
        }
    }
}

// Remove from cart
function removeFromCart(productId) {
    delete cart[productId];
    updateCartDisplay();
}

// Update summary
function updateSummary() {
    const items = Object.values(cart);
    const subtotal = items.reduce((sum, item) => {
        const price = parseInt(item.price) || 0;
        const quantity = parseInt(item.quantity) || 0;
        return sum + (price * quantity);
    }, 0);
    
    const discount = parseInt(document.getElementById('discountAmount').value) || 0;
    const total = subtotal - discount;

    document.getElementById('subtotalAmount').textContent = 'Rp ' + subtotal.toLocaleString('id-ID');
    document.getElementById('totalAmount').textContent = 'Rp ' + Math.max(0, total).toLocaleString('id-ID');
}

// Apply discount
document.getElementById('applyDiscountBtn')?.addEventListener('click', function() {
    const discount = parseInt(document.getElementById('discountAmount').value) || 0;
    if (discount < 0) {
        alert('Diskon tidak boleh negatif!');
        return;
    }
    
    document.getElementById('discountInfo').style.display = 'block';
    document.getElementById('discountDisplay').textContent = 'Rp ' + discount.toLocaleString('id-ID');
    updateSummary();
});

// Checkout
document.getElementById('checkoutBtn')?.addEventListener('click', function() {
    if (Object.keys(cart).length === 0) {
        alert('Keranjang kosong!');
        return;
    }
    
    // Store cart data in session storage for next page
    sessionStorage.setItem('posCart', JSON.stringify(cart));
    sessionStorage.setItem('posDiscount', document.getElementById('discountAmount').value || '0');
    window.location.href = 'checkout.php';
});

// Reset cart
document.getElementById('resetBtn')?.addEventListener('click', function() {
    if (confirm('Yakin ingin mereset keranjang?')) {
        cart = {};
        document.getElementById('discountAmount').value = '';
        document.getElementById('discountInfo').style.display = 'none';
        updateCartDisplay();
    }
});
</script>

<?php include '../layouts/footer.php'; ?>
