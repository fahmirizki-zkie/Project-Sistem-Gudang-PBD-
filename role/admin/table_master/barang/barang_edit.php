<?php
// Barang Edit Page
include __DIR__ . "/../../../../config/config.php";
include __DIR__ . "/../../../../models/Barang.php";

// Inisialisasi model
$barang = new Barang($conn);

// Ambil ID dari URL
if (!isset($_GET['id'])) {
    header("Location: ?page=barang");
    exit;
}

$id = $_GET['id'];
$data = $barang->getById($id);

if (!$data) {
    header("Location: ?page=barang");
    exit;
}

// UPDATE
if (isset($_POST['update'])) {
    $jenis = $_POST['jenis'];
    $nama = $_POST['nama'];
    $idsatuan = $_POST['idsatuan'];
    $harga = $_POST['harga'];
    $status = $_POST['status'];

    if ($barang->update($id, $jenis, $nama, $idsatuan, $harga, $status)) {
        echo "<script>alert('✅ Barang berhasil diupdate!'); window.location.href='?page=barang';</script>";
        exit;
    } else {
        echo "<script>alert('❌ Gagal update barang!');</script>";
    }
}
?>

<div class="page-header">
  <h2>✏️ Edit Barang</h2>
  <a href="?page=barang" class="btn-back">← Kembali ke Data Barang</a>
</div>

<div class="form-container">
  <form method="POST" class="edit-form">
    <div class="form-group">
      <label for="jenis">Jenis Barang</label>
      <select name="jenis" id="jenis" required>
        <option value="A" <?= ($data['jenis']=='A'?'selected':'') ?>>A - Alat Tulis</option>
        <option value="B" <?= ($data['jenis']=='B'?'selected':'') ?>>B - Bahan Pokok</option>
      </select>
    </div>

    <div class="form-group">
      <label for="nama">Nama Barang</label>
      <input type="text" name="nama" id="nama" value="<?= $data['nama'] ?>" required>
    </div>

    <div class="form-group">
      <label for="idsatuan">Satuan</label>
      <select name="idsatuan" id="idsatuan" required>
        <?php
        $satuan_result = $barang->getSatuanAktif();
        while ($s = $satuan_result->fetch_assoc()) {
            $selected = ($s['idsatuan'] == $data['idsatuan']) ? "selected" : "";
            echo "<option value='{$s['idsatuan']}' $selected>{$s['nama_satuan']}</option>";
        }
        ?>
      </select>
    </div>

    <div class="form-group">
      <label for="harga">Harga</label>
      <input type="number" name="harga" id="harga" value="<?= $data['harga'] ?>" required>
    </div>

    <div class="form-group">
      <label for="status">Status</label>
      <select name="status" id="status">
        <option value="1" <?= ($data['status']==1?'selected':'') ?>>Aktif</option>
        <option value="0" <?= ($data['status']==0?'selected':'') ?>>Non-Aktif</option>
      </select>
    </div>

    <div class="form-buttons">
      <button type="submit" name="update" class="btn-submit" style="display: inline-flex; align-items: center; gap: 8px; border-radius: 8px; border: none; padding: 8px 16px; font-size: 15px;">Update Barang</button>
      <a href="?page=barang" class="btn-cancel" style="display: inline-flex; align-items: center; gap: 8px; border-radius: 8px; border: none; padding: 8px 16px; font-size: 15px;">Batal</a>
    </div>
  </form>
</div>
