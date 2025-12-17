<?php
class penjualan {
    private $conn;

    public function __construct($db) {
        $this->conn = $db;  
    }

    // CREATE - Tambah penjualan baru
    public function create($iduser, $idmargin, $subtotal_nilai, $total_nilai, $ppn) {
        $sql = "INSERT INTO penjualan (created_at, iduser, idmargin_penjualan, subtotal_nilai, ppn, total_nilai) 
                VALUES (NOW(), ?, ?, ?, ?, ?)";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("iiddd", $iduser, $idmargin, $subtotal_nilai, $ppn, $total_nilai);
        
        if ($stmt->execute()) {
            return $this->conn->insert_id; // Return ID penjualan yang baru dibuat
        }
        return false;
    }

    // READ - Ambil penjualan berdasarkan ID
    public function getById($idpenjualan) {
        $sql = "SELECT p.*, u.username, m.persen as margin_persen
                FROM penjualan p
                LEFT JOIN user u ON p.iduser = u.iduser
                LEFT JOIN margin_penjualan m ON p.idmargin_penjualan = m.idmargin_penjualan
                WHERE p.idpenjualan = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $idpenjualan);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc();
    }

    // READ - Ambil barang aktif dari view
    public function getAllPenjualan() {
        $result = $this->conn->query("SELECT * FROM view_penjualan");
        return $result;
    }
    
    // UPDATE - Update penjualan
    public function update($idpenjualan, $subtotal_nilai, $total_nilai) {
        $sql = "UPDATE penjualan
                SET subtotal_nilai = ?, total_nilai = ?
                WHERE idpenjualan = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("ddi", $subtotal_nilai, $total_nilai, $idpenjualan); 
        return $stmt->execute();
    }
}