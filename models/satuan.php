<?php
class satuan {
    private $conn;

    public function __construct($db) {
        $this->conn = $db;  
    }

        // CREATE - Tambah role baru dan set role lain jadi nonaktif
    public function create($nama_satuan, $status) {
        // Insert role baru 
        $sql = "INSERT INTO satuan (nama_satuan, status) 
                VALUES (?, ?)";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("si",$nama_satuan, $status);
        return $stmt->execute();
    }
        // EDIT - Ambil User berdasarkan ID
        public function getById($idsatuan) {
        $sql = "SELECT * FROM satuan WHERE idsatuan = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $idsatuan);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc();
    }

    // READ - Ambil barang aktif dari view
    public function getSatuanAktif() {
        $result = $this->conn->query("SELECT * FROM view_satuan_aktif");
        return $result;
    }
    
    // READ - Ambil semua barang dari view
    public function getAllSatuan() {
        $result = $this->conn->query("SELECT * FROM view_satuan_all");
        return $result;
    }

    
        // UPDATE - Update data User
    public function update($nama_satuan, $status, $idsatuan) {
        $sql = "UPDATE satuan
                SET nama_satuan = ?, status = ?
                WHERE idsatuan = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("sii",$nama_satuan, $status, $idsatuan); 
        return $stmt->execute();
    }
}