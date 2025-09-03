<?php
session_start();
include '../home/koneksi.php';

if (!isset($_GET['id_barang'])) {
    die('ID produk tidak ditemukan!');
}
$id = intval($_GET['id_barang']);

// Get product data
$query = mysqli_query($koneksi, "SELECT * FROM barang WHERE id_barang = $id");
$produk = mysqli_fetch_assoc($query);

if (!$produk) {
    die('Produk tidak ditemukan!');
}

// Fetch ALL sizes (including those with 0 stock)
$sizes_query = mysqli_query($koneksi, "SELECT ukuran, stok FROM barang_ukuran WHERE id_barang = $id ORDER BY FIELD(LOWER(ukuran), 'xxs', 'xs', 's', 'm', 'l', 'xl', 'xxl', 'universal'), ukuran ASC");
$available_sizes = [];
$total_stok_global = 0;
$has_any_stock = false;

while ($size_data = mysqli_fetch_assoc($sizes_query)) {
    $available_sizes[] = $size_data;
    $total_stok_global += $size_data['stok'];
    if ($size_data['stok'] > 0) {
        $has_any_stock = true;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($produk['nama_barang']) ?> - Twinkle Toes</title>
    <meta name="description" content="<?= htmlspecialchars($produk['nama_barang']) ?> - Detail produk sepatu dari Twinkle Toes">
    
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        'great-vibes': ['"Great Vibes"', 'cursive'],
                        'poppins': ['Poppins', 'sans-serif']
                    },
                    animation: {
                        'fade-in': 'fadeIn 0.5s ease-in',
                    }
                }
            }
        }
    </script>
    
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet"/>
    
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Great+Vibes&family=Poppins:wght@300;400;500;600;700&display=swap');
        
        .out-of-stock-option {
            color: #999 !important;
            background-color: #f8f9fa !important;
        }
        
        .stock-badge {
            font-size: 11px;
            padding: 2px 6px;
            border-radius: 3px;
            margin-left: 5px;
        }
        
        .stock-available {
            background: #10b981;
            color: white;
        }
        
        .stock-out {
            background: #ff4757;
            color: white;
        }
        
        .qty-btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
    </style>
