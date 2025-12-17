<?php
include __DIR__ . "/../../../../config/config.php";
include __DIR__ . "/../../../../models/Pengadaan.php";
include __DIR__ . "/../../../../models/DetailPengadaan.php";

// Cek login
if (!isset($_SESSION['iduser'])) {
    $_SESSION['iduser'] = 1;
}

// Cek ID pengadaan
if (!isset($_GET['id'])) {
    echo "<script>alert('ID pengadaan tidak ditemukan!'); window.location.href='?page=pengadaan';</script>";
    exit;
}

$idpengadaan = $_GET['id'];
$pengadaanModel = new Pengadaan($conn);
$detailModel = new DetailPengadaan($conn);

// Ambil data pengadaan untuk cek status
$pengadaan = $pengadaanModel->getById($idpengadaan);

// Cek apakah pengadaan ditemukan
if (!$pengadaan) {
    echo "<script>alert('Pengadaan tidak ditemukan!'); window.location.href='?page=pengadaan';</script>";
    exit;
}

// Cek apakah status sudah dibatalkan atau selesai - tolak semua operasi CRUD
$isLocked = ($pengadaan['status_text'] == 'Dibatalkan' || $pengadaan['status_text'] == 'Selesai');

// SESSION CART untuk penambahan (mirip alur penjualan)
$cartKey = 'cart_pengadaan_' . $idpengadaan;
if (!isset($_SESSION[$cartKey])) {
  $_SESSION[$cartKey] = [];
}

// PROSES: Tambah ke cart (tidak langsung insert ke DB)
if (isset($_POST['tambah'])) {
  // Tolak jika status sudah dikunci
  if ($isLocked) {
    echo "<script>alert('⚠️ Pengadaan sudah " . strtolower($pengadaan['status_text']) . "! Tidak bisa menambah barang.'); window.location.href='?page=pengadaan_detail&id=$idpengadaan';</script>";
    exit;
  }
  
  $idbarang = (int) ($_POST['idbarang'] ?? 0);
  $jumlah = (int) ($_POST['jumlah'] ?? 0);
  $harga = (float) ($_POST['harga'] ?? 0);

  if ($idbarang > 0 && $jumlah > 0) {
    // Ambil info barang (nama + satuan)
    $stmt = $conn->prepare("SELECT b.nama, s.nama_satuan, b.harga FROM barang b LEFT JOIN satuan s ON b.idsatuan = s.idsatuan WHERE b.idbarang = ?");
    $stmt->bind_param('i', $idbarang);
    $stmt->execute();
    $res = $stmt->get_result()->fetch_assoc();

    $nama = $res['nama'] ?? 'Barang';
    $satuan = $res['nama_satuan'] ?? '';
    // Jika harga di form kosong ambil dari master
    if (empty($harga)) $harga = (float) ($res['harga'] ?? 0);

    $_SESSION[$cartKey][] = [
      'idbarang' => $idbarang,
      'nama_barang' => $nama,
      'nama_satuan' => $satuan,
      'harga_satuan' => $harga,
      'jumlah' => $jumlah,
      'subtotal' => $harga * $jumlah
    ];

    // Refresh
    header("Location: ?page=pengadaan_detail&id=$idpengadaan");
    exit;
  }
}

// PROSES: Hapus item dari cart sementara
if (isset($_GET['remove_cart'])) {
  // Tolak jika status sudah dikunci
  if ($isLocked) {
    echo "<script>alert('⚠️ Pengadaan sudah " . strtolower($pengadaan['status_text']) . "! Tidak bisa menghapus item.'); window.location.href='?page=pengadaan_detail&id=$idpengadaan';</script>";
    exit;
  }
  
  $idx = (int) $_GET['remove_cart'];
  if (isset($_SESSION[$cartKey][$idx])) {
    unset($_SESSION[$cartKey][$idx]);
    $_SESSION[$cartKey] = array_values($_SESSION[$cartKey]);
  }
  header("Location: ?page=pengadaan_detail&id=$idpengadaan");
  exit;
}

