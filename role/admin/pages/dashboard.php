<?php
// Dashboard Page
// $conn sudah tersedia dari admin.php yang include config.php

// Include model kartu_stok
if (!class_exists('kartu_stok')) {
    include __DIR__ . "/../../../models/kartu_stok.php";
}

// ========== FUNGSI HELPER UNTUK DASHBOARD ==========

/**
 * Fungsi untuk menghitung total dari tabel dengan perbandingan periode
 * @param mysqli $conn - Database connection
 * @param string $table - Nama tabel
 * @param string $column - Kolom yang akan di-SUM
 * @param string $date_column - Kolom tanggal (default: created_at)
 * @return array ['current' => float, 'previous' => float, 'percent' => float, 'class' => string, 'symbol' => string]
 */
function getDashboardTotal($conn, $table, $column, $date_column = 'created_at') {
  // Periode: last 30 days vs previous 30 days
  $cur_start  = date('Y-m-d', strtotime('-29 days'));
  $cur_end    = date('Y-m-d');
  $prev_start = date('Y-m-d', strtotime('-59 days'));
  $prev_end   = date('Y-m-d', strtotime('-30 days'));
  
  // Sanitize input
  $tableEsc = preg_replace('/[^a-z0-9_]/i', '', $table);
  $colEsc = preg_replace('/[^a-z0-9_]/i', '', $column);
  $dateColEsc = preg_replace('/[^a-z0-9_]/i', '', $date_column);
  
  // Cek apakah kolom ada
  $checkSql = "SELECT COUNT(*) AS cnt FROM INFORMATION_SCHEMA.COLUMNS 
               WHERE TABLE_SCHEMA = DATABASE() 
               AND TABLE_NAME = '$tableEsc' 
               AND COLUMN_NAME = '$colEsc'";
  if ($cr = $conn->query($checkSql)) {
    $crow = $cr->fetch_assoc();
    $colExists = !empty($crow['cnt']);
    $cr->free();
    while ($conn->more_results() && $conn->next_result()) { 
      if ($extra = $conn->use_result()) { $extra->free(); } 
    }
    if (!$colExists) {
      return ['current' => 0, 'previous' => 0, 'percent' => 0, 'class' => 'up', 'symbol' => '↑'];
    }
  }
  
  // Ambil total current period
  $sqlCur = "SELECT COALESCE(SUM(`$colEsc`), 0) AS s 
             FROM `$tableEsc` 
             WHERE DATE(`$dateColEsc`) BETWEEN '$cur_start' AND '$cur_end'";
  $cur_total = 0;
  if ($res = $conn->query($sqlCur)) {
    $row = $res->fetch_assoc();
    $cur_total = $row['s'] + 0;
    $res->free();
    while ($conn->more_results() && $conn->next_result()) { 
      if ($extra = $conn->use_result()) { $extra->free(); } 
    }
  }
  
  // Ambil total previous period
  $sqlPrev = "SELECT COALESCE(SUM(`$colEsc`), 0) AS s 
              FROM `$tableEsc` 
              WHERE DATE(`$dateColEsc`) BETWEEN '$prev_start' AND '$prev_end'";
  $prev_total = 0;
  if ($res = $conn->query($sqlPrev)) {
    $row = $res->fetch_assoc();
    $prev_total = $row['s'] + 0;
    $res->free();
    while ($conn->more_results() && $conn->next_result()) { 
      if ($extra = $conn->use_result()) { $extra->free(); } 
    }
  }
  
  // Hitung persentase perubahan
  if ($prev_total == 0) {
    $percent_change = ($cur_total == 0) ? 0 : 100;
  } else {
    $percent_change = round((($cur_total - $prev_total) / $prev_total) * 100, 2);
  }
  
  $percent_class = ($percent_change < 0) ? 'down' : 'up';
  $percent_symbol = ($percent_change < 0) ? '↓' : '↑';
  
  return [
    'current' => $cur_total,
    'previous' => $prev_total,
    'percent' => abs($percent_change),
    'class' => $percent_class,
    'symbol' => $percent_symbol
  ];
}

/**
 * Fungsi untuk menghitung jumlah record unik dengan perbandingan periode
 */
