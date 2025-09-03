<?php
session_set_cookie_params(['path' => '/']);
date_default_timezone_set('Asia/Jakarta');
session_start();
include '../home/koneksi.php';

// Cek login
if (!isset($_SESSION['user'])) {
    echo "<script>alert('Silakan login terlebih dahulu.'); window.location='../home/login.php';</script>";
    exit;
}

$id_user = $_SESSION['user']['id'];

// =====================
// PROSES ITEM CHECKOUT - DIPERBAIKI
// =====================
$checkout_items = [];
$source = ''; // 'keranjang' atau 'beli_langsung'

// Deteksi sumber checkout
if (isset($_POST['checkout_items']) && is_array($_POST['checkout_items'])) {
    // Dari keranjang: data dalam format JSON
    $source = 'keranjang';
    foreach ($_POST['checkout_items'] as $json) {
        $item = json_decode($json, true);
        if (isset($item['id_barang'], $item['jumlah'], $item['ukuran'])) {
            $checkout_items[] = [
                'id_barang' => intval($item['id_barang']),
                'jumlah'    => intval($item['jumlah']),
                'ukuran'    => mysqli_real_escape_string($koneksi, $item['ukuran'])
            ];
        }
    }
} elseif (isset($_SESSION['beli_langsung'])) {
    // Dari beli langsung: data dari session
    $source = 'beli_langsung';
    $item = $_SESSION['beli_langsung'];
    $checkout_items[] = [
        'id_barang' => intval($item['id_barang']),
        'jumlah'    => intval($item['jumlah']),
        'ukuran'    => mysqli_real_escape_string($koneksi, $item['ukuran'])
    ];
    
    // Hapus session beli langsung setelah digunakan
    unset($_SESSION['beli_langsung']);
} else {
    die("❌ Tidak ada item yang dipilih. Silakan tambah item ke keranjang atau gunakan beli langsung.");
}

// Jika tidak ada item yang valid
if (count($checkout_items) === 0) {
    die("❌ Tidak ada item yang dipilih.");
}

