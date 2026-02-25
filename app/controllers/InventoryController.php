<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Inventory.php';

class InventoryController {
    private $model;

    public function __construct() {
        $db = new Database();
        $this->model = new Inventory($db->connect());
    }

    public function lowStock() {
        return $this->model->getLowStockItems();
    }
}