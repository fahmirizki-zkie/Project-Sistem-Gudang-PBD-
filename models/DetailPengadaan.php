<?php
class DetailPengadaan {
    private $conn;
    
    public function __construct($db) {
        $this->conn = $db;
    }
    
    // CREATE - Tambah detail pengadaan menggunakan SP
    // Trigger akan otomatis update total di tabel pengadaan
    // Note: Parameter $harga akan di-pass ke SP sebagai harga_satuan
    public function create($idpengadaan, $idbarang, $jumlah, $harga) {
        $sql = "CALL insert_detail_pengadaan(?, ?, ?, ?)";
        $stmt = $this->conn->prepare($sql);
        // Urutan parameter SP: idpengadaan, idbarang, jumlah, harga_satuan
        $stmt->bind_param("iiid", $idpengadaan, $idbarang, $jumlah, $harga);
        return $stmt->execute();
    }
    
    // READ - Ambil detail pengadaan berdasarkan ID pengadaan
    public function getByPengadaanId($idpengadaan) {
        $sql = "SELECT dp.*, b.nama as nama_barang, s.nama_satuan
                FROM detail_pengadaan dp
                LEFT JOIN barang b ON dp.idbarang = b.idbarang
                LEFT JOIN satuan s ON b.idsatuan = s.idsatuan
                WHERE dp.idpengadaan = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $idpengadaan);
        $stmt->execute();
        return $stmt->get_result();
    }
    
    // READ - Ambil detail berdasarkan ID detail
    public function getById($id) {
        $sql = "SELECT * FROM detail_pengadaan WHERE iddetail_pengadaan = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }
    
    // UPDATE - Update detail pengadaan
    // Trigger akan otomatis update total di tabel pengadaan
    public function update($id, $jumlah, $harga) {
        $subtotal = $jumlah * $harga;
        $sql = "UPDATE detail_pengadaan 
                SET jumlah = ?, harga = ?, subtotal = ?
                WHERE iddetail_pengadaan = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("iddi", $jumlah, $harga, $subtotal, $id);
        return $stmt->execute();
    }
    
    // DELETE - Hapus detail pengadaan
    // Trigger akan otomatis update total di tabel pengadaan
    public function delete($id) {
        $sql = "DELETE FROM detail_pengadaan WHERE iddetail_pengadaan = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $id);
        return $stmt->execute();
    }
    
    // Ambil barang aktif untuk dropdown
    public function getBarangAktif() {
        $sql = "SELECT b.*, s.nama_satuan 
                FROM barang b
                LEFT JOIN satuan s ON b.idsatuan = s.idsatuan
                WHERE b.status = 1";
        return $this->conn->query($sql);
    }
}
?>
