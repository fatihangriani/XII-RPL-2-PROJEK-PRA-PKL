<?php
session_start();
if (!isset($_SESSION['admin'])) {
    header("Location: login_admin.php");
    exit;
}

include '../home/koneksi.php';

$id = (int)$_GET['id_barang'];
$query = mysqli_query($koneksi, "SELECT * FROM barang WHERE id_barang = '$id'");
$data = mysqli_fetch_assoc($query);

// Ambil data ukuran
$query_ukuran = mysqli_query($koneksi, "SELECT * FROM barang_ukuran WHERE id_barang = '$id'");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ubah Produk - Twinkle Toes Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary: #4CAF50;
            --primary-hover: #45a049;
            --danger: #f44336;
            --danger-hover: #d32f2f;
            --secondary: #6c757d;
            --light: #f8f9fa;
            --dark: #343a40;
            --border: #dee2e6;
            --shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            --transition: all 0.3s ease;
        }
        
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #e4e8f0 100%);
            padding: 20px;
            min-height: 100vh;
            color: #333;
        }
        
        .container {
            max-width: 900px;
            margin: 0 auto;
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: var(--shadow);
        }
        
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid var(--primary);
        }
        
        h2 {
            color: var(--dark);
            font-size: 28px;
            font-weight: 700;
        }
        
        .back-btn {
            display: inline-flex;
            align-items: center;
            text-decoration: none;
            color: var(--secondary);
            font-weight: 500;
            transition: var(--transition);
        }
        
        .back-btn:hover {
            color: var(--primary);
        }
        
        .back-btn i {
            margin-right: 8px;
        }
        
        .form-group {
            margin-bottom: 25px;
        }
        
        label {
            display: block;
            margin-bottom: 10px;
            font-weight: 600;
            color: var(--dark);
            font-size: 16px;
        }
        
        input, textarea, select {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid var(--border);
            border-radius: 6px;
            font-size: 16px;
            transition: var(--transition);
            font-family: inherit;
        }
        
        input:focus, textarea:focus, select:focus {
            border-color: var(--primary);
            outline: none;
            box-shadow: 0 0 0 3px rgba(76, 175, 80, 0.2);
        }
        
        .img-preview {
            max-width: 250px;
            max-height: 250px;
            display: block;
            margin: 15px 0;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            border: 1px solid var(--border);
        }
        
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 12px 20px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 16px;
            font-weight: 600;
            transition: var(--transition);
            border: none;
            text-decoration: none;
        }
        
        .btn-primary {
            background: var(--primary);
            color: white;
        }
        
        .btn-primary:hover {
            background: var(--primary-hover);
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.15);
        }
        
        .btn-danger {
            background: var(--danger);
            color: white;
            padding: 10px 15px;
        }
        
        .btn-danger:hover {
            background: var(--danger-hover);
        }
        
        .btn-sm {
            padding: 8px 12px;
            font-size: 14px;
        }
        
        .ukuran-section {
            background: var(--light);
            padding: 20px;
            border-radius: 8px;
            margin-top: 20px;
        }
        
        .ukuran-header {
            display: grid;
            grid-template-columns: 1fr 1fr auto;
            gap: 15px;
            margin-bottom: 15px;
            font-weight: bold;
            padding: 0 5px;
        }
        
        .ukuran-item {
            display: grid;
            grid-template-columns: 1fr 1fr auto;
            gap: 15px;
            margin-bottom: 15px;
            align-items: center;
        }
        
        .add-ukuran {
            margin-top: 15px;
            display: inline-flex;
        }
        
        .file-input {
            padding: 10px;
            background: var(--light);
            border-radius: 6px;
        }
        
        small {
            color: var(--secondary);
            font-size: 14px;
            margin-top: 5px;
            display: block;
        }
        
        .action-buttons {
            display: flex;
            gap: 15px;
            margin-top: 30px;
        }
        
        @media (max-width: 768px) {
            .container {
                padding: 20px;
            }
            
            .ukuran-header, .ukuran-item {
                grid-template-columns: 1fr;
                gap: 10px;
            }
            
            .action-buttons {
                flex-direction: column;
            }
        }
        
        .success-message {
            background: #d4edda;
            color: #155724;
            padding: 12px;
            border-radius: 6px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
        }
        
        .success-message i {
            margin-right: 10px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h2><i class="fas fa-edit"></i> Ubah Produk</h2>
            <a href="produk.php" class="back-btn">
                <i class="fas fa-arrow-left"></i> Kembali ke Daftar Produk
            </a>
        </div>

        <form action="proses_ubah_produk.php" method="post" enctype="multipart/form-data">
            <input type="hidden" name="id_barang" value="<?= $data['id_barang'] ?>">

            <div class="form-group">
                <label for="nama_barang"><i class="fas fa-tag"></i> Nama Produk</label>
                <input type="text" id="nama_barang" name="nama_barang" value="<?= htmlspecialchars($data['nama_barang']) ?>" required>
            </div>

            <div class="form-group">
                <label for="harga"><i class="fas fa-money-bill-wave"></i> Harga (Rp)</label>
                <input type="number" id="harga" name="harga" value="<?= $data['harga'] ?>" min="0" required>
            </div>

            <div class="form-group">
                <label for="kategori"><i class="fas fa-list"></i> Kategori</label>
                <select id="kategori" name="kategori" required>
                    <option value="Pria" <?= $data['kategori'] == 'Pria' ? 'selected' : '' ?>>Pria</option>
                    <option value="Wanita" <?= $data['kategori'] == 'Wanita' ? 'selected' : '' ?>>Wanita</option>
                    <option value="Anak" <?= $data['kategori'] == 'Anak' ? 'selected' : '' ?>>Anak</option>
                </select>
            </div>

            <div class="form-group">
                <label for="deskripsi"><i class="fas fa-align-left"></i> Deskripsi</label>
                <textarea id="deskripsi" name="deskripsi" rows="4"><?= htmlspecialchars($data['deskripsi']) ?></textarea>
            </div>

            <div class="form-group">
                <label><i class="fas fa-image"></i> Gambar Saat Ini</label>
                <img src="../app_sepatu1/upload/<?= htmlspecialchars($data['gambar']) ?>" class="img-preview" 
                     onerror="this.src='../upload/default.jpg'">
            </div>

            <div class="form-group">
                <label for="gambar"><i class="fas fa-camera"></i> Ganti Gambar (opsional)</label>
                <div class="file-input">
                    <input type="file" id="gambar" name="gambar" accept="image/jpeg, image/png, image/jpg">
                </div>
                <small>Format: JPG, PNG. Maksimal ukuran: 2MB</small>
            </div>

            <div class="ukuran-section">
                <h3><i class="fas fa-ruler"></i> Kelola Ukuran & Stok</h3>
                
                <div class="ukuran-header">
                    <div>Ukuran</div>
                    <div>Stok</div>
                    <div>Aksi</div>
                </div>
                
                <?php while ($ukuran = mysqli_fetch_assoc($query_ukuran)): ?>
                <div class="ukuran-item">
                    <input type="text" name="ukuran[<?= $ukuran['id_barang_ukuran'] ?>]" 
                           value="<?= htmlspecialchars($ukuran['ukuran']) ?>" placeholder="Contoh: 39" required>
                    <input type="number" name="stok[<?= $ukuran['id_barang_ukuran'] ?>]" 
                           value="<?= $ukuran['stok'] ?>" min="0" placeholder="Jumlah stok" required>
                    <a href="hapus_ukuran.php?id=<?= $ukuran['id_barang_ukuran'] ?>&produk=<?= $data['id_barang'] ?>" 
                       class="btn btn-danger"
                       onclick="return confirm('Hapus ukuran ini?')">
                        <i class="fas fa-trash"></i>
                    </a>
                </div>
                <?php endwhile; ?>

                <a href="tambah_ukuran.php?id_barang=<?= $data['id_barang'] ?>" class="btn btn-primary add-ukuran">
                    <i class="fas fa-plus"></i> Tambah Ukuran Baru
                </a>
            </div>

            <div class="action-buttons">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Simpan Perubahan
                </button>
                <button type="button" onclick="window.location.href='produk.php'" class="btn" style="background: var(--secondary); color: white;">
        <i class="fas fa-times"></i> Batal
    </button>
            </div>
        </form>
    </div>

    <script>
        // Preview image sebelum upload
        document.getElementById('gambar').addEventListener('change', function(e) {
            const preview = document.querySelector('.img-preview');
            const file = e.target.files[0];
            
            if (file) {
                const reader = new FileReader();
                
                reader.onload = function(e) {
                    preview.src = e.target.result;
                }
                
                reader.readAsDataURL(file);
            }
        });
    </script>
</body>
</html>