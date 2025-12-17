<?php
// Penerimaan Add Page
include __DIR__ . "/../../../../config/config.php";
include __DIR__ . "/../../../../models/penerimaan.php";
include __DIR__ . "/../../../../models/pengadaan.php";

// Cek apakah user sudah login
if (!isset($_SESSION['iduser'])) {
    $_SESSION['iduser'] = 1; // Sementara hardcode untuk demo
}

$iduser = $_SESSION['iduser'];

// Inisialisasi model
$penerimaanModel = new penerimaan($conn);
$pengadaanModel = new pengadaan($conn);

// CREATE - Tambah penerimaan baru
if (isset($_POST['tambah'])) {
    $idpengadaan = (int) ($_POST['idpengadaan'] ?? 0);
    $status = $_POST['status'] ?? 'A';

    if (empty($idpengadaan)) {
        echo "<script>alert('Pengadaan wajib dipilih!');</script>";
    } else {
        $idpenerimaan = $penerimaanModel->create($iduser, $idpengadaan, $status);
        
        if ($idpenerimaan) {
            echo "<script>alert('✅ Penerimaan berhasil ditambahkan dengan ID: $idpenerimaan'); window.location.href='?page=detail_penerimaan&id=$idpenerimaan';</script>";
            exit;
        } else {
            echo "<script>alert('❌ Gagal menambahkan penerimaan!');</script>";
        }
    }
}

// Get pengadaan yang statusnya Active (A) untuk dropdown
$pengadaanList = $pengadaanModel->getAllPengadaan();
?>

<div class="page-header">
  <h2>➕ Tambah Penerimaan Baru</h2>
  <a href="?page=penerimaan" class="btn-back">← Kembali ke Daftar Penerimaan</a>
</div>

<div class="content-wrapper">
  <!-- Form Section -->
  <div class="form-section">
    <div class="form-header">
      <h3>Form Tambah Penerimaan</h3>
    </div>
    <form method="POST" action="" class="data-form">
      <div class="form-group">
        <label for="idpengadaan">Pengadaan <span style="color:red;">*</span></label>
        <select name="idpengadaan" id="idpengadaan" required>
          <option value="">-- Pilih Pengadaan --</option>
          <?php 
          if ($pengadaanList && $pengadaanList->num_rows > 0):
              foreach ($pengadaanList as $pengadaan): 
                // Hanya tampilkan pengadaan yang belum selesai dan belum dibatalkan
                $status = $pengadaan['status_text'] ?? 'Process';
                if ($status !== 'Selesai' && $status !== 'Dibatalkan'):
          ?>
          <option value="<?= $pengadaan['idpengadaan'] ?>">
            #<?= $pengadaan['idpengadaan'] ?> - <?= $pengadaan['nama_vendor'] ?? 'Vendor' ?> - Rp <?= number_format($pengadaan['total_nilai'] ?? 0, 0, ',', '.') ?> - Status: <?= $status ?>
          </option>
          <?php 
                endif;
              endforeach;
          else:
          ?>
          <option value="" disabled>❌ Tidak ada data pengadaan</option>
          <?php 
          endif; 
          ?>
        </select>
        <small style="color: #666;">Hanya menampilkan pengadaan yang belum selesai diterima
        </small>
      </div>

      <div class="form-group">
        <label>Status</label>
        <input type="text" value="Active (A)" disabled>
        <input type="hidden" name="status" value="A">
        <small style="color: #666;">Status otomatis Active saat penerimaan baru</small>
      </div>

      <div class="form-group">
        <label>User Input</label>
        <input type="text" value="<?= $iduser ?> (Logged in user)" disabled>
        <small style="color: #666;">Terisi otomatis dari user yang login</small>
      </div>

      <div class="form-group">
        <label>Created At</label>
        <input type="text" value="<?= date('Y-m-d H:i:s') ?>" disabled>
        <small style="color: #666;">Terisi otomatis saat submit</small>
      </div>

      <div class="form-actions">
        <button type="submit" name="tambah" class="btn-submit" style="display: inline-flex; align-items: center; gap: 8px; border-radius: 8px; border: none; padding: 8px 16px; font-size: 15px;">
          💾 Simpan Penerimaan
        </button>
        <a href="?page=penerimaan" class="btn-cancel" style="display: inline-flex; align-items: center; gap: 8px; border-radius: 8px; border: none; padding: 8px 16px; font-size: 15px; text-decoration: none;">
          ❌ Batal
        </a>
      </div>

      <div class="form-info">
        <p><strong>Info:</strong> Setelah penerimaan dibuat, tambahkan detail barang yang diterima. Stock akan otomatis bertambah.</p>
      </div>
    </form>
  </div>
</div>