function getDashboardCount($conn, $table, $count_column = '*', $date_column = 'created_at', $distinct = false) {
  $cur_start  = date('Y-m-d', strtotime('-29 days'));
  $cur_end    = date('Y-m-d');
  $prev_start = date('Y-m-d', strtotime('-59 days'));
  $prev_end   = date('Y-m-d', strtotime('-30 days'));
  
  $tableEsc = preg_replace('/[^a-z0-9_]/i', '', $table);
  $dateColEsc = preg_replace('/[^a-z0-9_]/i', '', $date_column);
  $distinctStr = $distinct ? 'DISTINCT ' : '';
  
  // Handle asterisk untuk COUNT(*)
  if ($count_column == '*') {
    $countExpr = '*';
  } else {
    $colEsc = preg_replace('/[^a-z0-9_]/i', '', $count_column);
    $countExpr = $distinctStr . '`' . $colEsc . '`';
  }
  
  // Current period
  $sqlCur = "SELECT COUNT($countExpr) AS cnt 
             FROM `$tableEsc` 
             WHERE DATE(`$dateColEsc`) BETWEEN '$cur_start' AND '$cur_end'";
  $cur_count = 0;
  if ($res = $conn->query($sqlCur)) {
    $row = $res->fetch_assoc();
    $cur_count = $row['cnt'] + 0;
    $res->free();
    while ($conn->more_results() && $conn->next_result()) { 
      if ($extra = $conn->use_result()) { $extra->free(); } 
    }
  }
  
  // Previous period
  $sqlPrev = "SELECT COUNT($countExpr) AS cnt 
              FROM `$tableEsc` 
              WHERE DATE(`$dateColEsc`) BETWEEN '$prev_start' AND '$prev_end'";
  $prev_count = 0;
  if ($res = $conn->query($sqlPrev)) {
    $row = $res->fetch_assoc();
    $prev_count = $row['cnt'] + 0;
    $res->free();
    while ($conn->more_results() && $conn->next_result()) { 
      if ($extra = $conn->use_result()) { $extra->free(); } 
    }
  }
  
  // Hitung persentase
  if ($prev_count == 0) {
    $percent_change = ($cur_count == 0) ? 0 : 100;
  } else {
    $percent_change = round((($cur_count - $prev_count) / $prev_count) * 100, 2);
  }
  
  return [
    'current' => $cur_count,
    'previous' => $prev_count,
    'percent' => abs($percent_change),
    'class' => ($percent_change < 0) ? 'down' : 'up',
    'symbol' => ($percent_change < 0) ? '↓' : '↑'
  ];
}

// ========== INISIALISASI DATA DASHBOARD ==========

