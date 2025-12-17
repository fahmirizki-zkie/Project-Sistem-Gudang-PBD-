<?php
class detail_penerimaan {
    private $conn;

    public function __construct($db) {
        $this->conn = $db;  
    }

    // CREATE - Tambah detail penerimaan baru (STOCK NAIK DI SINI VIA TRIGGER)
    public function create($idpenerimaan, $idbarang, $harga_satuan, $jumlah_terima) {
        $sub_total = $harga_satuan * $jumlah_terima;
        $sql = "INSERT INTO detail_penerimaan (idpenerimaan, barang_idbarang, harga_satuan_terima, jumlah_terima, sub_total_terima) 
                VALUES (?, ?, ?, ?, ?)";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("iidid", $idpenerimaan, $idbarang, $harga_satuan, $jumlah_terima, $sub_total);
        $result = $stmt->execute();
        
        // Auto-update status penerimaan setelah tambah detail
        if ($result) {
            require_once __DIR__ . '/penerimaan.php';
            $penerimaanModel = new penerimaan($this->conn);
            $penerimaanModel->updateStatusAuto($idpenerimaan);
        }
        
        return $result;
    }
    
    // READ - Ambil detail penerimaan berdasarkan ID
    public function getById($iddetail_penerimaan) {
        $sql = "SELECT * FROM detail_penerimaan WHERE iddetail_penerimaan = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $iddetail_penerimaan);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc();
    }

    // READ - Ambil semua detail berdasarkan ID penerimaan
    public function getByIdPenerimaan($idpenerimaan) {
      $sql = "SELECT dp.*, b.nama AS nama_barang, b.harga AS harga_jual, s.nama_satuan,
               (dp.harga_satuan_terima * dp.jumlah_terima) AS subtotal
        FROM detail_penerimaan dp
        LEFT JOIN barang b ON dp.barang_idbarang = b.idbarang
        LEFT JOIN satuan s ON b.idsatuan = s.idsatuan
        WHERE dp.idpenerimaan = ?
        ORDER BY dp.iddetail_penerimaan";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $idpenerimaan);
        $stmt->execute();
        return $stmt->get_result();
    }
    
    // UPDATE - Update detail penerimaan
    public function update($idbarang, $harga_satuan, $jumlah_terima, $iddetail_penerimaan) {
        $sub_total = $harga_satuan * $jumlah_terima;
        $sql = "UPDATE detail_penerimaan
                SET barang_idbarang = ?, harga_satuan_terima = ?, jumlah_terima = ?, sub_total_terima = ?
                WHERE iddetail_penerimaan = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("ididi", $idbarang, $harga_satuan, $jumlah_terima, $sub_total, $iddetail_penerimaan);
        $result = $stmt->execute();
        
        // Auto-update status penerimaan setelah update detail
        if ($result) {
            // Ambil idpenerimaan dari detail yang di-update
            $getPenerimaanSql = "SELECT idpenerimaan FROM detail_penerimaan WHERE iddetail_penerimaan = ?";
            $getStmt = $this->conn->prepare($getPenerimaanSql);
            $getStmt->bind_param("i", $iddetail_penerimaan);
            $getStmt->execute();
            $penerimaanData = $getStmt->get_result()->fetch_assoc();
            
            if ($penerimaanData) {
                require_once __DIR__ . '/penerimaan.php';
                $penerimaanModel = new penerimaan($this->conn);
                $penerimaanModel->updateStatusAuto($penerimaanData['idpenerimaan']);
            }
        }
        
        return $result;
    }

    // DELETE - Hapus detail penerimaan
    public function delete($iddetail_penerimaan) {
        // Ambil idpenerimaan sebelum dihapus untuk update status
        $getPenerimaanSql = "SELECT idpenerimaan FROM detail_penerimaan WHERE iddetail_penerimaan = ?";
        $getStmt = $this->conn->prepare($getPenerimaanSql);
        $getStmt->bind_param("i", $iddetail_penerimaan);
        $getStmt->execute();
        $penerimaanData = $getStmt->get_result()->fetch_assoc();
        
        $sql = "DELETE FROM detail_penerimaan WHERE iddetail_penerimaan = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $iddetail_penerimaan);
        $result = $stmt->execute();
        
        // Auto-update status penerimaan setelah hapus detail
        if ($result && $penerimaanData) {
            require_once __DIR__ . '/penerimaan.php';
            $penerimaanModel = new penerimaan($this->conn);
            $penerimaanModel->updateStatusAuto($penerimaanData['idpenerimaan']);
        }
        
        return $result;
    }

    // CALCULATE - Hitung total penerimaan (include PPN dari pengadaan)
    public function getTotalPenerimaan($idpenerimaan) {
        $sql = "SELECT 
                COALESCE(SUM(dp.sub_total_terima), 0) AS subtotal_nilai,
                pg.subtotal_nilai as pengadaan_subtotal,
                pg.ppn as pengadaan_ppn_rupiah,
                pg.total_nilai as pengadaan_total
                FROM detail_penerimaan dp
                LEFT JOIN penerimaan p ON dp.idpenerimaan = p.idpenerimaan
                LEFT JOIN pengadaan pg ON p.idpengadaan = pg.idpengadaan
                WHERE dp.idpenerimaan = ?
                GROUP BY pg.subtotal_nilai, pg.ppn, pg.total_nilai";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $idpenerimaan);
        $stmt->execute();
        $result = $stmt->get_result();
        $data = $result->fetch_assoc();
        
        // Jika tidak ada data, return default values
        if (!$data) {
            return [
                'subtotal' => 0,
                'ppn_rupiah' => 0,
                'ppn_persen' => 0,
                'subtotal_nilai' => 0,
                'grand_total' => 0
            ];
        }
        
        $subtotal = $data['subtotal_nilai'];
        
        // Hitung persentase PPN dari pengadaan (ppn_rupiah / subtotal_pengadaan * 100)
        $ppn_persen = 0;
        if ($data['pengadaan_subtotal'] > 0) {
            $ppn_persen = round(($data['pengadaan_ppn_rupiah'] / $data['pengadaan_subtotal']) * 100, 2);
        }
        
        // Hitung PPN dalam rupiah untuk penerimaan
        $ppn_rupiah = $subtotal * $ppn_persen / 100;
        $grand_total = $subtotal + $ppn_rupiah;
        
        return [
            'subtotal' => $subtotal,
            'ppn_rupiah' => $ppn_rupiah,
            'ppn_persen' => $ppn_persen,
            'subtotal_nilai' => $subtotal,
            'grand_total' => $grand_total
        ];
    }
}
?>
