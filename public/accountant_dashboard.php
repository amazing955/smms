<?php 
require_once __DIR__ . "/../app/config/auth.php";
requireLogin();
requireRole('ACCOUNTANT');
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Accountant Dashboard</title>

<style>
*{
    margin:0;
    padding:0;
    box-sizing:border-box;
    font-family: Arial, sans-serif;
}

body{
    display:flex;
    background:#f4f6f9;
}

/* SIDEBAR */
.sidebar{
    width:240px;
    height:100vh;
    background:#3c0a6d;
    color:white;
    padding:20px;
    position:fixed;
}

.sidebar h2{
    margin-bottom:30px;
}

.sidebar a{
    display:block;
    color:white;
    padding:12px;
    margin-bottom:10px;
    text-decoration:none;
    border-radius:6px;
}

.sidebar a:hover{
    background:#5a1ca3;
}

.logout{
    width:100%;
    padding:10px;
    background:#ff4d4d;
    border:none;
    color:white;
    border-radius:6px;
    cursor:pointer;
}

/* MAIN CONTENT */
.main-content{
    margin-left:240px;
    flex:1;
    padding:30px;
}

/* TOP BAR */
.topbar{
    background:#3c0a6d;
    color:white;
    padding:15px 20px;
    border-radius:8px;
    margin-bottom:30px;
    display:flex;
    justify-content:space-between;
    align-items:center;
}

/* CARDS */
.card-container{
    display:flex;
    gap:20px;
    flex-wrap:wrap;
}

.card{
    flex:1;
    min-width:250px;
    background:white;
    padding:25px;
    border-radius:10px;
    box-shadow:0 4px 10px rgba(0,0,0,0.05);
    border-left:6px solid #3c0a6d;
}

.card h3{
    font-size:22px;
    margin-bottom:10px;
    color:#333;
}

.card p{
    color:#777;
}

/* Different colors */
.card:nth-child(1){ border-left-color:#28a745; }
.card:nth-child(2){ border-left-color:#ffc107; }
.card:nth-child(3){ border-left-color:#17a2b8; }

</style>
</head>

<body>

<div class="sidebar">
    <h2>POS System</h2>
    <p>Hello, <?php echo $_SESSION['username']; ?></p>

    <a href="manage_finances.php">Manage Finances</a>
    <a href="financial_reports.php">Financial Reports</a>
    <a href="logout.php"><button class="logout">Logout</button></a>
</div>

<div class="main-content">

<?php
require_once __DIR__ . "/../app/config/database.php";
$db = new Database();
$conn = $db->connect();

// Total revenue
$revStmt = $conn->prepare("SELECT IFNULL(SUM(total_amount),0) AS total_revenue FROM sale");
$revStmt->execute();
$revRow = $revStmt->fetch(PDO::FETCH_ASSOC);
$totalRevenue = (float)($revRow['total_revenue'] ?? 0);

// Expenses today
$expStmt = $conn->prepare("SELECT IFNULL(SUM(amount),0) AS expenses_today FROM expenses WHERE expense_date = CURDATE()");
$expStmt->execute();
$expRow = $expStmt->fetch(PDO::FETCH_ASSOC);
$expensesToday = (float)($expRow['expenses_today'] ?? 0);

// Total expenses
$totExpStmt = $conn->prepare("SELECT IFNULL(SUM(amount),0) AS total_expenses FROM expenses");
$totExpStmt->execute();
$totExpRow = $totExpStmt->fetch(PDO::FETCH_ASSOC);
$totalExpenses = (float)($totExpRow['total_expenses'] ?? 0);

$netBalance = $totalRevenue - $totalExpenses;
?>

<div class="topbar">
    <h3>Accountant Dashboard</h3>
    <div>👤 <?php echo $_SESSION['username']; ?></div>
</div>

<div class="card-container">

    <div class="card">
        <h3><?php echo 'sh. ' . number_format($totalRevenue, 2); ?></h3>
        <p>Total Revenue</p>
    </div>

    <div class="card">
        <h3><?php echo 'sh. ' . number_format($expensesToday, 2); ?></h3>
        <p>Expenses Today</p>
    </div>

    <div class="card">
        <h3><?php echo 'sh. ' . number_format($netBalance, 2); ?></h3>
        <p>Net Balance</p>
    </div>

</div>

</div>

</body>
</html>