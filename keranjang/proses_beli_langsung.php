<?php
session_start();
include '../home/koneksi.php';

// Cek login
if (!isset($_SESSION['user'])) {
    echo "<script>alert('Silakan login terlebih dahulu.'); window.location='../home/login.php';</script>";
    exit;
}

// Hanya boleh lewat POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    die("Metode tidak diizinkan.");
}

// Ambil data dari form
$id_barang = isset($_POST['id_barang']) ? intval($_POST['id_barang']) : 0;
$ukuran = isset($_POST['ukuran']) ? trim($_POST['ukuran']) : '';
$jumlah = isset($_POST['jumlah']) ? intval($_POST['jumlah']) : 1;
$beli_langsung = isset($_POST['beli_langsung']) ? true : false;

// Validasi data
if ($id_barang <= 0 || $jumlah <= 0 || empty($ukuran)) {
    echo "<script>alert('Data tidak valid.'); window.history.back();</script>";
    exit;
}

// Cek stok barang
$stok_stmt = mysqli_prepare($koneksi, "SELECT stok FROM barang_ukuran WHERE id_barang = ? AND ukuran = ?");
mysqli_stmt_bind_param($stok_stmt, 'is', $id_barang, $ukuran);
mysqli_stmt_execute($stok_stmt);
mysqli_stmt_bind_result($stok_stmt, $stok_tersedia);
mysqli_stmt_fetch($stok_stmt);
mysqli_stmt_close($stok_stmt);

if ($stok_tersedia === null || $stok_tersedia < $jumlah) {
    echo "<script>alert('Stok tidak mencukupi.'); window.history.back();</script>";
    exit;
}

// Jika ini adalah beli langsung, simpan data di session dan redirect ke checkout
if ($beli_langsung) {
    // Simpan data beli langsung dalam session
    $_SESSION['beli_langsung'] = [
        'id_barang' => $id_barang,
        'ukuran' => $ukuran,
        'jumlah' => $jumlah
    ];
    
    // Redirect ke halaman checkout
    header("Location: checkout.php");
    exit;
} else {
    // Jika bukan beli langsung, arahkan ke tambah keranjang
    header("Location: keranjang.php");
    exit;
}
?>