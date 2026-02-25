<?php 
require_once __DIR__ . "/../app/config/auth.php";
requireLogin();
requireRole('ADMIN');

require_once __DIR__ . "/../app/config/database.php";
$db = new Database();
$conn = $db->connect();

$stmt = $conn->query("
    SELECT s.sale_id, s.total_amount, s.tax_amount, s.sale_date, u.username
    FROM sale s
    LEFT JOIN users u ON s.user_id = u.user_id
    ORDER BY s.sale_date DESC
    LIMIT 100
");
$sales = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Sales Reports — SMMS</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: { primary: '#2b7cff' }
                }
            }
        }
    </script>

    <style>
        body {
            background: #f8fafc;
        }

        header {
            background: #ffffff;
            padding: 16px 24px;
            font-weight: 700;
            border-bottom: 1px solid #e5e7eb;
        }

        .sidebar {
            background: #ffffff;
            padding: 20px;
            width: 220px;
            min-height: 100vh;
            border-right: 1px solid #e5e7eb;
        }

        .sidebar a {
            display: block;
            padding: 10px;
            border-radius: 8px;
            margin-bottom: 6px;
            text-decoration: none;
            color: #111827;
        }

        .sidebar a.active,
        .sidebar a:hover {
            background: #2b7cff;
            color: #fff;
        }

        .main-content {
            padding: 30px;
        }

        .pos-table {
            width: 100%;
            border-collapse: collapse;
            background: #ffffff;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0,0,0,0.05);
        }

        .pos-table th {
            background: #f1f5f9;
            padding: 14px;
            text-align: left;
            font-size: 13px;
        }

        .pos-table td {
            padding: 14px;
            border-top: 1px solid #f1f5f9;
            font-size: 14px;
        }

        .pos-table tr:hover {
            background: #f9fafb;
        }

        h2 {
            margin-bottom: 20px;
            font-weight: 700;
        }

        .btn {
            display: inline-block;
            padding: 8px 12px;
            border-radius: 8px;
            text-decoration: none;
            font-size: 13px;
        }

        .btn-ghost {
            background: #e5e7eb;
            color: #111827;
        }

        .btn-ghost:hover {
            background: #d1d5db;
        }
    </style>
</head>

<body>

<header>
    Admin — Sales Reports
</header>

<div style="display:flex;">

    <div class="sidebar">
        <a href="admin_dashboard.php">Dashboard</a>
        <a href="sales_reports.php" class="active">Sales Reports</a>
        <a href="export.php?type=sales" class="btn btn-ghost">Export CSV</a>
        <a href="logout.php" class="btn btn-ghost" style="margin-top:10px;">Logout</a>
    </div>

    <div class="main-content" style="flex:1;">

        <h2>Recent Sales</h2>

        <table class="pos-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>User</th>
                    <th>Total</th>
                    <th>Tax</th>
                    <th>Date</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($sales as $s): ?>
                <tr>
                    <td><?= (int)$s['sale_id'] ?></td>
                    <td><?= htmlspecialchars($s['username'] ?? '-') ?></td>
                    <td><?= number_format($s['total_amount'],2) ?></td>
                    <td><?= number_format($s['tax_amount'],2) ?></td>
                    <td><?= htmlspecialchars($s['sale_date']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>

    </div>

</div>

</body>
</html>