if (isset($conn)) {
  $kartuStokModel = new kartu_stok($conn);
  
  // Ambil data kartu stock
  $recentLogs = $kartuStokModel->getAll();
  $stockSummary = $kartuStokModel->getStockSummary();
  
  // 1. Total Pengadaan (30 hari terakhir)
  $pengadaanData = getDashboardTotal($conn, 'pengadaan', 'grand_total', 'timestamp');
  
  // 2. Total Penjualan (30 hari terakhir)
  $penjualanData = getDashboardTotal($conn, 'penjualan', 'total_nilai', 'created_at');
  
  // 3. Total Barang (hitung dari stock saat ini - simple count tanpa periode)
  $totalBarangSql = "SELECT COUNT(*) as total FROM barang WHERE status = 1";
  $totalBarang = 0;
  $prevBarang = 0;
  if ($res = $conn->query($totalBarangSql)) {
    $row = $res->fetch_assoc();
    $totalBarang = $row['total'] + 0;
    $res->free();
  }
  
  // Hitung barang yang ditambahkan 30 hari terakhir untuk persentase (gunakan detail_pengadaan)
  $cur_start = date('Y-m-d', strtotime('-29 days'));
  $cur_end = date('Y-m-d');
  $prev_start = date('Y-m-d', strtotime('-59 days'));
  $prev_end = date('Y-m-d', strtotime('-30 days'));
  
  $sqlBarangCur = "SELECT COUNT(DISTINCT dp.idbarang) as cnt 
                   FROM detail_pengadaan dp 
                   JOIN pengadaan p ON dp.idpengadaan = p.idpengadaan 
                   WHERE DATE(p.timestamp) BETWEEN '$cur_start' AND '$cur_end'";
  $curBarang = 0;
  if ($res = $conn->query($sqlBarangCur)) {
    $row = $res->fetch_assoc();
    $curBarang = $row['cnt'] + 0;
    $res->free();
  }
  
  $sqlBarangPrev = "SELECT COUNT(DISTINCT dp.idbarang) as cnt 
                    FROM detail_pengadaan dp 
                    JOIN pengadaan p ON dp.idpengadaan = p.idpengadaan 
                    WHERE DATE(p.timestamp) BETWEEN '$prev_start' AND '$prev_end'";
  if ($res = $conn->query($sqlBarangPrev)) {
    $row = $res->fetch_assoc();
    $prevBarang = $row['cnt'] + 0;
    $res->free();
  }
  
  // Hitung persentase perubahan barang
  if ($prevBarang == 0) {
    $barangPercent = ($curBarang == 0) ? 0 : 100;
  } else {
    $barangPercent = round((($curBarang - $prevBarang) / $prevBarang) * 100, 2);
  }
  
  $barangData = [
    'current' => $totalBarang,
    'previous' => $prevBarang,
    'percent' => abs($barangPercent),
    'class' => ($barangPercent < 0) ? 'down' : 'up',
    'symbol' => ($barangPercent < 0) ? '↓' : '↑'
  ];
  
  // 4. Active Vendors (vendor yang punya transaksi 30 hari terakhir)
  $vendorData = getDashboardCount($conn, 'pengadaan', 'vendor_idvendor', 'timestamp', true);

} else {
  $recentLogs = null;
  $stockSummary = null;
  $pengadaanData = ['current' => 0, 'percent' => 0, 'class' => 'up', 'symbol' => '↑'];
  $penjualanData = ['current' => 0, 'percent' => 0, 'class' => 'up', 'symbol' => '↑'];
  $barangData = ['current' => 0, 'percent' => 0, 'class' => 'up', 'symbol' => '↑'];
  $vendorData = ['current' => 0, 'percent' => 0, 'class' => 'up', 'symbol' => '↑'];
}
?>
<header class="topbar">
  <div class="welcome">
    <h1><i class="bi bi-emoji-smile"></i> Halo, <?= isset($_SESSION['username']) ? ucfirst($_SESSION['username']) : 'Admin' ?>!</h1>
    <p><i class="bi bi-star-fill"></i> Semoga diberikan kemudahan di hari ini, awali dengan Bismillah</p>
  </div>
</header>

<section class="grid stats">
  <article class="card stat">
    <div class="card-head">
      <div class="label">total pengadaan</div>
      <div class="icon"><i class="bi bi-cart-plus"></i></div>
    </div>
    <div class="value">Rp <?= number_format($pengadaanData['current'], 0, ',', '.') ?></div>
    <div class="meta <?= $pengadaanData['class'] ?>"><?= $pengadaanData['symbol'] ?> <?= $pengadaanData['percent'] ?>%</div>
  </article>

  <article class="card stat">
    <div class="card-head">
      <div class="label">total penjualan</div>
      <div class="icon"><i class="bi bi-cash-coin"></i></div>
    </div>
    <div class="value">Rp <?= number_format($penjualanData['current'], 0, ',', '.') ?></div>
    <div class="meta <?= $penjualanData['class'] ?>"><?= $penjualanData['symbol'] ?> <?= $penjualanData['percent'] ?>%</div>
  </article>

  <article class="card stat">
    <div class="card-head">
      <div class="label">total barang</div>
      <div class="icon"><i class="bi bi-box"></i></div>
    </div>
    <div class="value"><?= number_format($barangData['current'], 0, ',', '.') ?></div>
    <div class="meta <?= $barangData['class'] ?>"><?= $barangData['symbol'] ?> <?= $barangData['percent'] ?>%</div>
  </article>

  <article class="card stat">
    <div class="card-head">
      <div class="label">active vendors</div>
      <div class="icon"><i class="bi bi-building"></i></div>
    </div>
    <div class="value"><?= number_format($vendorData['current'], 0, ',', '.') ?></div>
    <div class="meta <?= $vendorData['class'] ?>"><?= $vendorData['symbol'] ?> <?= $vendorData['percent'] ?>%</div>
  </article>