// PROSES: Simpan semua item dari cart ke DB dan set status Selesai
if (isset($_POST['simpan_semua'])) {
  // Tolak jika status sudah dikunci
  if ($isLocked) {
    echo "<script>alert('⚠️ Pengadaan sudah " . strtolower($pengadaan['status_text']) . "! Tidak bisa menyimpan.'); window.location.href='?page=pengadaan_detail&id=$idpengadaan';</script>";
    exit;
  }
  
  if (!empty($_SESSION[$cartKey])) {
    $success = true;
    foreach ($_SESSION[$cartKey] as $item) {
      $ok = $detailModel->create($idpengadaan, $item['idbarang'], $item['jumlah'], $item['harga_satuan']);
      if (!$ok) { $success = false; break; }
    }
    if ($success) {
      // Update status ke Selesai
      $pengadaanModel->updateStatus($idpengadaan, 'S');
      // Hapus cart dan reload (trigger akan update totals)
      unset($_SESSION[$cartKey]);
      echo "<script>alert('✅ Semua barang berhasil disimpan dan pengadaan selesai!'); window.location.href='?page=pengadaan';</script>";
      exit;
    } else {
      echo "<script>alert('❌ Gagal menyimpan beberapa item.');</script>";
    }
  } else {
    echo "<script>alert('Tidak ada item di cart.');</script>";
  }
}

// DELETE detail - Trigger akan otomatis update total
if (isset($_GET['delete_detail'])) {
    // Tolak jika status sudah dikunci
    if ($isLocked) {
        echo "<script>alert('⚠️ Pengadaan sudah " . strtolower($pengadaan['status_text']) . "! Tidak bisa menghapus barang.'); window.location.href='?page=pengadaan_detail&id=$idpengadaan';</script>";
        exit;
    }
    
    $id_detail = $_GET['delete_detail'];
    if ($detailModel->delete($id_detail)) {
        echo "<script>alert('✅ Barang berhasil dihapus! Total otomatis diupdate oleh trigger.'); window.location.href='?page=pengadaan_detail&id=$idpengadaan';</script>";
        exit;
    }
}

// READ - Ambil detail pengadaan
$details = $detailModel->getByPengadaanId($idpengadaan);
// Ambil cart sementara
$cart_items = $_SESSION[$cartKey] ?? [];
$cart_subtotal = 0;
foreach ($cart_items as $ci) $cart_subtotal += $ci['subtotal'];
?>

<div class="page-header">
  <h2>📋 Detail Pengadaan #<?= $idpengadaan ?></h2>
  <a href="?page=pengadaan" class="btn-back">← Kembali ke Daftar Pengadaan</a>
</div>

