<?php
require_once __DIR__ . "/../app/config/auth.php";

requireLogin();
requireRole('MANAGER');

require_once __DIR__ . "/../app/config/database.php";
$db = new Database();
$conn = $db->connect();

$successMsg = $_SESSION['approval_success'] ?? null;
$errorMsg = $_SESSION['approval_error'] ?? null;
unset($_SESSION['approval_success'], $_SESSION['approval_error']);

// Handle approval/rejection
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['user_id'])) {
    $userId = (int)$_POST['user_id'];
    $action = $_POST['action'] ?? null; // 'approve' or 'reject'
    $managerId = (int)$_SESSION['user_id'];

    if ($action === 'approve' || $action === 'reject') {
        $status = ($action === 'approve') ? 'APPROVED' : 'REJECTED';
        
        try {
            $stmt = $conn->prepare("
                UPDATE users 
                SET verification_status = ?, verified_at = NOW(), verified_by = ?
                WHERE user_id = ?
            ");
            $stmt->execute([$status, $managerId, $userId]);
            
            $_SESSION['approval_success'] = "User has been {$status}.";
        } catch (PDOException $e) {
            $_SESSION['approval_error'] = 'Error updating user status.';
        }
        
        header('Location: approve_users.php');
        exit;
    }
}

// Fetch pending users
try {
    $stmt = $conn->prepare("
        SELECT u.user_id, u.username, u.verification_status, u.created_at, r.role_name
        FROM users u
        LEFT JOIN roles r ON u.role_id = r.role_id
        WHERE u.verification_status = 'PENDING'
        ORDER BY u.created_at ASC
    ");
    $stmt->execute();
    $pendingUsers = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $pendingUsers = [];
}

// Fetch approved users
try {
    $stmt = $conn->prepare("
        SELECT u.user_id, u.username, u.verification_status, u.verified_at, m.username as verified_by_name
        FROM users u
        LEFT JOIN users m ON u.verified_by = m.user_id
        WHERE u.verification_status IN ('APPROVED', 'REJECTED')
        ORDER BY u.verified_at DESC
        LIMIT 20
    ");
    $stmt->execute();
    $approvedUsers = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $approvedUsers = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Approve Users</title>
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

        <div class="p-4 text-sm text-slate-400">
            Hello, <?php echo htmlspecialchars($_SESSION['username']); ?>
        </div>

        <nav class="flex-1 px-4 space-y-2">
            <a href="manager_dashboard.php" 
               class="block px-4 py-2 rounded hover:bg-slate-800 transition">
               Dashboard
            </a>

            <a href="approve_users.php" 
               class="block px-4 py-2 rounded bg-blue-600 text-white">
               Approve Users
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
                User Verification
            </h1>
            <p class="text-slate-500">
                Review and approve or reject pending user registrations.
            </p>
        </div>

        <?php if ($successMsg): ?>
            <div class="mb-4 p-4 bg-green-100 text-green-800 rounded-lg">
                <?php echo htmlspecialchars($successMsg); ?>
            </div>
        <?php endif; ?>

        <?php if ($errorMsg): ?>
            <div class="mb-4 p-4 bg-red-100 text-red-800 rounded-lg">
                <?php echo htmlspecialchars($errorMsg); ?>
            </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">

            <!-- Pending Users Card -->
            <div class="bg-white rounded-xl shadow p-6">

                <h2 class="text-xl font-semibold mb-4">
                    Pending Approval
                </h2>

                <?php if (empty($pendingUsers)): ?>
                    <div class="text-center text-slate-400 py-10">
                        No pending users
                    </div>
                <?php else: ?>
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead>
                                <tr class="border-b">
                                    <th class="text-left py-3">Username</th>
                                    <th class="text-left py-3">Role</th>
                                    <th class="text-left py-3">Registered</th>
                                    <th class="text-left py-3">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($pendingUsers as $user): ?>
                                    <tr class="border-b hover:bg-slate-50">
                                        <td class="py-3">
                                            <?php echo htmlspecialchars($user['username']); ?>
                                        </td>
                                        <td class="py-3">
                                            <?php echo htmlspecialchars($user['role_name'] ?? '-'); ?>
                                        </td>
                                        <td class="py-3">
                                            <?php echo date('Y-m-d H:i', strtotime($user['created_at'])); ?>
                                        </td>
                                        <td class="py-3 flex gap-2">

                                            <form method="POST">
                                                <input type="hidden" name="user_id" value="<?php echo (int)$user['user_id']; ?>">
                                                <input type="hidden" name="action" value="approve">
                                                <button type="submit"
                                                    class="px-3 py-1 bg-green-600 hover:bg-green-700 text-white rounded text-xs">
                                                    Approve
                                                </button>
                                            </form>

                                            <form method="POST">
                                                <input type="hidden" name="user_id" value="<?php echo (int)$user['user_id']; ?>">
                                                <input type="hidden" name="action" value="reject">
                                                <button type="submit"
                                                    class="px-3 py-1 bg-red-600 hover:bg-red-700 text-white rounded text-xs">
                                                    Reject
                                                </button>
                                            </form>

                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Approval History Card -->
            <div class="bg-white rounded-xl shadow p-6">

                <h2 class="text-xl font-semibold mb-4">
                    Approval History
                </h2>

                <?php if (empty($approvedUsers)): ?>
                    <div class="text-center text-slate-400 py-10">
                        No history yet
                    </div>
                <?php else: ?>
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead>
                                <tr class="border-b">
                                    <th class="text-left py-3">Username</th>
                                    <th class="text-left py-3">Status</th>
                                    <th class="text-left py-3">Verified By</th>
                                    <th class="text-left py-3">Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($approvedUsers as $user): ?>
                                    <tr class="border-b hover:bg-slate-50">
                                        <td class="py-3">
                                            <?php echo htmlspecialchars($user['username']); ?>
                                        </td>

                                        <td class="py-3">
                                            <?php if ($user['verification_status'] === 'APPROVED'): ?>
                                                <span class="px-3 py-1 bg-green-100 text-green-700 rounded-full text-xs">
                                                    Approved
                                                </span>
                                            <?php else: ?>
                                                <span class="px-3 py-1 bg-red-100 text-red-700 rounded-full text-xs">
                                                    Rejected
                                                </span>
                                            <?php endif; ?>
                                        </td>

                                        <td class="py-3">
                                            <?php echo htmlspecialchars($user['verified_by_name'] ?? '-'); ?>
                                        </td>

                                        <td class="py-3">
                                            <?php echo date('Y-m-d H:i', strtotime($user['verified_at'])); ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>

            </div>

        </div>

    </main>

</div>

</body>
</html>