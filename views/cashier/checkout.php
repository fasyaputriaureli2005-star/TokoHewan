<?php
session_start();
include '../../config/database.php';
include '../../config/functions.php';

// Check if user is cashier
checkRole(['Cashier']);

$pageTitle = 'Pembayaran - POS';

// Check if coming from POS
if (!isset($_SESSION['user_id'])) {
    redirect(BASE_URL . 'views/cashier/pos.php');
}

$cashier_id = $_SESSION['user_id'];
$cashier_name = $_SESSION['name'];
?>
<?php include '../layouts/header.php'; ?>

<div class="max-w-4xl mx-auto px-4 py-8">
    <div class="mb-6">
        <h1 class="text-3xl font-bold" style="color: var(--primary-text);">
            <i class="fas fa-credit-card mr-3"></i> Pembayaran Transaksi
        </h1>
        <p style="color: var(--tertiary-text);">Selesaikan pembayaran dan cetak struk</p>
    </div>

    <?php displayMessage(); ?>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- INVOICE DETAILS -->
        <div class="lg:col-span-2">
            <div style="background-color: var(--secondary-bg); border: 1px solid var(--border-color);" class="rounded-lg shadow-lg p-6 mb-6">
                <h2 class="text-xl font-bold mb-6" style="color: var(--primary-text);">
                    <i class="fas fa-receipt mr-2"></i> Detail Transaksi
                </h2>

                <!-- CUSTOMER INFO -->
                <div class="mb-8 p-4 rounded" style="background-color: var(--primary-bg);">
                    <h3 style="color: var(--primary-text);" class="font-bold mb-4">Informasi Pelanggan</h3>
                    
                    <div class="space-y-3">
                        <div>
                            <label style="color: var(--primary-text);" class="block text-sm font-bold mb-1">Tipe Pelanggan</label>
                            <div class="flex gap-4">
                                <label class="flex items-center cursor-pointer">
                                    <input type="radio" name="customerType" value="walkin" checked class="mr-2 customerTypeRadio">
                                    <span style="color: var(--primary-text);">Walk-in (Tanpa Akun)</span>
                                </label>
                                <label class="flex items-center cursor-pointer">
                                    <input type="radio" name="customerType" value="registered" class="mr-2 customerTypeRadio">
                                    <span style="color: var(--primary-text);">Pelanggan Terdaftar</span>
                                </label>
                            </div>
                        </div>

                        <div id="walkinSection">
                            <label style="color: var(--primary-text);" class="block text-sm font-bold mb-1">Nama Pelanggan</label>
                            <input type="text" id="customerName" placeholder="Nama pembeli (opsional)" 
                                   style="background-color: var(--secondary-bg); border: 1px solid var(--border-color); color: var(--primary-text);"
                                   class="w-full px-4 py-2 rounded mb-3">

                            <label style="color: var(--primary-text);" class="block text-sm font-bold mb-1">Nomor Telepon</label>
                            <input type="tel" id="customerPhone" placeholder="Nomor telepon (opsional)" 
                                   style="background-color: var(--secondary-bg); border: 1px solid var(--border-color); color: var(--primary-text);"
                                   class="w-full px-4 py-2 rounded">
                        </div>

                        <div id="registeredSection" style="display: none;">
                            <label style="color: var(--primary-text);" class="block text-sm font-bold mb-1">Cari Pelanggan</label>
                            <input type="text" id="customerSearch" placeholder="Ketik nama atau email pelanggan" 
                                   style="background-color: var(--secondary-bg); border: 1px solid var(--border-color); color: var(--primary-text);"
                                   class="w-full px-4 py-2 rounded mb-2">
                            <div id="customerList" style="border: 1px solid var(--border-color); border-radius: 6px; max-height: 200px; overflow-y: auto; display: none;">
                                <!-- Customer search results -->
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ORDER ITEMS -->
                <div class="mb-8">
                    <h3 style="color: var(--primary-text);" class="font-bold mb-4">Item Pembelian</h3>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead style="background-color: var(--primary-bg); color: var(--primary-text);">
                                <tr>
                                    <th class="px-4 py-2 text-left">Produk</th>
                                    <th class="px-4 py-2 text-center">Qty</th>
                                    <th class="px-4 py-2 text-right">Harga</th>
                                    <th class="px-4 py-2 text-right">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody id="itemList">
                                <!-- Items from POS -->
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- SPECIAL NOTES -->
                <div class="mb-6">
                    <label style="color: var(--primary-text);" class="block text-sm font-bold mb-2">Catatan (Opsional)</label>
                    <textarea id="transactionNotes" placeholder="Catatan transaksi atau alasan khusus..." 
                              style="background-color: var(--primary-bg); border: 1px solid var(--border-color); color: var(--primary-text);"
                              class="w-full px-4 py-2 rounded" rows="3"></textarea>
                </div>
            </div>
        </div>

        <!-- PAYMENT SECTION -->
        <div class="lg:col-span-1">
            <div style="background-color: var(--secondary-bg); border: 1px solid var(--border-color);" class="rounded-lg shadow-lg p-6 sticky top-20">
                <h2 class="text-xl font-bold mb-6" style="color: var(--primary-text);">
                    <i class="fas fa-money-bill-wave mr-2"></i> Pembayaran
                </h2>

                <!-- PRICE SUMMARY -->
                <div class="space-y-3 mb-6 pb-4" style="border-bottom: 2px solid var(--border-color);">
                    <div class="flex justify-between" style="color: var(--primary-text);">
                        <span>Subtotal:</span>
                        <span id="subtotal" class="font-bold">Rp 0</span>
                    </div>
                    <div class="flex justify-between" style="color: var(--primary-text);">
                        <span>Diskon:</span>
                        <span id="discount" class="font-bold text-orange-600">Rp 0</span>
                    </div>
                    <div class="flex justify-between text-lg font-bold" style="color: var(--primary-text);">
                        <span>Total:</span>
                        <span id="totalPrice" class="text-green-600">Rp 0</span>
                    </div>
                </div>

                <!-- PAYMENT METHOD -->
                <div class="mb-6">
                    <label style="color: var(--primary-text);" class="block text-sm font-bold mb-3">Metode Pembayaran</label>
                    <div class="space-y-2">
                        <label class="flex items-center p-3 rounded cursor-pointer" style="background-color: var(--primary-bg); border: 2px solid var(--primary-accent);">
                            <input type="radio" name="paymentMethod" value="Tunai" checked class="mr-3" style="accent-color: var(--primary-accent);">
                            <span style="color: var(--primary-text);">💵 Tunai</span>
                        </label>
                        <label class="flex items-center p-3 rounded cursor-pointer" style="background-color: var(--primary-bg); border: 1px solid var(--border-color);">
                            <input type="radio" name="paymentMethod" value="Kartu Debit" class="mr-3" style="accent-color: var(--primary-accent);">
                            <span style="color: var(--primary-text);">💳 Kartu Debit</span>
                        </label>
                        <label class="flex items-center p-3 rounded cursor-pointer" style="background-color: var(--primary-bg); border: 1px solid var(--border-color);">
                            <input type="radio" name="paymentMethod" value="Kartu Kredit" class="mr-3" style="accent-color: var(--primary-accent);">
                            <span style="color: var(--primary-text);">💳 Kartu Kredit</span>
                        </label>
                        <label class="flex items-center p-3 rounded cursor-pointer" style="background-color: var(--primary-bg); border: 1px solid var(--border-color);">
                            <input type="radio" name="paymentMethod" value="E-Wallet" class="mr-3" style="accent-color: var(--primary-accent);">
                            <span style="color: var(--primary-text);">📱 E-Wallet</span>
                        </label>
                        <label class="flex items-center p-3 rounded cursor-pointer" style="background-color: var(--primary-bg); border: 1px solid var(--border-color);">
                            <input type="radio" name="paymentMethod" value="Transfer Bank" class="mr-3" style="accent-color: var(--primary-accent);">
                            <span style="color: var(--primary-text);">🏦 Transfer Bank</span>
                        </label>
                    </div>
                </div>

                <!-- AMOUNT PAID (For cash only) -->
                <div id="cashPaymentSection" class="mb-6">
                    <label style="color: var(--primary-text);" class="block text-sm font-bold mb-2">Jumlah Uang Diterima</label>
                    <input type="number" id="amountPaid" placeholder="0" min="0" 
                           style="background-color: var(--primary-bg); border: 1px solid var(--border-color); color: var(--primary-text);"
                           class="w-full px-4 py-2 rounded text-lg font-bold">
                    
                    <div id="changeSection" style="display: none; margin-top: 8px; padding: 12px; border-radius: 6px; background-color: var(--primary-bg);">
                        <div class="flex justify-between mb-2" style="color: var(--primary-text);">
                            <span>Kembalian:</span>
                            <span id="change" class="font-bold text-lg">Rp 0</span>
                        </div>
                        <small style="color: var(--tertiary-text);">Pastikan uang yang diterima sudah sesuai</small>
                    </div>
                </div>

                <div id="otherPaymentSection" style="display: none; margin-bottom: 24px;">
                    <small style="color: var(--tertiary-text);" class="block">
                        <i class="fas fa-info-circle mr-1"></i> Pembayaran sudah dikonfirmasi
                    </small>
                </div>

                <!-- ACTION BUTTONS -->
                <div class="space-y-3">
                    <button id="submitBtn" class="w-full bg-green-600 text-white py-3 rounded font-bold hover:bg-green-700 transition">
                        <i class="fas fa-check mr-2"></i> Proses Pembayaran
                    </button>
                    <button id="cancelBtn" class="w-full bg-gray-500 text-white py-2 rounded hover:bg-gray-600 transition">
                        <i class="fas fa-arrow-left mr-2"></i> Kembali ke POS
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
let posCart = {};
let posDiscount = 0;
let selectedCustomer = null;

