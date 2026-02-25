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
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['request_id'], $_POST['decision'])) {
        $rid = (int)$_POST['request_id'];
        $decision = $_POST['decision'] === 'approve' ? 'APPROVED' : 'DENIED';
        $stmt = $conn->prepare("UPDATE approvals SET status = ?, processed_by = ?, processed_at = NOW() WHERE request_id = ?");
        $stmt->execute([$decision, $managerId, $rid]);
        $flash = ['success' => 'Request ' . strtolower($decision) . '.'];
        header("Location: approve_requests.php");
        exit;
    }

    // fetch pending approvals (limit to 200)
    $stmt = $conn->prepare("SELECT a.request_id, a.request_type, a.payload, a.created_by, a.created_at, u.username FROM approvals a LEFT JOIN users u ON a.created_by = u.user_id WHERE a.status = 'PENDING' ORDER BY a.created_at ASC LIMIT 200");
    $stmt->execute();
    $requests = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $requests = [];
    $flash = ['error' => 'Unable to load approvals.'];
}
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>Approve Requests</title>

<style>
*{
    margin:0;
    padding:0;
    box-sizing:border-box;
    font-family:Arial, sans-serif;
}

body{
    display:flex;
    background:#f4f6f9;
}

/* SIDEBAR */
.sidebar{
    width:250px;
    height:100vh;
    background:#3c0a6d;
    color:white;
    padding:20px;
    position:fixed;
}

.sidebar h2{
    margin-bottom:20px;
}

.sidebar a{
    display:block;
    padding:12px;
    color:white;
    text-decoration:none;
    border-radius:6px;
    margin-bottom:8px;
}

.sidebar a:hover,
.sidebar a.active{
    background:#5a1ca3;
}

/* MAIN */
.main-content{
    margin-left:250px;
    flex:1;
    padding:30px;
}

/* TOPBAR */
.topbar{
    background:#3c0a6d;
    color:white;
    padding:15px 20px;
    border-radius:8px;
    margin-bottom:25px;
    display:flex;
    justify-content:space-between;
    align-items:center;
}

/* TABLE */
table{
    width:100%;
    border-collapse:collapse;
    background:white;
    border-radius:10px;
    overflow:hidden;
    box-shadow:0 4px 10px rgba(0,0,0,0.05);
}

th, td{
    padding:12px;
    text-align:left;
}

th{
    background:#3c0a6d;
    color:white;
}

tr:nth-child(even){
    background:#f9f9f9;
}

/* BUTTONS */
button{
    padding:8px 12px;
    border:none;
    border-radius:6px;
    cursor:pointer;
    font-size:14px;
}

.primary{
    background:#28a745;
    color:white;
}

.primary:hover{
    background:#218838;
}

.ghost{
    background:#dc3545;
    color:white;
}

.ghost:hover{
    background:#c82333;
}

/* FLASH MESSAGES */
.flash{
    padding:12px;
    margin-bottom:15px;
    border-radius:6px;
}

.flash.success{
    background:#d4edda;
    color:#155724;
}

.flash.error{
    background:#f8d7da;
    color:#721c24;
}

</style>
</head>

<body>

<div class="sidebar">
    <h2>POS Manager</h2>
    <a href="manager_dashboard.php">Dashboard</a>
    <a href="team_overview.php">Team Overview</a>
    <a href="approve_requests.php" class="active">Approve Requests</a>
    <a href="reports.php">Reports</a>
    <a href="logout.php">Logout</a>
</div>

<div class="main-content">

<div class="topbar">
    <h3>Pending Approvals</h3>
    <div>👤 <?= htmlspecialchars($_SESSION['username'] ?? '') ?></div>
</div>

<?php if ($flash): ?>
    <?php if (isset($flash['error'])): ?>
        <div class="flash error"><?= htmlspecialchars($flash['error']) ?></div>
    <?php else: ?>
        <div class="flash success"><?= htmlspecialchars($flash['success']) ?></div>
    <?php endif; ?>
<?php endif; ?>

<?php if (empty($requests)): ?>
    <p>No pending approvals.</p>
<?php else: ?>

<table>
    <thead>
        <tr>
            <th>ID</th>
            <th>Type</th>
            <th>By</th>
            <th>When</th>
            <th>Payload</th>
            <th>Action</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($requests as $r): ?>
        <tr>
            <td><?= (int)$r['request_id'] ?></td>
            <td><?= htmlspecialchars($r['request_type']) ?></td>
            <td><?= htmlspecialchars($r['username'] ?? 'Unknown') ?></td>
            <td><?= htmlspecialchars($r['created_at']) ?></td>
            <td style="max-width:250px;word-break:break-word;">
                <?= htmlspecialchars($r['payload']) ?>
            </td>
            <td>
                <form method="post" style="display:flex;gap:6px;">
                    <input type="hidden" name="request_id" value="<?= (int)$r['request_id'] ?>">
                    <button name="decision" value="approve" class="primary" type="submit">Approve</button>
                    <button name="decision" value="deny" class="ghost" type="submit">Deny</button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<?php endif; ?>

</div>
</body>
</html>