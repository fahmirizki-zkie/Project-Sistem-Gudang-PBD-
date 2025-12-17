<?php
class user {
    private $conn;

    public function __construct($db) {
        $this->conn = $db;  
    }

        // CREATE - Tambah role baru dan set role lain jadi nonaktif
    public function create($username, $password, $idrole) {
        // Insert role baru 
        $sql = "INSERT INTO user (username, password, idrole) 
                VALUES (?, ?, ?)";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("ssi",$username, $password, $idrole);
        return $stmt->execute();
    }
        // EDIT - Ambil User berdasarkan ID
        public function getById($iduser) {
        $sql = "SELECT * FROM user WHERE iduser = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $iduser);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc();
    }

        public function getAllUser() {
        $result = $this->conn->query("SELECT * FROM view_user");
        return $result;
    }

    
        // UPDATE - Update data User
    public function update($username,$password, $idrole, $iduser) {
        $sql = "UPDATE user
                SET username = ?, password = ?, idrole = ?
                WHERE iduser = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("ssii",$username, $password, $idrole, $iduser); 
        return $stmt->execute();
    }
}