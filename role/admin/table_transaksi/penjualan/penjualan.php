<?php
// User List Page
include __DIR__ . "/../../../../config/config.php";
include __DIR__ . "/../../../../models/penjualan.php";


// Cek apakah user sudah login
if (!isset($_SESSION['iduser'])) {
    $_SESSION['iduser'] = 1; // Sementara hardcode untuk demo
}

$iduser = $_SESSION['iduser'];

// Inisialisasi model
$penjualanModel = new penjualan($conn);

// READ - menggunakan view
    $result = $penjualanModel->getAllPenjualan();
?>

<div class="page-header">
  <h2>🛒 Data Penjualan</h2>
  <a href="?page=dashboard" class="btn-back">← Kembali ke Dashboard</a>
</div>

<div class="content-wrapper">
  <!-- Data Table -->
  <div class="table-section">
    <div class="table-header">
      <h3>Daftar Penjualan</h3>
      <a href="?page=detail_penjualan&new=1" class="btn-edit">➕ Tambah Penjualan</a>
    </div>
    </div>
    <div class="table-container">
      <table class="data-table">
        <thead>
          <tr>
            <th>Id Penjualan</th>
            <th>Create at</th>
            <th>Penjual</th>
            <th>Sub Total</th>
            <th>Ppn</th>
            <th>Total</th>
            <th>Margin</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php 
          if ($result && $result->num_rows > 0):
              foreach ($result as $row): 
          ?>
          <tr>
            <td><?= $row['idpenjualan'] ?></td>
            <td><?= $row['created_at'] ?></td>
            <td><?= $row['user_penjual'] ?></td>
            <td><?= $row['subtotal_nilai'] ?></td>
            <td><?= $row['ppn'] ?></td>
            <td><?= $row['total_nilai'] ?></td>
            <td><?= $row['margin_persen'] ?></td>
            <td>
              <a href="?page=detail_penjualan_view&id=<?= $row['idpenjualan'] ?>" class="btn-edit">📄 Detail</a>  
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