<?php
session_start();
include '../home/koneksi.php';

header('Content-Type: application/json');

// Debug: Log incoming request
error_log("Update quantity request received: " . print_r($_POST, true));

if (!isset($_SESSION['user'])) {
    echo json_encode(['success' => false, 'message' => 'Silakan login terlebih dahulu.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Metode request tidak valid.']);
    exit;
}

if (!isset($_POST['key']) || !isset($_POST['qty'])) {
    echo json_encode(['success' => false, 'message' => 'Data tidak lengkap.']);
    exit;
}

$key = $_POST['key'];
$newQty = intval($_POST['qty']);

// Validasi kuantitas
if ($newQty < 1) {
    echo json_encode(['success' => false, 'message' => 'Kuantitas tidak valid.']);
    exit;
}

// Periksa apakah item ada di keranjang
if (!isset($_SESSION['keranjang'][$key])) {
    echo json_encode(['success' => false, 'message' => 'Item tidak ditemukan di keranjang.']);
    exit;
}

$item = $_SESSION['keranjang'][$key];
$id_barang = $item['id_barang'];
$ukuran = $item['ukuran'];

// Ambil stok tersedia dari database
$stok_query = mysqli_prepare($koneksi, "SELECT stok FROM barang_ukuran WHERE id_barang = ? AND ukuran = ?");
mysqli_stmt_bind_param($stok_query, 'is', $id_barang, $ukuran);
mysqli_stmt_execute($stok_query);
mysqli_stmt_bind_result($stok_query, $stok_tersedia);
mysqli_stmt_fetch($stok_query);
mysqli_stmt_close($stok_query);

// Jika stok tidak ditemukan, set ke 0
if ($stok_tersedia === null) {
    $stok_tersedia = 0;
}

// Validasi stok
if ($newQty > $stok_tersedia) {
    echo json_encode([
        'success' => false, 
        'message' => 'Stok tidak mencukupi. Stok tersedia: ' . $stok_tersedia,
        'old_value' => $_SESSION['keranjang'][$key]['jumlah'],
        'stok_tersedia' => $stok_tersedia
    ]);
    exit;
}

// Update kuantitas di session
$_SESSION['keranjang'][$key]['jumlah'] = $newQty;

// Debug: Log successful update
error_log("Quantity updated successfully for key $key: $newQty");

echo json_encode([
    'success' => true,
    'stok_tersedia' => $stok_tersedia
]);
exit;
?>