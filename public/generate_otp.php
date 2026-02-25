<?php
require_once __DIR__ . "/../app/config/auth.php";
requireLogin();
requireRole('ADMIN');

require_once __DIR__ . "/../app/config/database.php";
$db = new Database();
$conn = $db->connect();

$user_id = (int)($_GET['user_id'] ?? 0);
$otp = null;

if ($user_id) {
    // verify user exists
    $stmt = $conn->prepare("SELECT user_id, username FROM users WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user) {
        // generate 6-digit OTP
        $otp = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $expires = date('Y-m-d H:i:s', strtotime('+15 minutes'));

        $ins = $conn->prepare("INSERT INTO password_resets (user_id, otp, created_by, expires_at) VALUES (?, ?, ?, ?)");
        $ins->execute([$user_id, $otp, $_SESSION['user_id'] ?? null, $expires]);
    } else {
        $error = 'User not found.';
    }
} else {
    $error = 'No user specified.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Generate OTP</title>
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

            <a href="manage_users.php"
               class="block px-4 py-2 rounded bg-blue-600 text-white">
               Manage Users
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
                Generate One-Time PIN
            </h1>
            <p class="text-slate-500">
                Create a temporary password reset code.
            </p>
        </div>

        <!-- Card -->
        <div class="bg-white rounded-xl shadow p-6 max-w-xl">

            <?php if (!empty($error)): ?>

                <div class="p-4 bg-red-100 text-red-700 rounded-lg">
                    <?= htmlspecialchars($error); ?>
                </div>

            <?php else: ?>

                <div class="mb-4 p-4 bg-green-100 text-green-700 rounded-lg">
                    OTP generated successfully.
                </div>

                <p class="text-slate-600 mb-2">
                    Give this PIN to the user (expires in 15 minutes):
                </p>

                <div class="text-3xl font-bold text-blue-600 mb-4">
                    <?= htmlspecialchars($otp); ?>
                </div>

                <p class="text-slate-700 mb-6">
                    User:
                    <strong><?= htmlspecialchars($user['username']); ?></strong>
                </p>

                <a href="manage_users.php"
                   class="px-5 py-2 bg-slate-200 hover:bg-slate-300 text-slate-800 rounded-lg">
                   Back to Users
                </a>

            <?php endif; ?>

        </div>

    </main>
</div>

</body>
</html>