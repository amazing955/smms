<?php
require_once __DIR__ . "/../app/config/auth.php";
requireLogin();
requireRole('MANAGER');

require_once __DIR__ . "/../app/config/database.php";
$db = new Database();
$conn = $db->connect();

$flash = null;
$managerId = $_SESSION['user_id'] ?? null;

/* ===== YOUR EXISTING PHP LOGIC REMAINS UNCHANGED ===== */
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>Team Overview — SMMS</title>
<meta name="viewport" content="width=device-width, initial-scale=1">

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
    font-family: sans-serif;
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
    flex: 1;
}

.team-card {
    background: #ffffff;
    padding: 20px;
    border-radius: 12px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.05);
    margin-bottom: 20px;
}

h2 {
    margin-bottom: 20px;
    font-weight: 700;
}

h3 {
    font-weight: 600;
}

.input {
    width: 100%;
    padding: 10px;
    border-radius: 8px;
    border: 1px solid #e5e7eb;
}

.btn {
    padding: 8px 14px;
    border-radius: 8px;
    text-decoration: none;
    font-size: 14px;
    border: none;
    cursor: pointer;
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
</style>
</head>

<body>

<header>
    Manager — Team Overview
</header>

<div style="display:flex;">

    <div class="sidebar">
        <a href="manager_dashboard.php">Dashboard</a>
        <a href="team_overview.php" class="active">Team Overview</a>
        <a href="approve_requests.php">Approve Requests</a>
        <a href="reports.php">Reports</a>
        <a href="logout.php">Logout</a>
    </div>

    <div class="main-content">

        <h2>Team Overview</h2>

        <?php if ($flash): ?>
            <div class="flash <?= isset($flash['error']) ? 'error' : 'success' ?>">
                <?= htmlspecialchars($flash['error'] ?? $flash['success']) ?>
            </div>
        <?php endif; ?>

        <?php if (empty($teams)): ?>
            <p>No teams found.</p>
        <?php else: ?>

            <?php foreach ($teams as $team): ?>
                <div class="team-card">

                    <h3><?= htmlspecialchars($team['team_name']) ?></h3>
                    <p style="color:#6b7280;font-size:13px">
                        Created: <?= htmlspecialchars($team['created_at']) ?>
                    </p>

                    <h4 style="margin-top:10px;">Members</h4>

                    <?php $members = $membersByTeam[$team['team_id']] ?? []; ?>

                    <?php if (empty($members)): ?>
                        <p>No members.</p>
                    <?php else: ?>
                        <ul>
                            <?php foreach ($members as $m): ?>
                                <li style="margin-bottom:6px;">
                                    <?= htmlspecialchars($m['username']) ?>

                                    <form method="post" style="display:inline;margin-left:8px;">
                                        <input type="hidden" name="action" value="remove_member">
                                        <input type="hidden" name="team_id" value="<?= (int)$team['team_id'] ?>">
                                        <input type="hidden" name="member_id" value="<?= (int)$m['user_id'] ?>">
                                        <button type="submit" class="btn ghost">Remove</button>
                                    </form>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>

                    <form method="post"
                          style="margin-top:10px;display:flex;gap:8px;max-width:420px;">
                        <input type="hidden" name="action" value="add_member">
                        <input type="hidden" name="team_id" value="<?= (int)$team['team_id'] ?>">
                        <input name="username" class="input"
                               placeholder="Username to add" required>
                        <button type="submit" class="btn primary">Add</button>
                    </form>

                </div>
            <?php endforeach; ?>

        <?php endif; ?>

    </div>
</div>

</body>
</html>