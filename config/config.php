<?php
$host = "localhost";
$user = "root";
$pass = "fahmirizki2006@";
$db   = "projectpbd";

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die("Koneksi gagal: " . $conn->connect_error);
}
?>