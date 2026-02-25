<?php
require_once __DIR__ . "/../app/config/auth.php";
requireLogin();
requireRole('ADMIN');

require_once __DIR__ . "/../app/config/database.php";
$db = new Database();
$conn = $db->connect();

$start = $_GET['start'] ?? date('Y-m-d', strtotime('-30 days'));
$end   = $_GET['end']   ?? date('Y-m-d');

$start_dt = $start . ' 00:00:00';
$end_dt   = $end . ' 23:59:59';

// export CSV if requested
if (isset($_GET['export']) && $_GET['export'] === '1') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="sales_report_' . $start . '_to_' . $end . '.csv"');
    $out = fopen('php://output','w');
    fputcsv($out, ['sale_id','user','total_amount','tax_amount','sale_date']);
    $stmt = $conn->prepare("SELECT s.sale_id, u.username, s.total_amount, s.tax_amount, s.sale_date FROM sale s LEFT JOIN users u ON s.user_id = u.user_id WHERE s.sale_date BETWEEN ? AND ? ORDER BY s.sale_date DESC");
    $stmt->execute([$start_dt, $end_dt]);
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        fputcsv($out, [$row['sale_id'], $row['username'] ?? '-', $row['total_amount'], $row['tax_amount'], $row['sale_date']]);
    }
    fclose($out);
    exit;
}

$totalSalesCount = 0;
$totalSalesAmount = 0.0;
$totalTaxAmount = 0.0;
$topProducts = [];

try {
    $stmt = $conn->prepare("SELECT COUNT(*) AS cnt, COALESCE(SUM(total_amount),0) AS total, COALESCE(SUM(tax_amount),0) AS tax FROM sale WHERE sale_date BETWEEN ? AND ?");
    $stmt->execute([$start_dt, $end_dt]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($row) {
        $totalSalesCount = (int)$row['cnt'];
        $totalSalesAmount = (float)$row['total'];
        $totalTaxAmount = (float)$row['tax'];
    }

    $stmt = $conn->prepare("
        SELECT p.product_name, SUM(si.quantity) AS qty, SUM(si.quantity * si.selling_price) AS revenue
        FROM sale_item si
        JOIN sale s ON si.sale_id = s.sale_id
        LEFT JOIN product p ON si.product_id = p.product_id
        WHERE s.sale_date BETWEEN ? AND ?
        GROUP BY si.product_id
        ORDER BY qty DESC
        LIMIT 25
    ");
    $stmt->execute([$start_dt, $end_dt]);
    $topProducts = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    // keep defaults on error
}
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>View Reports — SMMS</title>
<meta name="viewport" content="width=device-width,initial-scale=1">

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
    font-family: sans-serif;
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
    flex: 1;
}

.card-container {
    display: flex;
    gap: 15px;
    flex-wrap: wrap;
    margin-top: 15px;
}

.card {
    background: #ffffff;
    padding: 20px;
    border-radius: 12px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.05);
    min-width: 180px;
}

.card h3 {
    font-size: 22px;
    font-weight: 700;
}

.pos-table {
    width: 100%;
    border-collapse: collapse;
    background: #ffffff;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 10px 30px rgba(0,0,0,0.05);
    margin-top: 15px;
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

.btn {
    padding: 8px 12px;
    border-radius: 8px;
    text-decoration: none;
    font-size: 13px;
}

.btn.primary {
    background: #2b7cff;
    color: #fff;
}

.btn.primary:hover {
    background: #1e5fbf;
}

.btn.ghost {
    background: #e5e7eb;
    color: #111827;
}

.btn.ghost:hover {
    background: #d1d5db;
}

.form {
    background: #ffffff;
    padding: 15px;
    border-radius: 12px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.05);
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
        <a href="view_reports.php">View Reports</a>
        <a href="logout.php">Logout</a>
    </div>

    <div class="main-content">

        <h2 style="font-weight:700;margin-bottom:15px;">Sales Report Dashboard</h2>

        <!-- FILTER FORM -->
        <form method="get" class="form"
              style="display:flex;gap:10px;align-items:end;flex-wrap:wrap;">

            <div>
                <label>Start</label>
                <input type="date" name="start" class="input"
                       value="<?= htmlspecialchars($start) ?>">
            </div>

            <div>
                <label>End</label>
                <input type="date" name="end" class="input"
                       value="<?= htmlspecialchars($end) ?>">
            </div>

            <button type="submit" class="btn primary">Filter</button>

            <a href="view_reports.php?export=1&start=<?= urlencode($start) ?>&end=<?= urlencode($end) ?>"
               class="btn ghost">
                Export CSV
            </a>
        </form>

        <!-- STATS CARDS -->
        <div class="card-container">

            <div class="card">
                <h3><?= $totalSalesCount ?></h3>
                <p>Sales Count</p>
            </div>

            <div class="card">
                <h3><?= number_format($totalSalesAmount,2) ?></h3>
                <p>Total Sales</p>
            </div>

            <div class="card">
                <h3><?= number_format($totalTaxAmount,2) ?></h3>
                <p>Total Tax</p>
            </div>

        </div>

        <!-- TOP PRODUCTS -->
        <h3 style="margin-top:20px;font-weight:700;">
            Top Products (By Quantity)
        </h3>

        <table class="pos-table">
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Quantity</th>
                    <th>Revenue</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($topProducts)): ?>
                <tr>
                    <td colspan="3">No product sales for this period.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($topProducts as $p): ?>
                    <tr>
                        <td><?= htmlspecialchars($p['product_name'] ?? 'Unknown') ?></td>
                        <td><?= (int)$p['qty'] ?></td>
                        <td><?= number_format((float)$p['revenue'],2) ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>

    </div>

</div>

</body>
</html>