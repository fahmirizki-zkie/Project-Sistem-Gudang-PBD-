<?php
// Margin Edit Page
include __DIR__ . "/../../../../config/config.php";
include __DIR__ . "/../../../../models/role.php";
include __DIR__ . "/../../../../models/user.php";

// Cek apakah user sudah login
if (!isset($_SESSION['iduser'])) {
    $_SESSION['iduser'] = 1; 
}

$iduser = $_SESSION['iduser'];

// Inisialisasi model
$userModel = new user($conn);
$roleModel = new Role($conn);

// Ambil ID dari URL
if (!isset($_GET['id'])) {
    header("Location: ?page=user");
    exit;
}

$id = $_GET['id'];

// Ambil data user berdasarkan ID
$userData = $userModel->getById($id);

if (!$userData) {
    header("Location: ?page=user");
    exit;
}

// UPDATE - Update data user
if (isset($_POST['update'])) {
    $username = $_POST['username'];
    $password = $_POST['password'];
    $idrole = $_POST['idrole'];
    
    if ($userModel->update($username, $password, $idrole, $id)) {
        echo "<script>alert('✅ User berhasil diupdate!'); window.location.href='?page=user';</script>";
        exit;
    } else {
        echo "<script>alert('❌ Gagal update user!');</script>";
    }
}

?>

<div class="page-header">
  <h2>✏️ Edit User</h2>
  <a href="?page=user" class="btn-back">← Kembali ke User</a>
</div>

<div class="form-container">
  <form method="POST" class="edit-form">
    <div class="form-group">
      <label for="iduser">ID User</label>
      <input type="number" value="<?= $userData['iduser'] ?>" disabled>
    </div>
    
    <!-- Username -->
    <div class="form-group">
      <label for="username">Username</label>
      <input type="text" name="username" id="username" value="<?= $userData['username'] ?>" required 
             placeholder="Masukkan Username" >
    </div>

    <!-- Password -->
    <div class="form-group">
      <label for="password">Password</label>
      <input type="password" name="password" id="password" value="<?= $userData['password'] ?>" required 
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
          while ($role = $roles->fetch_assoc()): 
        ?>
        <option value="<?= $role['idrole'] ?>" <?= ($role['idrole'] == $userData['idrole']) ? 'selected' : '' ?>>
          <?= $role['nama_role'] ?>
        </option>
        <?php 
          endwhile;
        endif;
        ?>
      </select>
    </div>

    <div class="form-buttons">
      <button type="submit" name="update" class="btn-submit" style="display: inline-flex; align-items: center; gap: 8px; border-radius: 8px; border: none; padding: 8px 16px; font-size: 15px;">Update User</button>
      <a href="?page=user" class="btn-cancel" style="display: inline-flex; align-items: center; gap: 8px; border-radius: 8px; border: none; padding: 8px 16px; font-size: 15px;">Batal</a>
    </div>
  </form>
</div>