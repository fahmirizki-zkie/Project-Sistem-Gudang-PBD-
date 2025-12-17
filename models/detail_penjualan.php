<?php
class detail_penjualan {
    private $conn;

    public function __construct($db) {
        $this->conn = $db;  
    }

    // CREATE - Tambah detail penjualan baru (STOCK TURUN DI SINI VIA TRIGGER)
    public function create($idpenjualan, $idbarang, $harga_satuan, $jumlah) {
        $sub_total = $harga_satuan * $jumlah;
        $sql = "INSERT INTO detail_penjualan (idpenjualan, idbarang, harga_satuan, jumlah, subtotal) 
                VALUES (?, ?, ?, ?, ?)";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("iidid", $idpenjualan, $idbarang, $harga_satuan, $jumlah, $sub_total);
        $result = $stmt->execute();
        
        // Auto-update subtotal dan total penjualan setelah tambah detail
        if ($result) {
            $this->updateTotalPenjualan($idpenjualan);
        }
        
        return $result;
    }
    
    // UPDATE total penjualan otomatis
    // Formula: Margin dihitung per barang, PPN dihitung dari (Subtotal + Total Margin)
    private function updateTotalPenjualan($idpenjualan) {
        // Hitung subtotal dari detail
        $totals = $this->getTotalPenjualan($idpenjualan);
        $subtotal = $totals['subtotal'] ?? 0;
        
        // Ambil margin dari margin_penjualan dan PPN dari penjualan
        $sqlData = "SELECT p.ppn, m.persen as margin_persen 
                    FROM penjualan p
                    LEFT JOIN margin_penjualan m ON p.idmargin_penjualan = m.idmargin_penjualan
                    WHERE p.idpenjualan = ?";
        $stmt = $this->conn->prepare($sqlData);
        $stmt->bind_param("i", $idpenjualan);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        $margin_persen = $result['margin_persen'] ?? 0;
        $ppn_persen = $result['ppn'] ?? 0;
        
        // PERHITUNGAN BARU:
        // 1. Margin dihitung per barang (sudah termasuk di subtotal dengan margin%)
        $margin_rupiah = $subtotal * $margin_persen / 100;
        
        // 2. Subtotal setelah margin
        $subtotal_setelah_margin = $subtotal + $margin_rupiah;
        
        // 3. PPN dihitung dari (Subtotal + Margin)
        $ppn_rupiah = $subtotal_setelah_margin * $ppn_persen / 100;
        
        // 4. Total akhir
        $total = $subtotal_setelah_margin + $ppn_rupiah;
        
        // Update penjualan
        $sqlUpdate = "UPDATE penjualan SET subtotal_nilai = ?, total_nilai = ? WHERE idpenjualan = ?";
        $stmtUpdate = $this->conn->prepare($sqlUpdate);
        $stmtUpdate->bind_param("ddi", $subtotal, $total, $idpenjualan);
        return $stmtUpdate->execute();
    }
    
    // READ - Ambil detail penjualan berdasarkan ID
    public function getById($iddetail_penjualan) {
        $sql = "SELECT * FROM detail_penjualan WHERE iddetail_penjualan = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $iddetail_penjualan);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc();
    }

    // READ - Ambil semua detail berdasarkan ID penjualan
    public function getByIdPenjualan($idpenjualan) {
        $sql = "SELECT dp.*, b.nama AS nama_barang, s.nama_satuan,
                 (dp.harga_satuan * dp.jumlah) AS subtotal
                FROM detail_penjualan dp
                LEFT JOIN barang b ON dp.idbarang = b.idbarang
                LEFT JOIN satuan s ON b.idsatuan = s.idsatuan
                WHERE dp.idpenjualan = ?
                ORDER BY dp.iddetail_penjualan";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $idpenjualan);
        $stmt->execute();
        return $stmt->get_result();
    }

    // READ - Get total penjualan
    public function getTotalPenjualan($idpenjualan) {
        $sql = "SELECT 
                    COALESCE(SUM(subtotal), 0) as subtotal,
                    COALESCE(SUM(jumlah), 0) as total_qty
                FROM detail_penjualan 
                WHERE idpenjualan = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $idpenjualan);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc();
    }

    // UPDATE - Update detail penjualan
    public function update($iddetail, $harga_satuan, $jumlah) {
        $sub_total = $harga_satuan * $jumlah;
        $sql = "UPDATE detail_penjualan 
                SET harga_satuan = ?, jumlah = ?, subtotal = ?
                WHERE iddetail_penjualan = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("didi", $harga_satuan, $jumlah, $sub_total, $iddetail);
        
        $result = $stmt->execute();
        
        // Update total penjualan
        if ($result) {
            // Ambil idpenjualan
            $detail = $this->getById($iddetail);
            if ($detail) {
                $this->updateTotalPenjualan($detail['penjualan_idpenjualan']);
            }
        }
        
        return $result;
    }

    // DELETE - Hapus detail penjualan
    public function delete($iddetail) {
        // Ambil idpenjualan sebelum delete
        $detail = $this->getById($iddetail);
        
        $sql = "DELETE FROM detail_penjualan WHERE iddetail_penjualan = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $iddetail);
        
        $result = $stmt->execute();
        
        // Update total penjualan setelah delete
        if ($result && $detail) {
            $this->updateTotalPenjualan($detail['penjualan_idpenjualan']);
        }
        
        return $result;
    }
}
