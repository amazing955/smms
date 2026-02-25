<?php 
require_once __DIR__ . "/../app/config/auth.php";

requireLogin();
requireRole('ADMIN');

// add DB connection and fetch dashboard statistics
require_once __DIR__ . "/../app/config/database.php";
$db = new Database();
$conn = $db->connect();

$totalUsers = 0;
$activeManagers = 0;
$transactionsToday = 0;

// new metrics
$productCount = 0;
$lowStockCount = 0;
$categoryCount = 0;
$roleCount = 0;

$totalRevenueToday = 0.0;
$totalRevenueMonth = 0.0;
$avgSaleToday = 0.0;
$newUsersLast7Days = 0;
$topProducts = [];

try {
    // total users
    $stmt = $conn->query("SELECT COUNT(*) FROM users");
    $totalUsers = (int)$stmt->fetchColumn();

    // active managers
    $stmt = $conn->prepare("
        SELECT COUNT(*) FROM users u
        JOIN roles r ON u.role_id = r.role_id
        WHERE r.role_name = ? AND u.status = 'ACTIVE'
    ");
    $stmt->execute(['MANAGER']);
    $activeManagers = (int)$stmt->fetchColumn();

    // transactions today
    $stmt = $conn->prepare("SELECT COUNT(*) FROM sale WHERE DATE(sale_date) = CURDATE()");
    $stmt->execute();
    $transactionsToday = (int)$stmt->fetchColumn();

    // product count
    $stmt = $conn->query("SELECT COUNT(*) FROM product");
    $productCount = (int)$stmt->fetchColumn();

    // low-stock items (inventory rows where quantity <= reorder_level)
    $stmt = $conn->query("SELECT COUNT(*) FROM inventory WHERE quantity <= reorder_level");
    $lowStockCount = (int)$stmt->fetchColumn();

    // categories count
    $stmt = $conn->query("SELECT COUNT(*) FROM categories");
    $categoryCount = (int)$stmt->fetchColumn();

    // roles count
    $stmt = $conn->query("SELECT COUNT(*) FROM roles");
    $roleCount = (int)$stmt->fetchColumn();

    // revenue today
    $stmt = $conn->prepare("SELECT COALESCE(SUM(total_amount),0) FROM sale WHERE DATE(sale_date) = CURDATE()");
    $stmt->execute();
    $totalRevenueToday = (float)$stmt->fetchColumn();

    // revenue this month
    $stmt = $conn->prepare("SELECT COALESCE(SUM(total_amount),0) FROM sale WHERE MONTH(sale_date) = MONTH(CURDATE()) AND YEAR(sale_date) = YEAR(CURDATE())");
    $stmt->execute();
    $totalRevenueMonth = (float)$stmt->fetchColumn();

    // average sale value today
    $stmt = $conn->prepare("SELECT COALESCE(AVG(total_amount),0) FROM sale WHERE DATE(sale_date) = CURDATE()");
    $stmt->execute();
    $avgSaleToday = (float)$stmt->fetchColumn();

    // new users last 7 days
    $stmt = $conn->prepare("SELECT COUNT(*) FROM users WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)");
    $stmt->execute();
    $newUsersLast7Days = (int)$stmt->fetchColumn();

    // top 5 products by quantity in last 30 days
    $rangeStart = date('Y-m-d', strtotime('-30 days')) . ' 00:00:00';
    $rangeEnd = date('Y-m-d') . ' 23:59:59';
    $stmt = $conn->prepare("
        SELECT COALESCE(p.product_name, 'Unknown') AS product_name, SUM(si.quantity) AS qty
        FROM sale_item si
        JOIN sale s ON si.sale_id = s.sale_id
        LEFT JOIN product p ON si.product_id = p.product_id
        WHERE s.sale_date BETWEEN ? AND ?
        GROUP BY si.product_id
        ORDER BY qty DESC
        LIMIT 5
    ");
    $stmt->execute([$rangeStart, $rangeEnd]);
    $topProducts = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    // optional: log $e->getMessage()
    // keep zero values on error
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Dashboard</title>

<style>
*{
    margin:0;
    padding:0;
    box-sizing:border-box;
    font-family:Arial, sans-serif;
}

body{
    display:flex;
    background:#f4f6f9;
}

/* SIDEBAR */
.sidebar{
    width:250px;
    height:100vh;
    background:#3c0a6d;
    color:white;
    padding:20px;
    position:fixed;
}

.sidebar h2{
    margin-bottom:20px;
}

.sidebar a{
    display:block;
    padding:12px;
    color:white;
    text-decoration:none;
    border-radius:6px;
    margin-bottom:8px;
}

.sidebar a:hover{
    background:#5a1ca3;
}

.logout{
    margin-top:15px;
    background:#ff4d4d;
    padding:10px;
    text-align:center;
}

/* MAIN CONTENT */
.main-content{
    margin-left:250px;
    flex:1;
    padding:30px;
}

/* TOPBAR */
.topbar{
    background:#3c0a6d;
    color:white;
    padding:15px 20px;
    border-radius:8px;
    margin-bottom:25px;
    display:flex;
    justify-content:space-between;
    align-items:center;
}

/* CARDS */
.card-container{
    display:flex;
    flex-wrap:wrap;
    gap:20px;
}

.card{
    background:white;
    padding:20px;
    border-radius:10px;
    box-shadow:0 4px 10px rgba(0,0,0,0.05);
    min-width:220px;
    flex:1;
    border-left:6px solid #3c0a6d;
}

.card h3{
    font-size:20px;
    margin-bottom:8px;
}

.card p{
    color:#777;
}

/* Different accent colors */
.card:nth-child(1){ border-left-color:#28a745; }
.card:nth-child(2){ border-left-color:#17a2b8; }
.card:nth-child(3){ border-left-color:#ffc107; }
.card:nth-child(4){ border-left-color:#dc3545; }

/* TABLE */
table{
    width:100%;
    border-collapse:collapse;
    background:white;
    margin-top:10px;
    border-radius:10px;
    overflow:hidden;
    box-shadow:0 4px 10px rgba(0,0,0,0.05);
}

th, td{
    padding:12px;
    text-align:left;
}

th{
    background:#3c0a6d;
    color:white;
}

tr:nth-child(even){
    background:#f9f9f9;
}

/* TOOLS */
.tools{
    margin-top:25px;
}

.tools-grid{
    display:flex;
    flex-wrap:wrap;
    gap:12px;
    margin-top:10px;
}

.tools-grid a{
    padding:10px 14px;
    border-radius:8px;
    text-decoration:none;
    background:white;
    box-shadow:0 4px 10px rgba(0,0,0,0.05);
    color:#333;
}

.tools-grid a:hover{
    background:#3c0a6d;
    color:white;
}
</style>
</head>

<body>

<div class="sidebar">
    <h2>POS Admin</h2>
    <p>Hello, <?= htmlspecialchars($_SESSION['username'] ?? ''); ?></p>

    <a href="manage_users.php">Manage Users</a>
    <a href="view_reports.php">Reports</a>
    <a href="settings.php">Settings</a>
    <a href="logout.php" class="logout">Logout</a>
</div>

<div class="main-content">

<div class="topbar">
    <h3>Admin Dashboard</h3>
    <div>👤 <?= htmlspecialchars($_SESSION['username'] ?? ''); ?></div>
</div>

<h2>System Overview</h2>

<div class="card-container">

<div class="card">
    <h3><?= htmlspecialchars((string)$totalUsers) ?></h3>
    <p>Total Users</p>
</div>

<div class="card">
    <h3><?= htmlspecialchars((string)$activeManagers) ?></h3>
    <p>Active Managers</p>
</div>

<div class="card">
    <h3><?= htmlspecialchars((string)$transactionsToday) ?></h3>
    <p>Transactions Today</p>
</div>

<div class="card">
    <h3><?= number_format($totalRevenueToday,2) ?></h3>
    <p>Revenue Today</p>
</div>

<div class="card">
    <h3><?= number_format($totalRevenueMonth,2) ?></h3>
    <p>Revenue This Month</p>
</div>

<div class="card">
    <h3><?= number_format($avgSaleToday,2) ?></h3>
    <p>Avg Sale (Today)</p>
</div>

<div class="card">
    <h3><?= htmlspecialchars((string)$newUsersLast7Days) ?></h3>
    <p>New Users (7 Days)</p>
</div>

<div class="card">
    <h3><?= htmlspecialchars((string)$productCount) ?></h3>
    <p>Total Products</p>
</div>

<div class="card">
    <h3><?= htmlspecialchars((string)$lowStockCount) ?></h3>
    <p>Low Stock Items</p>
</div>

</div>

<!-- Top Products -->
<div style="margin-top:30px;">
    <h3>Top Products (Last 30 Days)</h3>
    <table>
        <thead>
            <tr>
                <th>Product</th>
                <th>Quantity Sold</th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($topProducts)): ?>
            <tr><td colspan="2">No product sales in last 30 days.</td></tr>
        <?php else: ?>
            <?php foreach ($topProducts as $p): ?>
                <tr>
                    <td><?= htmlspecialchars($p['product_name']) ?></td>
                    <td><?= (int)$p['qty'] ?></td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- Tools -->
<div class="tools">
    <h3>Admin Tools</h3>
    <div class="tools-grid">
        <a href="manage_roles.php">Roles (<?= htmlspecialchars((string)$roleCount) ?>)</a>
        <a href="manage_products.php">Products</a>
        <a href="inventory.php">Inventory</a>
        <a href="categories.php">Categories</a>
        <a href="sales_reports.php">Sales Reports</a>
        <a href="audit_logs.php">Audit Logs</a>
        <a href="export.php">Export Data</a>
        <a href="create_role.php">Create Role</a>
    </div>
</div>

</div>

</body>
</html>