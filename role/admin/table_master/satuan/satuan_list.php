<?php
// User List Page
include __DIR__ . "/../../../../config/config.php";
include __DIR__ . "/../../../../models/satuan.php";


// Cek apakah user sudah login
if (!isset($_SESSION['iduser'])) {
    $_SESSION['iduser'] = 1; // Sementara hardcode untuk demo
}

$iduser = $_SESSION['iduser'];

// Inisialisasi model
$satuanModel = new satuan($conn);


// CREATE - Tambah role Baru

if (isset($_POST['tambah'])) {
    $nama_satuan = $_POST['nama_satuan'];
    $status = $_POST['status'];


    if ($satuanModel->create($nama_satuan,$status)) {
        echo "<script>alert('✅ Satuan berhasil ditambahkan!'); window.location.href='?page=satuan';</script>";
        exit;
    } else {
        echo "<script>alert('❌ Gagal menambahkan satuan!');</script>";
    }
}
// READ - menggunakan view
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'aktif';

if ($filter == 'semua') {
    $result = $satuanModel->getAllSatuan();
} else {
    $result = $satuanModel->getSatuanAktif();
}
?>

<div class="page-header">
  <h2><i class="bi bi-rulers"></i> Data Satuan</h2>
  <a href="?page=dashboard" class="btn-back">← Kembali ke Dashboard</a>
</div>

<div class="content-wrapper">
  <!-- Data Table -->
  <div class="table-section">
    <div class="table-header">
      <h3>Daftar Satuan</h3>
        <div class="filter-buttons">
        <a href="?page=satuan&filter=aktif" class="btn-filter <?= ($filter == 'aktif') ? 'active' : '' ?>">
          Satuan Aktif
        </a>
        <a href="?page=satuan&filter=semua" class="btn-filter <?= ($filter == 'semua') ? 'active' : '' ?>">
          Semua Satuan
        </a>
      </div>
    </div>
    <div class="table-container">
      <table class="data-table">
        <thead>
          <tr>
            <th>ID Satuan</th>
            <th>Nama Satuan </th>
            <?php if ($filter == 'semua'): ?>
            <th>Status</th>
            <?php endif; ?>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php 
          if ($result && $result->num_rows > 0):
              foreach ($result as $row): 
          ?>
          <tr>
            <td><?= $row['idsatuan'] ?></td>
            <td><?= $row['nama_satuan'] ?></td>
            <?php if ($filter == 'semua'): ?>
            <td><span class="status-badge <?= (strtolower($row['status_ket']) == 'aktif') ? 'active' : 'inactive' ?>"><?= ucfirst($row['status_ket']) ?></span></td>
            <?php endif; ?>
            <td>
              <a href="?page=satuan_edit&id=<?= $row['idsatuan'] ?>" class="btn-edit">Edit</a>  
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
    <h3>Tambah Satuan Baru</h3>
    <form method="POST" class="add-form">
      <!-- Username -->
      <div class="form-group">
        <label for="nama_satuan">Nama Satuan</label>
        <input type="text" name="nama_satuan" id="nama_satuan" required 
               placeholder="Masukkan Nama Satuan" >
      </div>

      <div class="form-group">
        <label for="status">Status</label>
        <select name="status" id="status">
          <option value="1" >Aktif</option>
          <option value="0" >Non-Aktif</option>
        </select>
      </div>

      <div class="form-buttons">
        <button type="submit" name="tambah" class="btn-submit" style="display: inline-flex; align-items: center; gap: 8px; border-radius: 8px; border: none; padding: 8px 16px; font-size: 15px;">Simpan Satuan</button>
        <button type="reset" class="btn-cancel" style="display: inline-flex; align-items: center; gap: 8px; border-radius: 8px; border: none; padding: 8px 16px; font-size: 15px;">Reset</button>
      </div>
    </form>
  </div>
</div>
