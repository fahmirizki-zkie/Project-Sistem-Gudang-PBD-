<?php
class Barang {
    private $conn;
    
    public function __construct($db) {
        $this->conn = $db;
    }
    
    // CREATE - Tambah barang baru
    public function create($jenis, $nama, $idsatuan, $harga) {
        $sql = "INSERT INTO barang (jenis, nama, idsatuan, harga, status) 
                VALUES (?, ?, ?, ?, 1)";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("ssid", $jenis, $nama, $idsatuan, $harga);
        return $stmt->execute();
    }
    
    // READ - Ambil barang aktif dari view
    public function getBarangAktif() {
        $sql = "SELECT * FROM view_barang_aktif ORDER BY nama_barang";
        $result = $this->conn->query($sql);
        return $result;
    }
    
    // READ - Ambil semua barang dari view
    public function getAllBarang() {
        $sql = "SELECT * FROM view_barang_all ORDER BY nama_barang";
        $result = $this->conn->query($sql);
        return $result;
    }
    
    // READ - Ambil barang berdasarkan ID
    public function getById($id) {
        $sql = "SELECT b.*, COALESCE(s.nama_satuan, 'Unit') as nama_satuan 
                FROM barang b 
                LEFT JOIN satuan s ON CAST(b.idsatuan AS CHAR) = CAST(s.idsatuan AS CHAR)
                WHERE b.idbarang = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc();
    }
    
    // UPDATE - Update data barang
    public function update($id, $jenis, $nama, $idsatuan, $harga, $status) {
        $sql = "UPDATE barang 
                SET jenis = ?, nama = ?, idsatuan = ?, harga = ?, status = ?
                WHERE idbarang = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("ssiiii", $jenis, $nama, $idsatuan, $harga, $status, $id);
        return $stmt->execute();
    }
    
    // DELETE/DEACTIVATE - Nonaktifkan barang
    public function deactivate($id) {
        $sql = "UPDATE barang SET status = 0 WHERE idbarang = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $id);
        return $stmt->execute();
    }
    
    // ACTIVATE - Aktifkan barang
    public function activate($id) {
        $sql = "UPDATE barang SET status = 1 WHERE idbarang = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $id);
        return $stmt->execute();
    }
    
    // Ambil semua satuan aktif
    public function getSatuanAktif() {
        $result = $this->conn->query("SELECT * FROM satuan WHERE status=1");
        return $result;
    }
}
?>