document.addEventListener('DOMContentLoaded', function() {
    // Load cart from session storage
    const cartData = sessionStorage.getItem('posCart');
    const discountData = sessionStorage.getItem('posDiscount');

    if (!cartData) {
        alert('Data keranjang tidak ditemukan!');
        window.location.href = 'pos.php';
        return;
    }

    posCart = JSON.parse(cartData);
    posDiscount = parseInt(discountData) || 0;

    displayItems();
    updatePriceSummary();
});

// Display cart items
function displayItems() {
    const itemList = document.getElementById('itemList');
    const items = Object.values(posCart);

    let html = '';
    items.forEach(item => {
        const subtotal = item.price * item.quantity;
        html += `
            <tr style="border-bottom: 1px solid var(--border-color);">
                <td class="px-4 py-3" style="color: var(--primary-text);">${item.name}</td>
                <td class="px-4 py-3 text-center" style="color: var(--primary-text);">${item.quantity}</td>
                <td class="px-4 py-3 text-right" style="color: var(--primary-text);">Rp ${item.price.toLocaleString('id-ID')}</td>
                <td class="px-4 py-3 text-right font-bold" style="color: var(--primary-text);">Rp ${subtotal.toLocaleString('id-ID')}</td>
            </tr>
        `;
    });

    itemList.innerHTML = html;
}

