<?php
// User List Page

include __DIR__ . "/../../../../config/config.php";
include __DIR__ . "/../../../../models/Role.php";
include __DIR__ . "/../../../../models/user.php";

// Cek apakah user sudah login
if (!isset($_SESSION['iduser'])) {
    $_SESSION['iduser'] = 1; // Sementara hardcode untuk demo
}

$iduser = $_SESSION['iduser'];

// Inisialisasi model
$roleModel = new Role($conn);
$userModel = new user($conn);

// CREATE - Tambah role Baru

if (isset($_POST['tambah'])) {
    $username = $_POST['username'];
    $password = $_POST['password'];
    $idrole = $_POST['idrole'];


    if ($userModel->create($username, $password, $idrole)) {
        echo "<script>alert('✅ User berhasil ditambahkan!'); window.location.href='?page=user';</script>";
        exit;
    } else {
        echo "<script>alert('❌ Gagal menambahkan user!');</script>";
    }
}
// READ - menggunakan view
$result = $userModel->getAllUser();

?>

<div class="page-header">
  <h2><i class="bi bi-people"></i> Data User</h2>
  <a href="?page=dashboard" class="btn-back">← Kembali ke Dashboard</a>
</div>

<div class="content-wrapper">
  <!-- Data Table -->
  <div class="table-section">
    <div class="table-header">
      <h3>Daftar User</h3>
    </div>
    <div class="table-container">
      <table class="data-table">
        <thead>
          <tr>
            <th>ID User</th>
            <th>Nama </th>
            <th>Nama Role</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php 
          if ($result && $result->num_rows > 0):
              foreach ($result as $row): 
          ?>
          <tr>
            <td><?= $row['iduser'] ?></td>
            <td><?= $row['username'] ?></td>
            <td><?= $row['nama_role'] ?></td>
            <td>
              <a href="?page=user_edit&id=<?= $row['iduser'] ?>" class="btn-edit">Edit</a>  
            </td>
          </tr>
          <?php 
              endforeach;
          else: ?>
          <tr><td colspan="4" style="text-align:center;">Tidak ada data</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
    <div class="table-info">
      <p><strong>Info:</strong> Sehat sehat </p>
    </div>
  </div>

  <!-- Add Form -->
  <div class="form-section">
    <h3>Tambah User Baru</h3>
    <form method="POST" class="add-form">
      <!-- Username -->
      <div class="form-group">
        <label for="username">Username</label>
        <input type="text" name="username" id="username" required 
               placeholder="Masukkan Username" >
      </div>

      <!-- Password -->
      <div class="form-group">
        <label for="password">Password</label>
        <input type="password" name="password" id="password" required 
               placeholder="Masukkan Password" >
      </div>

      <!-- Role -->
      <div class="form-group">
        <label for="idrole">Role</label>
        <select name="idrole" id="idrole" required>
          <option value="">-- Pilih Role --</option>
          <?php 
          $roles = $roleModel->getAllRole();
          if ($roles && $roles->num_rows > 0):
            foreach ($roles as $role): 
          ?>
          <option value="<?= $role['idrole'] ?>"><?= $role['nama_role'] ?></option>
          <?php 
            endforeach;
          endif; 
          ?>
        </select>
      </div>


      <div class="form-buttons">
        <button type="submit" name="tambah" class="btn-submit" style="display: inline-flex; align-items: center; gap: 8px; border-radius: 8px; border: none; padding: 8px 16px; font-size: 15px;">Simpan User</button>
        <button type="reset" class="btn-cancel" style="display: inline-flex; align-items: center; gap: 8px; border-radius: 8px; border: none; padding: 8px 16px; font-size: 15px;">Reset</button>
      </div>
    </form>
  </div>
</div>
