<?php
// User List Page
include __DIR__ . "/../../../../config/config.php";
include __DIR__ . "/../../../../models/penerimaan.php";


// Cek apakah user sudah login
if (!isset($_SESSION['iduser'])) {
    $_SESSION['iduser'] = 1; // Sementara hardcode untuk demo
}

$iduser = $_SESSION['iduser'];

// Inisialisasi model
$penerimaanModel = new penerimaan($conn);

// Filter status
$filter_status = isset($_GET['status']) ? $_GET['status'] : 'all';

// READ - dengan filter status
if ($filter_status == 'all') {
    $result = $penerimaanModel->getAllPenerimaan();
} else {
    $result = $penerimaanModel->getPenerimaanByStatus($filter_status);
}
?>

<div class="page-header">
  <h2>📦 Data Penerimaan</h2>
  <a href="?page=dashboard" class="btn-back">← Kembali ke Dashboard</a>
</div>

<div class="content-wrapper">
  <!-- Filter Status -->
  <div class="form-section" style="margin-bottom: 20px;">
    <form method="GET" style="display: flex; gap: 15px; align-items: center;">
      <input type="hidden" name="page" value="penerimaan">
      <div style="display: flex; align-items: center; gap: 10px;">
        <label for="status" style="font-weight: 600;">🔍 Filter Status:</label>
        <select name="status" id="status" onchange="this.form.submit()" style="padding: 8px 15px; border-radius: 8px; border: 1px solid #ddd; min-width: 150px;">
          <option value="all" <?= $filter_status == 'all' ? 'selected' : '' ?>>Semua Status</option>
          <option value="A" <?= $filter_status == 'A' ? 'selected' : '' ?>>Process</option>
          <option value="C" <?= $filter_status == 'C' ? 'selected' : '' ?>>Selesai</option>
        </select>
        <?php if ($filter_status != 'all'): ?>
        <a href="?page=penerimaan" style="padding: 8px 15px; background: #dc3545; color: white; border-radius: 8px; text-decoration: none; font-size: 14px;">✖️ Reset</a>
        <?php endif; ?>
      </div>
    </form>
  </div>

  <!-- Data Table -->
  <div class="table-section">
    <div class="table-header">
      <h3>Daftar Penerimaan</h3>
      <a href="?page=penerimaan_add" class="btn-edit">➕ Tambah Penerimaan</a>
    </div>
    <div class="table-container">
      <table class="data-table">
        <thead>
          <tr>
            <th>Id Penerimaan</th>
            <th>Create at</th>
            <th>Penerima</th>
            <th>Nama Vendor</th>
            <th>status</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php 
          if ($result && $result->num_rows > 0):
              foreach ($result as $row): 
          ?>
          <tr>
            <td><?= $row['idpenerimaan'] ?></td>
            <td><?= $row['created_at'] ?></td>
            <td><?= $row['user_penerima'] ?></td>
            <td><?= $row['nama_vendor'] ?></td>
            <td>
              <?php
              $status = $row['status_text'] ?? 'Process';
              $badge_class = ($status == 'Selesai') ? 'badge-success' : 'badge-info';
              ?>
              <span class="status-badge <?= $badge_class ?>"><?= $status ?></span>
            </td>
            <td>
              <a href="?page=detail_penerimaan&id=<?= $row['idpenerimaan'] ?>" class="btn-edit">📝 Detail</a> 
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
      <p><strong>Info Status:</strong></p>
      <ul>
        <li><span class="status-badge badge-info">Process</span> = Masih ada barang yang belum diterima</li>
        <li><span class="status-badge badge-success">Selesai</span> = Semua barang sudah diterima lengkap</li>
      </ul>
    </div>
  </div>

<style>
.status-badge {
  padding: 5px 12px;
  border-radius: 12px;
  font-size: 12px;
  font-weight: bold;
  text-transform: uppercase;
}
.badge-info {
  background-color: #cfe2ff;
  color: #084298;
  border: 1px solid #0d6efd;
}
.badge-success {
  background-color: #d1e7dd;
  color: #0f5132;
  border: 1px solid #28a745;
}
</style>