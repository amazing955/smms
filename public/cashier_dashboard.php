<?php 
require_once __DIR__ . "/../app/config/auth.php";

requireLogin();
requireRole('CASHIER');
?>
<?php
require_once __DIR__ . "/../app/config/database.php";

$db = new Database();
$conn = $db->connect();

$today_start = date('Y-m-d 00:00:00');
$today_end = date('Y-m-d 23:59:59');

try {
    $stmt = $conn->prepare("SELECT COUNT(*) AS cnt, COALESCE(SUM(total_amount),0) AS total, COALESCE(SUM(tax_amount),0) AS tax FROM sale WHERE sale_date BETWEEN ? AND ?");
    $stmt->execute([$today_start, $today_end]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    $transactions = (int)($row['cnt'] ?? 0);
    $deposits_today = (float)($row['total'] ?? 0);
    $tax_today = (float)($row['tax'] ?? 0);
} catch (Exception $e) {
    $transactions = 0;
    $deposits_today = 0.0;
    $tax_today = 0.0;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Cashier Dashboard</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-slate-100 font-sans">

<div class="flex min-h-screen">

    <!-- Sidebar -->
    <aside class="w-64 bg-slate-900 text-white flex flex-col">
        <div class="p-6 text-xl font-bold border-b border-slate-700">
            Cashier Panel
        </div>

        <div class="p-4 text-sm text-slate-400">
            Hello, <?php echo htmlspecialchars($_SESSION['username']); ?>
        </div>

        <nav class="flex-1 px-4 space-y-2">
            <a href="view_customers.php"
               class="block px-4 py-2 rounded hover:bg-slate-800 transition">
               View Customers
            </a>

            <a href="pos.php"
               class="block px-4 py-2 rounded bg-blue-600 text-white">
               Open POS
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
                Welcome Cashier
            </h1>
            <p class="text-slate-500">
                Process deposits, withdrawals and manage customer accounts.
            </p>
        </div>

        <!-- POS Button -->
        <div class="mb-8">
            <a href="pos.php"
               class="inline-block px-6 py-3 bg-blue-600 hover:bg-blue-700 text-white rounded-lg shadow">
               Open POS System
            </a>
        </div>

        <!-- Stats Cards -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">

            <!-- Deposits -->
            <div class="bg-white rounded-xl shadow p-6">
                <p class="text-sm text-slate-500">Deposits Today</p>
                <h3 class="text-2xl font-bold text-slate-800 mt-2">
                    <?php echo number_format($deposits_today, 2); ?>
                </h3>
            </div>

            <!-- Tax -->
            <div class="bg-white rounded-xl shadow p-6">
                <p class="text-sm text-slate-500">Tax Today</p>
                <h3 class="text-2xl font-bold text-slate-800 mt-2">
                    <?php echo number_format($tax_today, 2); ?>
                </h3>
            </div>

            <!-- Transactions -->
            <div class="bg-white rounded-xl shadow p-6">
                <p class="text-sm text-slate-500">Transactions Processed</p>
                <h3 class="text-2xl font-bold text-slate-800 mt-2">
                    <?php echo $transactions; ?>
                </h3>
            </div>

        </div>

    </main>

</div>

</body>
</html>