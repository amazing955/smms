<?php 
require_once __DIR__ . "/../app/config/auth.php";
requireLogin();
requireRole('MANAGER');

require_once __DIR__ . "/../app/config/database.php";
$db = new Database();
$conn = $db->connect();

$flash = null;
$managerId = $_SESSION['user_id'] ?? null;

try {

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['title'], $_POST['content'])) {
        $title = trim($_POST['title']);
        $content = trim($_POST['content']);

        if ($title === '' || $content === '') {
            $flash = ['error' => 'Title and content are required.'];
        } else {
            $stmt = $conn->prepare("INSERT INTO reports (title, content, created_by, created_at) VALUES (?, ?, ?, NOW())");
            $stmt->execute([$title, $content, $managerId]);

            header("Location: reports.php");
            exit;
        }
    }

    $stmt = $conn->prepare("SELECT report_id, title, created_at FROM reports WHERE created_by = ? ORDER BY created_at DESC LIMIT 200");
    $stmt->execute([$managerId]);
    $reports = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    $reports = [];
    $flash = ['error' => 'Unable to access reports.'];
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Reports — SMMS</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="assets/css/style.css">

    <style>
        body {
            font-family: 'Inter', sans-serif;
            background: #f8fafc;
            color: #0f172a;
            margin: 0;
        }

        header {
            background: #0f172a;
            color: #fff;
            padding: 16px 24px;
            font-size: 20px;
            font-weight: bold;
        }

        .main-content {
            padding: 30px;
        }

        .form {
            background: #ffffff;
            padding: 25px;
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.05);
            margin-bottom: 25px;
            max-width: 720px;
        }

        .label {
            font-weight: 600;
            display: block;
            margin-top: 10px;
        }

        .input {
            width: 100%;
            padding: 12px;
            border-radius: 12px;
            border: 1px solid #e5e7eb;
            margin-top: 6px;
            margin-bottom: 12px;
            font-size: 14px;
        }

        .input:focus {
            outline: none;
            border-color: #2b7cff;
            box-shadow: 0 0 0 3px rgba(43,124,255,0.1);
        }

        .btn.primary {
            background: #2b7cff;
            color: #fff;
            padding: 10px 18px;
            border-radius: 12px;
            font-weight: 600;
            border: none;
            cursor: pointer;
        }

        .btn.primary:hover {
            background: #1e5fbf;
        }

        .flash {
            padding: 12px;
            border-radius: 12px;
            margin-bottom: 15px;
            font-weight: 600;
        }

        .flash.success {
            background: #dcfce7;
            color: #166534;
        }

        .flash.error {
            background: #fee2e2;
            color: #991b1b;
        }

        .pos-table {
            width: 100%;
            border-collapse: collapse;
            background: #fff;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0,0,0,0.05);
        }

        .pos-table th {
            background: #f1f5f9;
            padding: 12px;
            text-align: left;
            font-weight: 600;
        }

        .pos-table td {
            padding: 12px;
            border-top: 1px solid #e5e7eb;
        }

        .pos-table tr:hover {
            background: #f8fafc;
        }

        .sidebar {
            background: #ffffff;
            padding: 20px;
            border-right: 1px solid #e5e7eb;
        }

        .sidebar a {
            display: block;
            padding: 10px;
            border-radius: 8px;
            margin-bottom: 6px;
            text-decoration: none;
            color: #0f172a;
            font-weight: 500;
        }

        .sidebar a.active {
            background: #2b7cff;
            color: white;
        }

        .sidebar a:hover {
            background: #e2e8f0;
        }
    </style>
</head>

<body>

<header>Manager</header>

<div class="sidebar">
    <a href="manager_dashboard.php">Dashboard</a>
    <a href="team_overview.php">Team Overview</a>
    <a href="approve_requests.php">Approve Requests</a>
    <a href="reports.php" class="active">Reports</a>
    <a href="logout.php" class="btn ghost">Logout</a>
</div>

<div class="main-content">

    <h2>Reports</h2>

    <?php if ($flash): ?>
        <div class="flash <?= isset($flash['error']) ? 'error' : 'success' ?>">
            <?= htmlspecialchars($flash['error'] ?? $flash['success']) ?>
        </div>
    <?php endif; ?>

    <form method="post" class="form">
        <label class="label">Title</label>
        <input name="title" class="input" required>

        <label class="label">Content</label>
        <textarea name="content" class="input" style="min-height:120px" required></textarea>

        <div style="margin-top:8px">
            <button type="submit" class="btn primary">Create Report</button>
        </div>
    </form>

    <h3>My Recent Reports</h3>

    <?php if (empty($reports)): ?>
        <p>No reports yet.</p>
    <?php else: ?>
        <table class="pos-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Title</th>
                    <th>Created</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($reports as $r): ?>
                    <tr>
                        <td><?= (int)$r['report_id'] ?></td>
                        <td><?= htmlspecialchars($r['title']) ?></td>
                        <td><?= htmlspecialchars($r['created_at']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>

</div>

</body>
</html>