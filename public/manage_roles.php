<?php
require_once __DIR__ . "/../app/config/auth.php";
requireLogin();
requireRole('ADMIN');

require_once __DIR__ . "/../app/config/database.php";
$db = new Database();
$conn = $db->connect();

// fetch roles
$stmt = $conn->query("SELECT role_id, role_name FROM roles ORDER BY role_name");
$roles = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Roles — Admin</title>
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

            <a href="manage_roles.php"
               class="block px-4 py-2 rounded bg-blue-600 text-white">
               Manage Roles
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
                Roles Management
            </h1>
            <p class="text-slate-500">
                View existing system roles.
            </p>
        </div>

        <!-- Create Role Button -->
        <div class="mb-6">
            <a href="create_role.php"
               class="px-5 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg shadow">
               + Create Role
            </a>
        </div>

        <!-- Roles Table Card -->
        <div class="bg-white rounded-xl shadow p-6">

            <div class="overflow-x-auto">
                <table class="w-full border-collapse">
                    <thead>
                        <tr class="bg-slate-100 text-left">
                            <th class="p-3">ID</th>
                            <th class="p-3">Role Name</th>
                        </tr>
                    </thead>

                    <tbody>
                    <?php foreach ($roles as $r): ?>
                        <tr class="border-t hover:bg-slate-50 transition">
                            <td class="p-3 font-medium">
                                <?= (int)$r['role_id'] ?>
                            </td>
                            <td class="p-3 text-slate-700">
                                <?= htmlspecialchars($r['role_name']) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>

                </table>
            </div>

        </div>

    </main>
</div>

</body>
</html>