</section>

  <div class="form-section">
  <h3><i class="bi bi-lightning-fill"></i> Quick Actions</h3>
  <div class="form-buttons">
    <a href="?page=barang" class="btn btn-submit"><i class="bi bi-box"></i> Kelola Barang</a>
    <a href="?page=margin" class="btn btn-submit"><i class="bi bi-percent"></i> Kelola Margin</a>
    <a href="?page=pengadaan_add" class="btn btn-cancel"><i class="bi bi-cart-plus"></i> Tambah Pengadaan</a>
    <a href="?page=penjualan_add" class="btn btn-cancel"><i class="bi bi-plus-circle"></i> Tambah Penjualan</a>
  </div>
</div>


  <!-- Stock Section -->
<div class="content-wrapper" style="margin-top: 30px;">
  <!-- Kartu Stock - Diagram Section -->
  <div class="table-section">
    <div class="table-header">
      <h3><i class="bi bi-graph-up"></i> Kartu Stock</h3>
      <a href="?page=barang" class="btn-edit" style="display: inline-flex; align-items: center; gap: 8px;">
        <i class="bi bi-box-seam"></i> Kelola Barang
      </a>
    </div>
    
    <!-- Status Summary Cards - Di atas diagram -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; margin-bottom: 25px;">
      <?php 
      $low_count = 0;
      $medium_count = 0;
      $good_count = 0;
      $total_stock = 0;
      
      if ($stockSummary && $stockSummary->num_rows > 0):
        $stockSummary->data_seek(0);
        foreach ($stockSummary as $row):
          $total_stock += $row['stock'];
          if ($row['stock'] < 10) $low_count++;
          elseif ($row['stock'] < 50) $medium_count++;
          else $good_count++;
        endforeach;
      endif;
      ?>
      <div style="padding: 25px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border-radius: 15px; box-shadow: 0 8px 16px rgba(102,126,234,0.4); position: relative; overflow: hidden;">
        <div style="position: absolute; top: -20px; right: -20px; width: 100px; height: 100px; background: rgba(255,255,255,0.1); border-radius: 50%;"></div>
        <div style="font-size: 14px; color: rgba(255,255,255,0.9); margin-bottom: 8px; font-weight: 500;">📊 Total Stock</div>
        <div style="font-size: 36px; font-weight: bold; color: white;"><?= number_format($total_stock) ?></div>
        <div style="font-size: 12px; color: rgba(255,255,255,0.8); margin-top: 8px;">unit barang</div>
      </div>
      
      <div style="padding: 25px; background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); border-radius: 15px; box-shadow: 0 8px 16px rgba(245,87,108,0.4); position: relative; overflow: hidden;">
        <div style="position: absolute; top: -20px; right: -20px; width: 100px; height: 100px; background: rgba(255,255,255,0.1); border-radius: 50%;"></div>
        <div style="font-size: 14px; color: rgba(255,255,255,0.9); margin-bottom: 8px; font-weight: 500;">⚠️ Low Stock</div>
        <div style="font-size: 36px; font-weight: bold; color: white;"><?= $low_count ?></div>
        <div style="font-size: 12px; color: rgba(255,255,255,0.8); margin-top: 8px;">item kritis</div>
      </div>
      
      <div style="padding: 25px; background: linear-gradient(135deg, #ffa751 0%, #ffe259 100%); border-radius: 15px; box-shadow: 0 8px 16px rgba(255,167,81,0.4); position: relative; overflow: hidden;">
        <div style="position: absolute; top: -20px; right: -20px; width: 100px; height: 100px; background: rgba(255,255,255,0.1); border-radius: 50%;"></div>
        <div style="font-size: 14px; color: rgba(255,255,255,0.9); margin-bottom: 8px; font-weight: 500;">⚡ Medium</div>
        <div style="font-size: 36px; font-weight: bold; color: white;"><?= $medium_count ?></div>
        <div style="font-size: 12px; color: rgba(255,255,255,0.8); margin-top: 8px;">perlu perhatian</div>
      </div>
      
      <div style="padding: 25px; background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); border-radius: 15px; box-shadow: 0 8px 16px rgba(79,172,254,0.4); position: relative; overflow: hidden;">
        <div style="position: absolute; top: -20px; right: -20px; width: 100px; height: 100px; background: rgba(255,255,255,0.1); border-radius: 50%;"></div>
        <div style="font-size: 14px; color: rgba(255,255,255,0.9); margin-bottom: 8px; font-weight: 500;">✅ Good Stock</div>
        <div style="font-size: 36px; font-weight: bold; color: white;"><?= $good_count ?></div>
        <div style="font-size: 12px; color: rgba(255,255,255,0.8); margin-top: 8px;">item aman</div>
      </div>
    </div>
    
    <!-- Chart Container dengan style lebih modern -->
    <div style="background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%); padding: 30px; border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.1);">
      <div style="background: white; padding: 25px; border-radius: 15px; box-shadow: 0 4px 12px rgba(0,0,0,0.05);">
        <canvas id="stockChart" style="max-height: 450px;"></canvas>
      </div>
    </div>
    
    <!-- Legend dengan design modern -->
    <div style="margin-top: 25px; padding: 20px; background: white; border-radius: 15px; box-shadow: 0 4px 12px rgba(0,0,0,0.05); display: flex; gap: 30px; flex-wrap: wrap; justify-content: center; align-items: center;">
      <div style="display: flex; align-items: center; gap: 10px;">
        <div style="width: 35px; height: 35px; background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%); border-radius: 8px; box-shadow: 0 3px 8px rgba(67,233,123,0.4);"></div>
        <div>
          <div style="font-size: 13px; font-weight: 600; color: #2d3748;">Stock Tersedia</div>
          <div style="font-size: 11px; color: #718096;">Jumlah saat ini</div>
        </div>
      </div>
      <div style="display: flex; align-items: center; gap: 10px;">
        <div style="width: 35px; height: 35px; background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); border-radius: 8px; box-shadow: 0 3px 8px rgba(79,172,254,0.4);"></div>
        <div>
          <div style="font-size: 13px; font-weight: 600; color: #2d3748;">Total Masuk</div>
          <div style="font-size: 11px; color: #718096;">Penerimaan barang</div>
        </div>
      </div>
      <div style="display: flex; align-items: center; gap: 10px;">
        <div style="width: 35px; height: 35px; background: linear-gradient(135deg, #fa709a 0%, #fee140 100%); border-radius: 8px; box-shadow: 0 3px 8px rgba(250,112,154,0.4);"></div>
        <div>
          <div style="font-size: 13px; font-weight: 600; color: #2d3748;">Total Keluar</div>
          <div style="font-size: 11px; color: #718096;">Penjualan barang</div>
        </div>
      </div>
    </div>
  </div>

  <!-- Kartu Stock - Log Terbaru Section -->
  <div class="table-section" style="margin-top: 20px;">
    <div class="table-header">
      <h3><i class="bi bi-graph-up"></i> Kartu Stock - Log Terbaru</h3>
      <a href="?page=kartu_stok" class="btn-edit" style="display: inline-flex; align-items: center; gap: 8px;">
        <i class="bi bi-list-ul"></i> Lihat Semua
      </a>
    </div>
    <div class="table-container">
      <table class="data-table">
        <thead>
          <tr>
            <th>ID</th>
            <th>Jenis</th>
            <th>Masuk</th>
            <th>Keluar</th>
            <th>Stock</th>
            <th>Tanggal</th>
            <th>Nama Barang</th>
            <th>Satuan</th>
          </tr>
        </thead>
        <tbody>
          <?php 
          if ($recentLogs && $recentLogs->num_rows > 0):
              $count = 0;
              foreach ($recentLogs as $row): 
                if ($count >= 5) break; // Hanya 10 data terbaru
                $count++;
          ?>
          <tr>
            <td><?= $row['idkartu_stok'] ?></td>
            <td>
              <span style="padding: 3px 8px; border-radius: 5px; font-size: 12px; background: <?= $row['jenis_transaksi'] == 'M' ? '#d4edda' : '#f8d7da' ?>; color: <?= $row['jenis_transaksi'] == 'M' ? '#155724' : '#721c24' ?>; font-weight: bold;">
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
            <td><?= date('d/m/Y H:i', strtotime($row['created_at'])) ?></td>
            <td><?= $row['nama_barang'] ?></td>
            <td><?= $row['nama_satuan'] ?></td>
          </tr>
          <?php 
              endforeach;
          else: ?>
          <tr><td colspan="8" style="text-align:center;">Belum ada data kartu stock</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Data dari PHP