// Update price summary
function updatePriceSummary() {
    const items = Object.values(posCart);
    const subtotal = items.reduce((sum, item) => sum + (item.price * item.quantity), 0);
    const total = subtotal - posDiscount;

    document.getElementById('subtotal').textContent = 'Rp ' + subtotal.toLocaleString('id-ID');
    document.getElementById('discount').textContent = 'Rp ' + posDiscount.toLocaleString('id-ID');
    document.getElementById('totalPrice').textContent = 'Rp ' + Math.max(0, total).toLocaleString('id-ID');
}

// Customer type toggle
document.querySelectorAll('.customerTypeRadio').forEach(radio => {
    radio.addEventListener('change', function() {
        if (this.value === 'walkin') {
            document.getElementById('walkinSection').style.display = 'block';
            document.getElementById('registeredSection').style.display = 'none';
        } else {
            document.getElementById('walkinSection').style.display = 'none';
            document.getElementById('registeredSection').style.display = 'block';
        }
    });
});

// Payment method toggle
document.querySelectorAll('input[name="paymentMethod"]').forEach(radio => {
    radio.addEventListener('change', function() {
        if (this.value === 'Tunai') {
            document.getElementById('cashPaymentSection').style.display = 'block';
            document.getElementById('otherPaymentSection').style.display = 'none';
        } else {
            document.getElementById('cashPaymentSection').style.display = 'none';
            document.getElementById('otherPaymentSection').style.display = 'block';
        }
    });
});

// Calculate change
document.getElementById('amountPaid')?.addEventListener('input', function() {
    const total = Object.values(posCart).reduce((sum, item) => sum + (item.price * item.quantity), 0) - posDiscount;
    const amountPaid = parseInt(this.value) || 0;
    const change = amountPaid - total;

    if (amountPaid >= total) {
        document.getElementById('changeSection').style.display = 'block';
        document.getElementById('change').textContent = 'Rp ' + change.toLocaleString('id-ID');
    } else {
        document.getElementById('changeSection').style.display = 'none';
    }
});

// Submit payment
document.getElementById('submitBtn')?.addEventListener('click', function() {
    const customerType = document.querySelector('input[name="customerType"]:checked').value;
    const paymentMethod = document.querySelector('input[name="paymentMethod"]:checked').value;
    const total = Object.values(posCart).reduce((sum, item) => sum + (item.price * item.quantity), 0) - posDiscount;

    if (paymentMethod === 'Tunai') {
        const amountPaid = parseInt(document.getElementById('amountPaid').value) || 0;
        if (amountPaid < total) {
            alert('Jumlah uang tidak cukup!');
            return;
        }
    }

    // Prepare transaction data
    const transactionData = {
        customer_type: customerType,
        customer_name: customerType === 'walkin' ? (document.getElementById('customerName').value || 'Walk-in') : (selectedCustomer?.name || ''),
        customer_phone: customerType === 'walkin' ? document.getElementById('customerPhone').value : '',
        payment_method: paymentMethod,
        amount_paid: paymentMethod === 'Tunai' ? (parseInt(document.getElementById('amountPaid').value) || 0) : total,
        items: Object.values(posCart),
        subtotal: Object.values(posCart).reduce((sum, item) => sum + (item.price * item.quantity), 0),
        discount: posDiscount,
        total: total,
        notes: document.getElementById('transactionNotes').value
    };

    // Send to server
    fetch('../../api/cashier/process-payment.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify(transactionData)
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Store receipt data for printing
            sessionStorage.setItem('receiptData', JSON.stringify(data.transaction));
            window.location.href = 'receipt.php?id=' + data.transaction.id;
        } else {
            alert('Error: ' + data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Terjadi kesalahan saat memproses pembayaran');
    });
});

// Cancel
document.getElementById('cancelBtn')?.addEventListener('click', function() {
    if (confirm('Yakin ingin membatalkan dan kembali ke POS?')) {
        sessionStorage.removeItem('posCart');
        sessionStorage.removeItem('posDiscount');
        window.location.href = 'pos.php';
    }
});
</script>

<?php include '../layouts/footer.php'; ?>
