<?php
require_once __DIR__ . '/../config/database.php';

class Inventory {
    private $conn;

    public function __construct($db) {
        $this->conn = $db;
    }

    // LOW STOCK ALERT
    public function getLowStockItems() {
        $sql = "SELECT p.product_name, i.quantity, i.reorder_level
                FROM inventory i
                JOIN product p ON i.product_id = p.product_id
                WHERE i.quantity <= i.reorder_level
                AND p.status = 'ACTIVE'";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}