<?php
require_once __DIR__ . '/../config/database.php';

class Product {
    private $conn;

    public function __construct($db) {
        $this->conn = $db;
    }

    public function getAll() {
        $sql = "SELECT p.*, c.category_name FROM product p LEFT JOIN categories c ON p.category_id = c.category_id WHERE p.status = 'ACTIVE'";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function create($data) {
        $sql = "INSERT INTO product (product_name, barcode, category_id, supplier_name, cost_price, selling_price, tax_percent, expiry_date, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'ACTIVE')";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([
            $data['product_name'] ?? null,
            $data['barcode'] ?? null,
            $data['category_id'] ?? null,
            $data['supplier_name'] ?? null,
            $data['cost_price'] ?? 0,
            $data['selling_price'] ?? 0,
            $data['tax_percent'] ?? 0,
            $data['expiry_date'] ?? null,
        ]);
    }

    public function deactivate($id) {
        $sql = "UPDATE product SET status = 'INACTIVE' WHERE product_id = ?";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([$id]);
    }
}

?>