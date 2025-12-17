<?php
// Kartu Stock Page
include __DIR__ . "/../../../../config/config.php";
include __DIR__ . "/../../../../models/kartu_stok.php";
include __DIR__ . "/../../../../models/barang.php";

// Cek apakah user sudah login
if (!isset($_SESSION['iduser'])) {
    $_SESSION['iduser'] = 1; // Sementara hardcode untuk demo
}

$iduser = $_SESSION['iduser'];

// Inisialisasi model
$kartuStokModel = new kartu_stok($conn);
$barangModel = new barang($conn);

// READ - Filter
$filter_barang = isset($_GET['barang']) ? (int)$_GET['barang'] : 0;
$filter_jenis = isset($_GET['jenis']) ? $_GET['jenis'] : '';

if ($filter_barang > 0) {
    $result = $kartuStokModel->getByIdBarang($filter_barang);
} elseif (!empty($filter_jenis)) {
    $result = $kartuStokModel->getByJenisTransaksi($filter_jenis);
} else {
    $result = $kartuStokModel->getAll();
}

// Get barang aktif untuk dropdown filter
$barangList = $barangModel->getBarangAktif();
?>

<div class="page-header">
  <h2>📊 Kartu Stock - Detail Monitoring</h2>
  <a href="?page=dashboard" class="btn-back">← Kembali ke Dashboard</a>
</div>