<div class="content-wrapper">
  <!-- Info Pengadaan -->
  <div class="form-section">
    <h3>Informasi Pengadaan</h3>
    <table class="info-table">
      <tr>
        <td><strong>ID Pengadaan</strong></td>
        <td>: <?= $pengadaan['idpengadaan'] ?></td>
      </tr>
      <tr>
        <td><strong>Tanggal</strong></td>
        <td>: <?= date('d-m-Y H:i', strtotime($pengadaan['timestamp'])) ?></td>
      </tr>
      <tr>
        <td><strong>User</strong></td>
        <td>: <?= $pengadaan['username'] ?></td>
      </tr>
      <tr>
        <td><strong>Vendor</strong></td>
        <td>: <?= $pengadaan['nama_vendor'] ?></td>
      </tr>
      <tr>
        <td><strong>Status</strong></td>
        <td>: <span class="status-badge <?php 
              if ($pengadaan['status_text'] == 'Selesai') echo 'status-selesai';
              elseif ($pengadaan['status_text'] == 'Dibatalkan') echo 'status-dibatalkan';
              else echo 'status-proses'; 
            ?>">
              <?= $pengadaan['status_text'] ?>
            </span>
        </td>
      </tr>
    </table>
  </div>

  <!-- Daftar Barang -->
  <div class="table-section">
    <div class="table-header">
      <h3>Daftar Barang</h3>
    </div>
    <div class="table-container">
      <table class="data-table">
        <thead>
          <tr>
            <th>No</th>
            <th>Nama Barang</th>
            <th>Satuan</th>
            <th>Jumlah</th>
            <th>Harga Satuan</th>
            <th>Subtotal</th>
            <?php if ($pengadaan['status_text'] == 'Process'): ?>
            <th>Aksi</th>
            <?php endif; ?>
          </tr>
        </thead>
        <tbody>
          <?php 
          $no = 1;
          $hasRows = false;
          if ($details && $details->num_rows > 0) {
              $hasRows = true;
              while ($row = $details->fetch_assoc()): 
          ?>
          <tr>
            <td><?= $no++ ?></td>
            <td><?= $row['nama_barang'] ?></td>
            <td><?= $row['nama_satuan'] ?></td>
            <td><?= $row['jumlah'] ?></td>
            <td>Rp <?= number_format($row['harga_satuan'], 0, ',', '.') ?></td>
            <td>Rp <?= number_format($row['sub_total'], 0, ',', '.') ?></td>
            <?php if ($pengadaan['status_text'] == 'Process'): ?>
            <td>
              <a href="?page=pengadaan_detail&id=<?= $idpengadaan ?>&delete_detail=<?= $row['iddetail_pengadaan'] ?>" 
                 class="btn-danger" onclick="return confirm('Yakin hapus barang ini? Total akan otomatis diupdate.')">Hapus</a>
            </td>
            <?php endif; ?>
          </tr>
          <?php 
              endwhile;
          }

          // Tampilkan item yang masih di cart (belum disimpan)
          if (!empty($cart_items)) {
              $hasRows = true;
              foreach ($cart_items as $idx => $c): ?>
          <tr style="background:#fff7e6;">
            <td><?= $no++ ?></td>
            <td><?= htmlspecialchars($c['nama_barang']) ?> <small style="color:#666;">(Belum disimpan)</small></td>
            <td><?= htmlspecialchars($c['nama_satuan']) ?></td>
            <td><?= $c['jumlah'] ?></td>
            <td>Rp <?= number_format($c['harga_satuan'], 0, ',', '.') ?></td>
            <td>Rp <?= number_format($c['subtotal'], 0, ',', '.') ?></td>
            <?php if ($pengadaan['status_text'] == 'Process'): ?>
            <td>
              <a href="?page=pengadaan_detail&id=<?= $idpengadaan ?>&remove_cart=<?= $idx ?>" class="btn-danger" onclick="return confirm('Hapus item dari cart?')">Hapus</a>
            </td>
            <?php endif; ?>
          </tr>
          <?php endforeach; }

          if (!$hasRows) {
              $colspan = ($pengadaan['status_text'] == 'Process') ? 7 : 6;
              echo "<tr><td colspan='$colspan' style='text-align:center;'>Belum ada barang</td></tr>";
          }
          ?>
        </tbody>
        <tfoot>
          <?php
          $preview_subtotal = ($pengadaan['subtotal_nilai'] ?? 0) + ($cart_subtotal ?? 0);
          $preview_ppn = round($preview_subtotal * 0.1);
          $preview_total = $preview_subtotal + $preview_ppn;
          $colLeft = ($pengadaan['status_text'] == 'Process') ? 5 : 4;
          $colRight = ($pengadaan['status_text'] == 'Process') ? 2 : 1;
          ?>
          <tr>
            <td colspan="<?= $colLeft ?>" style="text-align:right;"><strong>Subtotal:</strong></td>
            <td colspan="<?= $colRight ?>">
              <strong>Rp <?= number_format($preview_subtotal, 0, ',', '.') ?></strong>
            </td>
          </tr>
          <tr>
            <td colspan="<?= $colLeft ?>" style="text-align:right;"><strong>PPN (10%):</strong></td>
            <td colspan="<?= $colRight ?>">
              <strong>Rp <?= number_format($preview_ppn, 0, ',', '.') ?></strong>
            </td>
          </tr>
          <tr style="background-color: #f0f0f0;">
            <td colspan="<?= $colLeft ?>" style="text-align:right;"><strong>TOTAL:</strong></td>
            <td colspan="<?= $colRight ?>">
              <strong style="font-size: 18px; color: #2ecc71;">Rp <?= number_format($preview_total, 0, ',', '.') ?></strong>
            </td>
          </tr>
        </tfoot>
      </table>
    </div>
  </div>

  <!-- Form Tambah Barang (jika status belum Selesai/Dibatalkan) -->
  <?php if ($pengadaan['status_text'] == 'Process'): ?>
  <div class="form-section">
    <h3>Tambah Barang ke Pengadaan</h3>
    <form method="POST" class="add-form">
      <div class="form-group">
        <label for="idbarang">Barang</label>
        <select name="idbarang" id="idbarang" required onchange="document.getElementById('harga').value = this.options[this.selectedIndex].getAttribute('data-harga')">
          <option value="">Pilih Barang</option>
          <?php
          $barangs = $detailModel->getBarangAktif();
          while ($b = $barangs->fetch_assoc()) {
              $harga = $b['harga'] ?? 0;
              echo "<option value='{$b['idbarang']}' data-harga='{$harga}'>{$b['nama']} ({$b['nama_satuan']}) - Rp " . number_format($harga, 0, ',', '.') . "</option>";
          }
          ?>
        </select>
        <small>Harga akan otomatis terisi saat pilih barang</small>
      </div>

      <div class="form-group">
        <label for="jumlah">Jumlah</label>
        <input type="number" name="jumlah" id="jumlah" min="1" required>
      </div>

      <div class="form-group">
        <label for="harga">Harga Satuan</label>
        <input type="number" name="harga" id="harga" min="0" step="0.01" required>
        <small>Harga otomatis terisi dari master barang (bisa diubah manual)</small>
      </div>

      <div class="form-buttons">
        <button type="submit" name="tambah" class="btn-submit" style="display: inline-flex; align-items: center; gap: 8px; border-radius: 8px; border: none; padding: 8px 16px; font-size: 15px;">Tambah Barang</button>
        <button type="reset" class="btn-cancel" style="display: inline-flex; align-items: center; gap: 8px; border-radius: 8px; border: none; padding: 8px 16px; font-size: 15px;">Reset</button>
      </div>
    </form>
    <div class="table-info">
      <p><strong>🔄 Info Otomatis:</strong> Subtotal akan dihitung oleh SP, PPN & Total akan diupdate oleh trigger!</p>
    </div>
  </div>

  <!-- Tombol Simpan Semua (hanya tampil jika ada item di cart) -->
  <?php if (!empty($cart_items)): ?>
  <div class="form-section" style="background-color: #fff7e6; border-left: 4px solid #ffa500;">
    <h3>💾 Simpan Barang ke Database</h3>
    <p>Ada <strong><?= count($cart_items) ?></strong> item di cart yang belum disimpan.</p>
    <form method="POST">
      <button type="submit" name="simpan_semua" class="btn-submit" style="display: inline-flex; align-items: center; gap: 8px; border-radius: 8px; border: none; padding: 8px 16px; font-size: 15px; background-color: #28a745; font-size: 16px; padding: 12px 24px;">
        💾 Simpan & Selesaikan Pengadaan
      </button>
    </form>
    <small style="color: #666;">Klik tombol di atas untuk menyimpan semua barang dan menyelesaikan pengadaan.</small>
  </div>
  <?php endif; ?>
  <?php elseif ($pengadaan['status_text'] == 'Selesai'): ?>
  <div class="table-info" style="background-color: #d4edda; border-color: #c3e6cb; color: #155724;">
    <p><strong>✅ Pengadaan sudah selesai.</strong> Data tidak dapat diubah lagi.</p>
  </div>
  <?php else: ?>
  <div class="table-info" style="background-color: #f8d7da; border-color: #f5c6cb; color: #842029;">
    <p><strong>❌ Pengadaan telah dibatalkan.</strong> Data tidak dapat diubah lagi.</p>
  </div>
  <?php endif; ?>
</div>

<style>
.info-table {
  width: 100%;
  margin: 15px 0;
}
.info-table td {
  padding: 8px;
  border-bottom: 1px solid #ddd;
}
.info-table td:first-child {
  width: 150px;
}
.status-selesai { background:#d4edda; color:#155724; padding:4px 8px; border-radius:4px; }
.status-proses { background:#fff3cd; color:#856404; padding:4px 8px; border-radius:4px; }
.status-dibatalkan { background:#f8d7da; color:#842029; padding:4px 8px; border-radius:4px; }
</style>
