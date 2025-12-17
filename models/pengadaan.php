<?php
class pengadaan {
    private $conn;

    public function __construct($db) {
        $this->conn = $db;  
    }

    // CREATE - Tambah pengadaan baru menggunakan SP insert_pengadaan
    // SP otomatis set: timestamp=NOW(), subtotal=0, ppn=0, total=0, status='P'
    public function create($iduser, $idvendor) {
        $sql = "CALL insert_pengadaan(?, ?)";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("ii", $iduser, $idvendor);
        
        if ($stmt->execute()) {
            // Ambil ID pengadaan yang baru dibuat
            $result = $this->conn->query("SELECT LAST_INSERT_ID() as id");
            $row = $result->fetch_assoc();
            return $row['id'];
        }
        return false;
    }
    
    // READ - Ambil pengadaan berdasarkan ID dengan join
    public function getById($idpengadaan) {
        $sql = "SELECT p.*, u.username, v.nama_vendor,
                       COALESCE((SELECT SUM(jumlah) FROM detail_pengadaan WHERE idpengadaan = p.idpengadaan), 0) as total_pengadaan,
                       COALESCE((SELECT SUM(dp.jumlah_terima) 
                                 FROM detail_penerimaan dp 
                                 JOIN penerimaan pn ON dp.idpenerimaan = pn.idpenerimaan 
                                 WHERE pn.idpengadaan = p.idpengadaan), 0) as total_diterima,
                       CASE 
                           WHEN p.status = 'X' THEN 'Dibatalkan'
                           WHEN COALESCE((SELECT SUM(jumlah) FROM detail_pengadaan WHERE idpengadaan = p.idpengadaan), 0) <= 
                                COALESCE((SELECT SUM(dp.jumlah_terima) 
                                          FROM detail_penerimaan dp 
                                          JOIN penerimaan pn ON dp.idpenerimaan = pn.idpenerimaan 
                                          WHERE pn.idpengadaan = p.idpengadaan), 0)
                                AND COALESCE((SELECT SUM(jumlah) FROM detail_pengadaan WHERE idpengadaan = p.idpengadaan), 0) > 0
                           THEN 'Selesai'
                           ELSE 'Process'
                       END AS status_text
                FROM pengadaan p
                LEFT JOIN user u ON p.user_iduser = u.iduser
                LEFT JOIN vendor v ON p.vendor_idvendor = v.idvendor
                WHERE p.idpengadaan = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $idpengadaan);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc();
    }

    public function getAllPengadaan() {
    $sql = "SELECT p.*, 
                   v.nama_vendor, 
                   u.username,
                   -- Hitung total jumlah di pengadaan
                   COALESCE((SELECT SUM(jumlah) FROM detail_pengadaan WHERE idpengadaan = p.idpengadaan), 0) as total_pengadaan,
                   -- Hitung total yang sudah diterima
                   COALESCE((SELECT SUM(dp.jumlah_terima) 
                             FROM detail_penerimaan dp 
                             JOIN penerimaan pn ON dp.idpenerimaan = pn.idpenerimaan 
                             WHERE pn.idpengadaan = p.idpengadaan), 0) as total_diterima,
                   CASE 
                       WHEN p.status = 'X' THEN 'Dibatalkan'
                       WHEN COALESCE((SELECT SUM(jumlah) FROM detail_pengadaan WHERE idpengadaan = p.idpengadaan), 0) <= 
                            COALESCE((SELECT SUM(dp.jumlah_terima) 
                                      FROM detail_penerimaan dp 
                                      JOIN penerimaan pn ON dp.idpenerimaan = pn.idpenerimaan 
                                      WHERE pn.idpengadaan = p.idpengadaan), 0)
                            AND COALESCE((SELECT SUM(jumlah) FROM detail_pengadaan WHERE idpengadaan = p.idpengadaan), 0) > 0
                       THEN 'Selesai'
                       ELSE 'Process'
                   END AS status_text
            FROM pengadaan p
            LEFT JOIN vendor v ON p.vendor_idvendor = v.idvendor
            LEFT JOIN user u ON p.user_iduser = u.iduser
            ORDER BY p.idpengadaan DESC";
    $result = $this->conn->query($sql);
    return $result;
}

    // READ - Ambil pengadaan berdasarkan status
    public function getPengadaanByStatus($status) {
        $sql = "SELECT p.*, 
                       v.nama_vendor, 
                       u.username,
                       COALESCE((SELECT SUM(jumlah) FROM detail_pengadaan WHERE idpengadaan = p.idpengadaan), 0) as total_pengadaan,
                       COALESCE((SELECT SUM(dp.jumlah_terima) 
                                 FROM detail_penerimaan dp 
                                 JOIN penerimaan pn ON dp.idpenerimaan = pn.idpenerimaan 
                                 WHERE pn.idpengadaan = p.idpengadaan), 0) as total_diterima,
                       CASE 
                           WHEN p.status = 'X' THEN 'Dibatalkan'
                           WHEN COALESCE((SELECT SUM(jumlah) FROM detail_pengadaan WHERE idpengadaan = p.idpengadaan), 0) <= 
                                COALESCE((SELECT SUM(dp.jumlah_terima) 
                                          FROM detail_penerimaan dp 
                                          JOIN penerimaan pn ON dp.idpenerimaan = pn.idpenerimaan 
                                          WHERE pn.idpengadaan = p.idpengadaan), 0)
                                AND COALESCE((SELECT SUM(jumlah) FROM detail_pengadaan WHERE idpengadaan = p.idpengadaan), 0) > 0
                           THEN 'Selesai'
                           ELSE 'Process'
                       END AS status_text
                FROM pengadaan p
                LEFT JOIN vendor v ON p.vendor_idvendor = v.idvendor
                LEFT JOIN user u ON p.user_iduser = u.iduser
                HAVING status_text = ?
                ORDER BY p.idpengadaan DESC";
        
        // Konversi P -> Process, S -> Selesai, X -> Dibatalkan
        if ($status == 'P') {
            $status_text = 'Process';
        } elseif ($status == 'S') {
            $status_text = 'Selesai';
        } elseif ($status == 'X') {
            $status_text = 'Dibatalkan';
        } else {
            $status_text = 'Process';
        }
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("s", $status_text);
        $stmt->execute();
        return $stmt->get_result();
    }

    
    // Alias untuk kompatibilitas dengan halaman list
    public function getAll() {
        return $this->getAllPengadaan();
    }
    
    // UPDATE - Update status pengadaan (P=Pending, A=Approved, X=Cancelled)
    public function updateStatus($idpengadaan, $status) {
        $sql = "UPDATE pengadaan SET status = ? WHERE idpengadaan = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("si", $status, $idpengadaan);
        return $stmt->execute();
    }

    // Cancel pengadaan - Set status ke X (Cancelled)
    public function cancelPengadaan($idpengadaan) {
        return $this->updateStatus($idpengadaan, 'X');
    }

    // DELETE - Hard delete pengadaan
    public function delete($idpengadaan) {
        $sql = "DELETE FROM pengadaan WHERE idpengadaan = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $idpengadaan);
        return $stmt->execute();
    }
    
    // Ambil vendor aktif untuk dropdown
    public function getVendorAktif() {
        // Coba pakai view dulu, kalau gagal pakai query langsung
        $result = $this->conn->query("SELECT * FROM view_vendor_aktif");
        
        // Kalau view tidak ada, fallback ke query langsung
        if (!$result) {
            // Coba berbagai kemungkinan format status
            $result = $this->conn->query("SELECT * FROM vendor WHERE status = 1 OR status = 'Y' OR status = 'Aktif'");
        }
        
        return $result;
    }

}