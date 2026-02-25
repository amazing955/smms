<?php
require_once __DIR__ . "/../app/config/auth.php";
requireLogin();
requireRole('ACCOUNTANT');

require_once __DIR__ . "/../app/config/database.php";
$db = new Database();
$conn = $db->connect();

$error = null;
$success = null;

// Handle new expense submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_expense') {
    $amount = (float)($_POST['amount'] ?? 0);
    $category = trim($_POST['category'] ?? '');
    $note = trim($_POST['note'] ?? '');
    $date = $_POST['expense_date'] ?? date('Y-m-d');

    if ($amount <= 0) {
        $error = 'Amount must be greater than zero.';
    } else {
        $ins = $conn->prepare("INSERT INTO expenses (amount, category, note, expense_date, created_by) VALUES (?, ?, ?, ?, ?)");
        $ins->execute([$amount, $category, $note, $date, $_SESSION['user_id']]);
        $success = 'Expense recorded.';
    }
}

// Fetch recent expenses
$stmt = $conn->prepare("SELECT e.*, u.username FROM expenses e LEFT JOIN users u ON e.created_by = u.user_id ORDER BY e.expense_date DESC, e.created_at DESC LIMIT 200");
$stmt->execute();
$expenses = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Finances</title>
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

            <a href="financial_reports.php"
               class="block px-4 py-2 rounded hover:bg-slate-800 transition">
               Financial Reports
            </a>

            <a href="manage_finances.php"
               class="block px-4 py-2 rounded bg-blue-600 text-white">
               Manage Finances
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
                Manage Finances
            </h1>
            <p class="text-slate-500">
                Record and track expenses.
            </p>
        </div>

        <!-- Alerts -->
        <?php if ($error): ?>
            <div class="mb-4 p-4 bg-red-100 text-red-700 rounded-lg">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="mb-4 p-4 bg-green-100 text-green-700 rounded-lg">
                <?= htmlspecialchars($success) ?>
            </div>
        <?php endif; ?>

        <div class="grid lg:grid-cols-3 gap-8">

            <!-- Add Expense Form -->
            <div class="bg-white p-6 rounded-xl shadow">

                <h2 class="text-lg font-semibold mb-4">
                    Add Expense
                </h2>

                <form method="post" class="space-y-4">
                    <input type="hidden" name="action" value="add_expense">

                    <div>
                        <label class="text-sm text-slate-600">Amount</label>
                        <input type="number" step="0.01" name="amount"
                               required
                               class="w-full px-3 py-2 border rounded-lg">
                    </div>

                    <div>
                        <label class="text-sm text-slate-600">Category</label>
                        <input type="text" name="category"
                               class="w-full px-3 py-2 border rounded-lg">
                    </div>

                    <div>
                        <label class="text-sm text-slate-600">Date</label>
                        <input type="date" name="expense_date"
                               value="<?= date('Y-m-d'); ?>"
                               class="w-full px-3 py-2 border rounded-lg">
                    </div>

                    <div>
                        <label class="text-sm text-slate-600">Note</label>
                        <textarea name="note"
                                  class="w-full px-3 py-2 border rounded-lg"></textarea>
                    </div>

                    <button type="submit"
                            class="w-full py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg">
                        Add Expense
                    </button>

                </form>

            </div>

            <!-- Expenses Table -->
            <div class="lg:col-span-2 bg-white p-6 rounded-xl shadow">

                <h2 class="text-lg font-semibold mb-4">
                    Recent Expenses
                </h2>

                <div class="overflow-x-auto">
                    <table class="w-full border-collapse">
                        <thead>
                            <tr class="bg-slate-100 text-left">
                                <th class="p-3">Date</th>
                                <th class="p-3 text-right">Amount</th>
                                <th class="p-3">Category</th>
                                <th class="p-3">Note</th>
                                <th class="p-3">By</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($expenses as $e): ?>
                            <tr class="border-t">
                                <td class="p-3">
                                    <?= htmlspecialchars($e['expense_date']); ?>
                                </td>
                                <td class="p-3 text-right text-red-600 font-semibold">
                                    <?= number_format($e['amount'],2); ?>
                                </td>
                                <td class="p-3">
                                    <?= htmlspecialchars($e['category']); ?>
                                </td>
                                <td class="p-3">
                                    <?= htmlspecialchars($e['note']); ?>
                                </td>
                                <td class="p-3">
                                    <?= htmlspecialchars($e['username'] ?? '-'); ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

            </div>

        </div>

    </main>
</div>

</body>
</html>