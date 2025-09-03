<?php
session_start();
if (!isset($_SESSION['admin'])) {
    echo "<script>alert('Silakan login terlebih dahulu.'); window.location='login_admin.php';</script>";
    exit;
}
include '../home/koneksi.php';

$nama_barang = $_POST['nama_barang'];
$harga = str_replace('.', '', $_POST['harga']); // Hapus titik dari harga
$kategori = $_POST['kategori'];
$deskripsi = $_POST['deskripsi'];

// Ambil data ukuran dan stok dari form
$sizes = $_POST['size'];
$qtys = $_POST['qty'];

// Hitung total stok dari semua ukuran
$total_stok = 0;
foreach ($qtys as $qty) {
    $total_stok += (int)$qty;
}

$gambar = $_FILES['gambar']['name'];
$tmp = $_FILES['gambar']['tmp_name'];

// Validasi harga harus numerik
if (!is_numeric($harga)) {
    echo "<script>alert('Harga harus berupa angka'); window.location='tambah_produk.php';</script>";
    exit;
}

// Validasi harga minimal
if ($harga <= 0) {
    echo "<script>alert('Harga harus lebih dari 0'); window.location='tambah_produk.php';</script>";
    exit;
}

// Validasi stok minimal
if ($total_stok <= 0) {
    echo "<script>alert('Total stok harus lebih dari 0'); window.location='tambah_produk.php';</script>";
    exit;
}

// Pindahkan gambar ke folder upload/
if (move_uploaded_file($tmp, "upload/" . $gambar)) {
    // Mulai transaction
    mysqli_begin_transaction($koneksi);
    
    try {
        // Simpan data produk ke tabel barang
        $sql = "INSERT INTO barang (nama_barang, harga, stok, kategori, deskripsi, gambar) 
                VALUES ('$nama_barang', '$harga', '$total_stok', '$kategori', '$deskripsi', '$gambar')";
        $query = mysqli_query($koneksi, $sql);

        if (!$query) {
            throw new Exception("Gagal menyimpan produk: " . mysqli_error($koneksi));
        }
        
        // Dapatkan ID barang yang baru saja dimasukkan
        $id_barang = mysqli_insert_id($koneksi);
        
        // Simpan data ukuran ke tabel barang_ukuran
        for ($i = 0; $i < count($sizes); $i++) {
            $size = mysqli_real_escape_string($koneksi, $sizes[$i]);
            $qty = (int)$qtys[$i];
            
            if (!empty($size) && $qty >= 0) {
                $sql_size = "INSERT INTO barang_ukuran (id_barang, ukuran, stok) 
                             VALUES ('$id_barang', '$size', '$qty')";
                $query_size = mysqli_query($koneksi, $sql_size);
                
                if (!$query_size) {
                    throw new Exception("Gagal menyimpan ukuran: " . mysqli_error($koneksi));
                }
            }
        }
        
        // Commit transaction
        mysqli_commit($koneksi);
        echo "<script>alert('Produk berhasil ditambahkan'); window.location='produk.php';</script>";
        
    } catch (Exception $e) {
        // Rollback transaction jika ada error
        mysqli_rollback($koneksi);
        echo "<script>alert('Gagal menyimpan: " . addslashes($e->getMessage()) . "'); window.location='tambah_produk.php';</script>";
    }
} else {
    echo "<script>alert('Gagal upload gambar'); window.location='tambah_produk.php';</script>";
}
?>