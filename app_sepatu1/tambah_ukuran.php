<?php
session_start();
if (!isset($_SESSION['admin'])) {
    echo "<script>alert('Silakan login terlebih dahulu.'); window.location='login_admin.php';</script>";
    exit;
}
include '../home/koneksi.php';

// Pastikan id_barang dikirimkan melalui GET
if (!isset($_GET['id_barang']) || !is_numeric($_GET['id_barang'])) {
    echo "<script>alert('ID Produk tidak valid.'); window.location='kelola_produk.php';</script>";
    exit;
}

$id_barang = htmlspecialchars($_GET['id_barang']);

// Ambil nama produk dan KATEGORI produk dari database
// Pastikan nama kolom kategori di tabel `barang` Anda adalah 'kategori'
$stmt_product = mysqli_prepare($koneksi, "SELECT nama_barang, kategori FROM barang WHERE id_barang = ?");
if (!$stmt_product) {
    die("Prepare failed: " . mysqli_error($koneksi));
}
mysqli_stmt_bind_param($stmt_product, 'i', $id_barang);
mysqli_stmt_execute($stmt_product);
$result_product = mysqli_stmt_get_result($stmt_product);
$product_data = mysqli_fetch_assoc($result_product);
mysqli_stmt_close($stmt_product);

if (!$product_data) {
    echo "<script>alert('Produk tidak ditemukan.'); window.location='kelola_produk.php';</script>";
    exit;
}

// Ambil kategori produk saat ini dan ubah ke huruf kecil untuk perbandingan mudah
$kategori_produk_saat_ini = strtolower($product_data['kategori']); 

