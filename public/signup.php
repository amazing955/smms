<?php
session_start();

$flash = $_SESSION['signup_flash'] ?? null;
unset($_SESSION['signup_flash']);

$roles = [
    'ADMIN'     => 'Administrator',
    'MANAGER'   => 'Manager',
    'CASHIER'   => 'Cashier',
    'INVENTORY' => 'Inventory',
    'ACCOUNTANT'=> 'Accountant'
];

require_once __DIR__ . '/../app/config/database.php';
$db = new Database();
$conn = $db->connect();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // (Your existing logic remains unchanged)
}
$old = $_SESSION['signup_old'] ?? [];
unset($_SESSION['signup_old']);
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>Sign Up — SMMS</title>
<meta name="viewport" content="width=device-width,initial-scale=1">

<script src="https://cdn.tailwindcss.com"></script>
<script>
tailwind.config = {
    theme: {
        extend: {
            colors: { primary: '#2b7cff' }
        }
    }
}
</script>

<style>
body {
    background: #f8fafc;
}

.container-center {
    display: flex;
    justify-content: center;
    align-items: center;
    min-height: 100vh;
    padding: 20px;
}

.card {
    display: flex;
    width: 100%;
    max-width: 900px;
    background: #ffffff;
    border-radius: 16px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.05);
    overflow: hidden;
}

.left {
    flex: 1;
    padding: 40px;
}

.right {
    flex: 1;
    background: linear-gradient(135deg, #2b7cff, #1e5fbf);
    color: #fff;
    display: flex;
    flex-direction: column;
    justify-content: center;
    align-items: center;
    padding: 40px;
    text-align: center;
}

.logo, .hero {
    font-size: 28px;
    font-weight: 700;
}

h1 {
    margin: 10px 0;
    font-weight: 700;
}

.lead {
    font-size: 14px;
    color: #6b7280;
    margin-bottom: 20px;
}

.input, .form-control, .form-select {
    width: 100%;
    padding: 10px;
    border-radius: 8px;
    border: 1px solid #e5e7eb;
    margin-top: 6px;
}

.flash {
    padding: 12px;
    border-radius: 8px;
    margin-bottom: 15px;
}

.flash.error {
    background: #fee2e2;
    color: #991b1b;
}

.flash.success {
    background: #d1fae5;
    color: #065f46;
}

.actions {
    margin-top: 15px;
    display: flex;
    gap: 10px;
}

.btn {
    padding: 8px 14px;
    border-radius: 8px;
    text-decoration: none;
    font-size: 14px;
}

.btn.primary {
    background: #2b7cff;
    color: #fff;
}

.btn.primary:hover {
    background: #1e5fbf;
}

.btn.ghost {
    background: #e5e7eb;
    color: #111827;
}

.btn.ghost:hover {
    background: #d1d5db;
}
</style>
</head>

<body>

<div class="container-center">

<div class="card">

    <div class="left">

        <div class="logo">SMMS</div>
        <h1>Create an account</h1>
        <p class="lead">
            Choose a role and create credentials.
            Accounts may require approval.
        </p>

        <?php if ($flash): ?>
            <div class="flash <?= isset($flash['error']) ? 'error' : 'success' ?>">
                <?= htmlspecialchars($flash['error'] ?? $flash['success']) ?>
            </div>
        <?php endif; ?>

        <form method="post" class="form" novalidate>

            <label>Username</label>
            <input name="username" type="text" class="input"
                   value="<?= htmlspecialchars($old['username'] ?? '') ?>" required>

            <label>Password</label>
            <input name="password" type="password" class="input" required>

            <label>Confirm Password</label>
            <input name="password_confirm" type="password" class="input" required>

            <label>Role</label>
            <select name="role" class="input" required>
                <option value="">Select role</option>
                <?php foreach ($roles as $key => $label): ?>
                    <option value="<?= htmlspecialchars($key) ?>"
                        <?= (isset($old['role']) && $old['role'] === $key) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($label) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <div class="actions">
                <button type="submit" class="btn primary">Create Account</button>
                <a href="login.php" class="btn ghost">Back to Login</a>
            </div>

        </form>

    </div>

    <div class="right">
        <div class="hero">SMMS</div>
        <p style="margin-top:10px;font-size:13px;">
            Secure • Role-Based • Professional System
        </p>
    </div>

</div>

</div>

</body>
</html>