<?php
// Margin Edit Page
include __DIR__ . "/../../../../config/config.php";
include __DIR__ . "/../../../../models/role.php";

// Cek apakah user sudah login
if (!isset($_SESSION['iduser'])) {
    $_SESSION['iduser'] = 1; 
}

$iduser = $_SESSION['iduser'];

// Inisialisasi model
$roleModel = new role($conn);

// Ambil ID dari URL
if (!isset($_GET['id'])) {
    header("Location: ?page=role");
    exit;
}

$id = $_GET['id'];

// Ambil data margin berdasarkan ID
$role = $roleModel->getById($id);

if (!$role) {
    header("Location: ?page=role");
    exit;
}

// UPDATE - Update data margin
if (isset($_POST['update'])) {
    $namarole = $_POST['nama_role'];
    
    if ($roleModel->update($id,$namarole)) {
        echo "<script>alert('✅ Roleberhasil diupdate!'); window.location.href='?page=role';</script>";
        exit;
    } else {
        echo "<script>alert('❌ Gagal update role!');</script>";
    }
}

?>

<div class="page-header">
  <h2>✏️ Edit Role</h2>
  <a href="?page=role" class="btn-back">← Kembali ke role</a>
</div>

<div class="form-container">
  <form method="POST" class="edit-form">
    <div class="form-group">
      <label for="idrole">ID Role</label>
      <input type="int" value="<?= $role['idrole'] ?>" disabled>
    </div>

    <div class="form-group">
      <label for="nama_role">nama role baru</label>
        <input type="text" name="nama_role" id="nama_role" value="<?= $role['nama_role'] ?>" required>
      <small>Masukkan Role Name Baru</small>
    </div>

    <div class="form-buttons">
      <button type="submit" name="update" class="btn-submit" style="display: inline-flex; align-items: center; gap: 8px; border-radius: 8px; border: none; padding: 8px 16px; font-size: 15px;">Update Role</button>
      <a href="?page=role" class="btn-cancel" style="display: inline-flex; align-items: center; gap: 8px; border-radius: 8px; border: none; padding: 8px 16px; font-size: 15px;">Batal</a>
    </div>
  </form>
</div>