// Jika form checkout disubmit (proses pembayaran)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['alamat'])) {
    // Ambil data dari form checkout
    $alamat             = trim($_POST['alamat'] ?? '');
    $nama_penerima      = trim($_POST['nama_penerima'] ?? '');
    $nohp_penerima      = trim($_POST['nohp_penerima'] ?? '');
    $metode             = strtolower($_POST['metode'] ?? '');
    $jasa_pengiriman    = $_POST['jasa_pengiriman'] ?? '';
    $ongkir_input       = intval($_POST['ongkir'] ?? 0);

    // Validasi dasar
    if (empty($alamat)) die("❌ Alamat pengiriman tidak boleh kosong.");
    if (empty($nama_penerima)) die("❌ Nama penerima tidak boleh kosong.");
    if (empty($nohp_penerima)) die("❌ Nomor HP penerima tidak boleh kosong.");
    if (!in_array($metode, ['ovo', 'dana'])) die("❌ Metode pembayaran tidak valid (hanya OVO/DANA).");
    if (empty($jasa_pengiriman)) die("❌ Jasa pengiriman harus dipilih.");

    // Validasi ongkir
    $ongkirMap = [
        'JNE'     => 20000,
        'J&T'     => 15000,
        'SiCepat' => 18000
    ];
    $ongkir_valid = $ongkirMap[$jasa_pengiriman] ?? 0;
    if ($ongkir_input !== $ongkir_valid || $ongkir_valid === 0) {
        die("❌ Ongkos kirim tidak sesuai dengan jasa pengiriman.");
    }
    $ongkir = $ongkir_valid;

    // Update data user bila berubah
    $cek_user = mysqli_query($koneksi, "SELECT username, no_hp, alamat FROM users WHERE id_user = $id_user");
    $data_user = mysqli_fetch_assoc($cek_user);
    
    $update_fields = [];
    if ($data_user && trim($data_user['alamat']) !== $alamat) {
        $update_fields[] = "alamat = '" . mysqli_real_escape_string($koneksi, $alamat) . "'";
    }
    if ($data_user && trim($data_user['username']) !== $nama_penerima) {
        $update_fields[] = "username = '" . mysqli_real_escape_string($koneksi, $nama_penerima) . "'";
    }
    if ($data_user && trim($data_user['no_hp']) !== $nohp_penerima) {
        $update_fields[] = "no_hp = '" . mysqli_real_escape_string($koneksi, $nohp_penerima) . "'";
    }
    
    if (!empty($update_fields)) {
        $update_query = "UPDATE users SET " . implode(', ', $update_fields) . " WHERE id_user = $id_user";
        mysqli_query($koneksi, $update_query);
    }

    // =======================
    // Hitung subtotal & validasi stok
    // =======================
    $subtotal = 0;
    foreach ($checkout_items as $item) {
        $id_barang = $item['id_barang'];
        $jumlah    = $item['jumlah'];
        $ukuran    = $item['ukuran'];

        // Ambil harga barang
        $qHarga = mysqli_query($koneksi, "SELECT harga FROM barang WHERE id_barang = $id_barang");
        if ($data = mysqli_fetch_assoc($qHarga)) {
            $harga    = intval($data['harga']);
            $subtotal += $harga * $jumlah;
        } else {
            die("❌ Barang tidak ditemukan.");
        }

        // Cek stok barang
        $stok_stmt = mysqli_prepare($koneksi, "SELECT stok FROM barang_ukuran WHERE id_barang = ? AND ukuran = ?");
        mysqli_stmt_bind_param($stok_stmt, 'is', $id_barang, $ukuran);
        mysqli_stmt_execute($stok_stmt);
        mysqli_stmt_bind_result($stok_stmt, $stok_tersedia);
        mysqli_stmt_fetch($stok_stmt);
        mysqli_stmt_close($stok_stmt);

        if ($stok_tersedia === null || $stok_tersedia < $jumlah) {
            die("❌ Stok tidak mencukupi untuk barang ID $id_barang ukuran $ukuran.");
        }
    }

    $total_bayar = $subtotal + $ongkir;
    $tanggal     = date('Y-m-d H:i:s');
    $status      = 'Menunggu Verifikasi';

    // ===================
    // Mulai transaksi DB
    // ===================
    mysqli_begin_transaction($koneksi);

    try {
        // PERBAIKAN: Sesuaikan dengan struktur tabel transaksi yang benar
        // Field: username, no_hp, alamat (bukan nama_penerima, nohp_penerima, alamat_penerima)
        $qTransaksi = mysqli_query($koneksi, "INSERT INTO transaksi (id_user, tanggal_transaksi, total_harga, ongkir, status, jasa_pengiriman)
                                              VALUES ('$id_user', '$tanggal', '$subtotal', '$ongkir', '$status', '$jasa_pengiriman')");
        if (!$qTransaksi) {
            throw new Exception("❌ Gagal menyimpan transaksi: " . mysqli_error($koneksi));
        }
        $id_transaksi = mysqli_insert_id($koneksi);

        // Simpan detail transaksi + kurangi stok
        foreach ($checkout_items as $item) {
            $id_barang = $item['id_barang'];
            $jumlah    = $item['jumlah'];
            $ukuran    = $item['ukuran'];

            $qDetail = mysqli_query($koneksi, "INSERT INTO detail_transaksi (id_transaksi, id_barang, jumlah, ukuran)
                                               VALUES ($id_transaksi, $id_barang, $jumlah, '$ukuran')");
            if (!$qDetail) {
                throw new Exception("❌ Gagal simpan detail transaksi: " . mysqli_error($koneksi));
            }

            $stok_update = mysqli_prepare($koneksi, "UPDATE barang_ukuran SET stok = stok - ? WHERE id_barang = ? AND ukuran = ?");
            mysqli_stmt_bind_param($stok_update, 'iis', $jumlah, $id_barang, $ukuran);
            mysqli_stmt_execute($stok_update);

            if (mysqli_stmt_affected_rows($stok_update) === 0) {
                throw new Exception("❌ Gagal update stok barang ID $id_barang ukuran $ukuran.");
            }
            mysqli_stmt_close($stok_update);
        }

        // Upload bukti pembayaran
        $tanggal_bayar = date('Y-m-d H:i:s');
        $bukti_url     = '-';

        if (isset($_FILES['bukti']) && $_FILES['bukti']['error'] === 0) {
            $allowed = ['image/jpeg', 'image/png', 'image/jpg'];
            if (!in_array($_FILES['bukti']['type'], $allowed)) {
                throw new Exception("❌ File harus JPG/PNG.");
            }

            if (!file_exists('../bukti')) {
                mkdir('../bukti', 0777, true);
            }

            $nama_file = time() . "_" . basename($_FILES['bukti']['name']);
            $lokasi    = "../bukti/" . $nama_file;

            if (move_uploaded_file($_FILES['bukti']['tmp_name'], $lokasi)) {
                $bukti_url = $nama_file;
            } else {
                throw new Exception("❌ Gagal upload bukti pembayaran.");
            }
        } else {
            throw new Exception("❌ Bukti pembayaran harus diupload untuk metode $metode.");
        }

        // Simpan pembayaran
        $qPembayaran = mysqli_query($koneksi, "INSERT INTO pembayaran (id_transaksi, metode_pembayaran, tanggal_bayar, bukti)
                                               VALUES ($id_transaksi, '$metode', '$tanggal_bayar', '$bukti_url')");
        if (!$qPembayaran) {
            throw new Exception("❌ Gagal simpan pembayaran: " . mysqli_error($koneksi));
        }

        // Commit transaksi
        mysqli_commit($koneksi);

        
     // Hanya hapus item yang di-checkout dari keranjang jika checkout berasal dari keranjang
if ($source === 'keranjang') {
    // Simpan semua key dari item yang di-checkout
    $checkedOutKeys = [];
    
    foreach ($checkout_items as $item) {
        // Bentuk kunci unik: id_barang + ukuran
        $key = $item['id_barang'] . '_' . $item['ukuran'];
        $checkedOutKeys[] = $key;
    }
    
    // Hapus hanya item yang di-checkout dari keranjang
    if (isset($_SESSION['keranjang']) && is_array($_SESSION['keranjang'])) {
        foreach ($_SESSION['keranjang'] as $key => $item) {
            if (in_array($key, $checkedOutKeys)) {
                unset($_SESSION['keranjang'][$key]);
            }
        }
        
        // Jika keranjang kosong setelah menghapus item yang di-checkout, hapus session keranjang
        if (empty($_SESSION['keranjang'])) {
            unset($_SESSION['keranjang']);
        }
    }
}
        echo "<script>alert('Checkout berhasil!'); window.location='../home/home.php';</script>";
        exit;

    } catch (Exception $e) {
        mysqli_rollback($koneksi);
        die($e->getMessage());
    }
} else {
    // TAMPILKAN FORM CHECKOUT (BELUM PROSES PEMBAYARAN)
    // =======================
    // Hitung subtotal untuk ditampilkan
    // =======================
    $subtotal = 0;
    foreach ($checkout_items as &$item) {
        $id_barang = $item['id_barang'];
        $jumlah    = $item['jumlah'];

        // Ambil data barang (harga, nama, gambar)
        $qHarga = mysqli_query($koneksi, "SELECT harga, nama_barang, gambar FROM barang WHERE id_barang = $id_barang");
        if ($data = mysqli_fetch_assoc($qHarga)) {
            $harga = intval($data['harga']);
            $subtotal += $harga * $jumlah;
            // Simpan info barang untuk ditampilkan
            $item['nama_barang'] = $data['nama_barang'];
            $item['harga'] = $harga;
            $item['gambar'] = $data['gambar'];
        }
    }

    // Ambil data user
    $qUser = mysqli_query($koneksi, "SELECT username, no_hp, alamat FROM users WHERE id_user = $id_user");
    $user = mysqli_fetch_assoc($qUser);
    ?>
    <!DOCTYPE html>
    <html lang="id">
    <head>
        <meta charset="UTF-8">
        <title>Checkout - Twinkle Toes</title>
        <script src="https://cdn.tailwindcss.com"></script>
        <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet"/>
        <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Great+Vibes&family=Poppins:wght@300;400;500;600;700&display=swap">
        <style>
            .product-image {
                width: 60px;
                height: 60px;
                object-fit: cover;
                border-radius: 8px;
            }
        </style>
    </head>
    <body class="bg-gray-50">
        <?php include '../navbar.php'; ?>

        <main class="max-w-4xl mx-auto px-4 py-8">
            <h1 class="text-2xl font-bold mb-6">Checkout</h1>
            
            <form method="post" enctype="multipart/form-data" class="grid grid-cols-1 md:grid-cols-2 gap-8">
                <!-- Data Pengiriman -->
                <div class="space-y-4">
                    <h2 class="text-xl font-semibold">Data Pengiriman</h2>
                    
                    <div>
                        <label class="block text-sm font-medium mb-1">Nama Penerima</label>
                        <input type="text" name="nama_penerima" required 
                               value="<?= htmlspecialchars($user['username'] ?? '') ?>" 
                               class="w-full border rounded-md p-2">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium mb-1">Nomor HP Penerima</label>
                        <input type="tel" name="nohp_penerima" required 
                               value="<?= htmlspecialchars($user['no_hp'] ?? '') ?>" 
                               class="w-full border rounded-md p-2">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium mb-1">Alamat Lengkap</label>
                        <textarea name="alamat" required rows="4" class="w-full border rounded-md p-2"><?= htmlspecialchars($user['alamat'] ?? '') ?></textarea>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium mb-1">Jasa Pengiriman</label>
                        <select name="jasa_pengiriman" required class="w-full border rounded-md p-2" id="jasa_pengiriman">
                            <option value="">Pilih jasa pengiriman</option>
                            <option value="JNE">JNE (Rp 20.000)</option>
                            <option value="J&T">J&T (Rp 15.000)</option>
                            <option value="SiCepat">SiCepat (Rp 18.000)</option>
                        </select>
                    </div>
                    
                    <input type="hidden" name="ongkir" id="ongkir" value="0">
                </div>
                
                <!-- Ringkasan Belanja -->
                <div class="space-y-4">
                    <h2 class="text-xl font-semibold">Ringkasan Belanja</h2>
                    
                    <div class="bg-white p-4 rounded-lg shadow">
                        <?php foreach ($checkout_items as $item): ?>
                            <div class="flex items-center justify-between py-3 border-b">
                                <div class="flex items-center space-x-3">
                                    <img src="../app_sepatu1/upload/<?= htmlspecialchars($item['gambar']) ?>" 
                                         alt="<?= htmlspecialchars($item['nama_barang']) ?>" 
                                         class="product-image">
                                    <div>
                                        <div class="font-medium"><?= htmlspecialchars($item['nama_barang']) ?></div>
                                        <div class="text-sm text-gray-500">
                                            Ukuran: <?= htmlspecialchars($item['ukuran']) ?> | 
                                            Jumlah: <?= $item['jumlah'] ?>
                                        </div>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <div class="font-medium">Rp <?= number_format($item['harga'] * $item['jumlah'], 0, ',', '.') ?></div>
                                    <div class="text-sm text-gray-500">Rp <?= number_format($item['harga'], 0, ',', '.') ?>/item</div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        
                        <div class="border-t pt-3 mt-3">
                            <div class="flex justify-between py-1">
                                <span>Subtotal</span>
                                <span>Rp <?= number_format($subtotal, 0, ',', '.') ?></span>
                            </div>
                            <div class="flex justify-between py-1">
                                <span>Ongkos Kirim</span>
                                <span id="ongkir-text">Rp 0</span>
                            </div>
                            <div class="flex justify-between font-bold text-lg mt-2 pt-2 border-t">
                                <span>Total</span>
                                <span id="total-bayar">Rp <?= number_format($subtotal, 0, ',', '.') ?></span>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Metode Pembayaran -->
                    <div class="bg-white p-4 rounded-lg shadow">
                        <h3 class="font-semibold mb-3">Metode Pembayaran</h3>
                        
                        <div class="space-y-2">
                            <label class="flex items-center p-3 border rounded-md hover:bg-gray-50">
                                <input type="radio" name="metode" value="ovo" required class="mr-3">
                                <div>
                                    <span class="font-medium">OVO</span>
                                    <p class="text-sm text-gray-500"></p>
                                </div>
                            </label>
                            <label class="flex items-center p-3 border rounded-md hover:bg-gray-50">
                                <input type="radio" name="metode" value="dana" class="mr-3">
                                <div>
                                    <span class="font-medium">DANA</span>
                                    <p class="text-sm text-gray-500"></p>
                                </div>
                            </label>
                        </div>
                        
                        <div class="mt-4">
                            <label class="block text-sm font-medium mb-2">Upload Bukti Pembayaran</label>
                            <div class="border-2 border-dashed rounded-md p-4 text-center">
                                <input type="file" name="bukti" accept="image/*" required 
                                       class="w-full mx-auto" id="buktiInput">
                                <label for="buktiInput" class="cursor-pointer">
                                    <i class="fas fa-upload text-blue-500 text-2xl mb-2"></i>
                                    <p class="text-sm text-gray-600">Klik untuk upload bukti pembayaran</p>
                                    <p class="text-xs text-gray-500">Format: JPG, PNG (Maks. 2MB)</p>
                                </label>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Simpan data items untuk diproses -->
                    <?php foreach ($checkout_items as $item): ?>
                        <input type="hidden" name="checkout_items[]" value='<?= json_encode($item) ?>'>
                    <?php endforeach; ?>
                    
                    <button type="submit" class="w-full bg-blue-600 text-white py-3 rounded-md hover:bg-blue-700 font-semibold">
                        <i class="fas fa-lock mr-2"></i>Bayar Sekarang
                    </button>
                </div>
            </form>
        </main>

        <script>
            // Update ongkir dan total saat jasa pengiriman berubah
            document.querySelector('select[name="jasa_pengiriman"]').addEventListener('change', function() {
                const ongkirMap = {
                    'JNE': 20000,
                    'J&T': 15000,
                    'SiCepat': 18000
                };
                
                const selected = this.value;
                const ongkir = ongkirMap[selected] || 0;
                const subtotal = <?= $subtotal ?>;
                
                document.getElementById('ongkir').value = ongkir;
                document.getElementById('ongkir-text').textContent = 'Rp ' + ongkir.toLocaleString('id-ID');
                document.getElementById('total-bayar').textContent = 'Rp ' + (subtotal + ongkir).toLocaleString('id-ID');
            });

            // Preview image sebelum upload
            document.getElementById('buktiInput').addEventListener('change', function(e) {
                const file = e.target.files[0];
                if (file) {
                    if (file.size > 2 * 1024 * 1024) {
                        alert('File terlalu besar. Maksimal 2MB.');
                        this.value = '';
                        return;
                    }
                    
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        const preview = document.createElement('div');
                        preview.className = 'mt-3 text-center';
                        preview.innerHTML = `
                            <img src="${e.target.result}" class="max-w-full h-32 object-contain mx-auto">
                            <p class="text-sm text-green-600 mt-2">Preview bukti pembayaran</p>
                        `;
                        document.querySelector('label[for="buktiInput"]').parentNode.appendChild(preview);
                    }
                    reader.readAsDataURL(file);
                }
            });
        </script>
    </body>
    </html>
    <?php
}
?>