<?php
session_set_cookie_params(['path' => '/']);
session_start();
date_default_timezone_set('Asia/Jakarta');

include '../home/koneksi.php';

// Pastikan user sudah login
if (!isset($_SESSION['user'])) {
    echo "<script>alert('Silakan login terlebih dahulu.'); window.location='../home/login.php';</script>";
    exit;
}

// Hanya boleh lewat POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Ambil data dari form
    $id_barang = isset($_POST['id_barang']) ? intval($_POST['id_barang']) : 0;
    $ukuran = isset($_POST['ukuran']) ? trim($_POST['ukuran']) : '';
    $jumlah = isset($_POST['jumlah']) ? intval($_POST['jumlah']) : 1;

    // Validasi awal
    if ($id_barang <= 0 || $jumlah <= 0 || empty($ukuran)) {
        echo "<script>alert('Data tidak valid (ID barang, jumlah, atau ukuran kosong/negatif).'); window.history.back();</script>";
        exit;
    }

    // Cek stok dari tabel barang_ukuran berdasarkan id_barang dan ukuran
    $cek_stok_ukuran_query = mysqli_prepare($koneksi, "SELECT stok FROM barang_ukuran WHERE id_barang = ? AND ukuran = ?");
    
    if (!$cek_stok_ukuran_query) {
        die("Query preparation failed: " . mysqli_error($koneksi));
    }

    mysqli_stmt_bind_param($cek_stok_ukuran_query, 'is', $id_barang, $ukuran);
    mysqli_stmt_execute($cek_stok_ukuran_query);
    mysqli_stmt_bind_result($cek_stok_ukuran_query, $stok_tersedia);
    mysqli_stmt_fetch($cek_stok_ukuran_query);
    mysqli_stmt_close($cek_stok_ukuran_query);

    // Jika ukuran atau barang tidak ditemukan untuk ukuran tersebut, atau stoknya 0
    if ($stok_tersedia === null || $stok_tersedia <= 0) {
        echo "<script>alert('Ukuran tidak tersedia atau stok habis.'); window.history.back();</script>";
        exit;
    }

    // Kunci unik keranjang berdasarkan ID barang dan ukuran
    $key = $id_barang . '_' . $ukuran;

    // Inisialisasi keranjang jika belum ada
    if (!isset($_SESSION['keranjang'])) {
        $_SESSION['keranjang'] = [];
    }

    // Jika item sudah ada di keranjang dengan ukuran yang sama
    if (isset($_SESSION['keranjang'][$key])) {
        $jumlah_sekarang_di_keranjang = $_SESSION['keranjang'][$key]['jumlah'];
        $jumlah_baru = $jumlah_sekarang_di_keranjang + $jumlah;

        // Batasi total jumlah di keranjang agar tidak melebihi stok yang tersedia untuk ukuran tersebut
        $_SESSION['keranjang'][$key]['jumlah'] = min($jumlah_baru, $stok_tersedia);

        // Jika setelah penambahan, jumlah masih melebihi stok, beri peringatan
        if ($jumlah_baru > $stok_tersedia) {
            echo "<script>alert('Jumlah yang diminta melebihi stok yang tersedia untuk ukuran ini. Hanya " . $stok_tersedia . " unit yang ditambahkan.');</script>";
        }

    } else {
        // Tambah item baru ke keranjang, tidak melebihi stok yang tersedia
        $jumlah_ditambahkan = min($jumlah, $stok_tersedia);
        $_SESSION['keranjang'][$key] = [
            'id_barang' => $id_barang,
            'ukuran' => $ukuran,
            'jumlah' => $jumlah_ditambahkan
        ];
        // Jika jumlah yang diminta > stok tersedia, beri peringatan
        if ($jumlah > $stok_tersedia) {
             echo "<script>alert('Jumlah yang diminta melebihi stok yang tersedia untuk ukuran ini. Hanya " . $stok_tersedia . " unit yang ditambahkan.');</script>";
        }
    }

    // Arahkan sesuai aksi
    if (isset($_POST['beli_langsung'])) {
        header("Location: checkout.php?beli_langsung=1&item=$key");
    } else {
        header("Location: keranjang.php");
    }
    exit;

} else {
    echo "Metode tidak valid.";
}
?>