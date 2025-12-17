<?php
// Detail Penjualan View (Read-Only)
include __DIR__ . "/../../../../config/config.php";
include __DIR__ . "/../../../../models/detail_penjualan.php";
include __DIR__ . "/../../../../models/penjualan.php";

// Cek ID penjualan
if (!isset($_GET['id'])) {
    echo "<script>alert('ID tidak ditemukan!'); window.location.href='?page=penjualan';</script>";
    exit;
}

$idpenjualan = (int) $_GET['id'];

// Inisialisasi model
$detailModel = new detail_penjualan($conn);
$penjualanModel = new penjualan($conn);

// Ambil data penjualan
$penjualan = $penjualanModel->getById($idpenjualan);

if (!$penjualan) {
    echo "<script>alert('Penjualan tidak ditemukan!'); window.location.href='?page=penjualan';</script>";
    exit;
}

// Ambil detail barang
$details = $detailModel->getByIdPenjualan($idpenjualan);
$totals = $detailModel->getTotalPenjualan($idpenjualan);

// Hitung untuk ringkasan
$subtotal = $penjualan['subtotal_nilai'];
$margin_persen = $penjualan['margin_persen'];

$margin_rupiah = $subtotal * ($margin_persen / 100);
$subtotal_plus_margin = $subtotal + $margin_rupiah;
$ppn_rupiah = $subtotal_plus_margin * 0.1;
$grand_total = $subtotal_plus_margin + $ppn_rupiah;
?>

