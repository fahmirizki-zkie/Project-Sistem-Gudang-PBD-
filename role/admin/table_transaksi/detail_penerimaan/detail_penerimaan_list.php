<?php
// Detail Penerimaan Page
include __DIR__ . "/../../../../config/config.php";
include __DIR__ . "/../../../../models/detail_penerimaan.php";
include __DIR__ . "/../../../../models/penerimaan.php";
include __DIR__ . "/../../../../models/DetailPengadaan.php";
include __DIR__ . "/../../../../models/barang.php";

// Cek apakah user sudah login
if (!isset($_SESSION['iduser'])) {
    $_SESSION['iduser'] = 1; // Sementara hardcode untuk demo
}

$iduser = $_SESSION['iduser'];


// Cek apakah idpenerimaan ada
if (!isset($_GET['id'])) {
    echo "<script>alert('ID Penerimaan tidak ditemukan!'); window.location.href='?page=penerimaan';</script>";
    exit;
}

$idpenerimaan = (int) $_GET['id'];

// Inisialisasi model
$detailModel = new detail_penerimaan($conn);
$penerimaanModel = new penerimaan($conn);
$detailPengadaanModel = new DetailPengadaan($conn);
$barangModel = new barang($conn);

// Get data penerimaan dengan JOIN ke pengadaan dan vendor
$sql_penerimaan = "SELECT p.*, 
                   pg.idpengadaan,
                   pg.timestamp as tgl_pengadaan, 
                   pg.subtotal_nilai, 
                   pg.ppn, 
                   pg.total_nilai,
                   v.nama_vendor,
                   u.username
                   FROM penerimaan p
                   LEFT JOIN pengadaan pg ON p.idpengadaan = pg.idpengadaan
                   LEFT JOIN vendor v ON pg.vendor_idvendor = v.idvendor
                   LEFT JOIN user u ON p.iduser = u.iduser
                   WHERE p.idpenerimaan = ?";
$stmt = $conn->prepare($sql_penerimaan);
$stmt->bind_param("i", $idpenerimaan);
$stmt->execute();
$result = $stmt->get_result();
$penerimaan = $result->fetch_assoc();

if (!$penerimaan) {
    echo "<script>alert('Penerimaan tidak ditemukan!'); window.location.href='?page=penerimaan';</script>";
    exit;
}

// Fix old data: Update status jika masih numeric (1, 2, 3) menjadi letter code (A, C, X)
if (is_numeric($penerimaan['status'])) {
    $fixStatusSql = "UPDATE penerimaan SET status = 'A' WHERE idpenerimaan = ? AND status REGEXP '^[0-9]+$'";
    $fixStmt = $conn->prepare($fixStatusSql);
    $fixStmt->bind_param("i", $idpenerimaan);
    $fixStmt->execute();
    
    // Reload data penerimaan setelah fix
    $stmt = $conn->prepare($sql_penerimaan);
    $stmt->bind_param("i", $idpenerimaan);
    $stmt->execute();
    $result = $stmt->get_result();
    $penerimaan = $result->fetch_assoc();
}

// Get ID pengadaan dari penerimaan
$idpengadaan = $penerimaan['idpengadaan'];


// CREATE - Proses penerimaan BATCH (1 ID hanya bisa input 1 kali)
if (isset($_POST['proses_penerimaan']) && $penerimaan['status'] != 'C') {
    $jumlah_terima = $_POST['jumlah_terima'] ?? [];
    $iddetail_pengadaan = $_POST['iddetail_pengadaan'] ?? [];
    
    $success_count = 0;
    $error_count = 0;
    
    foreach ($iddetail_pengadaan as $index => $id_detail) {
        $qty_terima = (int) ($jumlah_terima[$index] ?? 0);
        
        // Skip jika jumlah terima 0 atau kosong
        if ($qty_terima <= 0) continue;
        
        // Ambil data dari detail pengadaan
        $detailPengadaan = $detailPengadaanModel->getById($id_detail);
        if ($detailPengadaan) {
            $idbarang = $detailPengadaan['idbarang'];
            $harga_satuan = $detailPengadaan['harga_satuan'];
            
            if ($detailModel->create($idpenerimaan, $idbarang, $harga_satuan, $qty_terima)) {
                $success_count++;
            } else {
                $error_count++;
            }
        }
    }
    
    if ($success_count > 0) {
        // Set status penerimaan ini jadi 'A' (sudah terpakai, tidak bisa input lagi)
        $sqlUpdateStatus = "UPDATE penerimaan SET status = 'A' WHERE idpenerimaan = ?";
        $stmtUpdate = $conn->prepare($sqlUpdateStatus);
        $stmtUpdate->bind_param("i", $idpenerimaan);
        $stmtUpdate->execute();
        
        // Auto-update status pengadaan dan SEMUA penerimaan jadi 'C' jika total sudah lengkap
        $penerimaanModel->updateStatusAuto($idpenerimaan);
        
        echo "<script>alert('✅ Berhasil menerima $success_count jenis barang!'); window.location.href='?page=penerimaan';</script>";
        exit;
    } else {
        echo "<script>alert('❌ Tidak ada barang yang diterima atau semua gagal!');</script>";
    }
}

