<?php
// Barang List Page
include __DIR__ . '/../../../../config/config.php';
include __DIR__ . '/../../../../models/Barang.php';


// Inisialisasi model
$barang = new Barang($conn);

// CREATE
if (isset($_POST['tambah'])) {
    $jenis = $_POST['jenis'];
    $nama = $_POST['nama'];
    $idsatuan = $_POST['idsatuan'];
    $harga = $_POST['harga'];

    if ($barang->create($jenis, $nama, $idsatuan, $harga)) {
        echo "<script>alert('✅ Barang berhasil ditambahkan!'); window.location.href='?page=barang';</script>";
        exit;
    } else {
        echo "<script>alert('❌ Gagal menambahkan barang!');</script>";
    }
}

// READ - menggunakan view
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'aktif';

if ($filter == 'semua') {
    $result = $barang->getAllBarang();
} else {
    $result = $barang->getBarangAktif();
}
?>

<div class="page-header">
  <h2><i class="bi bi-box-seam"></i> Data Barang</h2>
  <a href="?page=dashboard" class="btn-back"><i class="bi bi-arrow-left-circle"></i> Kembali ke Dashboard</a>
</div>

<div class="content-wrapper">
  <!-- Data Table -->
  <div class="table-section">
    <div class="table-header">
      <h3>Daftar Barang</h3>
      <div class="filter-buttons">
        <a href="?page=barang&filter=aktif" class="btn-filter <?= ($filter == 'aktif') ? 'active' : '' ?>">
          Barang Aktif
        </a>
        <a href="?page=barang&filter=semua" class="btn-filter <?= ($filter == 'semua') ? 'active' : '' ?>">
          Semua Barang
        </a>
      </div>
    </div>
    <div class="table-container">
      <table class="data-table">
        <thead>
          <tr>
            <th>ID</th>
            <th>Nama</th>
            <th>Jenis</th>
            <th>Satuan</th>
            <th>Harga</th>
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
            <td><?= $row['idbarang'] ?? '' ?></td>
            <td><?= $row['nama_barang'] ?? '' ?></td>
            <td><?= ucwords($row['jenis_barang'] ?? '') ?></td>
            <td><?= $row['nama_satuan'] ?? '' ?></td>
            <td>Rp <?= number_format($row['harga'] ?? 0, 0, ',', '.') ?></td>
            <?php if ($filter == 'semua'): ?>
            <td><span class="status-badge <?= (strtolower($row['status_ket'] ?? '') == 'aktif') ? 'active' : 'inactive' ?>"><?= ucfirst($row['status_ket'] ?? '') ?></span></td>
            <?php endif; ?>
            <td>
              <a href="?page=barang_edit&id=<?= $row['idbarang'] ?? '' ?>" class="btn-edit">Edit</a>  
            </td>
          </tr>
          <?php 
            endwhile;
          } else {
            echo "<tr><td colspan='" . ($filter == 'semua' ? '7' : '6') . "' style='text-align:center;'>Tidak ada data</td></tr>";
          }
          ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Add Form -->
  <div class="form-section">
    <h3>Tambah Barang Baru</h3>
    <form method="POST" class="add-form">
      <div class="form-group">
        <label for="jenis">Jenis Barang</label>
        <select name="jenis" id="jenis" required>
          <option value="">Pilih Jenis</option>
          <option value="A">A - Alat Tulis</option>
          <option value="B">B - Bahan Pokok</option>
        </select>
      </div>

      <div class="form-group">
        <label for="nama">Nama Barang</label>
        <input type="text" name="nama" id="nama" required placeholder="Masukkan nama barang">
      </div>

      <div class="form-group">
        <label for="idsatuan">Satuan</label>
        <select name="idsatuan" id="idsatuan" required>
          <option value="">Pilih Satuan</option>
          <?php
          $satuan_result = $barang->getSatuanAktif();
          while ($s = $satuan_result->fetch_assoc()) {
              echo "<option value='{$s['idsatuan']}'>{$s['nama_satuan']}</option>";
          }
          ?>
        </select>
      </div>

      <div class="form-group">
        <label for="harga">Harga</label>
        <input type="number" name="harga" id="harga" required placeholder="Masukkan harga">
      </div>

      <div class="form-buttons">
        <button type="submit" name="tambah" class="btn-submit" style="display: inline-flex; align-items: center; gap: 8px; border-radius: 8px; border: none; padding: 8px 16px; font-size: 15px;">
          <i class="bi bi-check-circle"></i> Simpan Barang
        </button>
        <button type="reset" class="btn-cancel" style="display: inline-flex; align-items: center; gap: 8px; border-radius: 8px; border: none; padding: 8px 16px; font-size: 15px;">
          <i class="bi bi-arrow-counterclockwise"></i> Reset
        </button>
      </div>
    </form>
  </div>
</div>
