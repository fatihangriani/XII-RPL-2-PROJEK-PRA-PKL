<?php
session_start();
require '../home/koneksi.php'; // sesuaikan path

if (!isset($_SESSION['user'])) {
    echo "<script>alert('Silakan login dahulu.');window.location='../home/login.php';</script>";
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id_transaksi'])) {
    $id_transaksi = $_POST['id_transaksi'];

    // Update status transaksi ke 'selesai'
    $query = "UPDATE transaksi SET status = 'selesai' WHERE id_transaksi = ?";
    $stmt = mysqli_prepare($koneksi, $query);
    mysqli_stmt_bind_param($stmt, "i", $id_transaksi);

    if (mysqli_stmt_execute($stmt)) {
        echo "<script>alert('Pesanan telah diselesaikan.');window.location='status_pesanan.php';</script>";
    } else {
        echo "<script>alert('Gagal menyelesaikan pesanan.');window.location='status_pesanan.php';</script>";
    }
} else {
    header("Location: pesanan_saya.php");
    exit;
}
