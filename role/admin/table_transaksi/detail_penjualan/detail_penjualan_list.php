<?php
// Include file yang dibutuhkan
include __DIR__ . "/../../../../config/config.php";
include __DIR__ . "/../../../../models/detail_penjualan.php";
include __DIR__ . "/../../../../models/penjualan.php";
include __DIR__ . "/../../../../models/Barang.php";
include __DIR__ . "/../../../../models/kartu_stok.php";
include __DIR__ . "/../../../../models/MarginPenjualan.php";

// Cek user login
if (!isset($_SESSION['iduser'])) {
    $_SESSION['iduser'] = 1;
}
$iduser = $_SESSION['iduser'];

// Cek apakah ini penjualan baru atau edit
$isNewMode = isset($_GET['new']) && $_GET['new'] == 1;

// Jika mode edit, ambil ID penjualan
if (!$isNewMode) {
    if (!isset($_GET['id'])) {
        echo "<script>alert('ID tidak ditemukan!'); window.location.href='?page=penjualan';</script>";
        exit;
    }
    $idpenjualan = (int) $_GET['id'];
}

// Siapkan model
$detailModel = new detail_penjualan($conn);
$penjualanModel = new penjualan($conn);
$barangModel = new Barang($conn);
$kartuStokModel = new kartu_stok($conn);
$marginModel = new MarginPenjualan($conn);

// Siapkan cart untuk penjualan baru
if ($isNewMode && !isset($_SESSION['cart_penjualan_new'])) {
    $_SESSION['cart_penjualan_new'] = [];
}

// Ambil margin aktif
$marginAktif = $marginModel->getMarginAktif();
$marginData = $marginAktif->fetch_assoc();

if (!$marginData) {
    echo "<script>alert('Tidak ada margin aktif!'); window.location.href='?page=penjualan';</script>";
    exit;
}

// Siapkan variabel untuk tampilan
$totals = ['subtotal' => 0, 'total_qty' => 0];

if ($isNewMode) {
    // Jika penjualan baru, hitung dari cart
    foreach ($_SESSION['cart_penjualan_new'] as $item) {
        $totals['subtotal'] += $item['subtotal'];
        $totals['total_qty'] += $item['jumlah'];
    }
    
    $penjualan = [
        'idpenjualan' => 'BARU',
        'margin_persen' => $marginData['persen'],
        'ppn' => 10
    ];
} else {
    // Jika edit, ambil dari database
    $penjualan = $penjualanModel->getById($idpenjualan);
    
    if (!$penjualan) {
        echo "<script>alert('Penjualan tidak ditemukan!'); window.location.href='?page=penjualan';</script>";
        exit;
    }
    
    $details = $detailModel->getByIdPenjualan($idpenjualan);
    $totals = $detailModel->getTotalPenjualan($idpenjualan);
}

// PROSES: Tambah barang ke cart (penjualan baru)
if ($isNewMode && isset($_POST['tambah_cart'])) {
    $idbarang = (int) $_POST['idbarang'];
    $jumlah = (int) $_POST['jumlah'];
    
    $stockInfo = $kartuStokModel->getStockByBarang($idbarang);
    $stockTersedia = $stockInfo['stock'] ?? 0;
    
    $jumlahDiCart = 0;
    foreach ($_SESSION['cart_penjualan_new'] as $item) {
        if ($item['idbarang'] == $idbarang) $jumlahDiCart += $item['jumlah'];
    }
    
    if (($jumlahDiCart + $jumlah) > $stockTersedia) {
        echo "<script>alert('Stock tidak cukup!');</script>";
    } else {
        // Ambil data barang dengan satuan langsung dari query
        $sqlBarang = "SELECT b.idbarang, b.nama, b.harga, b.idsatuan, COALESCE(s.nama_satuan, 'Unit') as nama_satuan
                      FROM barang b 
                      LEFT JOIN satuan s ON CAST(b.idsatuan AS CHAR) = CAST(s.idsatuan AS CHAR)
                      WHERE b.idbarang = ?";
        $stmtBarang = $conn->prepare($sqlBarang);
        $stmtBarang->bind_param("i", $idbarang);
        $stmtBarang->execute();
        $barang = $stmtBarang->get_result()->fetch_assoc();
        
        $_SESSION['cart_penjualan_new'][] = [
            'idbarang' => $idbarang,
            'nama_barang' => $barang['nama'],
            'nama_satuan' => $barang['nama_satuan'],
            'harga_satuan' => $barang['harga'],
            'jumlah' => $jumlah,
            'subtotal' => $barang['harga'] * $jumlah
        ];
        header("Location: ?page=detail_penjualan&new=1");
        exit;
    }
}