<style>
  .info-card {
    background: #fff;
    border-radius: 12px;
    padding: 25px;
    margin-bottom: 20px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.08);
    border-left: 4px solid #5c6bc0;
  }
  .info-card h3 {
    margin: 0 0 20px 0;
    color: #333;
    font-size: 16px;
  }
  .info-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 20px;
  }
  .info-item {
    text-align: center;
    padding: 15px;
    background: #f8f9fc;
    border-radius: 8px;
  }
  .info-item .label {
    font-size: 12px;
    color: #666;
    margin-bottom: 5px;
  }
  .info-item .value {
    font-size: 16px;
    font-weight: 600;
    color: #333;
  }
  .info-item .value.highlight {
    color: #5c6bc0;
  }
  
  /* Tabel Barang Styling */
  .detail-table {
    width: 100%;
    border-collapse: collapse;
    table-layout: fixed;
  }
  .detail-table thead th {
    background: #f8f9fc;
    padding: 14px 12px;
    text-align: left;
    font-weight: 600;
    color: #555;
    font-size: 12px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    border-bottom: 2px solid #e0e0e0;
  }
  .detail-table thead th:nth-child(1) { width: 8%; text-align: center; }
  .detail-table thead th:nth-child(2) { width: 30%; }
  .detail-table thead th:nth-child(3) { width: 12%; text-align: center; }
  .detail-table thead th:nth-child(4) { width: 18%; text-align: right; }
  .detail-table thead th:nth-child(5) { width: 12%; text-align: center; }
  .detail-table thead th:nth-child(6) { width: 20%; text-align: right; }
  
  .detail-table tbody td {
    padding: 14px 12px;
    border-bottom: 1px solid #f0f0f0;
    vertical-align: middle;
  }
  .detail-table tbody tr:hover {
    background: #fafbff;
  }
  .detail-table tbody td:nth-child(1) { text-align: center; color: #888; }
  .detail-table tbody td:nth-child(2) { font-weight: 600; color: #333; }
  .detail-table tbody td:nth-child(3) { text-align: center; color: #666; }
  .detail-table tbody td:nth-child(4) { text-align: right; color: #555; }
  .detail-table tbody td:nth-child(5) { text-align: center; font-weight: 500; }
  .detail-table tbody td:nth-child(6) { text-align: right; color: #5c6bc0; font-weight: 600; }
  
  .summary-card {
    background: #fff;
    border-radius: 12px;
    padding: 25px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.08);
    border-left: 4px solid #66bb6a;
  }
  .summary-card h3 {
    margin: 0 0 20px 0;
    color: #333;
    font-size: 16px;
  }
  .summary-row {
    display: flex;
    justify-content: space-between;
    padding: 12px 15px;
    border-radius: 6px;
    margin-bottom: 8px;
  }
  .summary-row.subtotal {
    background: #f8f9fc;
  }
  .summary-row.margin {
    background: #e8f5e9;
    color: #2e7d32;
  }
  .summary-row.ppn {
    background: #fff3e0;
    color: #e65100;
  }
  .summary-row.total {
    background: linear-gradient(135deg, #5c6bc0, #7986cb);
    color: white;
    font-size: 18px;
    font-weight: bold;
    margin-top: 15px;
    padding: 18px 15px;
  }
  .summary-row .label {
    font-size: 14px;
  }
  .summary-row .value {
    font-weight: 600;
  }
  .info-note {
    background: #f5f5f5;
    padding: 15px 20px;
    border-radius: 8px;
    margin-top: 15px;
    font-size: 13px;
    color: #666;
  }
</style>

<div class="page-header">
  <h2>📄 Detail Penjualan #<?= $idpenjualan ?></h2>
  <a href="?page=penjualan" class="btn-back">← Kembali</a>
</div>

<div class="content-wrapper">
  
  <!-- Info Penjualan -->
  <div class="info-card">
    <h3>📊 Informasi Penjualan</h3>
    <div class="info-grid">
      <div class="info-item">
        <div class="label">ID Penjualan</div>
        <div class="value highlight">#<?= $penjualan['idpenjualan'] ?></div>
      </div>
      <div class="info-item">
        <div class="label">Tanggal</div>
        <div class="value"><?= date('d M Y', strtotime($penjualan['created_at'])) ?></div>
      </div>
      <div class="info-item">
        <div class="label">Penjual</div>
        <div class="value"><?= $penjualan['username'] ?? 'N/A' ?></div>
      </div>
      <div class="info-item">
        <div class="label">Margin</div>
        <div class="value highlight"><?= $margin_persen ?>%</div>
      </div>
    </div>
  </div>

  <!-- Tabel Barang -->
  <div class="table-section">
    <div class="table-header">
      <h3>📦 Daftar Barang</h3>
      <span class="btn-edit" style="background: #5c6bc0; color: white;">Total: <?= $totals['total_qty'] ?> items</span>
    </div>
    <div class="table-container">
      <table class="detail-table">
        <thead>
          <tr>
            <th>No</th>
            <th>Nama Barang</th>
            <th>Satuan</th>
            <th>Harga</th>
            <th>Jumlah</th>
            <th>Subtotal</th>
          </tr>
        </thead>
        <tbody>
          <?php 
          if ($details && $details->num_rows > 0):
              $no = 1;
              foreach ($details as $row): 
          ?>
          <tr>
            <td><?= $no++ ?></td>
            <td><?= $row['nama_barang'] ?></td>
            <td><?= $row['nama_satuan'] ?></td>
            <td>Rp <?= number_format($row['harga_satuan'], 0, ',', '.') ?></td>
            <td><?= $row['jumlah'] ?></td>
            <td>Rp <?= number_format($row['subtotal'], 0, ',', '.') ?></td>
          </tr>
          <?php 
              endforeach;
          else: 
          ?>
          <tr><td colspan="6" style="text-align:center;">Tidak ada data</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Ringkasan Perhitungan -->
  <div class="summary-card">
    <h3>💰 Ringkasan Perhitungan</h3>
    
    <div class="summary-row subtotal">
      <span class="label">Subtotal Barang</span>
      <span class="value">Rp <?= number_format($subtotal, 0, ',', '.') ?></span>
    </div>
    
    <div class="summary-row margin">
      <span class="label">📈 Margin (<?= $margin_persen ?>%)</span>
      <span class="value">+ Rp <?= number_format($margin_rupiah, 0, ',', '.') ?></span>
    </div>
    
    <div class="summary-row ppn">
      <span class="label">🧾 PPN (10%)</span>
      <span class="value">+ Rp <?= number_format($ppn_rupiah, 0, ',', '.') ?></span>
    </div>
    
    <div class="summary-row total">
      <span class="label">💎 TOTAL BAYAR</span>
      <span class="value">Rp <?= number_format($grand_total, 0, ',', '.') ?></span>
    </div>
    
    <div class="info-note">
      <strong>ℹ️ Info:</strong> Margin <?= $margin_persen ?>% dari subtotal. PPN 10% dari (Subtotal + Margin).
    </div>
  </div>

</div>