// Proses penambahan ukuran baru jika form disubmit
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $ukuran = htmlspecialchars(trim($_POST['ukuran'])); 
    $stok = htmlspecialchars($_POST['stok']);
    // Ambil kategori dari hidden input yang dikirim dari form
    $kategori_from_hidden = htmlspecialchars(trim($_POST['kategori_produk_hidden']));

    // --- Validasi Sisi Server (PHP) ---
    $ukuran_valid = false;
    $pesan_error = '';

    $min_size = 0;
    $max_size = 0;
    $ukuran_teks_valid = []; 
    $is_numeric_category = false; // Flag untuk menentukan apakah kategori ini harus numeric

    // Tentukan aturan validasi berdasarkan kategori yang didapat dari hidden input (yang asalnya dari DB)
    switch ($kategori_from_hidden) {
        case 'dewasa':
        case 'pria':
        case 'wanita':
            $min_size = 36;
            $max_size = 41;
            $ukuran_teks_valid = ['s', 'm', 'l', 'xl', 'xxl']; 
            $is_numeric_category = true; // Kategori ini mengizinkan numeric dalam rentang
            break;
        case 'anak-anak':
            $min_size = 14;
            $max_size = 20;
            $ukuran_teks_valid = ['xxs', 'xs', 's', 'm'];
            $is_numeric_category = true; // Kategori ini mengizinkan numeric dalam rentang
            break;
        default:
            // Kategori lain, mungkin lebih umum atau bebas.
            // Di sini, kita akan membiarkan ukuran numerik apa saja
            // tetapi hanya jika tidak ada batasan lain yang spesifik.
            // Atau, Anda bisa mendefinisikan rentang default yang luas atau tidak sama sekali.
            $ukuran_teks_valid = ['s', 'm', 'l', 'xl', 'xxl', 'xxs', 'xs', 'universal']; // Contoh ukuran teks umum
            $is_numeric_category = false; // Kategori ini tidak punya batasan numeric ketat
            break;
    }

    // Cek apakah input adalah angka atau rentang angka
    $is_numeric_input = false;
    $parsed_min = 0;
    $parsed_max = 0;

    // Regex untuk angka tunggal atau rentang (misal "38" atau "36-40")
    if (preg_match('/^(\d+)(?:-s*(\d+))?$/', $ukuran, $matches)) {
        $is_numeric_input = true;
        $parsed_min = (int)$matches[1];
        $parsed_max = isset($matches[2]) ? (int)$matches[2] : $parsed_min;
    }

    if ($is_numeric_input) {
        if ($is_numeric_category) {
            // Jika kategori ini mengharuskan numeric dalam rentang tertentu
            if ($parsed_min >= $min_size && $parsed_min <= $max_size &&
                $parsed_max >= $min_size && $parsed_max <= $max_size &&
                $parsed_min <= $parsed_max) {
                $ukuran_valid = true;
            }
        } else {
            // Jika kategori ini tidak punya batasan numeric ketat, terima saja angka
            $ukuran_valid = true;
        }
    }
    
    // Jika belum valid oleh angka, coba validasi sebagai ukuran teks
    if (!$ukuran_valid && !empty($ukuran) && in_array(strtolower($ukuran), $ukuran_teks_valid)) {
        $ukuran_valid = true;
    }


    if (empty($ukuran) || !is_numeric($stok) || $stok < 0 || !$ukuran_valid) {
        $pesan_alert = "Ukuran dan Stok harus diisi dengan benar. ";
        if (!$ukuran_valid) {
            $pesan_alert .= "Format ukuran tidak valid atau di luar rentang yang diizinkan untuk kategori '" . ucfirst($kategori_from_hidden) . "'.";
            switch ($kategori_from_hidden) {
                case 'dewasa':
                case 'pria':
                case 'wanita':
                    $pesan_alert .= " (Ukuran angka: 36-41, Ukuran teks: S, M, L, XL, XXL)";
                    break;
                case 'anak-anak':
                    $pesan_alert .= " (Ukuran angka: 14-20, Ukuran teks: XXS, XS, S, M)";
                    break;
                default:
                    $pesan_alert .= " (Cek kembali format Anda. Ukuran teks umum: S, M, L, XL, XXL, XXS, XS)";
                    break;
            }
        }
        echo "<script>alert('" . $pesan_alert . "');</script>";
    } else {
        // Cek apakah ukuran sudah ada untuk produk ini
        $stmt_check = mysqli_prepare($koneksi, "SELECT id_barang_ukuran FROM barang_ukuran WHERE id_barang = ? AND ukuran = ?");
        if (!$stmt_check) {
            die("Prepare check failed: " . mysqli_error($koneksi));
        }
        mysqli_stmt_bind_param($stmt_check, 'is', $id_barang, $ukuran);
        mysqli_stmt_execute($stmt_check);
        mysqli_stmt_store_result($stmt_check);

        if (mysqli_stmt_num_rows($stmt_check) > 0) {
            echo "<script>alert('Ukuran ini sudah ada untuk produk ini. Silakan ubah stoknya jika perlu.'); window.location='ubah_produk.php?id_barang=" . $id_barang . "';</script>";
        } else {
            // Insert data baru
            $stmt_insert = mysqli_prepare($koneksi, "INSERT INTO barang_ukuran (id_barang, ukuran, stok) VALUES (?, ?, ?)");
            if (!$stmt_insert) {
                die("Prepare insert failed: " . mysqli_error($koneksi));
            }
            mysqli_stmt_bind_param($stmt_insert, 'isi', $id_barang, $ukuran, $stok);
            
            if (mysqli_stmt_execute($stmt_insert)) {
                echo "<script>alert('Ukuran dan stok berhasil ditambahkan!'); window.location='ubah_produk.php?id_barang=" . $id_barang . "';</script>";
            } else {
                echo "<script>alert('Gagal menambahkan ukuran dan stok: " . mysqli_error($koneksi) . "');</script>";
            }
            mysqli_stmt_close($stmt_insert);
        }
        mysqli_stmt_close($stmt_check);
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Ukuran & Stok</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        body { font-family: Arial, sans-serif; background-color: #f4f4f4; padding: 30px; }
        form { max-width: 500px; margin: auto; background-color: #ffffff; padding: 25px; border-radius: 10px; box-shadow: 0 0 12px rgba(0, 0, 0, 0.1); }
        h2 { text-align: center; color: #333; margin-bottom: 25px; }
        label { display: block; margin-bottom: 6px; font-weight: bold; color: #555; }
        input[type="text"], input[type="number"] {
            width: 100%;
            padding: 12px;
            margin-bottom: 20px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
            box-sizing: border-box;
            transition: border 0.3s;
        }
        input:focus { border-color: #4CAF50; outline: none; }
        button { background-color: #4CAF50; color: white; padding: 14px 20px; border: none; border-radius: 4px; cursor: pointer; font-weight: bold; width: 100%; font-size: 16px; transition: background 0.3s; }
        button:hover { background-color: #45a049; }
        .back-link { display: block; text-align: center; margin-top: 20px; color: #2196F3; text-decoration: none; }
        .back-link:hover { text-decoration: underline; }
        .error-message { color: red; font-size: 0.9em; margin-top: -15px; margin-bottom: 15px; display: none; }
    </style>
</head>
<body>
    <form action="" method="post" onsubmit="return validateForm()">
        <h2>Tambah Ukuran & Stok untuk Produk: <br>"<?= htmlspecialchars($product_data['nama_barang']) ?>"</h2>
        
        <input type="hidden" name="id_barang" value="<?= $id_barang ?>">
        <input type="hidden" id="kategoriProdukHidden" name="kategori_produk_hidden" value="<?= $kategori_produk_saat_ini ?>">

        <label for="ukuran">Ukuran (Untuk Kategori: **<?= ucfirst($kategori_produk_saat_ini) ?>**):</label>
        <input type="text" id="ukuran" name="ukuran" placeholder="" required>
        <div id="ukuranError" class="error-message"></div>

        <label for="stok">Stok:</label>
        <input type="number" id="stok" name="stok" min="0" required>

        <button type="submit"><i class="fas fa-plus"></i> Tambah Ukuran</button>
        <a href="ubah_produk.php?id_barang=<?= $id_barang ?>" class="back-link"><i class="fas fa-arrow-left"></i> Kembali ke Ubah Produk</a>
    </form>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            updatePlaceholderAndRanges();
        });

        function updatePlaceholderAndRanges() {
            const ukuranInput = document.getElementById('ukuran');
            const kategoriProduk = document.getElementById('kategoriProdukHidden').value;

            let placeholderText = "";
            switch (kategoriProduk) {
                case 'dewasa':
                case 'pria':
                case 'wanita':
                    placeholderText = "38, 36-41";
                    break;
                case 'anak-anak':
                    placeholderText = "16, 14-20";
                    break;
                default:
                    placeholderText = "Ukuran ";
            }
            ukuranInput.placeholder = placeholderText;
        }

        function validateForm() {
            const ukuranInput = document.getElementById('ukuran');
            const ukuranError = document.getElementById('ukuranError');
            const ukuranValue = ukuranInput.value.trim();
            const kategoriProduk = document.getElementById('kategoriProdukHidden').value;

            ukuranError.style.display = 'none'; // Sembunyikan pesan error sebelumnya

            if (ukuranValue === '') {
                ukuranError.textContent = 'Ukuran tidak boleh kosong.';
                ukuranError.style.display = 'block';
                return false;
            }

            let minSize = 0;
            let maxSize = 0;
            let ukuranTeksValid = [];
            let errorMsgSpecific = "";
            let isNumericCategory = false; // Flag untuk menentukan apakah kategori ini harus numeric

            // Menentukan aturan validasi berdasarkan kategori produk
            switch (kategoriProduk) {
                case 'dewasa':
                case 'pria':
                case 'wanita':
                    minSize = 36;
                    maxSize = 41;
                    ukuranTeksValid = ['s', 'm', 'l', 'xl', 'xxl'];
                    errorMsgSpecific = `Untuk kategori Dewasa/Pria/Wanita, ukuran harus 36-41 (angka).`;
                    isNumericCategory = true;
                    break;
                case 'anak':
                    minSize = 14;
                    maxSize = 20;
                    ukuranTeksValid = ['xxs', 'xs', 's', 'm'];
                    errorMsgSpecific = `Untuk kategori Anak-anak, ukuran harus 14-20 (angka) .`;
                    isNumericCategory = true;
                    break;
                default:
                    // Jika kategori tidak dikenali atau tidak spesifik, izinkan fleksibel
                    // Untuk kategori default, kita tetap ingin mengontrol apa yang valid.
                    // Jika ada angka, kita bisa membiarkannya, tapi untuk teks harus spesifik.
                    ukuranTeksValid = ['s', 'm', 'l', 'xl', 'xxl', 'xxs', 'xs', 'universal']; 
                    errorMsgSpecific = `Format ukuran tidak valid. Gunakan angka atau ukuran teks yang umum.`;
                    isNumericCategory = false; // Tidak ada batasan angka ketat
                    break;
            }
            
            let isValid = false;

            // 1. Cek jika input adalah angka tunggal atau rentang angka
            const numericRegex = /^(\d+)(?:-\s*(\d+))?$/; // Regex yang lebih akurat untuk rentang
            const numericMatch = ukuranValue.match(numericRegex);

            if (numericMatch) {
                const val1 = parseInt(numericMatch[1]);
                const val2 = numericMatch[2] ? parseInt(numericMatch[2]) : val1;

                if (isNumericCategory) {
                    // Kategori ini punya batasan angka, jadi cek rentang
                    if (val1 >= minSize && val1 <= maxSize &&
                        val2 >= minSize && val2 <= maxSize &&
                        val1 <= val2) {
                        isValid = true;
                    }
                } else {
                    // Kategori ini tidak punya batasan angka ketat, jadi terima saja angka
                    isValid = true;
                }
            }
            
            // 2. Cek jika input adalah ukuran teks yang valid (dilakukan setelah cek angka)
            if (!isValid && ukuranTeksValid.includes(ukuranValue.toLowerCase())) {
                isValid = true;
            }

            if (!isValid) {
                ukuranError.textContent = `Ukuran tidak valid. ${errorMsgSpecific}`;
                ukuranError.style.display = 'block';
                return false;
            }
            return true;
        }
    </script>
</body>
</html>