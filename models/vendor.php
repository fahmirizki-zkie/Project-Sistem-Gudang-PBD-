<?php
class vendor {
    private $conn;

    public function __construct($db) {
        $this->conn = $db;  
    }

        // CREATE - Tambah role baru dan set role lain jadi nonaktif
    public function create($nama_vendor, $badan_hukum, $status) {
        // Insert role baru 
        $sql = "INSERT INTO vendor (nama_vendor, badan_hukum, status) 
                VALUES (?, ?, ?)";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("sss",$nama_vendor, $badan_hukum, $status);
        return $stmt->execute();
    }
        // EDIT - Ambil User berdasarkan ID
        public function getById($idvendor) {
        $sql = "SELECT * FROM vendor WHERE idvendor = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $idvendor);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc();
    }

    // READ - Ambil barang aktif dari view
    public function getVendorAktif() {
        $result = $this->conn->query("SELECT * FROM view_vendor_aktif");
        return $result;
    }
    
    // READ - Ambil semua barang dari view
    public function getAllVendor() {
        $result = $this->conn->query("SELECT * FROM view_vendor_all");
        return $result;
    }

    
        // UPDATE - Update data User
    public function update($nama_vendor, $badan_hukum, $status, $idvendor) {
        $sql = "UPDATE vendor
                SET nama_vendor = ?, badan_hukum = ?, status = ?
                WHERE idvendor = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("sssi", $nama_vendor, $badan_hukum, $status, $idvendor); 
        return $stmt->execute();
    }
}