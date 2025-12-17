<?php
// Vendor Edit Page
include __DIR__ . "/../../../../config/config.php";
include __DIR__ . "/../../../../models/vendor.php";

// Cek apakah user sudah login
if (!isset($_SESSION['iduser'])) {
    $_SESSION['iduser'] = 1; // Sementara hardcode untuk demo
}

$iduser = $_SESSION['iduser'];

// Inisialisasi model
$vendorModel = new vendor($conn);

// Ambil ID dari URL
$idvendor = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($idvendor == 0) {
    echo "<script>alert('ID Vendor tidak valid!'); window.location.href='?page=vendor';</script>";
    exit;
}

// Ambil data vendor berdasarkan ID
$vendorData = $vendorModel->getById($idvendor);

if (!$vendorData) {
    echo "<script>alert('Vendor tidak ditemukan!'); window.location.href='?page=vendor';</script>";
    exit;
}

// UPDATE - Proses edit vendor
if (isset($_POST['update'])) {
    $nama_vendor = $_POST['nama_vendor'] ?? '';
    $badan_hukum = $_POST['badan_hukum'] ?? '';
    $status = $_POST['status'] ?? 'A';

    if (empty($nama_vendor) || empty($badan_hukum)) {
        echo "<script>alert('Nama Vendor dan Badan Hukum wajib diisi!');</script>";
    } else {
        if ($vendorModel->update($nama_vendor, $badan_hukum, $status, $idvendor)) {
            echo "<script>alert('✅ Vendor berhasil diupdate!'); window.location.href='?page=vendor';</script>";
            exit;
        } else {
            echo "<script>alert('❌ Gagal mengupdate vendor: " . $conn->error . "');</script>";
        }
    }
}
?>

<div class="page-header">
  <h2><i class="bi bi-pencil-square"></i> Edit Vendor</h2>
  <a href="?page=vendor" class="btn-back"><i class="bi bi-arrow-left-circle"></i> Kembali ke Daftar Vendor</a>
</div>

<div class="content-wrapper">
  <div class="form-section">
    <h3>Form Edit Vendor</h3>
    <form method="POST" class="add-form">
      <!-- Nama Vendor -->
      <div class="form-group">
        <label for="nama_vendor">Nama Vendor</label>
        <input type="text" name="nama_vendor" id="nama_vendor" required 
               value="<?= htmlspecialchars($vendorData['nama_vendor']) ?>"
               placeholder="Masukkan Nama Vendor">
      </div>

      <!-- Badan Hukum -->
      <div class="form-group">
        <label for="badan_hukum">Badan Hukum</label>
        <select name="badan_hukum" id="badan_hukum" required>
          <option value="">Pilih Badan Hukum</option>
          <option value="Y" <?= ($vendorData['badan_hukum'] == 'Y') ? 'selected' : '' ?>>Yes</option>
          <option value="N" <?= ($vendorData['badan_hukum'] == 'N') ? 'selected' : '' ?>>No</option>
        </select>
      </div>

      <!-- Status -->
      <div class="form-group">
        <label for="status">Status</label>
        <select name="status" id="status">
          <option value="A" <?= ($vendorData['status'] == 'A') ? 'selected' : '' ?>>Aktif</option>
          <option value="N" <?= ($vendorData['status'] == 'N') ? 'selected' : '' ?>>Non-Aktif</option>
        </select>
      </div>

      <div class="form-buttons">
        <button type="submit" name="update" class="btn-submit" style="display: inline-flex; align-items: center; gap: 8px; border-radius: 8px; border: none; padding: 8px 16px; font-size: 15px;">
          <i class="bi bi-check-circle"></i> Update Vendor
        </button>
        <a href="?page=vendor" class="btn-cancel" style="display: inline-flex; align-items: center; gap: 8px; border-radius: 8px; border: none; padding: 8px 16px; font-size: 15px; text-decoration: none;">
          <i class="bi bi-x-circle"></i> Batal
        </a>
      </div>
    </form>
  </div>

  <!-- Info Card -->
  <div class="table-info" style="margin-top: 20px;">
    <p><strong>Info:</strong> Pastikan data vendor yang diubah sudah benar sebelum menyimpan perubahan.</p>
  </div>
</div>
