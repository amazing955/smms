<?php 
require_once __DIR__ . "/../app/config/auth.php";
requireLogin();
requireRole('ADMIN');

require_once __DIR__ . "/../app/config/database.php";
$db = new Database();
$conn = $db->connect();

// ensure settings table exists
$conn->exec("
    CREATE TABLE IF NOT EXISTS settings (
        s_key VARCHAR(100) PRIMARY KEY,
        s_value TEXT
    )
");

// helper
function get_setting($conn, $key, $default = null) {
    $stmt = $conn->prepare("SELECT s_value FROM settings WHERE s_key = ?");
    $stmt->execute([$key]);
    $r = $stmt->fetch(PDO::FETCH_ASSOC);
    return $r ? $r['s_value'] : $default;
}
function set_setting($conn, $key, $value) {
    $stmt = $conn->prepare("REPLACE INTO settings (s_key, s_value) VALUES (?, ?)");
    return $stmt->execute([$key, $value]);
}

$flash = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $vat_raw = trim($_POST['vat_rate'] ?? '');
    $footer  = trim($_POST['receipt_footer'] ?? '');

    if ($vat_raw === '') {
        $flash = ['error' => 'VAT rate is required.'];
    } else {

        $vat_val = (float)str_replace(',', '.', $vat_raw);

        if ($vat_val > 1.5) {
            $vat_val = $vat_val / 100;
        }

        if ($vat_val < 0 || $vat_val > 1) {
            $flash = ['error' => 'VAT must be between 0% and 100%.'];
        } else {

            if (set_setting($conn, 'VAT_RATE', (string)$vat_val) &&
                set_setting($conn, 'RECEIPT_FOOTER', $footer)) {

                $flash = ['success' => 'Settings saved successfully.'];
            } else {
                $flash = ['error' => 'Unable to save settings.'];
            }
        }
    }
}

$vat_rate = get_setting($conn, 'VAT_RATE', '0.18');
$receipt_footer = get_setting($conn, 'RECEIPT_FOOTER', 'Thank you for your purchase.');
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Settings — SMMS</title>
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

        header {
            background: #ffffff;
            padding: 16px 24px;
            font-weight: 700;
            border-bottom: 1px solid #e5e7eb;
        }

        .sidebar {
            background: #ffffff;
            padding: 20px;
            width: 220px;
            min-height: 100vh;
            border-right: 1px solid #e5e7eb;
        }

        .sidebar a {
            display: block;
            padding: 10px;
            border-radius: 8px;
            margin-bottom: 6px;
            text-decoration: none;
            color: #111827;
        }

        .sidebar a.active,
        .sidebar a:hover {
            background: #2b7cff;
            color: #fff;
        }

        .main-content {
            padding: 30px;
        }

        .input, textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            margin-bottom: 14px;
        }

        .flash {
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 15px;
        }

        .flash.success {
            background: #d1fae5;
            color: #065f46;
        }

        .flash.error {
            background: #fee2e2;
            color: #991b1b;
        }

        .btn {
            padding: 8px 14px;
            border-radius: 8px;
            text-decoration: none;
            display: inline-block;
            font-size: 13px;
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

<header>
    Admin — System Settings
</header>

<div style="display:flex;">

    <div class="sidebar">
        <a href="admin_dashboard.php">Dashboard</a>
        <a href="settings.php" class="active">Settings</a>
        <a href="logout.php" class="btn ghost">Logout</a>
    </div>

    <div class="main-content" style="flex:1;">

        <h2>System Settings</h2>

        <?php if ($flash): ?>
            <div class="flash <?= isset($flash['success']) ? 'success' : 'error' ?>">
                <?= htmlspecialchars($flash['success'] ?? $flash['error']) ?>
            </div>
        <?php endif; ?>

        <form method="post" style="max-width:600px;">

            <label>VAT Rate (e.g. 18 or 0.18)</label>
            <input type="text" name="vat_rate" class="input"
                   value="<?= htmlspecialchars((string)$vat_rate) ?>" required>

            <label>Receipt Footer Text</label>
            <textarea name="receipt_footer" rows="4"><?= htmlspecialchars($receipt_footer) ?></textarea>

            <div style="margin-top:10px; display:flex; gap:10px;">
                <button type="submit" class="btn primary">Save Settings</button>
                <a href="admin_dashboard.php" class="btn ghost">Back</a>
            </div>

        </form>

    </div>

</div>

</body>
</html>