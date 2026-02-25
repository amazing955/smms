<?php
require_once __DIR__ . '/../app/config/auth.php';
requireLogin();
requireRole('ACCOUNTANT');

require_once __DIR__ . '/../app/config/database.php';
$db = new Database();
$conn = $db->connect();

// determine date range
$start = $_GET['start'] ?? null;
$end = $_GET['end'] ?? null;
$mode = $_GET['mode'] ?? 'monthly';

if ($mode === 'monthly') {
    $month = (int)($_GET['month'] ?? date('n'));
    $year = (int)($_GET['year'] ?? date('Y'));
    $start = date('Y-m-d', strtotime("{$year}-{$month}-01"));
    $end = date('Y-m-t', strtotime($start));
} else {
    // custom; default last 30 days
    if (!$start || !$end) {
        $end = date('Y-m-d');
        $start = date('Y-m-d', strtotime('-29 days'));
    }
}

// sanitize and ensure valid dates
$s = date('Y-m-d', strtotime($start));
$e = date('Y-m-d', strtotime($end));

// fetch sales totals and per-day sales
$salesStmt = $conn->prepare("SELECT DATE(sale_date) AS d, IFNULL(SUM(total_amount),0) AS sales FROM sale WHERE DATE(sale_date) BETWEEN ? AND ? GROUP BY DATE(sale_date) ORDER BY DATE(sale_date) ASC");
$salesStmt->execute([$s, $e]);
$salesRows = $salesStmt->fetchAll(PDO::FETCH_ASSOC);

$expStmt = $conn->prepare("SELECT expense_date AS d, IFNULL(SUM(amount),0) AS expenses FROM expenses WHERE expense_date BETWEEN ? AND ? GROUP BY expense_date ORDER BY expense_date ASC");
$expStmt->execute([$s, $e]);
$expRows = $expStmt->fetchAll(PDO::FETCH_ASSOC);

// index by date
$days = [];
$period = new DatePeriod(new DateTime($s), new DateInterval('P1D'), (new DateTime($e))->modify('+1 day'));
foreach ($period as $dt) {
    $key = $dt->format('Y-m-d');
    $days[$key] = ['sales' => 0.0, 'expenses' => 0.0];
}
foreach ($salesRows as $r) {
    $d = $r['d'];
    $days[$d]['sales'] = (float)$r['sales'];
}
foreach ($expRows as $r) {
    $d = $r['d'];
    $days[$d]['expenses'] = (float)$r['expenses'];
}

// totals
$totalSales = array_sum(array_column($days, 'sales'));
$totalExpenses = array_sum(array_column($days, 'expenses'));
$totalNet = $totalSales - $totalExpenses;

// Exports
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $filename = sprintf('financial_report_%s_to_%s.csv', $s, $e);
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Date', 'Sales', 'Expenses', 'Net']);
    foreach ($days as $date => $vals) {
        fputcsv($out, [$date, number_format($vals['sales'],2,'.',''), number_format($vals['expenses'],2,'.',''), number_format($vals['sales'] - $vals['expenses'],2,'.','')]);
    }
    fputcsv($out, ['Totals', number_format($totalSales,2,'.',''), number_format($totalExpenses,2,'.',''), number_format($totalNet,2,'.','')]);
    fclose($out);
    exit;
}

