<?php 
require_once __DIR__ . "/../app/config/database.php";
require_once __DIR__ . "/../app/config/auth.php";

$db = new Database();
$conn = $db->connect();

$message = null;
$error = null;
$prefillUsername = trim($_GET['username'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $otp = trim($_POST['otp'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm'] ?? '';

    if ($username === '' || $otp === '' || $password === '' || $confirm === '') {
        $error = 'All fields are required.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } else {

        $u = $conn->prepare("SELECT user_id FROM users WHERE username = ?");
        $u->execute([$username]);
        $user = $u->fetch(PDO::FETCH_ASSOC);

        if (!$user) {
            $error = 'User not found.';
        } else {

            $pr = $conn->prepare("
                SELECT * FROM password_resets 
                WHERE user_id = ? AND otp = ? AND used = 0 
                AND expires_at >= NOW() 
                ORDER BY created_at DESC LIMIT 1
            ");
            $pr->execute([$user['user_id'], $otp]);
            $row = $pr->fetch(PDO::FETCH_ASSOC);

            if (!$row) {
                $error = 'Invalid or expired PIN.';
            } else {

                $hash = password_hash($password, PASSWORD_DEFAULT);
                $up = $conn->prepare("UPDATE users SET password_hash = ? WHERE user_id = ?");
                $up->execute([$hash, $user['user_id']]);

                $mark = $conn->prepare("UPDATE password_resets SET used = 1 WHERE reset_id = ?");
                $mark->execute([$row['reset_id']]);

                $message = 'Password updated successfully. You may now log in.';
            }
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Reset Password — SMMS</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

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
            background: linear-gradient(to right, #f8fafc, #e2e8f0);
        }

        .auth-card {
            background: #ffffff;
            padding: 30px;
            border-radius: 18px;
            box-shadow: 0 15px 40px rgba(0,0,0,0.08);
            max-width: 480px;
            margin: 60px auto;
        }

        .input {
            width: 100%;
            padding: 12px;
            border-radius: 12px;
            border: 1px solid #e5e7eb;
            margin-top: 6px;
            margin-bottom: 14px;
        }

        .input:focus {
            outline: none;
            border-color: #2b7cff;
            box-shadow: 0 0 0 3px rgba(43,124,255,0.1);
        }

        .btn-primary {
            background: #2b7cff;
            color: #fff;
            padding: 12px;
            border-radius: 12px;
            font-weight: 600;
            width: 100%;
            border: none;
            cursor: pointer;
        }

        .btn-primary:hover {
            background: #1e5fbf;
        }

        .alert {
            padding: 12px;
            border-radius: 12px;
            margin-bottom: 15px;
            font-weight: 600;
        }

        .alert-success {
            background: #dcfce7;
            color: #166534;
        }

        .alert-error {
            background: #fee2e2;
            color: #991b1b;
        }

        h2 {
            text-align: center;
            margin-bottom: 20px;
            font-weight: 700;
        }
    </style>
</head>

<body>

<div class="auth-card">

    <h2>Reset Password</h2>

    <?php if ($message): ?>
        <div class="alert alert-success">
            <?= htmlspecialchars($message) ?>
        </div>
        <a href="login.php" class="btn-primary" style="display:block;text-align:center;text-decoration:none;">
            Go to Login
        </a>

    <?php else: ?>

        <?php if ($error): ?>
            <div class="alert alert-error">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="post">

            <label>Username</label>
            <input type="text" name="username" class="input" required
                   value="<?= htmlspecialchars($_POST['username'] ?? $prefillUsername) ?>">

            <label>One-time PIN</label>
            <input type="text" name="otp" class="input" required>

            <label>New Password</label>
            <input type="password" name="password" class="input" required>

            <label>Confirm Password</label>
            <input type="password" name="confirm" class="input" required>

            <button type="submit" class="btn-primary">
                Reset Password
            </button>

        </form>

    <?php endif; ?>

</div>

</body>
</html>