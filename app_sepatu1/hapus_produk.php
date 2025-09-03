<?php
session_start();
if (!isset($_SESSION['admin'])) {
    echo "<script>alert('Silakan login terlebih dahulu.'); window.location='login_admin.php';</script>";
    exit;
}
include '../home/koneksi.php';

if (isset($_GET['id_barang'])) {
    $id = $_GET['id_barang'];

    // Mulai transaction untuk memastikan konsistensi data
    mysqli_begin_transaction($koneksi);
    
    try {
        // 1. Hapus data ukuran terlebih dahulu (child records)
        $hapus_ukuran = mysqli_query($koneksi, "DELETE FROM barang_ukuran WHERE id_barang = '$id'");
        if (!$hapus_ukuran) {
            throw new Exception("Gagal menghapus data ukuran: " . mysqli_error($koneksi));
        }

        // 2. Cek dan hapus gambar produk
        $query_gambar = mysqli_query($koneksi, "SELECT gambar FROM barang WHERE id_barang = '$id'");
        if (!$query_gambar) {
            throw new Exception("Query gambar gagal: " . mysqli_error($koneksi));
        }

        $data = mysqli_fetch_assoc($query_gambar);
        $gambar = $data['gambar'];

        // Hapus file gambar jika ada
        if (!empty($gambar)) {
            $filePath = "upload/" . $gambar;
            if (file_exists($filePath)) {
                if (!unlink($filePath)) {
                    // Hanya warning, jangan hentikan proses jika gagal hapus file
                    error_log("Gagal menghapus gambar: $filePath");
                }
            }
        }

        // 3. Hapus data produk dari tabel barang
        $hapus_barang = mysqli_query($koneksi, "DELETE FROM barang WHERE id_barang = '$id'");
        if (!$hapus_barang) {
            throw new Exception("Gagal menghapus produk: " . mysqli_error($koneksi));
        }

        // Commit transaction jika semua query berhasil
        mysqli_commit($koneksi);
        header("Location: produk.php?hapus=sukses");
        exit;
        
    } catch (Exception $e) {
        // Rollback transaction jika ada error
        mysqli_rollback($koneksi);
        die("Error: " . $e->getMessage());
    }
    
} else {
    die("ID produk tidak diberikan");
}
?>