const stockData = {
  labels: [
    <?php 
    if ($stockSummary && $stockSummary->num_rows > 0):
      $stockSummary->data_seek(0);
      $labels = [];
      foreach ($stockSummary as $row):
        $labels[] = "'" . addslashes($row['nama_barang']) . "'";
      endforeach;
      echo implode(', ', $labels);
    endif;
    ?>
  ],
  datasets: [
    {
      label: 'Stock Tersedia',
      data: [
        <?php 
        if ($stockSummary && $stockSummary->num_rows > 0):
          $stockSummary->data_seek(0);
          $stocks = [];
          foreach ($stockSummary as $row):
            $stocks[] = $row['stock'];
          endforeach;
          echo implode(', ', $stocks);
        endif;
        ?>
      ],
      backgroundColor: 'rgba(67, 233, 123, 0.8)',
      borderColor: 'rgba(56, 249, 215, 1)',
      borderWidth: 3,
      borderRadius: 8,
      hoverBackgroundColor: 'rgba(67, 233, 123, 1)',
      hoverBorderWidth: 4
    },
    {
      label: 'Total Masuk',
      data: [
        <?php 
        if ($stockSummary && $stockSummary->num_rows > 0):
          $stockSummary->data_seek(0);
          $masuk = [];
          foreach ($stockSummary as $row):
            $masuk[] = $row['total_masuk'] ?? 0;
          endforeach;
          echo implode(', ', $masuk);
        endif;
        ?>
      ],
      backgroundColor: 'rgba(79, 172, 254, 0.8)',
      borderColor: 'rgba(0, 242, 254, 1)',
      borderWidth: 3,
      borderRadius: 8,
      hoverBackgroundColor: 'rgba(79, 172, 254, 1)',
      hoverBorderWidth: 4
    },
    {
      label: 'Total Keluar',
      data: [
        <?php 
        if ($stockSummary && $stockSummary->num_rows > 0):
          $stockSummary->data_seek(0);
          $keluar = [];
          foreach ($stockSummary as $row):
            $keluar[] = $row['total_keluar'] ?? 0;
          endforeach;
          echo implode(', ', $keluar);
        endif;
        ?>
      ],
      backgroundColor: 'rgba(250, 112, 154, 0.8)',
      borderColor: 'rgba(254, 225, 64, 1)',
      borderWidth: 3,
      borderRadius: 8,
      hoverBackgroundColor: 'rgba(250, 112, 154, 1)',
      hoverBorderWidth: 4
    }
  ]
};

