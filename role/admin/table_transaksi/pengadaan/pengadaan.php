<?php
// User List Page
include __DIR__ . "/../../../../config/config.php";
include __DIR__ . "/../../../../models/pengadaan.php";

// Cek apakah user sudah login
if (!isset($_SESSION['iduser'])) {
    $_SESSION['iduser'] = 1; 
}

$iduser = $_SESSION['iduser'];

// Inisialisasi model
$pengadaanModel = new pengadaan($conn);

// PROSES: Cancel Pengadaan
if (isset($_GET['cancel'])) {
    $idpengadaan = (int) $_GET['cancel'];
    if ($pengadaanModel->cancelPengadaan($idpengadaan)) {
        echo "<script>alert('Pengadaan berhasil dibatalkan!'); window.location.href='?page=pengadaan';</script>";
        exit;
    } else {
        echo "<script>alert('Gagal membatalkan pengadaan!');</script>";
    }
}

// Filter status
$filter_status = isset($_GET['status']) ? $_GET['status'] : 'all';

// READ - menggunakan view dengan filter
if ($filter_status == 'all') {
    $result = $pengadaanModel->getAllPengadaan();
} else {
    $result = $pengadaanModel->getPengadaanByStatus($filter_status);
}
?>

<div class="page-header">
  <h2>📦 Data Pengadaan</h2>
  <a href="?page=dashboard" class="btn-back">← Kembali ke Dashboard</a>
</div>

<div class="content-wrapper">
  <!-- Filter Status -->
  <div class="form-section" style="margin-bottom: 20px;">
    <form method="GET" style="display: flex; gap: 15px; align-items: center;">
      <input type="hidden" name="page" value="pengadaan">
      <div style="display: flex; align-items: center; gap: 10px;">
        <label for="status" style="font-weight: 600;">🔍 Filter Status:</label>
        <select name="status" id="status" onchange="this.form.submit()" style="padding: 8px 15px; border-radius: 8px; border: 1px solid #ddd; min-width: 150px;">
          <option value="all" <?= $filter_status == 'all' ? 'selected' : '' ?>>Semua Status</option>
          <option value="P" <?= $filter_status == 'P' ? 'selected' : '' ?>>Process</option>
          <option value="S" <?= $filter_status == 'S' ? 'selected' : '' ?>>Selesai</option>
          <option value="X" <?= $filter_status == 'X' ? 'selected' : '' ?>>Dibatalkan</option>
        </select>
        <?php if ($filter_status != 'all'): ?>
        <a href="?page=pengadaan" style="padding: 8px 15px; background: #dc3545; color: white; border-radius: 8px; text-decoration: none; font-size: 14px;">✖️ Reset</a>
        <?php endif; ?>
      </div>
    </form>
  </div>

  <!-- Data Table -->
  <div class="table-section">
    <div class="table-header">
      <h3>Daftar Pengadaan</h3>
      <a href="?page=pengadaan_add" class="btn-edit">➕ Tambah Pengadaan</a>
    </div>
    <div class="table-container">
      <table class="data-table">
        <thead>
          <tr>
            <th>Id Pengadaan</th>
            <th>Timestamp</th>
            <th>User</th>
            <th>Nama Vendor</th>
            <th>Subtotal</th>
            <th>Ppn</th>
            <th>Total</th>
            <th>Status</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php 
          if ($result && $result->num_rows > 0):
              foreach ($result as $row): 
          ?>
          <tr>
            <td><?= $row['idpengadaan'] ?></td>
            <td><?= date('d-m-Y H:i', strtotime($row['timestamp'])) ?></td>
            <td><?= $row['username'] ?></td>
            <td><?= $row['nama_vendor'] ?></td>
            <td>Rp <?= number_format($row['subtotal_nilai'], 0, ',', '.') ?></td>
            <td>Rp <?= number_format($row['ppn'], 0, ',', '.') ?></td>
            <td>Rp <?= number_format($row['total_nilai'], 0, ',', '.') ?></td>
            <td>
              <?php
              $status = $row['status_text'];
              if ($status == 'Selesai') {
                  $badge_class = 'badge-success';
              } elseif ($status == 'Dibatalkan') {
                  $badge_class = 'badge-danger';
              } else {
                  $badge_class = 'badge-info';
              }
              ?>
              <span class="status-badge <?= $badge_class ?>"><?= $status ?></span>
            </td>
            <td style="white-space: nowrap;">
              <?php if ($row['status_text'] == 'Dibatalkan'): ?>
              <span class="btn-disabled" style="background: #6c757d; color: white; padding: 5px 10px; border-radius: 5px; opacity: 0.6; cursor: not-allowed;">🚫 Dibatalkan</span>
              <?php else: ?>
              <a href="?page=pengadaan_detail&id=<?= $row['idpengadaan'] ?>" class="btn-edit">📝 Detail</a>
              <?php if ($row['status_text'] == 'Process' && $row['total_diterima'] == 0): ?>
              <a href="?page=pengadaan&cancel=<?= $row['idpengadaan'] ?>" 
                 class="btn-edit" 
                 onclick="return confirm('⚠️ Yakin ingin membatalkan pengadaan ini?')"
                 style="background: #dc3545; margin-left: 5px;">❌ Cancel</a>
              <?php endif; ?>
              <?php endif; ?>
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
        <li><span class="status-badge badge-danger">Dibatalkan</span> = Pengadaan telah dibatalkan</li>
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
.badge-warning {
  background-color: #fff3cd;
  color: #856404;
  border: 1px solid #ffc107;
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
.badge-danger {
  background-color: #f8d7da;
  color: #842029;
  border: 1px solid #dc3545;
}
.badge-secondary {
  background-color: #e2e3e5;
  color: #41464b;
  border: 1px solid #6c757d;
}
.table-info ul {
  list-style: none;
  padding-left: 0;
}
.table-info ul li {
  margin: 5px 0;
}
</style>