// PROSES: Hapus barang dari cart (penjualan baru)
if ($isNewMode && isset($_GET['remove'])) {
    unset($_SESSION['cart_penjualan_new'][(int)$_GET['remove']]);
    $_SESSION['cart_penjualan_new'] = array_values($_SESSION['cart_penjualan_new']);
    header("Location: ?page=detail_penjualan&new=1");
    exit;
}

// PROSES: Simpan semua (penjualan baru)
if ($isNewMode && isset($_POST['simpan_semua'])) {
    if (empty($_SESSION['cart_penjualan_new'])) {
        echo "<script>alert('Belum ada barang!');</script>";
    } else {
        $newIdPenjualan = $penjualanModel->create($iduser, $marginData['idmargin_penjualan'], 0, 0, 10);
        if ($newIdPenjualan) {
            $success = true;
            foreach ($_SESSION['cart_penjualan_new'] as $item) {
                if (!$detailModel->create($newIdPenjualan, $item['idbarang'], $item['harga_satuan'], $item['jumlah'])) {
                    $success = false;
                    break;
                }
            }
            if ($success) {
                unset($_SESSION['cart_penjualan_new']);
                echo "<script>alert('Berhasil! Penjualan #{$newIdPenjualan} tersimpan'); window.location.href='?page=penjualan';</script>";
                exit;
            } else {
                echo "<script>alert('Gagal menyimpan barang!');</script>";
            }
        } else {
            echo "<script>alert('Gagal membuat penjualan!');</script>";
        }
    }
}

// PROSES: Tambah barang langsung ke database (edit penjualan)
if (!$isNewMode && isset($_POST['tambah_detail'])) {
    $idbarang = (int) $_POST['idbarang'];
    $jumlah = (int) $_POST['jumlah'];
    $barang = $barangModel->getById($idbarang);
    $stockInfo = $kartuStokModel->getStockByBarang($idbarang);
    
    if ($jumlah > $stockInfo['stock']) {
        echo "<script>alert('Stock tidak cukup!');</script>";
    } else {
        if ($detailModel->create($idpenjualan, $idbarang, $barang['harga'], $jumlah)) {
            echo "<script>alert('Barang ditambahkan!'); window.location.href='?page=detail_penjualan&id=$idpenjualan';</script>";
            exit;
        } else {
            echo "<script>alert('Gagal menambahkan!');</script>";
        }
    }
}

// PROSES: Hapus barang dari database (edit penjualan)
if (!$isNewMode && isset($_GET['delete'])) {
    if ($detailModel->delete((int)$_GET['delete'])) {
        echo "<script>alert('Barang dihapus!'); window.location.href='?page=detail_penjualan&id=$idpenjualan';</script>";
        exit;
    } else {
        echo "<script>alert('Gagal menghapus!');</script>";
    }
}

// Ambil daftar barang untuk dropdown
$barangList = $barangModel->getBarangAktif();
?>

