<?php
session_start();

// Preserve any login error set by authentication logic elsewhere
$login_error = $_SESSION['login_error'] ?? null;
unset($_SESSION['login_error']);

// preserve old username between redirects
$old = $_SESSION['login_old'] ?? [];
unset($_SESSION['login_old']);

// Database connection
require_once __DIR__ . '/../app/config/database.php';
$db = new Database();
$conn = $db->connect();

// LOGIN POST handling
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $_SESSION['login_error'] = 'Please provide both username and password.';
        $_SESSION['login_old'] = ['username' => $username];
        header('Location: login.php');
        exit;
    }

    try {
        $stmt = $conn->prepare("
            SELECT u.user_id, u.password_hash, u.status, u.verification_status, r.role_name, r.role_id
            FROM users u
            LEFT JOIN roles r ON u.role_id = r.role_id
            WHERE u.username = ?
            LIMIT 1
        ");
        $stmt->execute([$username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user) {
            $_SESSION['login_error'] = 'Invalid username or password.';
            $_SESSION['login_old'] = ['username' => $username];
            header('Location: login.php');
            exit;
        }

        if (isset($user['status']) && $user['status'] !== 'ACTIVE') {
            $_SESSION['login_error'] = 'Account is not active. Contact administrator.';
            $_SESSION['login_old'] = ['username' => $username];
            header('Location: login.php');
            exit;
        }

        if (($user['verification_status'] ?? 'PENDING') !== 'APPROVED') {
            $_SESSION['login_error'] = 'Your account is pending manager verification.';
            $_SESSION['login_old'] = ['username' => $username];
            header('Location: login.php');
            exit;
        }

        if (!password_verify($password, $user['password_hash'])) {
            $_SESSION['login_error'] = 'Invalid username or password.';
            $_SESSION['login_old'] = ['username' => $username];
            header('Location: login.php');
            exit;
        }

        // Successful login: set session and redirect based on role
        $_SESSION['user_id'] = (int)$user['user_id'];
        $_SESSION['username'] = $username;
        $_SESSION['role'] = $user['role_name'] ?? 'USER';
        $_SESSION['role_id'] = (int)($user['role_id'] ?? 0);
        $_SESSION['verification_status'] = $user['verification_status'];

        // Simple role -> dashboard mapping
        switch (strtoupper($_SESSION['role'])) {
            case 'ADMIN':
                $redirect = 'admin_dashboard.php';
                break;
            case 'MANAGER':
                $redirect = 'manager_dashboard.php';
                break;
            case 'CASHIER':
                $redirect = 'cashier_dashboard.php';
                break;
            case 'INVENTORY':
                $redirect = 'inventory_dashboard.php';
                break;
            case 'ACCOUNTANT':
                $redirect = 'accountant_dashboard.php';
                break;
            default:
                $redirect = 'dashboard.php';
        }

        header("Location: {$redirect}");
        exit;

    } catch (PDOException $e) {
        // log error server-side if desired
        $_SESSION['login_error'] = 'An unexpected error occurred. Please try again.';
        $_SESSION['login_old'] = ['username' => $username];
        header('Location: login.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Login — SMMS</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-gradient-to-br from-slate-100 to-white min-h-screen flex items-center justify-center">

<div class="bg-white shadow-2xl rounded-2xl p-10 w-full max-w-md">

    <!-- Logo -->
    <div class="text-center mb-6">
        <h1 class="text-3xl font-bold text-blue-600">
            AMAZING
        </h1>
        <p class="text-slate-500 text-sm mt-2">
            Sales & Inventory System
        </p>
    </div>

    <!-- Error Message -->
    <?php if ($login_error): ?>
        <div class="mb-4 p-3 bg-red-100 text-red-700 rounded-lg text-sm">
            <?= htmlspecialchars($login_error) ?>
        </div>

        <p class="mb-4 text-xs text-slate-600">
            Forgot your password?
            <a href="reset_password.php?username=<?= urlencode($old['username'] ?? '') ?>"
               class="text-blue-600 hover:underline">
                Reset using one-time PIN
            </a>
        </p>
    <?php endif; ?>

    <!-- Login Form -->
    <form method="post" class="space-y-4">

        <div>
            <label class="block text-sm text-slate-600 mb-1">
                Username
            </label>
            <input type="text"
                   name="username"
                   required
                   autocomplete="username"
                   value="<?= htmlspecialchars($old['username'] ?? '') ?>"
                   class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500 focus:outline-none">
        </div>

        <div>
            <label class="block text-sm text-slate-600 mb-1">
                Password
            </label>
            <input type="password"
                   name="password"
                   required
                   autocomplete="current-password"
                   class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500 focus:outline-none">
        </div>

        <button type="submit"
                class="w-full py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg transition">
            Sign In
        </button>

    </form>

    <!-- Footer -->
    <div class="text-center mt-6 text-sm text-slate-500">
        Don’t have an account?
        <a href="signup.php" class="text-blue-600 hover:underline">
            Create account
        </a>
    </div>

</div>

</body>
</html>