// Konfigurasi Chart dengan animasi smooth
const config = {
  type: 'bar',
  data: stockData,
  options: {
    responsive: true,
    maintainAspectRatio: true,
    animation: {
      duration: 1500,
      easing: 'easeInOutQuart'
    },
    interaction: {
      mode: 'index',
      intersect: false
    },
    plugins: {
      legend: {
        display: false
      },
      title: {
        display: true,
        text: 'Grafik Monitoring Stock Barang Real-Time',
        font: {
          size: 20,
          weight: 'bold',
          family: "'Inter', 'Segoe UI', sans-serif"
        },
        color: '#2d3748',
        padding: {
          top: 10,
          bottom: 30
        }
      },
      tooltip: {
        backgroundColor: 'rgba(45, 55, 72, 0.95)',
        padding: 16,
        titleFont: {
          size: 15,
          weight: 'bold'
        },
        bodyFont: {
          size: 14
        },
        borderColor: 'rgba(255, 255, 255, 0.2)',
        borderWidth: 1,
        cornerRadius: 10,
        displayColors: true,
        boxPadding: 6,
        callbacks: {
          label: function(context) {
            let label = context.dataset.label || '';
            if (label) {
              label += ': ';
            }
            label += new Intl.NumberFormat('id-ID').format(context.parsed.y) + ' unit';
            return label;
          }
        }
      }
    },
    scales: {
      y: {
        beginAtZero: true,
        ticks: {
          font: {
            size: 13,
            family: "'Inter', sans-serif"
          },
          color: '#4a5568',
          callback: function(value) {
            return new Intl.NumberFormat('id-ID').format(value);
          }
        },
        grid: {
          color: 'rgba(0, 0, 0, 0.04)',
          drawBorder: false
        },
        border: {
          display: false
        }
      },
      x: {
        ticks: {
          font: {
            size: 12,
            family: "'Inter', sans-serif"
          },
          color: '#4a5568',
          maxRotation: 45,
          minRotation: 30
        },
        grid: {
          display: false
        },
        border: {
          display: false
        }
      }
    }
  }
};

// Render Chart
const stockChart = new Chart(
  document.getElementById('stockChart'),
  config
);
</script>