<div class="content-wrapper">
  <!-- Statistics Cards -->
  <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 20px; margin-bottom: 30px;">
    <?php 
    // Calculate statistics
    $summary = $kartuStokModel->getStockSummary();
    $total_items = 0;
    $total_stock_value = 0;
    $total_masuk = 0;
    $total_keluar = 0;
    $low_stock_items = 0;
    $out_of_stock = 0;
    
    if ($summary && $summary->num_rows > 0):
      foreach ($summary as $row):
        $total_items++;
        $total_stock_value += $row['stock'];
        $total_masuk += ($row['total_masuk'] ?? 0);
        $total_keluar += ($row['total_keluar'] ?? 0);
        if ($row['stock'] < 10) $low_stock_items++;
        if ($row['stock'] == 0) $out_of_stock++;
      endforeach;
    endif;
    
    $turnover_rate = $total_masuk > 0 ? round(($total_keluar / $total_masuk) * 100, 1) : 0;
    ?>
    
    <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 25px; border-radius: 15px; box-shadow: 0 8px 20px rgba(102,126,234,0.4); color: white; position: relative; overflow: hidden;">
      <div style="position: absolute; top: -30px; right: -30px; width: 120px; height: 120px; background: rgba(255,255,255,0.1); border-radius: 50%;"></div>
      <div style="font-size: 14px; opacity: 0.9; margin-bottom: 10px;">📦 Total Jenis Barang</div>
      <div style="font-size: 42px; font-weight: bold; margin-bottom: 5px;"><?= $total_items ?></div>
      <div style="font-size: 12px; opacity: 0.8;">item terdaftar</div>
    </div>
    
    <div style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); padding: 25px; border-radius: 15px; box-shadow: 0 8px 20px rgba(79,172,254,0.4); color: white; position: relative; overflow: hidden;">
      <div style="position: absolute; top: -30px; right: -30px; width: 120px; height: 120px; background: rgba(255,255,255,0.1); border-radius: 50%;"></div>
      <div style="font-size: 14px; opacity: 0.9; margin-bottom: 10px;">📊 Total Stock</div>
      <div style="font-size: 42px; font-weight: bold; margin-bottom: 5px;"><?= number_format($total_stock_value) ?></div>
      <div style="font-size: 12px; opacity: 0.8;">unit tersedia</div>
    </div>
    
    <div style="background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%); padding: 25px; border-radius: 15px; box-shadow: 0 8px 20px rgba(67,233,123,0.4); color: white; position: relative; overflow: hidden;">
      <div style="position: absolute; top: -30px; right: -30px; width: 120px; height: 120px; background: rgba(255,255,255,0.1); border-radius: 50%;"></div>
      <div style="font-size: 14px; opacity: 0.9; margin-bottom: 10px;">📥 Total Masuk</div>
      <div style="font-size: 42px; font-weight: bold; margin-bottom: 5px;"><?= number_format($total_masuk) ?></div>
      <div style="font-size: 12px; opacity: 0.8;">penerimaan barang</div>
    </div>
    
    <div style="background: linear-gradient(135deg, #fa709a 0%, #fee140 100%); padding: 25px; border-radius: 15px; box-shadow: 0 8px 20px rgba(250,112,154,0.4); color: white; position: relative; overflow: hidden;">
      <div style="position: absolute; top: -30px; right: -30px; width: 120px; height: 120px; background: rgba(255,255,255,0.1); border-radius: 50%;"></div>
      <div style="font-size: 14px; opacity: 0.9; margin-bottom: 10px;">📤 Total Keluar</div>
      <div style="font-size: 42px; font-weight: bold; margin-bottom: 5px;"><?= number_format($total_keluar) ?></div>
      <div style="font-size: 12px; opacity: 0.8;">penjualan barang</div>
    </div>
    </div>
  </div>
  
  <!-- Filter Section -->
  <div class="form-section" style="margin-bottom: 20px;">
    <div class="form-header">
      <h3>🔍 Filter Kartu Stock</h3>
    </div>
    <form method="GET" action="" class="data-form">
      <input type="hidden" name="page" value="kartu_stok">
      <div style="display: grid; grid-template-columns: 1fr 1fr auto; gap: 15px; align-items: end;">
        <div class="form-group" style="margin-bottom: 0;">
          <label for="barang">Filter by Barang</label>
          <select name="barang" id="barang">
            <option value="">-- Semua Barang --</option>
            <?php 
            if ($barangList && $barangList->num_rows > 0):
                foreach ($barangList as $barang): 
            ?>
            <option value="<?= $barang['idbarang'] ?>" <?= $filter_barang == $barang['idbarang'] ? 'selected' : '' ?>>
              <?= $barang['nama'] ?> (<?= $barang['jenis'] ?>)
            </option>
            <?php 
                endforeach;
            endif; 
            ?>
          </select>
        </div>

        <div class="form-group" style="margin-bottom: 0;">
          <label for="jenis">Filter by Jenis Transaksi</label>
          <select name="jenis" id="jenis">
            <option value="">-- Semua Transaksi --</option>
            <option value="M" <?= $filter_jenis == 'M' ? 'selected' : '' ?>>Masuk (M)</option>
            <option value="K" <?= $filter_jenis == 'K' ? 'selected' : '' ?>>Keluar (K)</option>
          </select>
        </div>

        <div style="display: flex; gap: 10px;">
          <button type="submit" class="btn-submit" style="display: inline-flex; align-items: center; gap: 8px; border-radius: 8px; border: none; padding: 8px 16px; font-size: 15px;">
            🔍 Filter
          </button>
          <a href="?page=kartu_stok" class="btn-cancel" style="display: inline-flex; align-items: center; gap: 8px; border-radius: 8px; border: none; padding: 8px 16px; font-size: 15px; text-decoration: none;">
            ❌ Reset
          </a>
        </div>
      </div>
    </form>
  </div>

  <!-- Data Table -->
  <div class="table-section">
    <div class="table-header">
      <h3>Kartu Stock</h3>
      <?php if ($filter_barang > 0 || !empty($filter_jenis)): ?>
      <span style="color: #666; font-size: 14px;">
        <?php if ($filter_barang > 0): ?>
          (Filtered by Barang ID: <?= $filter_barang ?>)
        <?php endif; ?>
        <?php if (!empty($filter_jenis)): ?>
          (Filtered by: <?= $filter_jenis == 'M' ? 'Masuk' : 'Keluar' ?>)
        <?php endif; ?>
      </span>
      <?php endif; ?>
    </div>
    <div class="table-container">
      <table class="data-table">
        <thead>
          <tr>
            <th>ID</th>
            <th>Jenis Transaksi</th>
            <th>Masuk</th>
            <th>Keluar</th>
            <th>Stock</th>
            <th>Created At</th>
            <th>Nama Barang</th>
            <th>Jenis Barang</th>
            <th>Satuan</th>
            <th>ID Transaksi</th>
          </tr>
        </thead>
        <tbody>
          <?php 
          if ($result && $result->num_rows > 0):
              foreach ($result as $row): 
          ?>
          <tr>
            <td><?= $row['idkartu_stok'] ?></td>
            <td>
              <span style="padding: 3px 10px; border-radius: 5px; background: <?= $row['jenis_transaksi'] == 'M' ? '#d4edda' : '#f8d7da' ?>; color: <?= $row['jenis_transaksi'] == 'M' ? '#155724' : '#721c24' ?>; font-weight: bold;">
                <?= $row['jenis_transaksi_text'] ?>
              </span>
            </td>
            <td style="color: green; font-weight: <?= $row['masuk'] > 0 ? 'bold' : 'normal' ?>;">
              <?= $row['masuk'] > 0 ? '+' . $row['masuk'] : '-' ?>
            </td>
            <td style="color: red; font-weight: <?= $row['keluar'] > 0 ? 'bold' : 'normal' ?>;">
              <?= $row['keluar'] > 0 ? '-' . $row['keluar'] : '-' ?>
            </td>
            <td style="font-weight: bold;"><?= $row['stock'] ?></td>
            <td><?= $row['created_at'] ?></td>
            <td><?= $row['nama_barang'] ?></td>
            <td><?= ucwords($row['jenis_barang'] ?? '') ?></td>
            <td><?= $row['nama_satuan'] ?></td>
            <td><?= $row['idtransaksi'] ?></td>
          </tr>
          <?php 
              endforeach;
          else: ?>
          <tr><td colspan="10" style="text-align:center;">Tidak ada data kartu stock</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
    <div class="table-info">
      <p><strong>Info:</strong> Kartu stock diisi <strong>otomatis</strong> oleh trigger database saat ada transaksi penerimaan (stock masuk) atau penjualan (stock keluar). Data ini <strong>read-only</strong>.</p>
      <p><strong>Keterangan:</strong></p>
      <ul style="margin: 5px 0; padding-left: 20px;">
        <li><strong>M (Masuk)</strong> = Stock bertambah dari penerimaan barang</li>
        <li><strong>K (Keluar)</strong> = Stock berkurang dari penjualan barang</li>
        <li><strong>Stock</strong> = Sisa stock setelah transaksi</li>
      </ul>
    </div>
  </div>

  <!-- Stock Summary Table -->
  <div class="table-section" style="margin-top: 30px;">
    <div class="table-header">
      <h3>📈 Summary Stock per Barang</h3>
      <span style="color: #666; font-size: 14px;">Total: <?= $total_items ?> items | Stock: <?= number_format($total_stock_value) ?> units</span>
    </div>
    <div class="table-container">
      <table class="data-table">
        <thead>
          <tr>
            <th>ID Barang</th>
            <th>Nama Barang</th>
            <th>Jenis</th>
            <th>Satuan</th>
            <th>Stock Saat Ini</th>
            <th>Total Masuk</th>
            <th>Total Keluar</th>
          </tr>
        </thead>
        <tbody>
          <?php 
          $summary = $kartuStokModel->getStockSummary();
          if ($summary && $summary->num_rows > 0):
              foreach ($summary as $row): 
          ?>
          <tr>
            <td><?= $row['idbarang'] ?></td>
            <td>
              <div style="font-weight: 600;"><?= $row['nama_barang'] ?></div>
              <div style="font-size: 11px; color: #718096; margin-top: 3px;"><?= ucwords($row['jenis_barang'] ?? '') ?></div>
            </td>
            <td><?= ucwords($row['jenis_barang'] ?? '') ?></td>
            <td><?= $row['nama_satuan'] ?></td>
            <td>
              <div style="display: flex; align-items: center; gap: 8px;">
                <span style="font-weight: bold; font-size: 16px; color: <?= $row['stock'] < 10 ? '#e53e3e' : ($row['stock'] < 50 ? '#d69e2e' : '#38a169') ?>;">
                  <?= $row['stock'] ?>
                </span>
                <?php if ($row['stock'] == 0): ?>
                  <span style="background: #feb2b2; color: #742a2a; padding: 2px 8px; border-radius: 12px; font-size: 10px; font-weight: bold;">OUT OF STOCK</span>
                <?php elseif ($row['stock'] < 10): ?>
                  <span style="background: #fed7d7; color: #742a2a; padding: 2px 8px; border-radius: 12px; font-size: 10px; font-weight: bold;">CRITICAL</span>
                <?php elseif ($row['stock'] < 50): ?>
                  <span style="background: #feebc8; color: #744210; padding: 2px 8px; border-radius: 12px; font-size: 10px; font-weight: bold;">LOW</span>
                <?php endif; ?>
              </div>
            </td>
            <td>
              <span style="color: #38a169; font-weight: 600;">+<?= number_format($row['total_masuk'] ?? 0) ?></span>
            </td>
            <td>
              <span style="color: #e53e3e; font-weight: 600;">-<?= number_format($row['total_keluar'] ?? 0) ?></span>
            </td>
          </tr>
          <?php 
              endforeach;
          else: ?>
          <tr><td colspan="7" style="text-align:center;">Tidak ada data</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
    <div class="table-info">
      <p><strong>📊 Analisis Stock:</strong></p>
      <ul style="margin: 5px 0; padding-left: 20px;">
        <li><strong>Total Stock Value:</strong> <?= number_format($total_stock_value) ?> units dari <?= $total_items ?> jenis barang</li>
        <li><strong>Stock Movement:</strong> Total Masuk: <?= number_format($total_masuk) ?> | Total Keluar: <?= number_format($total_keluar) ?></li>
        <li><strong>Turnover Rate:</strong> <?= $turnover_rate ?>% (<?= $turnover_rate < 50 ? 'Slow Moving' : ($turnover_rate < 80 ? 'Normal' : 'Fast Moving') ?>)</li>
        <li><strong>Alert Status:</strong> <?= $low_stock_items ?> items dengan stock rendah, <?= $out_of_stock ?> items habis</li>
      </ul>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

