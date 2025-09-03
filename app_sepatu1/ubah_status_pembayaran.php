<?php
session_start();
include '../home/koneksi.php';

if (!isset($_SESSION['admin'])) {
    echo "<script>alert('Silakan login terlebih dahulu.'); window.location='login_admin.php';</script>";
    exit;
}

$id_pembayaran = $_POST['id'] ?? '';
$status_baru   = $_POST['status'] ?? '';

// Validasi input
if (!$id_pembayaran || !in_array($status_baru, ['lunas', 'ditolak'])) {
    echo "<script>alert('Permintaan tidak valid.'); window.location='pembayaran.php';</script>";
    exit;
}

// Ambil id_transaksi dari pembayaran
$qPembayaran = mysqli_query($koneksi, "SELECT id_transaksi FROM pembayaran WHERE id_pembayaran = '$id_pembayaran'");
if (!$qPembayaran || mysqli_num_rows($qPembayaran) == 0) {
    echo "<script>alert('Data pembayaran tidak ditemukan.'); window.location='pembayaran.php';</script>";
    exit;
}
$pembayaran = mysqli_fetch_assoc($qPembayaran);
$id_transaksi = $pembayaran['id_transaksi'];

// Kalau status ditolak → balikin stok barang
if ($status_baru === 'ditolak') {
    $qDetail = mysqli_query($koneksi, "SELECT id_barang, jumlah FROM detail_transaksi WHERE id_transaksi = '$id_transaksi'");
    while ($row = mysqli_fetch_assoc($qDetail)) {
        $id_barang = $row['id_barang'];
        $jumlah    = $row['jumlah'];

        // Update stok (ditambah kembali)
        mysqli_query($koneksi, "UPDATE barang_ukuran SET stok = stok + $jumlah WHERE id_barang = '$id_barang'");
    }

    // Optional: update status transaksi biar konsisten
    mysqli_query($koneksi, "UPDATE transaksi SET status = 'ditolak' WHERE id_transaksi = '$id_transaksi'");
}

// Update status pembayaran
$query = "UPDATE pembayaran SET status_pembayaran = '$status_baru' WHERE id_pembayaran = '$id_pembayaran'";
if (mysqli_query($koneksi, $query)) {
    echo "<script>alert('Status pembayaran berhasil diubah menjadi $status_baru.'); window.location='pembayaran.php';</script>";
} else {
    echo "<script>alert('Gagal mengubah status pembayaran.'); window.location='pembayaran.php';</script>";
}
?>
