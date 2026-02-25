<?php
require_once __DIR__ . "/../app/config/auth.php";
requireLogin();
requireRole('ADMIN');

require_once __DIR__ . "/../app/config/database.php";
$db = new Database();
$conn = $db->connect();

$flash = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['role_name'])) {
    $name = trim($_POST['role_name']);
    if ($name === '') {
        $flash = ['error' => 'Role name required.'];
    } else {
        try {
            $stmt = $conn->prepare("INSERT INTO roles (role_name) VALUES (?)");
            $stmt->execute([$name]);
            $flash = ['success' => 'Role created.'];
        } catch (PDOException $e) {
            $flash = ['error' => 'Unable to create role (maybe it exists).'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Create Role</title>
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
                Create Role
            </h1>
            <p class="text-slate-500">
                Add a new system role.
            </p>
        </div>

        <!-- Flash Message -->
        <?php if ($flash): ?>
            <?php if (isset($flash['error'])): ?>
                <div class="mb-6 p-4 bg-red-100 text-red-700 rounded-lg">
                    <?= htmlspecialchars($flash['error']) ?>
                </div>
            <?php else: ?>
                <div class="mb-6 p-4 bg-green-100 text-green-700 rounded-lg">
                    <?= htmlspecialchars($flash['success']) ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <!-- Form Card -->
        <div class="bg-white rounded-xl shadow p-6 max-w-lg">

            <form method="post" class="space-y-4">

                <div>
                    <label class="block text-sm text-slate-600 mb-1">
                        Role Name
                    </label>
                    <input name="role_name"
                           required
                           class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500 focus:outline-none">
                </div>

                <div class="flex gap-3">
                    <button type="submit"
                            class="px-5 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg">
                        Create Role
                    </button>

                    <a href="manage_roles.php"
                       class="px-5 py-2 bg-slate-200 hover:bg-slate-300 text-slate-800 rounded-lg">
                       Back
                    </a>
                </div>

            </form>

        </div>

    </main>

</div>

</body>
</html>