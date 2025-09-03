<?php
session_start();
if (!isset($_SESSION['admin'])) {
    echo "<script>alert('Silakan login terlebih dahulu.'); window.location='login_admin.php';</script>";
    exit;
}
include '../home/koneksi.php';

// Pastikan id_barang_ukuran dan id_barang produk dikirimkan melalui GET
if (!isset($_GET['id']) || !is_numeric($_GET['id']) || !isset($_GET['produk']) || !is_numeric($_GET['produk'])) {
    echo "<script>alert('Parameter tidak valid.'); window.location='kelola_produk.php';</script>";
    exit;
}

$id_barang_ukuran = htmlspecialchars($_GET['id']);
$id_barang_produk = htmlspecialchars($_GET['produk']);

// Query untuk menghapus data ukuran
$stmt_delete = mysqli_prepare($koneksi, "DELETE FROM barang_ukuran WHERE id_barang_ukuran = ?");
if (!$stmt_delete) {
    die("Prepare failed: " . mysqli_error($koneksi));
}
mysqli_stmt_bind_param($stmt_delete, 'i', $id_barang_ukuran);

if (mysqli_stmt_execute($stmt_delete)) {
    echo "<script>alert('Ukuran dan stok berhasil dihapus!'); window.location='ubah_produk.php?id_barang=" . $id_barang_produk . "';</script>";
} else {
    echo "<script>alert('Gagal menghapus ukuran dan stok: " . mysqli_error($koneksi) . "'); window.location='ubah_produk.php?id_barang=" . $id_barang_produk . "';</script>";
}

mysqli_stmt_close($stmt_delete);
?>