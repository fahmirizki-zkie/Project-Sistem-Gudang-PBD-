<?php
// Margin List Page
include __DIR__ . "/../../../../config/config.php";
include __DIR__ . "/../../../../models/MarginPenjualan.php";

// Cek apakah user sudah login
if (!isset($_SESSION['iduser'])) {
    $_SESSION['iduser'] = 1; // Sementara hardcode untuk demo
}

$iduser = $_SESSION['iduser'];

// Inisialisasi model
$marginModel = new MarginPenjualan($conn);

// CREATE - Tambah Margin Penjualan Baru
if (isset($_POST['tambah'])) {
    $persen = $_POST['persen'];
    
    if ($marginModel->create($persen, $iduser)) {
        echo "<script>alert('✅ Margin berhasil ditambahkan dan diaktifkan!'); window.location.href='?page=margin';</script>";
        exit;
    } else {
        echo "<script>alert('❌ Gagal menambahkan margin!');</script>";
    }
}

// READ - menggunakan view
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'aktif';

if ($filter == 'semua') {
    $result = $marginModel->getAllMargin();
} else {
    $result = $marginModel->getMarginAktif();
}
?>

<div class="page-header">
  <h2><i class="bi bi-graph-up-arrow"></i> Data Margin Penjualan</h2>
  <a href="?page=dashboard" class="btn-back"><i class="bi bi-arrow-left-circle"></i> Kembali ke Dashboard</a>
</div>

<div class="content-wrapper">
  <!-- Data Table -->
  <div class="table-section">
    <div class="table-header">
      <h3>Daftar Margin Penjualan</h3>
      <div class="filter-buttons">
        <a href="?page=margin&filter=aktif" class="btn-filter <?= ($filter == 'aktif') ? 'active' : '' ?>">
          Margin Aktif
        </a>
        <a href="?page=margin&filter=semua" class="btn-filter <?= ($filter == 'semua') ? 'active' : '' ?>">
          Semua Margin
        </a>
      </div>
    </div>
    <div class="table-container">
      <table class="data-table">
        <thead>
          <tr>
            <th>ID Margin</th>
            <th>Persentase (%)</th>
            <th>ID User</th>
            <?php if ($filter == 'semua'): ?>
            <th>Status</th>
            <?php endif; ?>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php 
          if ($result && $result->num_rows > 0) {
              while ($row = $result->fetch_assoc()): 
          ?>
          <tr>
            <td><?= $row['idmargin_penjualan'] ?></td>
            <td><?= number_format($row['persen'], 2, ',', '.') ?>%</td>
            <td><?= $row['iduser'] ?></td>
            <?php if ($filter == 'semua'): ?>
            <td><span class="status-badge <?= (strtolower($row['status_ket']) == 'aktif') ? 'active' : 'inactive' ?>"><?= ucfirst($row['status_ket']) ?></span></td>
            <?php endif; ?>
            <td>
              <a href="?page=margin_edit&id=<?= $row['idmargin_penjualan'] ?>" class="btn-edit">Edit</a>  
            </td>
          </tr>
          <?php 
              endwhile;
          } else {
              echo "<tr><td colspan='" . ($filter == 'semua' ? '5' : '4') . "' style='text-align:center;'>Tidak ada data</td></tr>";
          }
          ?>
        </tbody>
      </table>
    </div>
    <div class="table-info">
      <p><strong>Info:</strong> Hanya satu margin yang bisa aktif pada satu waktu. Ketika margin baru ditambahkan, margin lama akan otomatis dinonaktifkan.</p>
    </div>
  </div>

  <!-- Add Form -->
  <div class="form-section">
    <h3>Tambah Margin Penjualan Baru</h3>
    <form method="POST" class="add-form">
      <div class="form-group">
        <label for="persen">Persentase Margin (%)</label>
        <input type="number" name="persen" id="persen" step="0.01" min="0" max="100" required placeholder="Contoh: 15.5">
        <small>Masukkan persentase margin penjualan (0-100). Margin ini akan otomatis menjadi aktif.</small>
      </div>

      <div class="form-buttons">
        <button type="submit" name="tambah" class="btn-submit" style="display: inline-flex; align-items: center; gap: 8px; border-radius: 8px; border: none; padding: 8px 16px; font-size: 15px;">Simpan Margin</button>
        <button type="reset" class="btn-cancel" style="display: inline-flex; align-items: center; gap: 8px; border-radius: 8px; border: none; padding: 8px 16px; font-size: 15px;">Reset</button>
      </div>
    </form>
  </div>
</div>
