<?php
session_start();
include "config/config.php";

if (isset($_POST['login'])) {
    $username = $_POST['username'];
    $password = $_POST['password'];

    $sql = "SELECT u.iduser, u.username, u.password, r.nama_role 
            FROM user u
            JOIN role r ON u.idrole = r.idrole
            WHERE u.username='$username' AND u.password='$password' LIMIT 1";
    $result = $conn->query($sql);

    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();

        $_SESSION['iduser'] = $row['iduser'];
        $_SESSION['username'] = $row['username'];
        $_SESSION['role'] = strtolower($row['nama_role']);

        switch ($_SESSION['role']) {
            case 'superadmin': header("Location: role/superadmin/superadmin.php"); break;
            case 'admin': header("Location: role/admin/admin.php"); break;
            case 'manager': header("Location: role/manager/manager.php"); break;
            case 'kasir': header("Location: role/kasir/kasir.php"); break;
            case 'staff': header("Location: role/staff/staff.php"); break;
            default: header("Location: login.php");
        }
        exit;
    } else {
        $_SESSION['error'] = "Username atau password salah!";
        header("Location: login.php");
        exit;
    }
}
?>