<!-- BAGIAN HTML DIMULAI -->
<style>
.detail-container { max-width: 1200px; margin: 20px auto; padding: 0 20px; }
.detail-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; padding-bottom: 15px; border-bottom: 2px solid #e5e7eb; }
.detail-header h2 { margin: 0; font-size: 24px; color: #1f2937; }
.btn-back { padding: 8px 16px; background: #6366f1; color: white; text-decoration: none; border-radius: 6px; font-size: 14px; }
.info-box { background: #f9fafb; padding: 15px; border-radius: 8px; margin-bottom: 20px; display: flex; gap: 30px; }
.info-item { font-size: 14px; color: #6b7280; }
.info-item strong { display: block; font-size: 18px; color: #1f2937; margin-top: 4px; }
.form-box { background: white; border: 1px solid #e5e7eb; border-radius: 8px; padding: 20px; margin-bottom: 20px; }
.form-box h3 { margin: 0 0 15px 0; font-size: 16px; color: #1f2937; }
.form-grid { display: grid; grid-template-columns: 2fr 1fr auto; gap: 12px; align-items: end; }
.form-group label { display: block; font-size: 13px; color: #374151; margin-bottom: 5px; font-weight: 500; }
.form-group select, .form-group input { width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 14px; }
.form-group small { font-size: 12px; color: #6b7280; }
.btn-add { padding: 9px 24px; background: #10b981; color: white; border: none; border-radius: 6px; cursor: pointer; font-size: 14px; font-weight: 500; }
.btn-add:hover { background: #059669; }
.preview-box { margin-top: 12px; padding: 12px; background: #f0fdf4; border-left: 3px solid #10b981; border-radius: 4px; font-size: 13px; color: #065f46; }
.table-box { background: white; border: 1px solid #e5e7eb; border-radius: 8px; overflow: hidden; margin-bottom: 20px; }
.table-box-header { padding: 15px 20px; background: #f9fafb; border-bottom: 1px solid #e5e7eb; display: flex; justify-content: space-between; align-items: center; }
.table-box-header h3 { margin: 0; font-size: 16px; color: #1f2937; }
.data-table { width: 100%; border-collapse: collapse; }
.data-table th { background: #f9fafb; padding: 12px 16px; text-align: left; font-size: 13px; color: #6b7280; font-weight: 600; border-bottom: 1px solid #e5e7eb; }
.data-table td { padding: 12px 16px; font-size: 14px; color: #1f2937; border-bottom: 1px solid #f3f4f6; }
.data-table tbody tr:hover { background: #f9fafb; }
.data-table tfoot td { background: #f9fafb; font-weight: 600; color: #1f2937; }
.btn-delete { padding: 6px 12px; background: #ef4444; color: white; text-decoration: none; border-radius: 4px; font-size: 12px; }
.btn-delete:hover { background: #dc2626; }
.summary-box { background: white; border: 1px solid #e5e7eb; border-radius: 8px; padding: 20px; }
.summary-row { display: flex; justify-content: space-between; padding: 10px 0; font-size: 14px; color: #6b7280; }
.summary-row.highlight { background: #f0fdf4; margin: 0 -10px; padding: 10px; border-radius: 6px; }
.summary-row strong { color: #1f2937; }
.summary-total { font-size: 24px; font-weight: bold; color: #1f2937; }
.btn-group { display: flex; gap: 12px; margin-top: 20px; }
.btn-save { padding: 12px 32px; background: #10b981; color: white; border: none; border-radius: 6px; font-size: 15px; font-weight: 500; cursor: pointer; }
.btn-save:hover { background: #059669; }
.btn-cancel { padding: 12px 32px; background: #6b7280; color: white; text-decoration: none; border-radius: 6px; font-size: 15px; font-weight: 500; display: inline-block; }
.btn-cancel:hover { background: #4b5563; }
</style>

<div class="detail-container">
  <div class="detail-header">
    <h2>Detail Penjualan <?= $isNewMode ? '(Baru)' : '#' . $idpenjualan ?></h2>
    <a href="?page=penjualan" class="btn-back">← Kembali</a>
  </div>

  <?php if ($isNewMode): ?>
  <div class="info-box">
    <div class="info-item">Margin Aktif <strong><?= $marginData['persen'] ?>%</strong></div>
    <div class="info-item">PPN <strong>10%</strong></div>
    <div class="info-item">Total Item <strong><?= count($_SESSION['cart_penjualan_new']) ?> item</strong></div>
  </div>
  <?php endif; ?>

  <div class="form-box">
    <h3>Tambah Barang</h3>
    <form method="POST">
      <div class="form-grid">
        <div class="form-group">
          <label for="idbarang">Barang <span style="color:#ef4444;">*</span></label>
          <select name="idbarang" id="idbarang" required onchange="updateHargaStock()">
            <option value="">-- Pilih Barang --</option>
            <?php 
            if ($barangList && $barangList->num_rows > 0):
                foreach ($barangList as $barang):
                  $stockInfo = $kartuStokModel->getStockByBarang($barang['idbarang']);
                  $stock = $stockInfo['stock'] ?? 0;
            ?>
            <option value="<?= $barang['idbarang'] ?>" 
                    data-harga="<?= $barang['harga'] ?>"
                    data-stock="<?= $stock ?>"
                    data-satuan="<?= $barang['nama_satuan'] ?? 'Unit' ?>">
              <?= $barang['nama_barang'] ?> - Rp <?= number_format($barang['harga'], 0, ',', '.') ?> (Stock: <?= $stock ?>)
            </option>
            <?php endforeach; endif; ?>
          </select>
        </div>

        <div class="form-group">
          <label for="jumlah">Jumlah <span style="color:#ef4444;">*</span></label>
          <input type="number" name="jumlah" id="jumlah" min="1" required oninput="hitungSubtotal()">
          <small id="stock_info"></small>
        </div>

        <button type="submit" name="<?= $isNewMode ? 'tambah_cart' : 'tambah_detail' ?>" class="btn-add">Tambah</button>
      </div>
      
      <div id="preview_section" class="preview-box" style="display:none;">
        <strong>Harga:</strong> Rp <span id="harga_display">0</span> | 
        <strong>Jumlah:</strong> <span id="qty_display">0</span> <span id="satuan_display"></span> | 
        <strong>Subtotal:</strong> Rp <span id="subtotal_display">0</span>
      </div>
    </form>
  </div>

  <div class="table-box">
    <div class="table-box-header">
      <h3>Daftar Barang</h3>
    </div>
    <table class="data-table">
      <thead>
        <tr>
          <th>No</th>
          <th>Nama Barang</th>
          <th>Satuan</th>
          <th>Harga</th>
          <th>Jumlah</th>
          <th>Subtotal</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody>
          <?php 
          // Jika penjualan baru, tampilkan dari cart
          if ($isNewMode) {
              if (!empty($_SESSION['cart_penjualan_new'])):
                  $no = 1;
                  foreach ($_SESSION['cart_penjualan_new'] as $index => $row): 
          ?>
          <tr>
            <td><?= $no++ ?></td>
            <td><?= $row['nama_barang'] ?></td>
            <td><?= $row['nama_satuan'] ?></td>
            <td>Rp <?= number_format($row['harga_satuan'], 0, ',', '.') ?></td>
            <td><?= $row['jumlah'] ?></td>
            <td>Rp <?= number_format($row['subtotal'], 0, ',', '.') ?></td>
            <td>
              <a href="?page=detail_penjualan&new=1&remove=<?= $index ?>" 
                 class="btn-delete"
                 onclick="return confirm('Hapus item ini?')">Hapus</a>
            </td>
          </tr>
          <?php 
                  endforeach;
              else: 
          ?>
          <tr><td colspan="7" style="text-align:center;">Belum ada barang</td></tr>
          <?php 
              endif;
          } 
          // Jika edit penjualan, tampilkan dari database
          else {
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
            <td>
              <a href="?page=detail_penjualan&id=<?= $idpenjualan ?>&delete=<?= $row['iddetail_penjualan'] ?>" 
                 class="btn-delete"
                 onclick="return confirm('Hapus item ini?')">Hapus</a>
            </td>
          </tr>
          <?php 
                  endforeach;
              else: 
          ?>
          <tr><td colspan="7" style="text-align:center;">Belum ada barang</td></tr>
          <?php 
              endif;
          }
          ?>
        </tbody>
        <tfoot>
          <tr>
            <td colspan="5" style="text-align: right;">TOTAL</td>
            <td>Rp <?= number_format($totals['subtotal'], 0, ',', '.') ?></td>
            <td></td>
          </tr>
        </tfoot>
      </table>
  </div>

  <?php if ($isNewMode && !empty($_SESSION['cart_penjualan_new'])): ?>
  <?php 
  $subtotal = $totals['subtotal'];
  $margin_persen = $marginData['persen'];
  $margin_rupiah = $subtotal * ($margin_persen / 100);
  $subtotal_plus_margin = $subtotal + $margin_rupiah;
  $ppn_rupiah = $subtotal_plus_margin * 0.1;
  $grand_total = $subtotal_plus_margin + $ppn_rupiah;
  ?>
  
  <div class="summary-box">
    <div class="summary-row">
      <span>Subtotal Barang</span>
      <strong>Rp <?= number_format($subtotal, 0, ',', '.') ?></strong>
    </div>
    <div class="summary-row">
      <span>Margin (<?= $margin_persen ?>%)</span>
      <strong style="color:#10b981;">+ Rp <?= number_format($margin_rupiah, 0, ',', '.') ?></strong>
    </div>
    <div class="summary-row">
      <span>PPN (10%)</span>
      <strong style="color:#f59e0b;">+ Rp <?= number_format($ppn_rupiah, 0, ',', '.') ?></strong>
    </div>
    <div class="summary-row highlight">
      <span>TOTAL BAYAR</span>
      <span class="summary-total">Rp <?= number_format($grand_total, 0, ',', '.') ?></span>
    </div>
    
    <form method="POST" class="btn-group">
      <button type="submit" name="simpan_semua" class="btn-save">Simpan Penjualan</button>
      <a href="?page=penjualan" class="btn-cancel">Batal</a>
    </form>
  </div>
  <?php endif; ?>

  <?php if (!$isNewMode): ?>
  <?php
  $subtotal = $penjualan['subtotal_nilai'];
  $margin_persen = $penjualan['margin_persen'];
  $margin_rupiah = $subtotal * ($margin_persen / 100);
  $subtotal_plus_margin = $subtotal + $margin_rupiah;
  $ppn_rupiah = $subtotal_plus_margin * 0.1;
  $grand_total = $subtotal_plus_margin + $ppn_rupiah;
  ?>
  
  <div class="info-box">
    <div class="info-item">Tanggal <strong><?= date('d M Y H:i', strtotime($penjualan['created_at'])) ?></strong></div>
    <div class="info-item">User <strong><?= $penjualan['username'] ?? 'N/A' ?></strong></div>
    <div class="info-item">ID Penjualan <strong>#<?= $penjualan['idpenjualan'] ?></strong></div>
  </div>

  <div class="summary-box">
    <div class="summary-row">
      <span>Subtotal Barang</span>
      <strong>Rp <?= number_format($subtotal, 0, ',', '.') ?></strong>
    </div>
    <div class="summary-row">
      <span>Margin (<?= $margin_persen ?>%)</span>
      <strong style="color:#10b981;">+ Rp <?= number_format($margin_rupiah, 0, ',', '.') ?></strong>
    </div>
    <div class="summary-row">
      <span>PPN (10%)</span>
      <strong style="color:#f59e0b;">+ Rp <?= number_format($ppn_rupiah, 0, ',', '.') ?></strong>
    </div>
    <div class="summary-row highlight">
      <span>TOTAL</span>
      <span class="summary-total">Rp <?= number_format($grand_total, 0, ',', '.') ?></span>
    </div>
  </div>
  <?php endif; ?>
</div>

<!-- JAVASCRIPT -->
<script>
// Update harga dan stock saat barang dipilih
function updateHargaStock() {
  const select = document.getElementById('idbarang');
  const option = select.options[select.selectedIndex];
  
  if (option.value) {
    const harga = parseFloat(option.dataset.harga);
    const stock = parseInt(option.dataset.stock);
    const satuan = option.dataset.satuan;
    
    document.getElementById('stock_info').textContent = `Stock: ${stock} ${satuan}`;
    document.getElementById('jumlah').max = stock;
    document.getElementById('satuan_display').textContent = satuan;
    
    hitungSubtotal();
  } else {
    document.getElementById('stock_info').textContent = '';
    document.getElementById('preview_section').style.display = 'none';
  }
}

// Hitung subtotal otomatis
function hitungSubtotal() {
  const select = document.getElementById('idbarang');
  const option = select.options[select.selectedIndex];
  const jumlah = parseInt(document.getElementById('jumlah').value) || 0;
  
  if (option.value && jumlah > 0) {
    const harga = parseFloat(option.dataset.harga);
    const stock = parseInt(option.dataset.stock);
    const subtotal = harga * jumlah;
    
    // Tampilkan preview
    document.getElementById('harga_display').textContent = new Intl.NumberFormat('id-ID').format(harga);
    document.getElementById('qty_display').textContent = jumlah;
    document.getElementById('subtotal_display').textContent = new Intl.NumberFormat('id-ID').format(subtotal);
    document.getElementById('preview_section').style.display = 'block';
    
    // Warning jika melebihi stock
    if (jumlah > stock) {
      document.getElementById('stock_info').innerHTML = '<span style="color: red; font-weight: bold;">⚠️ Melebihi stock!</span>';
    }
  } else {
    document.getElementById('preview_section').style.display = 'none';
  }
}
</script>
