<?php
class MarginPenjualan {
    private $conn;
    
    public function __construct($db) {
        $this->conn = $db;
    }
    
    // CREATE - Tambah margin baru dan set margin lain jadi nonaktif
    public function create($persen, $iduser) {
        // Set semua margin lain menjadi nonaktif
        $this->deactivateAll();
        
        // Insert margin baru sebagai aktif
        $sql = "INSERT INTO margin_penjualan (persen, status, iduser) 
                VALUES (?, 1, ?)";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("di", $persen, $iduser);
        return $stmt->execute();
    }
    
    // READ - Ambil margin aktif dari view
    public function getMarginAktif() {
        $result = $this->conn->query("SELECT * FROM view_margin_aktif");
        return $result;
    }
    
    // READ - Ambil semua margin dari view
    public function getAllMargin() {
        $result = $this->conn->query("SELECT * FROM view_margin_all");
        return $result;
    }
    
    // EDIT - Ambil margin berdasarkan ID
    public function getById($id) {
        $sql = "SELECT * FROM margin_penjualan WHERE idmargin_penjualan = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc();
    }
    
    // UPDATE - Update data margin
    public function update($id, $persen, $status, $iduser) {
        // Jika status diubah menjadi aktif
        if ($status == 1) {
            // Cek apakah sudah ada margin aktif selain yang sedang diedit
            $sql = "SELECT COUNT(*) as total FROM margin_penjualan WHERE status = 1 AND idmargin_penjualan != ?";
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $result = $stmt->get_result();
            $row = $result->fetch_assoc();
            
            // Jika sudah ada margin aktif lain, return false dengan error
            if ($row['total'] > 0) {
                return false;
            }
            
            // Set margin lain jadi nonaktif
            $this->deactivateAllExcept($id);
        }
        
        $sql = "UPDATE margin_penjualan 
                SET persen = ?, status = ?, iduser = ?
                WHERE idmargin_penjualan = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("diii", $persen, $status, $iduser, $id);
        return $stmt->execute();
    }
    
    // DEACTIVATE - Nonaktifkan margin tertentu
    public function deactivate($id) {
        $sql = "UPDATE margin_penjualan SET status = 0 WHERE idmargin_penjualan = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $id);
        return $stmt->execute();
    }
    
    // Nonaktifkan semua margin
    private function deactivateAll() {
        $this->conn->query("UPDATE margin_penjualan SET status = 0");
    }
    
    // Nonaktifkan semua margin kecuali ID tertentu
    private function deactivateAllExcept($id) {
        $sql = "UPDATE margin_penjualan SET status = 0 WHERE idmargin_penjualan != ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $id);
        $stmt->execute();
    }
    
    // Ambil margin yang sedang aktif
    public function getActiveMargin() {
        $sql = "SELECT * FROM margin_penjualan WHERE status = 1 LIMIT 1";
        $result = $this->conn->query($sql);
        return $result->fetch_assoc();
    }
    
    // Hitung jumlah margin yang aktif
    public function countActiveMargins() {
        $sql = "SELECT COUNT(*) as total FROM margin_penjualan WHERE status = 1";
        $result = $this->conn->query($sql);
        $row = $result->fetch_assoc();
        return $row['total'];
    }
}
?>
