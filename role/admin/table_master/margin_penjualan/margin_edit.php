<?php
// Margin Edit Page
include __DIR__ . "/../../../../config/config.php";
include __DIR__ . "/../../../../models/MarginPenjualan.php";

// Cek apakah user sudah login
if (!isset($_SESSION['iduser'])) {
    $_SESSION['iduser'] = 1; // Sementara hardcode untuk demo
}

$iduser = $_SESSION['iduser'];

// Inisialisasi model
$marginModel = new MarginPenjualan($conn);

// Ambil ID dari URL
if (!isset($_GET['id'])) {
    header("Location: ?page=margin");
    exit;
}

$id = $_GET['id'];

// Ambil data margin berdasarkan ID
$margin = $marginModel->getById($id);

if (!$margin) {
    header("Location: ?page=margin");
    exit;
}

// UPDATE - Update data margin
if (isset($_POST['update'])) {
    $persen = $_POST['persen'];
    $status = $_POST['status'];
    
    // Validasi: Jika akan diaktifkan, cek apakah sudah ada margin aktif lain
    if ($status == 1) {
        $countActive = $marginModel->countActiveMargins();
        $currentMargin = $marginModel->getById($id);
        
        // Jika ada margin aktif dan bukan margin ini sendiri
        if ($countActive > 0 && $currentMargin['status'] == 0) {
            echo "<script>alert('⚠️ Gagal! Sudah ada margin aktif lain.\\n\\nHanya boleh ada 1 margin aktif.\\nNonaktifkan margin lain terlebih dahulu.'); window.location.href='?page=margin';</script>";
            exit;
        }
    }
    
    if ($marginModel->update($id, $persen, $status, $iduser)) {
        echo "<script>alert('✅ Margin berhasil diupdate!'); window.location.href='?page=margin';</script>";
        exit;
    } else {
        echo "<script>alert('❌ Gagal update margin!');</script>";
    }
}

// DELETE/DEACTIVATE - Nonaktifkan margin
if (isset($_POST['nonaktifkan'])) {
    if ($marginModel->deactivate($id)) {
        echo "<script>alert('✅ Margin berhasil dinonaktifkan!'); window.location.href='?page=margin';</script>";
        exit;
    } else {
        echo "<script>alert('❌ Gagal nonaktifkan margin!');</script>";
    }
}
?>

<div class="page-header">
  <h2>✏️ Edit Margin Penjualan</h2>
  <a href="?page=margin" class="btn-back">← Kembali ke Data Margin</a>
</div>

<div class="form-container">
  <form method="POST" class="edit-form">
    <div class="form-group">
      <label for="idmargin">ID Margin</label>
      <input type="text" value="<?= $margin['idmargin_penjualan'] ?>" disabled>
    </div>

    <div class="form-group">
      <label for="persen">Persentase Margin (%)</label>
      <input type="number" name="persen" id="persen" step="0.01" min="0" max="100" 
             value="<?= $margin['persen'] ?>" required>
      <small>Masukkan persentase margin penjualan (0-100)</small>
    </div>

    <div class="form-group">
      <label for="status">Status</label>
      <select name="status" id="status" required>
        <option value="1" <?= ($margin['status'] == 1) ? 'selected' : '' ?>>Aktif</option>
        <option value="0" <?= ($margin['status'] == 0) ? 'selected' : '' ?>>Nonaktif</option>
      </select>
      <small>Jika diubah ke Aktif, margin lain akan otomatis nonaktif</small>
    </div>

    <div class="form-group">
      <label>Dibuat</label>
      <input type="text" value="<?= date('d-m-Y H:i:s', strtotime($margin['created_at'])) ?>" disabled>
    </div>

    <div class="form-group">
      <label>Terakhir Diupdate</label>
      <input type="text" value="<?= date('d-m-Y H:i:s', strtotime($margin['updated_at'])) ?>" disabled>
    </div>

    <div class="form-buttons">
      <button type="submit" name="update" class="btn-submit" style="display: inline-flex; align-items: center; gap: 8px; border-radius: 8px; border: none; padding: 8px 16px; font-size: 15px;">Update Margin</button>
      <button type="submit" name="nonaktifkan" class="btn-danger" 
              onclick="return confirm('Yakin ingin menonaktifkan margin ini?')"
              <?= ($margin['status'] == 0) ? 'disabled' : '' ?>>
        Nonaktifkan
      </button>
      <a href="?page=margin" class="btn-cancel" style="display: inline-flex; align-items: center; gap: 8px; border-radius: 8px; border: none; padding: 8px 16px; font-size: 15px;">Batal</a>
    </div>
  </form>
</div>
