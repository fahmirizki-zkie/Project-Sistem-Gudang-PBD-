<?php
class penerimaan {
    private $conn;

    public function __construct($db) {
        $this->conn = $db;  
    }

    // CREATE - Tambah penerimaan baru
    public function create($iduser, $idpengadaan, $status = 'A') {
        $sql = "INSERT INTO penerimaan (created_at, iduser, idpengadaan, status) 
                VALUES (NOW(), ?, ?, ?)";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("iis", $iduser, $idpengadaan, $status);
        
        if ($stmt->execute()) {
            return $this->conn->insert_id; // Return ID penerimaan baru
        }
        return false;
    }
    
    // READ - Ambil penerimaan berdasarkan ID
    public function getById($idpenerimaan) {
        $sql = "SELECT * FROM penerimaan WHERE idpenerimaan = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $idpenerimaan);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc();
    }

    // READ - Ambil semua penerimaan dari view
    public function getAllPenerimaan() {
        $sql = "SELECT p.*, 
                       u.username as user_penerima,
                       pg.vendor_idvendor,
                       v.nama_vendor,
                       -- Hitung total di pengadaan
                       COALESCE((SELECT SUM(jumlah) FROM detail_pengadaan WHERE idpengadaan = p.idpengadaan), 0) as total_pengadaan,
                       -- Hitung total yang sudah diterima
                       COALESCE((SELECT SUM(dp.jumlah_terima) 
                                 FROM detail_penerimaan dp 
                                 WHERE dp.idpenerimaan = p.idpenerimaan), 0) as total_diterima,
                       CASE 
                           WHEN p.status = 'C' THEN 'Selesai'
                           WHEN p.status = 'A' THEN 'Process'
                           WHEN p.status = 'X' THEN 'Dibatalkan'
                           ELSE 'Pending'
                       END AS status_text
                FROM penerimaan p
                LEFT JOIN user u ON p.iduser = u.iduser
                LEFT JOIN pengadaan pg ON p.idpengadaan = pg.idpengadaan
                LEFT JOIN vendor v ON pg.vendor_idvendor = v.idvendor
                ORDER BY p.idpenerimaan DESC";
        $result = $this->conn->query($sql);
        return $result;
    }

    // READ - Ambil penerimaan berdasarkan status
    public function getPenerimaanByStatus($status) {
        $sql = "SELECT p.*, 
                       u.username as user_penerima,
                       pg.vendor_idvendor,
                       v.nama_vendor,
                       COALESCE((SELECT SUM(jumlah) FROM detail_pengadaan WHERE idpengadaan = p.idpengadaan), 0) as total_pengadaan,
                       COALESCE((SELECT SUM(dp.jumlah_terima) 
                                 FROM detail_penerimaan dp 
                                 WHERE dp.idpenerimaan = p.idpenerimaan), 0) as total_diterima,
                       CASE 
                           WHEN p.status = 'C' THEN 'Selesai'
                           WHEN p.status = 'A' THEN 'Process'
                           WHEN p.status = 'X' THEN 'Dibatalkan'
                           ELSE 'Pending'
                       END AS status_text
                FROM penerimaan p
                LEFT JOIN user u ON p.iduser = u.iduser
                LEFT JOIN pengadaan pg ON p.idpengadaan = pg.idpengadaan
                LEFT JOIN vendor v ON pg.vendor_idvendor = v.idvendor
                WHERE p.status = ?
                ORDER BY p.idpenerimaan DESC";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("s", $status);
        $stmt->execute();
        return $stmt->get_result();
    }
    
    // Method untuk auto-update status PENGADAAN dan SEMUA PENERIMAAN jika lengkap diterima
    public function updateStatusAuto($idpenerimaan) {
        // Ambil idpengadaan dari penerimaan ini
        $sqlGetPengadaan = "SELECT idpengadaan FROM penerimaan WHERE idpenerimaan = ?";
        $stmtGet = $this->conn->prepare($sqlGetPengadaan);
        $stmtGet->bind_param("i", $idpenerimaan);
        $stmtGet->execute();
        $resultGet = $stmtGet->get_result()->fetch_assoc();
        
        if (!$resultGet) return false;
        
        $idpengadaan = $resultGet['idpengadaan'];
        
        // Hitung total barang yang dipesan di pengadaan
        $sqlTotalPengadaan = "SELECT COALESCE(SUM(jumlah), 0) as total_pengadaan 
                              FROM detail_pengadaan 
                              WHERE idpengadaan = ?";
        $stmtPengadaan = $this->conn->prepare($sqlTotalPengadaan);
        $stmtPengadaan->bind_param("i", $idpengadaan);
        $stmtPengadaan->execute();
        $totalPengadaan = $stmtPengadaan->get_result()->fetch_assoc()['total_pengadaan'];
        
        // Hitung total yang sudah diterima dari SEMUA penerimaan dengan idpengadaan yang sama
        $sqlTotalDiterima = "SELECT COALESCE(SUM(dp.jumlah_terima), 0) as total_diterima
                             FROM detail_penerimaan dp
                             JOIN penerimaan p ON dp.idpenerimaan = p.idpenerimaan
                             WHERE p.idpengadaan = ?";
        $stmtDiterima = $this->conn->prepare($sqlTotalDiterima);
        $stmtDiterima->bind_param("i", $idpengadaan);
        $stmtDiterima->execute();
        $totalDiterima = $stmtDiterima->get_result()->fetch_assoc()['total_diterima'];
        
        // Jika total yang diterima >= total pengadaan, maka SEMUA penerimaan + pengadaan jadi Selesai
        if ($totalDiterima >= $totalPengadaan && $totalPengadaan > 0) {
            // 1. Update status PENGADAAN jadi 'S' (Selesai)
            $updatePengadaan = "UPDATE pengadaan SET status = 'S' WHERE idpengadaan = ?";
            $stmtPengadaan = $this->conn->prepare($updatePengadaan);
            $stmtPengadaan->bind_param("i", $idpengadaan);
            $stmtPengadaan->execute();
            
            // 2. Update status SEMUA PENERIMAAN dengan idpengadaan ini jadi 'C' (Selesai)
            $updatePenerimaan = "UPDATE penerimaan SET status = 'C' WHERE idpengadaan = ?";
            $stmtPenerimaan = $this->conn->prepare($updatePenerimaan);
            $stmtPenerimaan->bind_param("i", $idpengadaan);
            return $stmtPenerimaan->execute();
        }
        
        return true;
    }
    
    // UPDATE - Update data penerimaan
    public function update($iduser, $idpengadaan, $status, $idpenerimaan) {
        $sql = "UPDATE penerimaan
                SET user_iduser = ?, pengadaan_idpengadaan = ?, status = ?
                WHERE idpenerimaan = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("iisi", $iduser, $idpengadaan, $status, $idpenerimaan); 
        return $stmt->execute();
    }

    // DELETE - Soft delete (ubah status jadi X = cancelled)
    public function delete($idpenerimaan) {
        $sql = "UPDATE penerimaan SET status = 'X' WHERE idpenerimaan = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $idpenerimaan);
        return $stmt->execute();
    }
}