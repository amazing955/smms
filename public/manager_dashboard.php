<?php 
require_once __DIR__ . "/../app/config/auth.php";

requireLogin();
requireRole('MANAGER');

// === new: DB connection and stats ===
require_once __DIR__ . "/../app/config/database.php";
$db = new Database();
$conn = $db->connect();

$teamsManaged = 0;
$pendingApprovals = 0;
$reportsGenerated = 0;

try {
    // teams managed by this manager (uses session user_id)
    if (isset($_SESSION['user_id'])) {
        $stmt = $conn->prepare("SELECT COUNT(*) FROM teams WHERE manager_id = ?");
        $stmt->execute([ (int) $_SESSION['user_id'] ]);
        $teamsManaged = (int) $stmt->fetchColumn();

        // reports created by this manager
        $stmt = $conn->prepare("SELECT COUNT(*) FROM reports WHERE created_by = ?");
        $stmt->execute([ (int) $_SESSION['user_id'] ]);
        $reportsGenerated = (int) $stmt->fetchColumn();
    }

    // pending approvals (global)
    $stmt = $conn->prepare("SELECT COUNT(*) FROM approvals WHERE status = 'PENDING'");
    $stmt->execute();
    $pendingApprovals = (int) $stmt->fetchColumn();

} catch (PDOException $e) {
    // optional: log $e->getMessage();
    // leave counts at zero on error
}
// === end new code ===
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manager Dashboard</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-slate-100 font-sans">

<div class="flex min-h-screen">

    <!-- Sidebar -->
    <aside class="w-64 bg-slate-900 text-white flex flex-col">
        <div class="p-6 text-xl font-bold border-b border-slate-700">
            Manager Panel
        </div>

        <div class="px-4 py-4 text-sm text-slate-300">
            Hello, <?= htmlspecialchars($_SESSION['username'] ?? '') ?>
        </div>

        <nav class="flex-1 px-4 space-y-2">

            <a href="team_overview.php"
               class="block px-4 py-2 rounded hover:bg-slate-800 transition">
               Team Overview
            </a>

            <a href="manage_employees.php"
               class="block px-4 py-2 rounded hover:bg-slate-800 transition">
               Manage Employees
            </a>

            <a href="manage_suppliers.php"
               class="block px-4 py-2 rounded hover:bg-slate-800 transition">
               Manage Suppliers
            </a>

            <a href="approve_users.php"
               class="block px-4 py-2 rounded hover:bg-slate-800 transition">
               Approve Users
            </a>

            <a href="approve_requests.php"
               class="block px-4 py-2 rounded hover:bg-slate-800 transition">
               Approve Requests
            </a>

            <a href="reports.php"
               class="block px-4 py-2 rounded hover:bg-slate-800 transition">
               Reports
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
                Welcome Manager
            </h1>
            <p class="text-slate-500">
                Manage teams, approvals, and monitor reports.
            </p>
        </div>

        <!-- Stats Cards -->
        <div class="grid md:grid-cols-3 gap-6">

            <!-- Teams -->
            <div class="bg-white p-6 rounded-xl shadow">
                <h2 class="text-3xl font-bold text-blue-600">
                    <?= (int)$teamsManaged ?>
                </h2>
                <p class="text-slate-600 mt-2">
                    Teams Managed
                </p>
            </div>

            <!-- Approvals -->
            <div class="bg-white p-6 rounded-xl shadow">
                <h2 class="text-3xl font-bold text-yellow-500">
                    <?= (int)$pendingApprovals ?>
                </h2>
                <p class="text-slate-600 mt-2">
                    Pending Approvals
                </p>
            </div>

            <!-- Reports -->
            <div class="bg-white p-6 rounded-xl shadow">
                <h2 class="text-3xl font-bold text-green-600">
                    <?= (int)$reportsGenerated ?>
                </h2>
                <p class="text-slate-600 mt-2">
                    Reports Generated
                </p>
            </div>

        </div>

    </main>
</div>

</body>
</html>