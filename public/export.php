<?php
require_once __DIR__ . "/../app/config/auth.php";
requireLogin();
requireRole('ADMIN');

require_once __DIR__ . "/../app/config/database.php";
$db = new Database();
$conn = $db->connect();

$type = $_GET['type'] ?? 'users';

if ($type === 'sales') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="sales.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['sale_id','user','total','tax','date']);
    $stmt = $conn->query("SELECT s.sale_id, u.username, s.total_amount, s.tax_amount, s.sale_date FROM sale s LEFT JOIN users u ON s.user_id = u.user_id ORDER BY s.sale_date DESC");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        fputcsv($out, [$row['sale_id'], $row['username'], $row['total_amount'], $row['tax_amount'], $row['sale_date']]);
    }
    fclose($out);
    exit;
}

// default: users
header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="users.csv"');
$out = fopen('php://output', 'w');
fputcsv($out, ['user_id','username','role','status','created_at']);
$stmt = $conn->query("SELECT u.user_id, u.username, r.role_name, u.status, u.created_at FROM users u LEFT JOIN roles r ON u.role_id = r.role_id ORDER BY u.created_at DESC");
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    fputcsv($out, [$row['user_id'], $row['username'], $row['role_name'], $row['status'], $row['created_at']]);
}
fclose($out);
exit;
