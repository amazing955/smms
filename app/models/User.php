<?php
require_once __DIR__ . '/../config/database.php';

class User{
    private $conn;
    private $table = "users";

    public function __contruct($db){
        $this->conn = $db;
    }

    public function loin($username) {
        $query = "SELECT u.*,r.role_name FROM users u JOIN roles r ON u.role_id = r.role_id WHERE username = :username AND status = 'ACTIVE'";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":username", $username);
        $stmt->execute();

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}
?>