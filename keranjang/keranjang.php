<?php
session_set_cookie_params(['path' => '/']);
session_start();

if (!isset($_SESSION['user'])) {
    echo "<script>alert('Silakan login terlebih dahulu.'); window.location='../home/login.php';</script>";
    exit;
}
include '../home/koneksi.php';

// Ambil isi keranjang dari session
$keranjang = isset($_SESSION['keranjang']) ? $_SESSION['keranjang'] : [];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Keranjang Belanja - Twinkle Toes</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Great+Vibes&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        :root {
            --primary:rgb(78, 77, 78);
            --primary-light:rgb(107, 107, 109);
            --primary-dark:rgb(81, 81, 82);
            --secondary: #f43f5e;
            --gray-light: #f3f4f6;
            --gray-medium: #e5e7eb;
            --gray-dark: #6b7280;
            --dark:rgb(65, 65, 65);
        }
        
        .font-twinkle {
            font-family: 'Great Vibes', cursive;
        }
        
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f9fafb;
        }
        
        .cart-item {
            transition: all 0.3s ease;
        }
        
        .cart-item:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
        }
        
        .qty-btn {
            transition: all 0.2s ease;
        }
        
        .qty-btn:hover {
            background-color: var(--primary);
            color: white;
        }
        button:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
        
        .remove-btn:hover {
            color: var(--secondary);
        }
        
        .checkout-btn {
            transition: all 0.3s ease;
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
        }
        
        .checkout-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(103, 103, 104, 0.2);
        }
        
        .loading {
            position: relative;
            opacity: 0.7;
        }
        
        .loading::after {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 16px;
            height: 16px;
            margin: -8px 0 0 -8px;
            border: 2px solid #f3f3f3;
            border-top: 2px solid var(--primary);
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        .toast {
            position: fixed;
            bottom: 20px;
            right: 20px;
            padding: 12px 20px;
            border-radius: 8px;
            background-color: var(--primary);
            color: white;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            opacity: 0;
            transform: translateY(20px);
            transition: all 0.3s ease;
            z-index: 1000;
        }
        
        .toast.show {
            opacity: 1;
            transform: translateY(0);
        }
        
        .toast.error {
            background-color: var(--secondary);
        }
    </style>
</head>
<body class="min-h-screen flex flex-col">
<?php include '../navbar.php'; ?>

<main class="flex-grow container mx-auto px-4 py-8">
    <div class="max-w-5xl mx-auto">
        <div class="flex items-center justify-between mb-8">
            <h1 class="text-2xl font-bold text-gray-900">
                <i class="fas fa-shopping-cart mr-2"></i> Keranjang Belanja
            </h1>
            <span class="text-sm text-gray-500">
                <?= count($keranjang) ?> item
            </span>
        </div>

        <?php if (empty($keranjang)): ?>
            <div class="bg-white rounded-xl shadow-sm p-8 text-center">
                <div class="mx-auto w-24 h-24 bg-gray-100 rounded-full flex items-center justify-center mb-4">
                    <i class="fas fa-shopping-cart text-3xl text-gray-400"></i>
                </div>
                <h3 class="text-lg font-medium text-gray-900 mb-2">Keranjangmu kosong</h3>
                <p class="text-gray-500 mb-6">Mulai berbelanja dan temukan produk menarik di Twinkle Toes</p>
                <a href="../home/home.php" class="inline-block px-6 py-2 bg-primary text-white rounded-lg hover:bg-primary-dark transition">
                    <i class="fas fa-arrow-left mr-2"></i> Kembali Berbelanja
                </a>
            </div>
        <?php else: ?>
            <form action="checkout.php" method="post">
                <div class="bg-white rounded-xl shadow-sm overflow-hidden">
                    <?php 
                    foreach ($keranjang as $key => $item):
                        $id_barang = $item['id_barang'];
                        $ukuran = $item['ukuran'];
                        $qty = $item['jumlah'];

                        // Ambil detail barang utama
                        $barang_query = mysqli_query($koneksi, "SELECT nama_barang, gambar, harga FROM barang WHERE id_barang = $id_barang");
                        $barang = mysqli_fetch_assoc($barang_query);

                        // Ambil stok aktual dari tabel barang_ukuran
                        $stok_ukuran_query = mysqli_prepare($koneksi, "SELECT stok FROM barang_ukuran WHERE id_barang = ? AND ukuran = ?");
                        mysqli_stmt_bind_param($stok_ukuran_query, 'is', $id_barang, $ukuran);
                        mysqli_stmt_execute($stok_ukuran_query);
                        mysqli_stmt_bind_result($stok_ukuran_query, $stok_tersedia_ukuran);
                        mysqli_stmt_fetch($stok_ukuran_query);
                        mysqli_stmt_close($stok_ukuran_query);

                        // Jika data barang atau stok ukuran tidak ditemukan, atau stoknya 0, jangan tampilkan item ini.
                        if (!$barang || $stok_tersedia_ukuran === null || $stok_tersedia_ukuran <= 0) {
                            continue; // Lewati item ini
                        }
                        
                        $gambar = htmlspecialchars($barang['gambar']);
                        $nama = htmlspecialchars($barang['nama_barang']);
                        $harga = (int)$barang['harga'];
                        
                    ?>
                    <div class="cart-item p-4 border-b border-gray-100 flex items-start md:items-center gap-4">
                        <input type="checkbox" 
                               name="items[]" 
                               class="pilih-item h-5 w-5 text-primary rounded border-gray-300 focus:ring-primary mt-1 md:mt-0" 
                               value="<?= $key ?>" 
                               onchange="updateTotal()" 
                               checked>

                        <img src="../app_sepatu1/upload/<?= $gambar ?>" 
                               alt="<?= $nama ?>" 
                               class="w-20 h-20 md:w-24 md:h-24 rounded-lg object-cover border border-gray-200">

                        <div class="flex-1">
                            <h3 class="font-medium text-gray-900 mb-1"><?= $nama ?></h3>
                            <p class="text-sm text-gray-500 mb-2">Ukuran: <?= htmlspecialchars($ukuran) ?></p>
                            <p class="text-primary font-semibold">
                                Rp <span id="harga-<?= $key ?>"><?= number_format($harga, 0, ',', '.') ?></span>
                            </p>
                        </div>

                        <div class="flex items-center gap-2">
                            <button type="button" 
                                id="btn-minus-<?= $key ?>"
                                onclick="kurang('<?= $key ?>')" 
                                class="qty-btn w-8 h-8 flex items-center justify-center rounded-full border border-gray-300 hover:border-primary">
                                <i class="fas fa-minus text-xs"></i>
                            </button>
                            <input type="text" 
                               id="qty-<?= $key ?>" 
                               value="<?= $qty ?>" 
                               data-stok="<?= $stok_tersedia_ukuran ?>" 
                               class="w-12 text-center border-0 bg-gray-100 rounded-md py-1" 
                               readonly>

                            <button type="button" 
                                id="btn-plus-<?= $key ?>"
                                onclick="tambah('<?= $key ?>')" 
                                class="qty-btn w-8 h-8 flex items-center justify-center rounded-full border border-gray-300 hover:border-primary">
                                <i class="fas fa-plus text-xs"></i>
                            </button>
                        </div>

                        <button type="button" 
                                 onclick="hapus('<?= $key ?>')" 
                                 class="remove-btn text-gray-400 hover:text-secondary ml-4">
                            <i class="fas fa-trash-alt"></i>
                        </button>
                    </div>
                    <?php endforeach; ?>
                </div>

                <div class="mt-6 bg-white rounded-xl shadow-sm p-6">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="text-lg font-medium text-gray-900">
                            <span id="terpilih">0</span> item dipilih
                        </h3>
                        <div class="text-right">
                            <p class="text-sm text-gray-500">Total Harga</p>
                            <p class="text-2xl font-bold text-primary">
                                Rp <span id="total">0</span>
                            </p>
                        </div>
                    </div>

                    <div class="flex flex-col sm:flex-row justify-end gap-3 mt-6">
                        <a href="../home/home.php" 
                           class="px-6 py-3 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 text-center transition">
                            <i class="fas fa-arrow-left mr-2"></i> Lanjut Belanja
                        </a>
                        <button  type="submit" class="checkout-btn px-6 py-3 text-white rounded-lg hover:shadow-md">
                            <i class="fas fa-credit-card mr-2"></i>Beli</a>
                        </button>
                    </div>
                </div>
            </form>
        <?php endif; ?>
    </div>
</main>

<div id="toast" class="toast"></div>

<script>
    // Fungsi untuk menampilkan toast notifikasi
    function showToast(message, isError = false) {
        const toast = document.getElementById('toast');
        toast.textContent = message;
        toast.className = isError ? 'toast error' : 'toast';
        toast.classList.add('show');
        
        setTimeout(() => {
            toast.classList.remove('show');
        }, 3000);
    }
    
    // Fungsi untuk memperbarui total harga dan jumlah item yang dipilih
    function updateTotal() {
        let checkboxes = document.querySelectorAll('.pilih-item:checked');
        let total = 0;
        let jumlahDipilih = checkboxes.length;

        checkboxes.forEach(function (cb) {
            let id = cb.value;
            let harga = parseInt(document.getElementById('harga-' + id).textContent.replace(/\./g, ''));
            let qty = parseInt(document.getElementById('qty-' + id).value);
            total += harga * qty;
        });

        document.getElementById('total').textContent = total.toLocaleString('id-ID');
        document.getElementById('terpilih').textContent = jumlahDipilih;
        updateCheckoutButtonState();
    }

    // Fungsi untuk memperbarui kuantitas di server
    function updateQuantityOnServer(key, newQuantity) {
        console.log('Mengupdate kuantitas untuk key:', key, 'qty:', newQuantity);
        
        // Tampilkan indikator loading
        const qtyInput = document.getElementById('qty-' + key);
        const btnPlus = document.getElementById('btn-plus-' + key);
        const btnMinus = document.getElementById('btn-minus-' + key);
        
        qtyInput.classList.add('loading');
        btnPlus.disabled = true;
        btnMinus.disabled = true;
        
        // Kirim permintaan AJAX ke server
        fetch('update_quantity.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `key=${key}&qty=${newQuantity}`
        })
        .then(response => {
            console.log('Response status:', response.status);
            return response.json();
        })
        .then(data => {
            console.log('Response data:', data);
            
            // Sembunyikan indikator loading
            qtyInput.classList.remove('loading');
            btnPlus.disabled = false;
            btnMinus.disabled = false;
            
            if (data.success) {
                // Perbarui stok tersedia jika diperlukan
                if (data.stok_tersedia !== undefined) {
                    qtyInput.dataset.stok = data.stok_tersedia;
                    
                    // Perbarui status tombol
                    updateQuantityButtons(qtyInput, btnPlus, btnMinus, data.stok_tersedia, newQuantity);
                }
                
                // Tampilkan notifikasi sukses
              
            } else {
                // Kembalikan ke nilai sebelumnya jika gagal
                qtyInput.value = data.old_value || 1;
                
                // Tampilkan pesan error
            
                // Perbarui status tombol dengan nilai yang dikembalikan
                if (data.stok_tersedia !== undefined) {
                    qtyInput.dataset.stok = data.stok_tersedia;
                    updateQuantityButtons(qtyInput, btnPlus, btnMinus, data.stok_tersedia, qtyInput.value);
                }
            }
            
            // Perbarui total
            updateTotal();
        })
        .catch(error => {
            console.error('Error:', error);
            qtyInput.classList.remove('loading');
            btnPlus.disabled = false;
            btnMinus.disabled = false;
            showToast('Terjadi kesalahan jaringan', true);
            updateTotal();
        });
    }

    // Fungsi untuk menambah jumlah item
    function tambah(id) {
        console.log('Tombol tambah diklik untuk id:', id);
        const qtyInput = document.getElementById('qty-' + id);
        const btnPlus = document.getElementById('btn-plus-' + id);
        const btnMinus = document.getElementById('btn-minus-' + id);
        const stok = parseInt(qtyInput.dataset.stok);
        let jumlahSekarang = parseInt(qtyInput.value);

        if (jumlahSekarang < stok) {
            jumlahSekarang++;
            qtyInput.value = jumlahSekarang;
            
            // Panggil fungsi untuk memperbarui di server
            updateQuantityOnServer(id, jumlahSekarang);
        } else {
            showToast('Stok tidak mencukupi', true);
        }

        updateQuantityButtons(qtyInput, btnPlus, btnMinus, stok, jumlahSekarang);
    }

    // Fungsi untuk mengurangi jumlah item
    function kurang(id) {
        console.log('Tombol kurang diklik untuk id:', id);
        const qtyInput = document.getElementById('qty-' + id);
        const btnPlus = document.getElementById('btn-plus-' + id);
        const btnMinus = document.getElementById('btn-minus-' + id);
        const stok = parseInt(qtyInput.dataset.stok);
        let jumlahSekarang = parseInt(qtyInput.value);

        if (jumlahSekarang > 1) {
            jumlahSekarang--;
            qtyInput.value = jumlahSekarang;
            
            // Panggil fungsi untuk memperbarui di server
            updateQuantityOnServer(id, jumlahSekarang);
        }

        updateQuantityButtons(qtyInput, btnPlus, btnMinus, stok, jumlahSekarang);
    }

    // Fungsi untuk memperbarui status tombol kuantitas
    function updateQuantityButtons(qtyInput, btnPlus, btnMinus, stok, currentQty) {
        // Tombol Plus: dinonaktifkan jika jumlah saat ini sudah mencapai atau melebihi stok
        if (currentQty >= stok) {
            btnPlus.disabled = true;
            btnPlus.classList.add('opacity-50', 'cursor-not-allowed');
        } else {
            btnPlus.disabled = false;
            btnPlus.classList.remove('opacity-50', 'cursor-not-allowed');
        }

        // Tombol Minus: dinonaktifkan jika jumlah saat ini 1 atau kurang
        if (currentQty <= 1) {
            btnMinus.disabled = true;
            btnMinus.classList.add('opacity-50', 'cursor-not-allowed');
        } else {
            btnMinus.disabled = false;
            btnMinus.classList.remove('opacity-50', 'cursor-not-allowed');
        }
        
        // Jika stok item ini 0, nonaktifkan kedua tombol dan input
        if (stok <= 0) {
            btnPlus.disabled = true;
            btnMinus.disabled = true;
            qtyInput.disabled = true;
            btnPlus.classList.add('opacity-50', 'cursor-not-allowed');
            btnMinus.classList.add('opacity-50', 'cursor-not-allowed');
            qtyInput.classList.add('bg-gray-100');
        } else {
            qtyInput.disabled = false;
            qtyInput.classList.remove('bg-gray-100');
        }
    }

    // Fungsi untuk memperbarui status tombol "Proses Checkout"
    function updateCheckoutButtonState() {
        const selectedItems = document.querySelectorAll('.pilih-item:checked');
        const checkoutButton = document.querySelector('.checkout-btn');

        if (selectedItems.length > 0) {
            checkoutButton.disabled = false;
            checkoutButton.classList.remove('opacity-50', 'cursor-not-allowed');
        } else {
            checkoutButton.disabled = true;
            checkoutButton.classList.add('opacity-50', 'cursor-not-allowed');
        }
    }

    // Fungsi untuk menghapus item dari keranjang
    function hapus(id) {
        if (confirm('Apakah Anda yakin ingin menghapus produk ini dari keranjang?')) {
            window.location.href = 'hapus_item.php?key=' + id;
        }
    }

    // Persiapan data sebelum checkout
    function prepareCheckoutData(event) {
        const form = document.querySelector('form');
        const keranjangData = <?= json_encode($keranjang) ?>; // Ambil data keranjang dari PHP

        // Hapus input hidden sebelumnya untuk menghindari duplikasi
        document.querySelectorAll('input[name="checkout_items[]"]').forEach(e => e.remove());

        let hasSelectedItems = false;
        document.querySelectorAll('.pilih-item:checked').forEach(cb => {
            const key = cb.value;
            const item = keranjangData[key];
            const jumlah = document.getElementById('qty-' + key).value;
            const stokSaatIni = parseInt(document.getElementById('qty-' + key).dataset.stok);

            if (parseInt(jumlah) > 0 && parseInt(jumlah) <= stokSaatIni) {
                const data = {
                    id_barang: item.id_barang,
                    ukuran: item.ukuran,
                    jumlah: jumlah,
                    key: key
                        };

                const hidden = document.createElement('input');
                hidden.type = 'hidden';
                hidden.name = 'checkout_items[]';
                hidden.value = JSON.stringify(data);
                form.appendChild(hidden);
                hasSelectedItems = true;
            } else {
                alert(`Jumlah produk "${item.nama}" (Ukuran: ${item.ukuran}) tidak valid atau melebihi stok.`);
                event.preventDefault();
                return;
            }
        });

        if (!hasSelectedItems) {
            alert('Pilih setidaknya satu item untuk melanjutkan checkout.');
            event.preventDefault();
        }
    }

    // Event listeners
    document.querySelector('form').addEventListener('submit', prepareCheckoutData);
    
    // Inisialisasi saat halaman dimuat
    window.addEventListener('DOMContentLoaded', () => {
        console.log('Halaman keranjang dimuat');
        updateTotal();
        // Inisialisasi status tombol kuantitas untuk setiap item di keranjang
        document.querySelectorAll('.cart-item').forEach(itemDiv => {
            const key = itemDiv.querySelector('.pilih-item').value;
            const qtyInput = document.getElementById('qty-' + key);
            const btnPlus = document.getElementById('btn-plus-' + key);
            const btnMinus = document.getElementById('btn-minus-' + key);
            const stok = parseInt(qtyInput.dataset.stok);
            const currentQty = parseInt(qtyInput.value);
            updateQuantityButtons(qtyInput, btnPlus, btnMinus, stok, currentQty);
        });
        updateCheckoutButtonState();
    });
</script>
</body>
</html>