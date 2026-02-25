<?php
require_once __DIR__ . "/../app/config/auth.php";
requireLogin();
requireRole('ADMIN');

require_once __DIR__ . "/../app/config/database.php";
$db = new Database();
$conn = $db->connect();

// handle status toggle
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_status']) && isset($_POST['user_id'])) {
    $uid = (int)$_POST['user_id'];
    $stmt = $conn->prepare("SELECT status FROM users WHERE user_id = ?");
    $stmt->execute([$uid]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($row) {
        $new = ($row['status'] === 'ACTIVE') ? 'BLOCKED' : 'ACTIVE';
        $upd = $conn->prepare("UPDATE users SET status = ? WHERE user_id = ?");
        $upd->execute([$new, $uid]);
    }
    header("Location: manage_users.php");
    exit;
}

// fetch users
$stmt = $conn->query("
    SELECT u.user_id, u.username, u.status, r.role_name
    FROM users u
    LEFT JOIN roles r ON u.role_id = r.role_id
    ORDER BY u.created_at DESC
");
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

// handle view user details
$viewUser = null;
if (isset($_GET['view'])) {
    $vid = (int)$_GET['view'];
    $vstmt = $conn->prepare("SELECT u.*, r.role_name FROM users u LEFT JOIN roles r ON u.role_id = r.role_id WHERE u.user_id = ?");
    $vstmt->execute([$vid]);
    $viewUser = $vstmt->fetch(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Users — Admin</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: '#7c3aed'
                    }
                }
            }
        }
    </script>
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

            <a href="manage_users.php"
               class="block px-4 py-2 rounded bg-blue-600 text-white">
               Manage Users
            </a>

            <a href="manage_roles.php"
               class="block px-4 py-2 rounded hover:bg-slate-800 transition">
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
                User Management
            </h1>
            <p class="text-slate-500">
                View, activate, block, and manage users.
            </p>
        </div>

        <!-- View User Card -->
        <?php if ($viewUser): ?>
            <div class="bg-white p-6 rounded-xl shadow mb-6">

                <h2 class="text-lg font-semibold mb-4">
                    User Details
                </h2>

                <div class="space-y-2 text-sm">
                    <p><strong>Username:</strong> <?= htmlspecialchars($viewUser['username']) ?></p>
                    <p><strong>Role:</strong> <?= htmlspecialchars($viewUser['role_name'] ?? '-') ?></p>
                    <p><strong>Status:</strong> <?= htmlspecialchars($viewUser['status']) ?></p>
                    <p><strong>Verification:</strong> <?= htmlspecialchars($viewUser['verification_status'] ?? '-') ?></p>
                    <p><strong>Created:</strong> <?= htmlspecialchars($viewUser['created_at'] ?? '-') ?></p>
                </div>

                <div class="mt-4">
                    <a href="manage_users.php"
                       class="px-4 py-2 bg-slate-200 hover:bg-slate-300 rounded-lg text-sm">
                       Close
                    </a>
                </div>

            </div>
        <?php endif; ?>

        <!-- Users Table -->
        <div class="bg-white p-6 rounded-xl shadow">

            <div class="overflow-x-auto">
                <table class="w-full border-collapse">
                    <thead>
                        <tr class="bg-slate-100 text-left">
                            <th class="p-3">Username</th>
                            <th class="p-3">Role</th>
                            <th class="p-3">Status</th>
                            <th class="p-3 text-center">Actions</th>
                        </tr>
                    </thead>

                    <tbody>
                    <?php foreach ($users as $u): ?>
                        <tr class="border-t hover:bg-slate-50 transition">

                            <td class="p-3 font-medium">
                                <?= htmlspecialchars($u['username']) ?>
                            </td>

                            <td class="p-3">
                                <?= htmlspecialchars($u['role_name'] ?? '-') ?>
                            </td>

                            <td class="p-3">
                                <span class="px-2 py-1 text-xs rounded
                                    <?= $u['status'] === 'ACTIVE'
                                        ? 'bg-green-100 text-green-700'
                                        : 'bg-red-100 text-red-700' ?>">
                                    <?= htmlspecialchars($u['status']) ?>
                                </span>
                            </td>

                            <td class="p-3 text-center space-x-2">

                                <!-- Toggle Status -->
                                <form method="post" class="inline">
                                    <input type="hidden" name="user_id"
                                           value="<?= (int)$u['user_id'] ?>">
                                    <button name="toggle_status"
                                            type="submit"
                                            class="px-3 py-1 bg-yellow-500 hover:bg-yellow-600 text-white rounded-lg text-sm">
                                        <?= $u['status'] === 'ACTIVE' ? 'Block' : 'Activate' ?>
                                    </button>
                                </form>

                                <!-- Generate OTP -->
                                <a href="generate_otp.php?user_id=<?= (int)$u['user_id'] ?>"
                                   class="px-3 py-1 bg-purple-600 hover:bg-purple-700 text-white rounded-lg text-sm">
                                    OTP
                                </a>

                                <!-- View -->
                                <a href="manage_users.php?view=<?= (int)$u['user_id'] ?>"
                                   class="px-3 py-1 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm">
                                    View
                                </a>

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