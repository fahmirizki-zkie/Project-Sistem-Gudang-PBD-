<?php
class kartu_stok {
    private $conn;

    public function __construct($db) {
        $this->conn = $db;  
    }

    // READ - Ambil semua kartu stock (dengan join ke tabel lain untuk info lengkap)
    public function getAll() {
        $sql = "SELECT ks.*, 
                b.nama AS nama_barang, 
                b.jenis AS jenis_barang,
                s.nama_satuan,
                CASE 
                    WHEN ks.jenis_transaksi = 'M' THEN 'Masuk'
                    WHEN ks.jenis_transaksi = 'K' THEN 'Keluar'
                    ELSE ks.jenis_transaksi
                END AS jenis_transaksi_text
                FROM kartu_stok ks
                LEFT JOIN barang b ON ks.idbarang = b.idbarang
                LEFT JOIN satuan s ON b.idsatuan = s.idsatuan
                ORDER BY ks.idkartu_stok DESC";
        $result = $this->conn->query($sql);
        return $result;
    }

    // READ - Ambil kartu stock berdasarkan ID Barang
    public function getByIdBarang($idbarang) {
        $sql = "SELECT ks.*, 
                b.nama AS nama_barang, 
                b.jenis AS jenis_barang,
                s.nama_satuan,
                CASE 
                    WHEN ks.jenis_transaksi = 'M' THEN 'Masuk'
                    WHEN ks.jenis_transaksi = 'K' THEN 'Keluar'
                    ELSE ks.jenis_transaksi
                END AS jenis_transaksi_text
                FROM kartu_stok ks
                LEFT JOIN barang b ON ks.idbarang = b.idbarang
                LEFT JOIN satuan s ON b.idsatuan = s.idsatuan
                WHERE ks.idbarang = ?
                ORDER BY ks.idkartu_stok DESC";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $idbarang);
        $stmt->execute();
        return $stmt->get_result();
    }

    // READ - Ambil kartu stock berdasarkan jenis transaksi
    public function getByJenisTransaksi($jenis_transaksi) {
        $sql = "SELECT ks.*, 
                b.nama AS nama_barang, 
                b.jenis AS jenis_barang,
                s.nama_satuan,
                CASE 
                    WHEN ks.jenis_transaksi = 'M' THEN 'Masuk'
                    WHEN ks.jenis_transaksi = 'K' THEN 'Keluar'
                    ELSE ks.jenis_transaksi
                END AS jenis_transaksi_text
                FROM kartu_stok ks
                LEFT JOIN barang b ON ks.idbarang = b.idbarang
                LEFT JOIN satuan s ON b.idsatuan = s.idsatuan
                WHERE ks.jenis_transaksi = ?
                ORDER BY ks.idkartu_stok DESC";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("s", $jenis_transaksi);
        $stmt->execute();
        return $stmt->get_result();
    }

    // READ - Get stock summary per barang
    public function getStockSummary() {
        $sql = "SELECT 
                b.idbarang,
                b.nama AS nama_barang,
                b.jenis AS jenis_barang,
                COALESCE(
                    (SELECT stock FROM kartu_stok WHERE idbarang = b.idbarang ORDER BY idkartu_stok DESC LIMIT 1),
                    0
                ) AS stock,
                s.nama_satuan,
                SUM(CASE WHEN ks.jenis_transaksi = 'M' THEN ks.masuk ELSE 0 END) AS total_masuk,
                SUM(CASE WHEN ks.jenis_transaksi = 'K' THEN ks.keluar ELSE 0 END) AS total_keluar
                FROM barang b
                LEFT JOIN kartu_stok ks ON b.idbarang = ks.idbarang
                LEFT JOIN satuan s ON b.idsatuan = s.idsatuan
                WHERE b.status = 1
                GROUP BY b.idbarang, b.nama, b.jenis, s.nama_satuan
                ORDER BY b.nama";
        $result = $this->conn->query($sql);
        return $result;
    }
    
    // READ - Get stock barang tertentu (untuk validasi)
    public function getStockByBarang($idbarang) {
        $sql = "SELECT stock FROM kartu_stok WHERE idbarang = ? ORDER BY idkartu_stok DESC LIMIT 1";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $idbarang);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc();
    }
}
?>
