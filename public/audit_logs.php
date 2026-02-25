<?php
require_once __DIR__ . "/../app/config/auth.php";
requireLogin();
requireRole('ADMIN');

require_once __DIR__ . "/../app/config/database.php";
$db = new Database();
$conn = $db->connect();

$logs = [];
try {
    $stmt = $conn->query("SELECT id, event, actor, created_at FROM audit_logs ORDER BY created_at DESC LIMIT 200");
    $logs = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // table might not exist — keep empty
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Audit Logs</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-slate-100 font-sans">

<div class="flex min-h-screen">

    <!-- Sidebar -->
    <aside class="w-64 bg-slate-900 text-white flex flex-col">
        <div class="p-6 text-xl font-bold border-b border-slate-700">
            Admin Panel
        </div>

        <nav class="flex-1 px-4 py-6 space-y-2">
            <a href="admin_dashboard.php"
               class="block px-4 py-2 rounded hover:bg-slate-800 transition">
               Dashboard
            </a>

            <a href="audit_logs.php"
               class="block px-4 py-2 rounded bg-blue-600 text-white">
               Audit Logs
            </a>
        </nav>
    </aside>

    <!-- Main Content -->
    <main class="flex-1 p-8">

        <div class="mb-8">
            <h1 class="text-3xl font-bold text-slate-800">
                Audit Logs
            </h1>
            <p class="text-slate-500">
                View the latest system activity records.
            </p>
        </div>

        <div class="bg-white rounded-xl shadow p-6">

            <?php if (empty($logs)): ?>
                <div class="text-center text-slate-400 py-12">
                    No audit logs available.
                </div>
            <?php else: ?>

                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead>
                            <tr class="border-b">
                                <th class="text-left py-3">When</th>
                                <th class="text-left py-3">Actor</th>
                                <th class="text-left py-3">Event</th>
                            </tr>
                        </thead>

                        <tbody>
                            <?php foreach ($logs as $l): ?>
                                <tr class="border-b hover:bg-slate-50">
                                    <td class="py-3 text-slate-600">
                                        <?= htmlspecialchars($l['created_at']) ?>
                                    </td>

                                    <td class="py-3 font-medium text-slate-800">
                                        <?= htmlspecialchars($l['actor']) ?>
                                    </td>

                                    <td class="py-3 text-slate-700">
                                        <?= htmlspecialchars($l['event']) ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

            <?php endif; ?>

        </div>

    </main>

</div>

</body>
</html>