</head>
<body class="bg-gray-50 font-poppins text-gray-800">

    <?php include '../navbar.php'; ?>

    <main class="max-w-6xl mx-auto px-4 py-12 grid grid-cols-1 md:grid-cols-2 gap-12 animate-fade-in">
        <div class="flex justify-center items-start">
            <div class="bg-white p-6 rounded-xl shadow-md">
                <img src="../app_sepatu1/upload/<?= htmlspecialchars($produk['gambar']) ?>" 
                    alt="<?= htmlspecialchars($produk['nama_barang']) ?>" 
                    class="max-w-sm w-full h-auto object-contain rounded-lg">
            </div>
        </div>

        <div class="space-y-6">
            <h1 class="text-3xl font-bold text-gray-900"><?= htmlspecialchars($produk['nama_barang']) ?></h1>
            
            <div class="bg-white p-6 rounded-xl shadow-md">
                <h2 class="text-xl font-semibold text-gray-800 mb-3">Deskripsi Produk</h2>
                <p class="text-gray-600 leading-relaxed whitespace-pre-line">
                    <?= nl2br(htmlspecialchars($produk['deskripsi'])) ?>
                </p>
            </div>

            <div class="flex items-center justify-between bg-white p-4 rounded-xl shadow-md">
                <span class="text-2xl font-bold text-gray-900">
                    Rp <?= number_format($produk['harga'], 0, ',', '.') ?>
                </span>
                <span class="text-sm <?= $has_any_stock ? 'text-gray-500' : 'text-red-500 font-semibold' ?>">
                    <?= $has_any_stock ? "Stok Tersedia: $total_stok_global" : "STOK HABIS" ?>
                </span>
            </div>

            <form action="proses_beli_langsung.php" method="post" class="space-y-6 bg-white p-6 rounded-xl shadow-md" id="productForm">
                <input type="hidden" name="id_barang" value="<?= $produk['id_barang'] ?>">
                <input type="hidden" name="jumlah" id="jumlahHidden" value="<?= $has_any_stock ? '1' : '0' ?>">
                
                <div class="space-y-2">
                    <label class="block text-sm font-medium text-gray-700">Pilih Ukuran:</label>
                    <select name="ukuran" id="selectUkuran" required 
                            class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-gray-500 focus:border-transparent"
                            <?= !$has_any_stock ? 'disabled' : '' ?>>
                        <option value="">Pilih ukuran</option>
                        <?php foreach ($available_sizes as $size_data): ?>
                            <?php $is_out_of_stock = ($size_data['stok'] <= 0); ?>
                            <option value="<?= htmlspecialchars($size_data['ukuran']) ?>" 
                                    data-stok="<?= $size_data['stok'] ?>"
                                    <?= $is_out_of_stock ? 'disabled class="out-of-stock-option"' : '' ?>>
                                <?= htmlspecialchars($size_data['ukuran']) ?> 
                                <span class="stock-badge <?= $is_out_of_stock ? 'stock-out' : 'stock-available' ?>">
                                    <?= $is_out_of_stock ? 'Stok Habis' : 'Stok: ' . $size_data['stok'] ?>
                                </span>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <div id="stokUkuran" class="text-sm text-gray-600 mt-1">
                        <?= $has_any_stock ? 'Pilih ukuran untuk melihat stok' : 'Semua ukuran stok habis' ?>
                    </div>
                </div>

                <div class="space-y-2">
                    <label class="block text-sm font-medium text-gray-700">Jumlah:</label>
                    <div class="flex items-center gap-2">
                        <button type="button" id="btn-minus"
                            class="qty-btn w-8 h-8 flex items-center justify-center rounded-full bg-gray-200 hover:bg-gray-300"
                            <?= !$has_any_stock ? 'disabled' : '' ?>>
                            <i class="fas fa-minus text-xs"></i>
                        </button>

                        <input type="number" id="jumlah" name="jumlah" value="<?= $has_any_stock ? '1' : '0' ?>" 
                               min="<?= $has_any_stock ? '1' : '0' ?>" max="0" readonly
                               class="w-12 text-center border rounded-md py-1">

                        <button type="button" id="btn-plus"
                            class="qty-btn w-8 h-8 flex items-center justify-center rounded-full bg-gray-200 hover:bg-gray-300"
                            <?= !$has_any_stock ? 'disabled' : '' ?>>
                            <i class="fas fa-plus text-xs"></i>
                        </button>
                    </div>
                </div>

                <div class="flex flex-col sm:flex-row gap-4 pt-4">
                    <?php if ($has_any_stock): ?>
                        <button type="submit" name="aksi" value="keranjang"
                                formaction="tambah_keranjang.php"
                                class="action-btn flex-1 bg-blue-600 text-white px-6 py-3 rounded-md hover:bg-blue-700 flex items-center justify-center space-x-2">
                            <i class="fas fa-shopping-cart"></i>
                            <span>Tambah ke Keranjang</span>
                        </button>
                        
                        <button type="submit" name="beli_langsung" value="1"
                                class="action-btn flex-1 bg-gray-800 text-white px-6 py-3 rounded-md hover:bg-gray-900 flex items-center justify-center space-x-2">
                            <i class="fas fa-bolt"></i>
                            <span>Beli Sekarang</span>
                        </button>
                    <?php else: ?>
                        <div class="w-full text-center py-4">
                            <div class="text-red-600 font-semibold mb-2">
                                <i class="fas fa-times-circle"></i> Stok habis
                            </div>
                            <p class="text-sm text-gray-600">Produk ini sedang tidak tersedia</p>
                        </div>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </main>