// PDF export attempt using wkhtmltopdf if requested
if (isset($_GET['export']) && $_GET['export'] === 'pdf') {
    // generate HTML into temp file
    $html = '<!doctype html><html><head><meta charset="utf-8"><title>Financial Report</title><style>body{font-family:Arial,Helvetica,sans-serif;color:#000}table{width:100%;border-collapse:collapse}th,td{padding:8px;border:1px solid #ddd;text-align:left}th{background:#f4f4f4}</style></head><body>';
    $html .= '<h2>Financial Report: ' . htmlspecialchars($s) . ' to ' . htmlspecialchars($e) . '</h2>';
    $html .= '<table><thead><tr><th>Date</th><th>Sales</th><th>Expenses</th><th>Net</th></tr></thead><tbody>';
    foreach ($days as $date => $vals) {
        $html .= '<tr><td>' . $date . '</td><td style="text-align:right;">' . number_format($vals['sales'],2) . '</td><td style="text-align:right;">' . number_format($vals['expenses'],2) . '</td><td style="text-align:right;">' . number_format($vals['sales'] - $vals['expenses'],2) . '</td></tr>';
    }
    $html .= '<tr><td><strong>Totals</strong></td><td style="text-align:right;"><strong>' . number_format($totalSales,2) . '</strong></td><td style="text-align:right;"><strong>' . number_format($totalExpenses,2) . '</strong></td><td style="text-align:right;"><strong>' . number_format($totalNet,2) . '</strong></td></tr>';
    $html .= '</tbody></table></body></html>';

    $tmpHtml = tempnam(sys_get_temp_dir(), 'fr_') . '.html';
    $tmpPdf = tempnam(sys_get_temp_dir(), 'fr_') . '.pdf';
    file_put_contents($tmpHtml, $html);

    // try wkhtmltopdf
    $cmd = "wkhtmltopdf " . escapeshellarg($tmpHtml) . " " . escapeshellarg($tmpPdf) . " 2>&1";
    $output = null;
    @exec($cmd, $output, $ret);
    if ($ret === 0 && file_exists($tmpPdf)) {
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="financial_report_' . $s . '_' . $e . '.pdf"');
        readfile($tmpPdf);
        @unlink($tmpHtml);
        @unlink($tmpPdf);
        exit;
    }

    // fallback: output printable HTML and let user print to PDF
    header('Content-Type: text/html; charset=utf-8');
    echo $html;
    @unlink($tmpHtml);
    @unlink($tmpPdf);
    exit;
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Financial Reports</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-slate-100 font-sans">

<div class="flex min-h-screen">

    <!-- Sidebar -->
    <aside class="w-64 bg-slate-900 text-white flex flex-col">
        <div class="p-6 text-xl font-bold border-b border-slate-700">
            Accountant Panel
        </div>

        <nav class="flex-1 px-4 py-6 space-y-2">
            <a href="accountant_dashboard.php"
               class="block px-4 py-2 rounded hover:bg-slate-800 transition">
               Dashboard
            </a>

            <a href="manage_finances.php"
               class="block px-4 py-2 rounded hover:bg-slate-800 transition">
               Manage Finances
            </a>

            <a href="financial_reports.php"
               class="block px-4 py-2 rounded bg-blue-600 text-white">
               Financial Reports
            </a>
        </nav>

        <div class="p-4 border-t border-slate-700">
            <a href="logout.php"
               class="block text-center bg-red-600 hover:bg-red-700 py-2 rounded">
               Logout
            </a>
        </div>
    </aside>

    <!-- Main Content -->
    <main class="flex-1 p-8">

        <div class="mb-8">
            <h1 class="text-3xl font-bold text-slate-800">
                Financial Reports
            </h1>
            <p class="text-slate-500">
                View sales, expenses and net profit.
            </p>
        </div>

        <!-- Filter Card -->
        <div class="bg-white rounded-xl shadow p-6 mb-8">

            <form method="get" class="grid md:grid-cols-4 gap-4 items-end">

                <div>
                    <label class="block text-sm text-slate-600 mb-1">Mode</label>
                    <select name="mode"
                            onchange="this.form.submit()"
                            class="w-full px-3 py-2 border rounded-lg">
                        <option value="monthly" <?= $mode==='monthly'?'selected':''; ?>>
                            Monthly
                        </option>
                        <option value="custom" <?= $mode==='custom'?'selected':''; ?>>
                            Custom
                        </option>
                    </select>
                </div>

                <?php if ($mode === 'monthly'): ?>
                    <div>
                        <label class="block text-sm text-slate-600 mb-1">Month</label>
                        <input type="number" name="month" min="1" max="12"
                               value="<?= (int)date('n', strtotime($s)); ?>"
                               class="w-full px-3 py-2 border rounded-lg">
                    </div>

                    <div>
                        <label class="block text-sm text-slate-600 mb-1">Year</label>
                        <input type="number" name="year" min="2000" max="2100"
                               value="<?= (int)date('Y', strtotime($s)); ?>"
                               class="w-full px-3 py-2 border rounded-lg">
                    </div>
                <?php else: ?>
                    <div>
                        <label class="block text-sm text-slate-600 mb-1">Start</label>
                        <input type="date" name="start"
                               value="<?= htmlspecialchars($s); ?>"
                               class="w-full px-3 py-2 border rounded-lg">
                    </div>

                    <div>
                        <label class="block text-sm text-slate-600 mb-1">End</label>
                        <input type="date" name="end"
                               value="<?= htmlspecialchars($e); ?>"
                               class="w-full px-3 py-2 border rounded-lg">
                    </div>
                <?php endif; ?>

                <div class="flex gap-2">
                    <button type="submit"
                            class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg">
                        Apply
                    </button>

                    <a href="financial_reports.php?<?= http_build_query(array_merge($_GET,['export'=>'csv'])); ?>"
                       class="px-4 py-2 bg-green-600 hover:bg-green-700 text-white rounded-lg">
                       CSV
                    </a>

                    <a href="financial_reports.php?<?= http_build_query(array_merge($_GET,['export'=>'pdf'])); ?>"
                       class="px-4 py-2 bg-red-600 hover:bg-red-700 text-white rounded-lg">
                       PDF
                    </a>
                </div>

            </form>
        </div>

        <!-- Summary Card -->
        <div class="bg-white rounded-xl shadow p-6 mb-8">
            <h2 class="text-lg font-semibold text-slate-700 mb-4">
                Summary (<?= htmlspecialchars($s); ?> to <?= htmlspecialchars($e); ?>)
            </h2>

            <div class="grid md:grid-cols-3 gap-4 text-center">
                <div class="p-4 bg-slate-100 rounded-lg">
                    <p class="text-sm text-slate-500">Total Sales</p>
                    <p class="text-xl font-bold text-green-600">
                        <?= number_format($totalSales,2); ?>
                    </p>
                </div>

                <div class="p-4 bg-slate-100 rounded-lg">
                    <p class="text-sm text-slate-500">Total Expenses</p>
                    <p class="text-xl font-bold text-red-600">
                        <?= number_format($totalExpenses,2); ?>
                    </p>
                </div>

                <div class="p-4 bg-slate-100 rounded-lg">
                    <p class="text-sm text-slate-500">Net Profit</p>
                    <p class="text-xl font-bold text-blue-600">
                        <?= number_format($totalNet,2); ?>
                    </p>
                </div>
            </div>
        </div>

        <!-- Table Card -->
        <div class="bg-white rounded-xl shadow p-6 overflow-x-auto">

            <table class="w-full border-collapse">
                <thead>
                    <tr class="bg-slate-100 text-left">
                        <th class="p-3">Date</th>
                        <th class="p-3 text-right">Sales</th>
                        <th class="p-3 text-right">Expenses</th>
                        <th class="p-3 text-right">Net</th>
                    </tr>
                </thead>

                <tbody>
                <?php foreach ($days as $date => $vals): ?>
                    <tr class="border-t">
                        <td class="p-3"><?= htmlspecialchars($date); ?></td>
                        <td class="p-3 text-right"><?= number_format($vals['sales'],2); ?></td>
                        <td class="p-3 text-right"><?= number_format($vals['expenses'],2); ?></td>
                        <td class="p-3 text-right">
                            <?= number_format($vals['sales'] - $vals['expenses'],2); ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>

        </div>

    </main>
</div>

</body>
</html>