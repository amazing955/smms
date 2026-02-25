<?php 
require_once __DIR__ . "/../app/config/auth.php";

requireLogin();

$role = $_SESSION['role'] ?? '';

switch($role){
    case 'Admin':
        header(
            "Location: admin_dashboard.php"
        );
        exit;
    case 'Manager':
        header(
            "Location: manager_dashboard.php"
        );
        exit;
    case 'Cashier':
        header(
            "Location: cashier_dashboard.php"
        );
        exit;
    case 'Inventory':
        header(
            "Location: Inventory_dashboard.php"
        );
        exit;
    case 'Accountant':
        header(
            "Location: acountant_dashboard.php"
        );
        exit;
        default:
        die("Role not Recognized");
}

?>