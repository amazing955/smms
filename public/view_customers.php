<?php 
require_once __DIR__ . "/../app/config/auth.php";
require_once __DIR__ . "/../app/models/Customer.php";

requireLogin();
requireRole('CASHIER');

$customer = new Customer();
$action = $_GET['action'] ?? null;
$customerId = $_GET['id'] ?? null;

// Handle add purchase
if (($_POST['action'] ?? null) == 'add_purchase' && $customerId) {
    $amount = (float)($_POST['amount'] ?? 0);
    $customer->addPurchase($customerId, $amount);
    header("Location: view_customers.php?id=" . urlencode($customerId));
    exit;
}

// Handle create customer
if (($_POST['action'] ?? null) == 'create_customer') {
    $custId = trim($_POST['cust_id'] ?? '');
    $custName = trim($_POST['cust_name'] ?? '');
    $custContact = trim($_POST['cust_contact'] ?? '');
    
    if ($custId && $custName) {
        $customer->createCustomer($custId, $custName, $custContact);
        header("Location: view_customers.php?id=" . urlencode($custId));
        exit;
    }
}

// Load all customers
$allCustomers = [];
$storageFile = __DIR__ . "/../storage/customers.json";
if (file_exists($storageFile)) {
    $json = file_get_contents($storageFile);
    $allCustomers = json_decode($json, true) ?: [];
}

// Load single customer if viewing
$currentCustomer = null;
if ($customerId && isset($allCustomers[$customerId])) {
    $currentCustomer = $allCustomers[$customerId];
    $monthlyPurchases = $customer->calculateMonthlyPurchases($customerId);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>View Customers — SMMS</title>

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

.customers-container {
    display: flex;
    gap: 20px;
}

.customers-list,
.customer-details {
    background: #ffffff;
    padding: 20px;
    border-radius: 12px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.05);
}

.customers-list {
    flex: 0 0 320px;
    max-height: 650px;
    overflow-y: auto;
}

.customer-item {
    background: #f9fafb;
    padding: 12px;
    margin: 8px 0;
    border-radius: 8px;
    cursor: pointer;
    border-left: 4px solid transparent;
}

.customer-item:hover,
.customer-item.active {
    background: #e8f4f8;
    border-left-color: #2b7cff;
}

.detail-row {
    display: flex;
    justify-content: space-between;
    padding: 10px 0;
    border-bottom: 1px solid #f1f5f9;
}

.detail-label {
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
    Cashier — Customer Management
</header>

<div style="display:flex;">

    <div class="sidebar">
        <p style="margin-bottom:10px;">Hello, <?= htmlspecialchars($_SESSION['username']) ?></p>
        <a href="cashier_dashboard.php">Dashboard</a>
        <a href="pos.php">Open POS</a>
        <a href="view_customers.php" class="active">Customers</a>
        <a href="logout.php">Logout</a>
    </div>

    <div class="main-content">

        <h2 style="margin-bottom:20px;font-weight:700;">Customer Management</h2>

        <div class="customers-container">

            <!-- LEFT PANEL -->
            <div class="customers-list">

                <h3 style="margin-bottom:10px;">Customers</h3>

                <!-- Create Customer Form -->
                <form method="POST"
                      style="background:#f1f5f9;padding:15px;border-radius:10px;margin-bottom:15px;">
                    <input type="hidden" name="action" value="create_customer">

                    <div style="margin-bottom:10px;">
                        <label>ID</label>
                        <input type="text" name="cust_id" class="input" required>
                    </div>

                    <div style="margin-bottom:10px;">
                        <label>Name</label>
                        <input type="text" name="cust_name" class="input" required>
                    </div>

                    <div style="margin-bottom:10px;">
                        <label>Contact</label>
                        <input type="text" name="cust_contact" class="input">
                    </div>

                    <button type="submit" class="btn primary" style="width:100%;">
                        Add Customer
                    </button>
                </form>

                <!-- Customer List -->
                <?php if (empty($allCustomers)): ?>
                    <p>No customers yet.</p>
                <?php else: ?>
                    <?php foreach ($allCustomers as $cid => $cdata): ?>
                        <a href="view_customers.php?id=<?= urlencode($cid) ?>"
                           style="text-decoration:none;color:inherit;">
                            <div class="customer-item <?= ($customerId == $cid) ? 'active' : '' ?>">
                                <strong><?= htmlspecialchars($cdata['name'] ?? $cid) ?></strong>
                                <div style="font-size:12px;color:#6b7280;margin-top:5px;">
                                    ID: <?= htmlspecialchars($cid) ?><br>
                                    Points: <?= $cdata['points'] ?? 0 ?>
                                </div>
                            </div>
                        </a>
                    <?php endforeach; ?>
                <?php endif; ?>

            </div>

            <!-- RIGHT PANEL -->
            <div class="customer-details">

                <?php if ($currentCustomer): ?>

                    <h3><?= htmlspecialchars($currentCustomer['name']) ?></h3>

                    <div class="detail-row">
                        <span class="detail-label">Customer ID</span>
                        <span><?= htmlspecialchars($customerId) ?></span>
                    </div>

                    <div class="detail-row">
                        <span class="detail-label">Points</span>
                        <span><strong><?= $currentCustomer['points'] ?? 0 ?></strong></span>
                    </div>

                    <div class="detail-row">
                        <span class="detail-label">Discount</span>
                        <span>
                            <?php if (($currentCustomer['discount'] ?? 0) > 0): ?>
                                <span style="background:#d1fae5;padding:4px 10px;border-radius:20px;font-size:12px;">
                                    <?= $currentCustomer['discount'] ?>% Discount
                                </span>
                            <?php else: ?>
                                No Discount
                            <?php endif; ?>
                        </span>
                    </div>

                    <!-- Add Purchase -->
                    <form method="POST"
                          style="margin-top:20px;padding-top:20px;border-top:1px solid #e5e7eb;">
                        <input type="hidden" name="action" value="add_purchase">

                        <h4 style="margin-bottom:10px;">Record Purchase</h4>

                        <input type="number"
                               name="amount"
                               class="input"
                               step="0.01"
                               placeholder="Amount">

                        <button type="submit"
                                class="btn primary"
                                style="width:100%;margin-top:10px;">
                            Add Purchase
                        </button>
                    </form>

                <?php else: ?>

                    <p>Select a customer to view details.</p>

                <?php endif; ?>

            </div>

        </div>

    </div>

</div>

</body>
</html>