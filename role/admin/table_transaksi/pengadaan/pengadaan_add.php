<?php
// Pengadaan List Page
include __DIR__ . "/../../../../config/config.php";
include __DIR__ . "/../../../../models/Pengadaan.php";

// Cek login
if (!isset($_SESSION['iduser'])) {
    $_SESSION['iduser'] = 1; // Sementara hardcode
}

$iduser = $_SESSION['iduser'];
$pengadaanModel = new Pengadaan($conn);

// CREATE - Tambah pengadaan baru menggunakan SP
if (isset($_POST['tambah'])) {
    $idvendor = $_POST['idvendor'];
    
    // Panggil SP insert_pengadaan
    $idpengadaan = $pengadaanModel->create($iduser, $idvendor);
    
    if ($idpengadaan) {
        // Redirect ke halaman detail untuk tambah barang
        echo "<script>alert('✅ Pengadaan berhasil dibuat!'); window.location.href='?page=pengadaan_detail&id=$idpengadaan';</script>";
        exit;
    } else {
        echo "<script>alert('❌ Gagal membuat pengadaan!');</script>";
    }
}

// DELETE
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    if ($pengadaanModel->delete($id)) {
        echo "<script>alert('✅ Pengadaan berhasil dihapus!'); window.location.href='?page=pengadaan';</script>";
        exit;
    }
}

// READ - Ambil semua pengadaan
$result = $pengadaanModel->getAll();
?>

<div class="page-header">
  <h2>🛒 Data Pengadaan</h2>
  <a href="?page=dashboard" class="btn-back">← Kembali ke Dashboard</a>
</div>

<div class="content-wrapper">
  <!-- Data Table -->
  <div class="table-section">
    <div class="table-header">
      <h3>Daftar Pengadaan</h3>
    </div>
    <div class="table-container">
      <table class="data-table">
        <thead>
          <tr>
            <th>ID</th>
            <th>Timestamp</th>
            <th>User</th>
            <th>Vendor</th>
            <th>Subtotal</th>
            <th>PPN (10%)</th>
            <th>Total</th>
            <th>Status</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php 
          if ($result && $result->num_rows > 0) {
              while ($row = $result->fetch_assoc()): 
                $status_badge = $row['status'] == 'S' ? 'status-selesai' : 'status-proses';
                $status_text = $row['status'] == 'S' ? 'Selesai' : 'Proses';
          ?>
          <tr>
            <td><?= $row['idpengadaan'] ?></td>
            <td><?= date('d-m-Y H:i', strtotime($row['timestamp'])) ?></td>
            <td><?= $row['username'] ?></td>
            <td><?= $row['nama_vendor'] ?></td>
            <td>Rp <?= number_format($row['subtotal_nilai'], 0, ',', '.') ?></td>
            <td>Rp <?= number_format($row['ppn'], 0, ',', '.') ?></td>
            <td><strong>Rp <?= number_format($row['total_nilai'], 0, ',', '.') ?></strong></td>
            <td><span class="status-badge <?= $status_badge ?>"><?= $status_text ?></span></td>
            <td>
              <a href="?page=pengadaan_detail&id=<?= $row['idpengadaan'] ?>" class="btn-edit">Detail</a>
              <?php if ($row['status'] == 'P'): ?>
              <a href="?page=pengadaan&delete=<?= $row['idpengadaan'] ?>" class="btn-danger" 
                 onclick="return confirm('Yakin hapus pengadaan ini?')">Hapus</a>
              <?php endif; ?>
            </td>
          </tr>
          <?php 
              endwhile;
          } else {
              echo "<tr><td colspan='9' style='text-align:center;'>Tidak ada data</td></tr>";
          }
          ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Add Form -->
  <div class="form-section">
    <h3>Buat Pengadaan Baru</h3>
    <form method="POST" class="add-form">
      <div class="form-group">
        <label for="idvendor">Vendor</label>
        <select name="idvendor" id="idvendor" required>
          <option value="">Pilih Vendor</option>
          <?php
          $vendors = $pengadaanModel->getVendorAktif();
          if ($vendors && $vendors->num_rows > 0) {
              while ($v = $vendors->fetch_assoc()) {
                  echo "<option value='{$v['idvendor']}'>{$v['nama_vendor']}</option>";
              }
          } else {
              echo "<option disabled>Tidak ada vendor aktif</option>";
          }
          ?>
        </select>
        <small>Pilih vendor untuk pengadaan ini</small>
      </div>

      <div class="form-buttons">
        <button type="submit" name="tambah" class="btn-submit" style="display: inline-flex; align-items: center; gap: 8px; border-radius: 8px; border: none; padding: 8px 16px; font-size: 15px;">Buat Pengadaan</button>
        <button type="reset" class="btn-cancel" style="display: inline-flex; align-items: center; gap: 8px; border-radius: 8px; border: none; padding: 8px 16px; font-size: 15px;">Reset</button>
      </div>
    </form>
    <div class="table-info">
      <p><strong>Info:</strong> Setelah membuat pengadaan, Anda akan diarahkan ke halaman detail untuk menambahkan barang.</p>
    </div>
  </div>
</div>
