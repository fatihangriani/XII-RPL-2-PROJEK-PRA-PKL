<?php
session_start();
if (!isset($_SESSION['admin'])) {
    die(json_encode(['status' => 'error', 'message' => 'Akses ditolak! Silakan login.']));
}

include '../home/koneksi.php';

// Fungsi bantu
function sanitize($data) {
    global $koneksi;
    return mysqli_real_escape_string($koneksi, trim($data));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_barang = (int)$_POST['id_barang'];
    $nama_barang = sanitize($_POST['nama_barang']);
    $harga = (float)$_POST['harga'];
    $kategori = sanitize($_POST['kategori']);
    $deskripsi = sanitize($_POST['deskripsi']);

    // Validasi input
    if (empty($nama_barang) || $harga <= 0) {
        die(json_encode(['status' => 'error', 'message' => 'Nama produk dan harga wajib diisi!']));
    }

    // Ambil gambar lama
    $query = mysqli_query($koneksi, "SELECT gambar FROM barang WHERE id_barang = '$id_barang'");
    $gambar_lama = mysqli_fetch_assoc($query)['gambar'];
    $nama_gambar_baru = $gambar_lama;

    // Proses upload gambar baru
    if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] === UPLOAD_ERR_OK) {
        $target_dir = "upload/";
        
        // Buat folder jika belum ada
        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0777, true);
        }

        // Validasi file
        $allowed_types = ['jpg', 'jpeg', 'png', 'webp'];
        $file_ext = strtolower(pathinfo($_FILES['gambar']['name'], PATHINFO_EXTENSION));
        
        if (!in_array($file_ext, $allowed_types)) {
            die(json_encode(['status' => 'error', 'message' => 'Hanya file JPG/PNG yang diizinkan!']));
        }

        if ($_FILES['gambar']['size'] > 2000000) { // 2MB
            die(json_encode(['status' => 'error', 'message' => 'Ukuran file maksimal 2MB!']));
        }

        // Generate nama unik
        $nama_gambar_baru = uniqid('prod_') . '.' . $file_ext;
        $target_file = $target_dir . $nama_gambar_baru;

        // Upload file
        if (!move_uploaded_file($_FILES['gambar']['tmp_name'], $target_file)) {
            die(json_encode(['status' => 'error', 'message' => 'Gagal mengupload gambar!']));
        }

        // Hapus gambar lama jika bukan default
        if ($gambar_lama && $gambar_lama != 'default.jpg' && file_exists($target_dir . $gambar_lama)) {
            unlink($target_dir . $gambar_lama);
        }
    }

    // Mulai transaksi
    mysqli_begin_transaction($koneksi);

    try {
        // Update data produk
        $sql = "UPDATE barang SET 
                nama_barang = '$nama_barang', 
                harga = $harga, 
                kategori = '$kategori', 
                deskripsi = '$deskripsi', 
                gambar = '$nama_gambar_baru' 
                WHERE id_barang = $id_barang";
        
        if (!mysqli_query($koneksi, $sql)) {
            throw new Exception("Gagal update produk: " . mysqli_error($koneksi));
        }

        // Update ukuran jika ada
        if (isset($_POST['ukuran']) && is_array($_POST['ukuran'])) {
            foreach ($_POST['ukuran'] as $id_ukuran => $ukuran) {
                $stok = (int)$_POST['stok'][$id_ukuran];
                $ukuran = sanitize($ukuran);
                
                $sql_ukuran = "UPDATE barang_ukuran SET 
                              ukuran = '$ukuran', 
                              stok = $stok 
                              WHERE id_barang_ukuran = $id_ukuran";
                
                if (!mysqli_query($koneksi, $sql_ukuran)) {
                    throw new Exception("Gagal update ukuran ID $id_ukuran");
                }
            }
        }

        // Commit transaksi
        mysqli_commit($koneksi);
        
        header("Location: produk.php?success=1");
        exit;

    } catch (Exception $e) {
        // Rollback jika error
        mysqli_rollback($koneksi);
        
        // Hapus gambar baru jika upload berhasil tapi transaksi gagal
        if (isset($target_file) && file_exists($target_file)) {
            unlink($target_file);
        }
        
        header("Location: ubah_produk.php?id=$id_barang&error=" . urlencode($e->getMessage()));
        exit;
    }
} else {
    header("Location: produk.php");
    exit;
}
?>