// DELETE - Hapus detail penerimaan (tidak bisa hapus jika sudah selesai)
if (isset($_GET['delete']) && $penerimaan['status'] != 'C') {
    $iddetail = (int) $_GET['delete'];
    if ($detailModel->delete($iddetail)) {
        echo "<script>alert('✅ Detail penerimaan berhasil dihapus!'); window.location.href='?page=detail_penerimaan&id=$idpenerimaan';</script>";
        exit;
    } else {
        echo "<script>alert('❌ Gagal menghapus detail penerimaan!');</script>";
    }
}

// READ - Get detail penerimaan
$details = $detailModel->getByIdPenerimaan($idpenerimaan);
// Gunakan function untuk hitung subtotal
$sqlTotal = "SELECT hitung_subtotal_penerimaan(?) as subtotal_nilai";
$stmtTotal = $conn->prepare($sqlTotal);
$stmtTotal->bind_param("i", $idpenerimaan);
$stmtTotal->execute();
$totals = $stmtTotal->get_result()->fetch_assoc();
$sudahPunyaDetail = ($details && $details->num_rows > 0);

// Get barang dari detail_pengadaan
$detailPengadaanList = $detailPengadaanModel->getByPengadaanId($idpengadaan);

// Hitung sisa barang yang belum diterima
$sisaBarang = [];
foreach ($detailPengadaanList as $item) {
    $sqlTerima = "SELECT COALESCE(SUM(dp.jumlah_terima), 0) as total_terima 
                  FROM detail_penerimaan dp 
                  JOIN penerimaan p ON dp.idpenerimaan = p.idpenerimaan
                  WHERE p.idpengadaan = ? AND dp.barang_idbarang = ?";
    $stmtTerima = $conn->prepare($sqlTerima);
    $stmtTerima->bind_param("ii", $idpengadaan, $item['idbarang']);
    $stmtTerima->execute();
    $jumlahTerima = $stmtTerima->get_result()->fetch_assoc()['total_terima'];
    
    $sisa = $item['jumlah'] - $jumlahTerima;
    if ($sisa > 0) {
        $sisaBarang[] = ['nama' => $item['nama_barang'], 'sisa' => $sisa, 'satuan' => $item['nama_satuan']];
    }
}

$detailPengadaanList->data_seek(0);

// Status helper
$status = $penerimaan['status'];
$statusText = 'Pending';
$statusClass = 'status-pending';
if ($status == 'A') { $statusText = 'Proses'; $statusClass = 'status-process'; }
elseif ($status == 'C') { $statusText = 'Selesai'; $statusClass = 'status-done'; }
elseif ($status == 'X') { $statusText = 'Dibatalkan'; $statusClass = 'status-cancel'; }
?>

