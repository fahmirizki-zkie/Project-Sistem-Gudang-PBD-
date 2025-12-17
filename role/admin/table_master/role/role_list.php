<?php
// Role List Page
error_reporting(E_ALL);
ini_set('display_errors', 1);

include __DIR__ . "/../../../../config/config.php";
include __DIR__ . "/../../../../models/Role.php";

// Cek apakah user sudah login
if (!isset($_SESSION['iduser'])) {
    $_SESSION['iduser'] = 1; // Sementara hardcode untuk demo
}

$iduser = $_SESSION['iduser'];

// Inisialisasi model
$roleModel = new Role($conn);

// CREATE - Tambah role Baru

if (isset($_POST['tambah'])) {
    $namarole = $_POST['nama_role'];
    if ($roleModel->create($namarole)) {
        echo "<script>alert('✅ role berhasil ditambahkan dan diaktifkan!'); window.location.href='?page=role';</script>";
        exit;
    } else {
        echo "<script>alert('❌ Gagal menambahkan role!');</script>";
    }
}
// READ - menggunakan view
$result = $roleModel->getAllRole();

?>

<div class="page-header">
  <h2><i class="bi bi-person-badge"></i> Data Role</h2>
  <a href="?page=dashboard" class="btn-back"><i class="bi bi-arrow-left-circle"></i> Kembali ke Dashboard</a>
</div>

<div class="content-wrapper">
  <!-- Data Table -->
  <div class="table-section">
    <div class="table-header">
      <h3>Daftar Role</h3>
    </div>
    <div class="table-container">
      <table class="data-table">
        <thead>
          <tr>
            <th>ID Role</th>
            <th>Nama Role</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php 
          if ($result && $result->num_rows > 0) {
              while ($row = $result->fetch_assoc()): 
          ?>
          <tr>
            <td><?= $row['idrole'] ?></td>
            <td><?= $row['nama_role'] ?></td>
            <td>
              <a href="?page=role_edit&id=<?= $row['idrole'] ?>" class="btn-edit">Edit</a>  
            </td>
          </tr>
          <?php 
              endwhile;
          } else {
              echo "<tr><td colspan='" . ($filter == 'semua' ? '5' : '4') . "' style='text-align:center;'>Tidak ada data</td></tr>";
          }
          ?>
        </tbody>
      </table>
    </div>
    <div class="table-info">
      <p><strong>Info:</strong> Hanya satu role yang bisa aktif pada satu waktu. Ketika role baru ditambahkan, role lama akan otomatis dinonaktifkan.</p>
    </div>
  </div>

  <!-- Add Form -->
  <div class="form-section">
    <h3>Tambah Role Baru</h3>
    <form method="POST" class="add-form">
    <!-- Username -->
    <div class="form-group">
      <label for="nama_role">Role name</label>
      <input type="text" name="nama_role" id="nama_role" required 
             placeholder="Masukkan Nama Role" >
    </div>

      <div class="form-buttons">
        <button type="submit" name="tambah" class="btn-submit" style="display: inline-flex; align-items: center; gap: 8px; border-radius: 8px; border: none; padding: 8px 16px; font-size: 15px;">Simpan Role</button>
        <button type="reset" class="btn-cancel" style="display: inline-flex; align-items: center; gap: 8px; border-radius: 8px; border: none; padding: 8px 16px; font-size: 15px;">Reset</button>
      </div>
    </form>
  </div>
</div>
