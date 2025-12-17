<?php
class role {
    private $conn;

    public function __construct($db) {
        $this->conn = $db;  
    }

        // CREATE - Tambah role baru dan set role lain jadi nonaktif
    public function create($nama_role) {
        // Insert role baru 
        $sql = "INSERT INTO role (nama_role) 
                VALUES (?)";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("s",$nama_role);
        return $stmt->execute();
    }
        // EDIT - Ambil margin berdasarkan ID
        public function getById($id) {
        $sql = "SELECT * FROM role WHERE idrole = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc();
    }

        public function getAllRole() {
        $result = $this->conn->query("SELECT * FROM view_role");
        return $result;
    }

        // UPDATE - Update data margin
    public function update($id,$namarole) {
        $sql = "UPDATE role 
                SET nama_role = ?
                WHERE idrole = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("si", $namarole, $id);
        return $stmt->execute();
    }
}