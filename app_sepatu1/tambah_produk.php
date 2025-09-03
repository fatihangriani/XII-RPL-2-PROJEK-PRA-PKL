<?php
session_start();
if (!isset($_SESSION['admin'])) {
    echo "<script>alert('Silakan login terlebih dahulu.'); window.location='login_admin.php';</script>";
    exit;
}
include '../home/koneksi.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Tambah Produk Baru - Twinkle Toes Admin</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
  <style>
    :root {
      --primary: #4CAF50;
      --primary-hover: #45a049;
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
      display: flex;
      justify-content: center;
      align-items: center;
      color: #333;
    }
    
    .container {
      width: 100%;
      max-width: 800px;
      background: white;
      border-radius: 12px;
      box-shadow: var(--shadow);
      overflow: hidden;
    }
    
    .header {
      background: var(--primary);
      color: white;
      padding: 20px;
      text-align: center;
    }
    
    .header h1 {
      font-size: 24px;
      margin: 0;
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 10px;
    }
    
    .form-container {
      padding: 30px;
    }
    
    .form-group {
      margin-bottom: 20px;
    }
    
    label {
      display: block;
      margin-bottom: 8px;
      font-weight: 600;
      color: var(--dark);
      display: flex;
      align-items: center;
      gap: 8px;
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
    
    textarea {
      resize: vertical;
      min-height: 100px;
    }
    
    .file-input {
      position: relative;
    }
    
    .file-input input[type="file"] {
      padding: 10px;
      background: var(--light);
      border: 1px dashed var(--border);
    }
    
    .file-input::before {
      content: 'Pilih File';
      position: absolute;
      right: 10px;
      top: 50%;
      transform: translateY(-50%);
      background: var(--primary);
      color: white;
      padding: 6px 12px;
      border-radius: 4px;
      font-size: 14px;
      pointer-events: none;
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
      width: 100%;
      gap: 8px;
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
    
    .btn-secondary {
      background: var(--secondary);
      color: white;
      margin-top: 10px;
    }
    
    .btn-secondary:hover {
      background: #5a6268;
    }
    
    .btn-sm {
      padding: 6px 12px;
      font-size: 14px;
      width: auto;
    }
    
    .footer {
      text-align: center;
      padding: 20px;
      border-top: 1px solid var(--border);
      color: var(--secondary);
      font-size: 14px;
    }
    
    .preview-container {
      margin-top: 15px;
      text-align: center;
      display: none;
    }
    
    .image-preview {
      max-width: 200px;
      max-height: 200px;
      border-radius: 6px;
      border: 1px solid var(--border);
      box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }
    
    /* Tabel Stok */
    .stock-table {
      width: 100%;
      border-collapse: collapse;
      margin: 15px 0;
      box-shadow: 0 2px 4px rgba(0,0,0,0.05);
    }
    
    .stock-table th, .stock-table td {
      padding: 12px 15px;
      text-align: left;
      border-bottom: 1px solid var(--border);
    }
    
    .stock-table th {
      background-color: #f8f9fa;
      font-weight: 600;
    }
    
    .stock-table input {
      width: 100%;
      padding: 8px 10px;
      margin: 0;
    }
    
    .stock-table .actions {
      text-align: center;
      white-space: nowrap;
    }
    
    .stock-controls {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 15px;
    }
    
    .stock-title {
      font-weight: 600;
      color: var(--dark);
      display: flex;
      align-items: center;
      gap: 8px;
    }
    
    @media (max-width: 576px) {
      .container {
        margin: 20px;
        width: calc(100% - 40px);
      }
      
      .form-container {
        padding: 20px;
      }
      
      .stock-table {
        font-size: 14px;
      }
      
      .stock-table th, .stock-table td {
        padding: 8px 10px;
      }
    }
    
    .input-hint {
      font-size: 12px;
      color: var(--secondary);
      margin-top: 5px;
      display: block;
    }
    
    .total-stock {
      margin-top: 15px;
      padding: 10px;
      background-color: #e9f5e9;
      border-radius: 6px;
      font-weight: 600;
      display: flex;
      align-items: center;
      gap: 8px;
    }
  </style>
</head>
<body>

  <div class="container">
    <div class="header">
      <h1><i class="fas fa-plus-circle"></i> Tambah Produk Baru</h1>
    </div>
    
    <div class="form-container">
      <form action="proses_tambah_produk.php" method="post" enctype="multipart/form-data" id="productForm">
        <div class="form-group">
          <label for="nama_barang"><i class="fas fa-tag"></i> Nama Produk</label>
          <input type="text" id="nama_barang" name="nama_barang" placeholder="Masukkan nama produk" required>
        </div>

        <div class="form-group">
          <label for="harga"><i class="fas fa-money-bill-wave"></i> Harga (Rp)</label>
          <input type="number" id="harga" name="harga" placeholder="Masukkan harga" min="0" required>
        </div>

        <div class="form-group">
          <div class="stock-controls">
            <div class="stock-title">
              <i class="fas fa-boxes"></i> Kelola Stok Berdasarkan Ukuran
            </div>
            <button type="button" class="btn btn-primary btn-sm" id="addSizeBtn">
              <i class="fas fa-plus"></i> Tambah Ukuran
            </button>
          </div>
          
          <table class="stock-table" id="stockTable">
            <thead>
              <tr>
                <th>Ukuran</th>
                <th>Stok</th>
                <th class="actions">Aksi</th>
              </tr>
            </thead>
            <tbody>
              <tr>
                <td>
                  <input type="text" name="size[]" placeholder="" required>
                </td>
                <td>
                  <input type="number" name="qty[]" min="0" placeholder="Jumlah" required>
                </td>
                <td class="actions">
                  <button type="button" class="btn btn-primary btn-sm" disabled>
                    <i class="fas fa-times"></i>
                  </button>
                </td>
              </tr>
            </tbody>
          </table>
          
          <div class="total-stock">
            <i class="fas fa-calculator"></i>
            Total Stok: <span id="totalStock">0</span>
          </div>
        </div>

        <div class="form-group">
          <label for="kategori"><i class="fas fa-list"></i> Kategori</label>
          <select id="kategori" name="kategori" required>
            <option value="">-- Pilih Kategori --</option>
            <option value="Pria">Pria</option>
            <option value="Wanita">Wanita</option>
            <option value="Anak">Anak</option>
          </select>
        </div>

        <div class="form-group">
          <label for="deskripsi"><i class="fas fa-align-left"></i> Deskripsi Produk</label>
          <textarea id="deskripsi" name="deskripsi" placeholder="Deskripsikan produk secara detail..." required></textarea>
        </div>

        <div class="form-group">
          <label for="gambar"><i class="fas fa-image"></i> Gambar Produk</label>
          <div class="file-input">
            <input type="file" id="gambar" name="gambar" accept="image/jpeg, image/png, image/jpg" required>
          </div>
          <span class="input-hint">Format: JPG, PNG. Maksimal ukuran: 2MB</span>
          
          <div class="preview-container" id="previewContainer">
            <img src="#" alt="Preview Gambar" class="image-preview" id="imagePreview">
          </div>
        </div>

        <button type="submit" class="btn btn-primary">
          <i class="fas fa-save"></i> Simpan Produk
        </button>
        
        <a href="produk.php" class="btn btn-secondary">
          <i class="fas fa-arrow-left"></i> Kembali
        </a>
      </form>
    </div>
    
    <div class="footer">
      <p>Twinkle Toes Admin Panel &copy; 2023</p>
    </div>
  </div>

  <script>
    // Preview image sebelum upload
    document.getElementById('gambar').addEventListener('change', function(e) {
      const file = e.target.files[0];
      const previewContainer = document.getElementById('previewContainer');
      const imagePreview = document.getElementById('imagePreview');
      
      if (file) {
        const reader = new FileReader();
        
        reader.onload = function(e) {
          imagePreview.src = e.target.result;
          previewContainer.style.display = 'block';
        }
        
        reader.readAsDataURL(file);
      } else {
        previewContainer.style.display = 'none';
      }
    });
    
    // Kelola tabel stok
    document.getElementById('addSizeBtn').addEventListener('click', function() {
      const tbody = document.querySelector('#stockTable tbody');
      const newRow = document.createElement('tr');
      
      newRow.innerHTML = `
        <td>
          <input type="text" name="size[]" placeholder="" required>
        </td>
        <td>
          <input type="number" name="qty[]" min="0" placeholder="Jumlah" required>
        </td>
        <td class="actions">
          <button type="button" class="btn btn-primary btn-sm remove-row">
            <i class="fas fa-times"></i>
          </button>
        </td>
      `;
      
      tbody.appendChild(newRow);
      
      // Tambah event listener untuk menghapus baris
      newRow.querySelector('.remove-row').addEventListener('click', function() {
        tbody.removeChild(newRow);
        calculateTotalStock();
      });
      
      // Tambah event listener untuk menghitung stok
      newRow.querySelector('input[name="qty[]"]').addEventListener('input', calculateTotalStock);
    });
    
    // Hitung total stok
    function calculateTotalStock() {
      const qtyInputs = document.querySelectorAll('input[name="qty[]"]');
      let total = 0;
      
      qtyInputs.forEach(input => {
        const value = parseInt(input.value) || 0;
        total += value;
      });
      
      document.getElementById('totalStock').textContent = total;
    }
    
    // Tambah event listener untuk input stok yang sudah ada
    document.querySelectorAll('input[name="qty[]"]').forEach(input => {
      input.addEventListener('input', calculateTotalStock);
    });
    
    // Validasi form sebelum submit
    document.getElementById('productForm').addEventListener('submit', function(e) {
      const harga = document.getElementById('harga').value;
      const totalStock = parseInt(document.getElementById('totalStock').textContent);
      
      if (harga <= 0) {
        alert('Harga harus lebih dari 0');
        e.preventDefault();
        return false;
      }
      
      if (totalStock <= 0) {
        alert('Total stok harus lebih dari 0');
        e.preventDefault();
        return false;
      }
      
      // Validasi ukuran duplikat
      const sizeInputs = document.querySelectorAll('input[name="size[]"]');
      const sizes = [];
      let hasDuplicate = false;
      
      sizeInputs.forEach(input => {
        const size = input.value.trim().toUpperCase();
        if (size && sizes.includes(size)) {
          alert(`Ukuran ${size} sudah ada. Harap masukkan ukuran yang berbeda.`);
          hasDuplicate = true;
        }
        sizes.push(size);
      });
      
      if (hasDuplicate) {
        e.preventDefault();
        return false;
      }
      
      // Validasi ukuran file
      const fileInput = document.getElementById('gambar');
      if (fileInput.files.length > 0 && fileInput.files[0].size > 2 * 1024 * 1024) {
        alert('Ukuran file terlalu besar. Maksimal 2MB');
        e.preventDefault();
        return false;
      }
    });
    
    // Inisialisasi perhitungan stok awal
    calculateTotalStock();
  </script>
</body>
</html>