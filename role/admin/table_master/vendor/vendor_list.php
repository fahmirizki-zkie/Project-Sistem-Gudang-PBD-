<?php
// User List Page
include __DIR__ . "/../../../../config/config.php";
include __DIR__ . "/../../../../models/vendor.php";


// Cek apakah user sudah login
if (!isset($_SESSION['iduser'])) {
    $_SESSION['iduser'] = 1; // Sementara hardcode untuk demo
}

$iduser = $_SESSION['iduser'];

// Inisialisasi model
$vendorModel = new vendor($conn);

// CREATE - Tambah role Baru

if(isset($_POST['tambah'])) {
    $nama_vendor = $_POST['nama_vendor'] ?? '';
    $badan_hukum = $_POST['badan_hukum'] ?? '';
    $status = $_POST['status'] ?? 'A';

    if(empty($nama_vendor) || empty($badan_hukum)) {
        echo "<script>alert('Nama Vendor dan Badan Hukum wajib diisi!');</script>";
    } else {
        if ($vendorModel->create($nama_vendor, $badan_hukum, $status)) {
            echo "<script>alert('✅ Vendor berhasil ditambahkan!'); window.location.href='?page=vendor';</script>";
            exit;
        } else {
            echo "<script>alert('❌ Gagal menambahkan vendor!');</script>";
        }
    }
}

// READ - menggunakan view
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'aktif';

if ($filter == 'semua') {
    $result = $vendorModel->getAllVendor();
} else {
    $result = $vendorModel->getVendorAktif();
}
?>

<div class="page-header">
  <h2><i class="bi bi-building"></i> Data Vendor</h2>
  <a href="?page=dashboard" class="btn-back">← Kembali ke Dashboard</a>
</div>

<div class="content-wrapper">
  <!-- Data Table -->
  <div class="table-section">
    <div class="table-header">
      <h3>Daftar Vendor</h3>
        <div class="filter-buttons">
        <a href="?page=vendor&filter=aktif" class="btn-filter <?= ($filter == 'aktif') ? 'active' : '' ?>">
          Vendor Aktif
        </a>
        <a href="?page=vendor&filter=semua" class="btn-filter <?= ($filter == 'semua') ? 'active' : '' ?>">
          Semua Vendor
        </a>
      </div>
    </div>
    <div class="table-container">
      <table class="data-table">
        <thead>
          <tr>
            <th>ID Vendor</th>
            <th>Nama Vendor</th>
            <?php if ($filter == 'semua'): ?>
            <th>Status</th>
            <?php endif; ?>
            <th>badan_hukum</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php 
          if ($result && $result->num_rows > 0):
              foreach ($result as $row): 
          ?>
          <tr>
            <td><?= $row['idvendor'] ?></td>
            <td><?= $row['nama_vendor'] ?></td>
            <td><?= $row['badan_hukum'] ?></td>
            <?php if ($filter == 'semua'): ?>
            <td><span class="status-badge <?= (strtolower($row['status_ket']) == 'aktif') ? 'active' : 'inactive' ?>"><?= ucfirst($row['status_ket']) ?></span></td>
            <?php endif; ?>
            <td>
              <a href="?page=vendor_edit&id=<?= $row['idvendor'] ?>" class="btn-edit">Edit</a>  
            </td>
          </tr>
          <?php 
              endforeach;
          else: ?>
          <tr><td colspan="4" style="text-align:center;">Tidak ada data</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
    <div class="table-info">
      <p><strong>Info:</strong> Sehat sehat </p>
    </div>
  </div>

  <!-- Add Form -->
  <div class="form-section">
    <h3>Tambah Vendor Baru</h3>
    <form method="POST" class="add-form">
      <!-- Username -->
      <div class="form-group">
        <label for="nama_vendor">Nama Vendor</label>
        <input type="text" name="nama_vendor" id="nama_vendor" required 
               placeholder="Masukkan Nama Vendor" >
      </div>

      <div class="form-group">
        <label for="badan_hukum">Badan Hukum</label>
        <select name="badan_hukum" id="badan_hukum" required>
          <option value="">Pilih Badan Hukum</option>
          <option value="Y">Yes</option>
          <option value="N">No</option>
        </select>
      </div>

      <div class="form-group">
        <label for="status">Status</label>
        <select name="status" id="status">
          <option value="A" selected>Aktif</option>
          <option value="N">Non-Aktif</option>
        </select>
      </div>

      <div class="form-buttons">
        <button type="submit" name="tambah" class="btn-submit" style="display: inline-flex; align-items: center; gap: 8px; border-radius: 8px; border: none; padding: 8px 16px; font-size: 15px;">Simpan Vendor</button>
        <button type="reset" class="btn-cancel" style="display: inline-flex; align-items: center; gap: 8px; border-radius: 8px; border: none; padding: 8px 16px; font-size: 15px;">Reset</button>
      </div>
    </form>
  </div>
</div>