<script>
    let currentMaxStok = 0;
    let isInitialized = false;
    
    function ubahJumlah(change) {
        const jumlahInput = document.getElementById('jumlah');
        let jumlah = parseInt(jumlahInput.value);

        jumlah += change;
        if (jumlah < 1) jumlah = 1;
        if (jumlah > currentMaxStok) jumlah = currentMaxStok;

        jumlahInput.value = jumlah;
        updateQuantityButtons(jumlah);
        
        // Update hidden input
        document.getElementById('jumlahHidden').value = jumlah;
    }

    function updateQuantityButtons(currentQty) {
        const btnPlus = document.getElementById('btn-plus');
        const btnMinus = document.getElementById('btn-minus');

        btnPlus.disabled = (currentQty >= currentMaxStok);
        btnMinus.disabled = (currentQty <= 1);
        
        // Update classes for visual feedback
        btnPlus.classList.toggle('opacity-50', btnPlus.disabled);
        btnPlus.classList.toggle('cursor-not-allowed', btnPlus.disabled);
        btnMinus.classList.toggle('opacity-50', btnMinus.disabled);
        btnMinus.classList.toggle('cursor-not-allowed', btnMinus.disabled);
    }

    function handleUkuranChange() {
        const selectedOption = this.options[this.selectedIndex];
        const stokUkuranDisplay = document.getElementById('stokUkuran');
        const jumlahInput = document.getElementById('jumlah');
        
        if (selectedOption.value === "" || selectedOption.disabled) {
            currentMaxStok = 0;
            stokUkuranDisplay.textContent = 'Pilih ukuran yang tersedia';
            jumlahInput.value = 0;
            jumlahInput.setAttribute('max', 0);
        } else {
            currentMaxStok = parseInt(selectedOption.dataset.stok);
            stokUkuranDisplay.textContent = `Stok tersedia: ${currentMaxStok}`;
            jumlahInput.value = 1;
            jumlahInput.setAttribute('max', currentMaxStok);
        }
        
        updateQuantityButtons(parseInt(jumlahInput.value));
        
        // Update hidden input
        document.getElementById('jumlahHidden').value = jumlahInput.value;
    }

    // Initialize
    document.addEventListener('DOMContentLoaded', function() {
        if (isInitialized) return;
        isInitialized = true;
        
        // Set initial state based on stock availability
        const hasAnyStock = <?= $has_any_stock ? 'true' : 'false' ?>;
        const selectUkuran = document.getElementById('selectUkuran');
        
        // Add event listeners (HANYA SATU KALI)
        document.getElementById('btn-plus').addEventListener('click', function() {
            ubahJumlah(1);
        });

        document.getElementById('btn-minus').addEventListener('click', function() {
            ubahJumlah(-1);
        });
        
        selectUkuran.addEventListener('change', handleUkuranChange);
        
        if (!hasAnyStock) {
            document.getElementById('jumlah').value = 0;
            document.getElementById('jumlahHidden').value = 0;
            selectUkuran.disabled = true;
            document.querySelectorAll('.qty-btn').forEach(btn => {
                btn.disabled = true;
                btn.classList.add('opacity-50', 'cursor-not-allowed');
            });
        } else {
            // Trigger change event to initialize
            selectUkuran.dispatchEvent(new Event('change'));
        }
    });

    // Form validation
    document.getElementById('productForm').addEventListener('submit', function(event) {
        const selectedUkuran = document.getElementById('selectUkuran');
        const selectedOption = selectedUkuran.options[selectedUkuran.selectedIndex];
        const jumlah = parseInt(document.getElementById('jumlah').value);

        if (selectedOption.disabled || selectedOption.value === "") {
            alert('Mohon pilih ukuran yang tersedia.');
            event.preventDefault();
            return false;
        }

        if (jumlah <= 0 || jumlah > currentMaxStok) {
            alert('Jumlah tidak valid. Mohon pilih jumlah yang sesuai dengan stok.');
            event.preventDefault();
            return false;
        }
    });
</script>

</body>
</html>