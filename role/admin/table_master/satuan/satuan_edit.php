<?php
// Margin Edit Page
include __DIR__ . "/../../../../config/config.php";
include __DIR__ . "/../../../../models/satuan.php";


// Cek apakah user sudah login
if (!isset($_SESSION['iduser'])) {
    $_SESSION['iduser'] = 1; 
}

$iduser = $_SESSION['iduser'];

// Inisialisasi model
$satuanModel = new satuan($conn);

// Ambil ID dari URL
if (!isset($_GET['id'])) {
    header("Location: ?page=satuan");
    exit;
}

$id = $_GET['id'];

// Ambil data user berdasarkan ID
$satuanData = $satuanModel->getById($id);

if (!$satuanData) {
    header("Location: ?page=satuan");
    exit;
}

// UPDATE - Update data user
if (isset($_POST['update'])) {
    $nama_satuan = $_POST['nama_satuan'];
    $status = $_POST['status'];
    
    if ($satuanModel->update($nama_satuan, $status, $id)) {
        echo "<script>alert('✅ Satuan berhasil diupdate!'); window.location.href='?page=satuan';</script>";
        exit;
    } else {
        echo "<script>alert('❌ Gagal update satuan!');</script>";
    }
}

?>

<div class="page-header">
  <h2>✏️ Edit Satuan</h2>
  <a href="?page=satuan" class="btn-back">← Kembali ke User</a>
</div>

<div class="form-container">
  <form method="POST" class="edit-form">
    <div class="form-group">
      <label for="idsatuan">ID Satuan</label>
      <input type="number" value="<?= $satuanData['idsatuan'] ?>" disabled>
    </div>
    
    <!-- Username -->
    <div class="form-group">
      <label for="nama_satuan">nama_satuan</label>
      <input type="text" name="nama_satuan" id="nama_satuan" value="<?= $satuanData['nama_satuan'] ?>" required 
             placeholder="Masukkan Username" >
    </div>
 >
    <div class="form-group">
      <label for="status">Status</label>
      <select name="status" id="status">
        <option value="1" <?= ($satuanData['status']==1?'selected':'') ?>>Aktif</option>
        <option value="0" <?= ($satuanData['status']==0?'selected':'') ?>>Non-Aktif</option>
      </select>
    </div>

    <div class="form-buttons">
      <button type="submit" name="update" class="btn-submit" style="display: inline-flex; align-items: center; gap: 8px; border-radius: 8px; border: none; padding: 8px 16px; font-size: 15px;">Update User</button>
      <a href="?page=satuan" class="btn-cancel" style="display: inline-flex; align-items: center; gap: 8px; border-radius: 8px; border: none; padding: 8px 16px; font-size: 15px;">Batal</a>
    </div>
  </form>
</div>