<style>
.detail-container { max-width: 1200px; margin: 20px auto; padding: 0 20px; }
.detail-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; padding-bottom: 15px; border-bottom: 2px solid #e5e7eb; }
.detail-header h2 { margin: 0; font-size: 24px; color: #1f2937; }
.btn-back { padding: 8px 16px; background: #6366f1; color: white; text-decoration: none; border-radius: 6px; font-size: 14px; }
.info-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin-bottom: 20px; }
.info-card { background: #f9fafb; padding: 15px; border-radius: 8px; border: 1px solid #e5e7eb; }
.info-card label { font-size: 12px; color: #6b7280; display: block; margin-bottom: 4px; }
.info-card span { font-size: 16px; color: #1f2937; font-weight: 600; }
.status-pending { background: #fef3c7; color: #92400e; padding: 4px 12px; border-radius: 4px; font-size: 13px; }
.status-process { background: #dbeafe; color: #1e40af; padding: 4px 12px; border-radius: 4px; font-size: 13px; }
.status-done { background: #d1fae5; color: #065f46; padding: 4px 12px; border-radius: 4px; font-size: 13px; }
.status-cancel { background: #fee2e2; color: #991b1b; padding: 4px 12px; border-radius: 4px; font-size: 13px; }
.section-box { background: white; border: 1px solid #e5e7eb; border-radius: 8px; margin-bottom: 20px; overflow: hidden; }
.section-header { padding: 15px 20px; background: #f9fafb; border-bottom: 1px solid #e5e7eb; }
.section-header h3 { margin: 0; font-size: 16px; color: #1f2937; }
.section-body { padding: 20px; }
.alert { padding: 12px 16px; border-radius: 6px; margin-bottom: 15px; font-size: 14px; }
.alert-warning { background: #fef3c7; border-left: 3px solid #f59e0b; color: #92400e; }
.alert-info { background: #dbeafe; border-left: 3px solid #3b82f6; color: #1e40af; }
.alert-success { background: #d1fae5; border-left: 3px solid #10b981; color: #065f46; }
.data-table { width: 100%; border-collapse: collapse; }
.data-table th { background: #f9fafb; padding: 12px 16px; text-align: left; font-size: 13px; color: #6b7280; font-weight: 600; border-bottom: 1px solid #e5e7eb; }
.data-table td { padding: 12px 16px; font-size: 14px; color: #1f2937; border-bottom: 1px solid #f3f4f6; }
.data-table tbody tr:hover { background: #f9fafb; }
.data-table tfoot td { background: #f9fafb; font-weight: 600; }
.input-qty { width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 14px; }
.btn-submit { padding: 10px 24px; background: #10b981; color: white; border: none; border-radius: 6px; cursor: pointer; font-size: 14px; font-weight: 500; }
.btn-submit:hover { background: #059669; }
.btn-delete { padding: 6px 12px; background: #ef4444; color: white; text-decoration: none; border-radius: 4px; font-size: 12px; }
.btn-delete:hover { background: #dc2626; }
.sisa-list { margin: 10px 0 0 0; padding: 0 0 0 20px; }
.sisa-list li { margin-bottom: 4px; }
</style>

<div class="detail-container">
  <div class="detail-header">
    <h2>Detail Penerimaan #<?= $idpenerimaan ?></h2>
    <a href="?page=penerimaan" class="btn-back">← Kembali</a>
  </div>

  <!-- Info Cards -->
  <div class="info-grid">
    <div class="info-card">
      <label>Tanggal Penerimaan</label>
      <span><?= date('d/m/Y H:i', strtotime($penerimaan['created_at'])) ?></span>
    </div>
    <div class="info-card">
      <label>User Penerima</label>
      <span><?= $penerimaan['username'] ?? 'User #' . $penerimaan['user_iduser'] ?></span>
    </div>
    <div class="info-card">
      <label>Status</label>
      <span class="<?= $statusClass ?>"><?= $statusText ?></span>
    </div>
    <div class="info-card">
      <label>ID Pengadaan</label>
      <span>#<?= $idpengadaan ?></span>
    </div>
    <div class="info-card">
      <label>Vendor</label>
      <span><?= $penerimaan['nama_vendor'] ?? 'N/A' ?></span>
    </div>
    <div class="info-card">
      <label>Total Pengadaan</label>
      <span>Rp <?= number_format($penerimaan['subtotal_nilai'] ?? 0, 0, ',', '.') ?></span>
    </div>
  </div>

  <!-- Form Penerimaan -->
  <?php if ($penerimaan['status'] != 'C' && !$sudahPunyaDetail): ?>
  <div class="section-box">
    <div class="section-header">
      <h3>Terima Barang dari Pengadaan #<?= $idpengadaan ?></h3>
    </div>
    <div class="section-body">
      <?php if (empty($sisaBarang)): ?>
        <div class="alert alert-success">Semua barang dari pengadaan #<?= $idpengadaan ?> sudah diterima lengkap!</div>
      <?php elseif ($detailPengadaanList && $detailPengadaanList->num_rows > 0): ?>
        <div class="alert alert-warning">
          <strong>Sisa Barang:</strong>
          <ul class="sisa-list">
            <?php foreach ($sisaBarang as $sisa): ?>
              <li><?= $sisa['nama'] ?>: <?= $sisa['sisa'] ?> <?= $sisa['satuan'] ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
        
        <form method="POST">
          <table class="data-table">
            <thead>
              <tr>
                <th>No</th>
                <th>Nama Barang</th>
                <th>Satuan</th>
                <th>Harga</th>
                <th>Dipesan</th>
                <th>Sisa</th>
                <th style="width:120px;">Jumlah Terima</th>
              </tr>
            </thead>
            <tbody>
              <?php 
              $no = 1;
              foreach ($detailPengadaanList as $item): 
                  $idbarang = $item['idbarang'];
                  $sqlSudahTerima = "SELECT COALESCE(SUM(dp.jumlah_terima), 0) as sudah_terima 
                                     FROM detail_penerimaan dp 
                                     JOIN penerimaan p ON dp.idpenerimaan = p.idpenerimaan
                                     WHERE p.idpengadaan = ? AND dp.barang_idbarang = ?";
                  $stmtSudahTerima = $conn->prepare($sqlSudahTerima);
                  $stmtSudahTerima->bind_param("ii", $idpengadaan, $idbarang);
                  $stmtSudahTerima->execute();
                  $sudahTerima = $stmtSudahTerima->get_result()->fetch_assoc()['sudah_terima'];
                  $sisaItem = $item['jumlah'] - $sudahTerima;
                  if ($sisaItem <= 0) continue;
              ?>
              <tr>
                <td><?= $no++ ?></td>
                <td><?= $item['nama_barang'] ?></td>
                <td><?= $item['nama_satuan'] ?></td>
                <td>Rp <?= number_format($item['harga_satuan'], 0, ',', '.') ?></td>
                <td><?= $item['jumlah'] ?></td>
                <td style="color:#f59e0b; font-weight:600;"><?= $sisaItem ?></td>
                <td>
                  <input type="hidden" name="iddetail_pengadaan[]" value="<?= $item['iddetail_pengadaan'] ?>">
                  <input type="number" name="jumlah_terima[]" min="0" max="<?= $sisaItem ?>" placeholder="0" class="input-qty">
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
          <div style="margin-top:15px; text-align:right;">
            <button type="submit" name="proses_penerimaan" class="btn-submit">Proses Penerimaan</button>
          </div>
        </form>
      <?php else: ?>
        <div class="alert alert-warning">Pengadaan #<?= $idpengadaan ?> belum memiliki barang.</div>
      <?php endif; ?>
    </div>
  </div>
  <?php else: ?>
  <div class="section-box">
    <div class="section-body">
      <?php if ($penerimaan['status'] == 'C'): ?>
        <div class="alert alert-success">Penerimaan selesai. Semua barang sudah diterima lengkap.</div>
      <?php elseif ($sudahPunyaDetail): ?>
        <div class="alert alert-info">ID penerimaan ini sudah digunakan. Gunakan ID lain untuk menerima sisa barang.</div>
      <?php endif; ?>
    </div>
  </div>
  <?php endif; ?>

  <!-- Daftar Barang Diterima -->
  <div class="section-box">
    <div class="section-header">
      <h3>Barang yang Diterima</h3>
    </div>
    <table class="data-table">
      <thead>
        <tr>
          <th>No</th>
          <th>Barang</th>
          <th>Harga Satuan</th>
          <th>Jumlah</th>
          <th>Subtotal</th>
          <?php if ($penerimaan['status'] != 'C'): ?><?php endif; ?>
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
          <td>Rp <?= number_format($row['harga_satuan_terima'], 0, ',', '.') ?></td>
          <td><?= $row['jumlah_terima'] ?></td>
          <td>Rp <?= number_format($row['sub_total_terima'], 0, ',', '.') ?></td>
          <?php if ($penerimaan['status'] != 'C'): ?>
          <?php endif; ?>
        </tr>
        <?php endforeach; else: ?>
        <tr><td colspan="<?= $penerimaan['status'] != 'C' ? 6 : 5 ?>" style="text-align:center;">Belum ada barang diterima</td></tr>
        <?php endif; ?>
      </tbody>
      <tfoot>
        <tr>
          <td colspan="4" style="text-align:right;">Total</td>
          <td colspan="<?= $penerimaan['status'] != 'C' ? 2 : 1 ?>">Rp <?= number_format($totals['subtotal_nilai'] ?? 0, 0, ',', '.') ?></td>
        </tr>
      </tfoot>
    </table>
  </div>
</div>
