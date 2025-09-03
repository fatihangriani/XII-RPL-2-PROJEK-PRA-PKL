<?php
session_set_cookie_params(['path' => '/']);
date_default_timezone_set('Asia/Jakarta');
session_start();
include '../home/koneksi.php';
include '../navbar.php';

if (!isset($_SESSION['user'])) {
    echo "<script>alert('Silakan login terlebih dahulu.'); window.location='../home/login.php';</script>";
    exit;
}

$id_user = $_SESSION['user']['id'];
$query = "SELECT 
    t.id_transaksi, t.tanggal_transaksi, t.total_harga, t.status, t.ongkir,
    p.metode_pembayaran, p.tanggal_bayar, p.status_pembayaran,
    b.nama_barang, b.gambar,
    dt.jumlah, dt.ukuran
FROM transaksi t
JOIN pembayaran p ON t.id_transaksi = p.id_transaksi
JOIN detail_transaksi dt ON t.id_transaksi = dt.id_transaksi
JOIN barang b ON dt.id_barang = b.id_barang
WHERE t.id_user = '$id_user'
ORDER BY t.tanggal_transaksi DESC
";

$result = mysqli_query($koneksi, $query);

while ($row = mysqli_fetch_assoc($result)) {
    $pesanan[$row['id_transaksi']]['data'][] = $row;

    // Cek apakah sudah diset sebelumnya agar tidak menimpa
    if (!isset($pesanan[$row['id_transaksi']]['transaksi'])) {
        $pesanan[$row['id_transaksi']]['transaksi'] = $row;
    }
}

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Status Pesanan</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
     <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet"/>
     <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Great+Vibes&family=Poppins:wght@300;400;500;600;700&display=swap">
  
</head>
<body class="bg-gray-100 p-6">
    <div class="max-w-5xl mx-auto">
        <h1 class="text-3xl font-semibold mb-6 text-center">Status Pesanan Saya</h1>

        <?php if (empty($pesanan)) : ?>
            <div class="text-center text-gray-500">Belum ada pesanan.</div>
        <?php else : ?>
            <?php foreach ($pesanan as $id => $group) :
                $data = $group['transaksi'];
              $status = strtolower(trim($data['status'] ?? ''));
                $status_bayar = strtolower($data['status_pembayaran']);

if (strtolower($status_bayar) !== 'lunas') {
    // Belum dibayar, jangan tampil status pengiriman
    $statusText = '-';
    $statusClass = 'bg-gray-100 text-gray-500';
} else {
    // Sudah lunas, cek status pengiriman
    if ($status === 'sedang dikemas') {
        $statusText = 'Sedang Dikemas';
        $statusClass = 'bg-yellow-100 text-yellow-700';
    } elseif ($status === 'sedang dikirim') {
        $statusText = 'Sedang Dikirim';
        $statusClass = 'bg-blue-100 text-blue-700';
    } elseif ($status === 'selesai') {
        $statusText = 'Selesai';
        $statusClass = 'bg-green-100 text-green-700';
    } elseif ($status === '' || $status === null) {
        // Admin belum mengisi status pengiriman
        $statusText = 'Belum Diproses';
        $statusClass = 'bg-gray-200 text-gray-800';
    } else {
        // Status tidak dikenali
        $statusText = ucfirst($status);
        $statusClass = 'bg-gray-200 text-gray-800';
    }
}




                $pembayaranClass = match ($status_bayar) {
                    'lunas' => 'bg-green-200 text-green-800',
                    'menunggu konfirmasi' => 'bg-yellow-200 text-yellow-800',
                    'ditolak' => 'bg-red-200 text-red-800',
                    default => 'bg-gray-200 text-gray-700',
                };
            ?>
                <div class="bg-white shadow-md rounded-lg p-4 mb-6">
                    <div class="flex justify-between items-center mb-2">
                        <div class="text-sm text-gray-600">ID Transaksi: <span class="font-semibold"><?= $id ?></span></div>
                        <div class="flex space-x-2">
                           <span class="px-2 py-1 rounded-full text-sm font-medium <?= $statusClass ?>">
                     <?= $statusText ?>
                        </span>

                            <span class="px-3 py-1 rounded-full text-sm font-medium <?= $pembayaranClass ?>">
                                <?= ucfirst($data['status_pembayaran']) ?>
                            </span>
                        </div>
                    </div>
                    <div class="text-sm text-gray-600 mb-3">
                        Metode Pembayaran: <?= $data['metode_pembayaran'] ?><br>
                        <?php if(!empty($data['tanggal_bayar'])) : ?>
                            <?= date('Y-m-d H:i:s', strtotime($data['tanggal_bayar'])) ?><br>
                        <?php endif; ?>
                    </div>

                    <div class="space-y-3 mb-3">
                        <?php foreach ($group['data'] as $item) : ?>
                            <div class="flex items-start gap-4">
                                <img src="../app_sepatu1/upload/<?= $item['gambar'] ?>" class="w-16 h-16 object-cover rounded">
                                <div>
                                    <div class="font-semibold"><?= $item['nama_barang'] ?></div>
                                    <div class="text-sm text-gray-600">Ukuran: <?= $item['ukuran'] ?> | Jumlah: <?= $item['jumlah'] ?></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="text-right text-sm text-gray-600">
                        Subtotal: Rp<?= number_format($data['total_harga'], 0, ',', '.') ?><br>
                        Ongkir: Rp<?= number_format($data['ongkir'], 0, ',', '.') ?><br>
                        Total: Rp<?= number_format($data['total_harga'] + $data['ongkir'], 0, ',', '.') ?>
                    </div>

                    <?php if ($status === 'sedang dikirim') : ?>
                        <form method="POST" action="pesanan_selesai.php" class="mt-3 text-right">
                            <input type="hidden" name="id_transaksi" value="<?= $id ?>">
                            <button type="submit" class="bg-green-600 text-white px-4 py-2 rounded hover:bg-green-700">
                                Selesai
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</body>
</html>
