<?php
// ================================
// AUTH & SECURITY
// ================================
require_once __DIR__ . "/../app/config/auth.php";
requireLogin();
requireRole('CASHIER');

// ================================
// DATABASE
// ================================
require_once __DIR__ . "/../app/config/database.php";
$db = new Database();
$conn = $db->connect();

// ================================
// CONSTANTS
// ================================
$VAT_RATE = 0;

// Initialize session bill and flash messages
if (!isset($_SESSION['bill'])) {
    $_SESSION['bill'] = [];
}
$flash = $_SESSION['pos_flash'] ?? null;
unset($_SESSION['pos_flash']);

$playSuccessSound = false;
$playErrorSound   = false;

// ================================
// ADD PRODUCT BY BARCODE
// ================================
if (isset($_POST['add'])) {
    $barcode = trim($_POST['barcode']);

    $stmt = $conn->prepare("
        SELECT product_id, product_name, selling_price 
        FROM product 
        WHERE barcode = ? AND status = 'ACTIVE'
    ");
    $stmt->execute([$barcode]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($product) {
        $pid = $product['product_id'];

        // check inventory
        $invStmt = $conn->prepare("SELECT quantity FROM inventory WHERE product_id = ?");
        $invStmt->execute([$pid]);
        $inv = $invStmt->fetch(PDO::FETCH_ASSOC);
        $available = $inv ? (int)$inv['quantity'] : 0;

        $currentQty = $_SESSION['bill'][$pid]['qty'] ?? 0;
        if ($available <= $currentQty) {
            // no more stock to add
            $flash = ['error' => "Cannot add '{$product['product_name']}' — only {$available} in stock."];
            $playErrorSound = true;
        } else {
            if (!isset($_SESSION['bill'][$pid])) {
                $_SESSION['bill'][$pid] = [
                    'name'  => $product['product_name'],
                    'price' => $product['selling_price'],
                    'qty'   => 1
                ];
            } else {
                $_SESSION['bill'][$pid]['qty']++;
            }
            $flash = ['success' => "Added '{$product['product_name']}' to the bill."];
            $playSuccessSound = true;
        }
    } else {
        $flash = ['error' => "Product with barcode '{$barcode}' not found or inactive."];
        $playErrorSound = true;
    }
}

// Persist flash for redirects or immediate render
if ($flash) {
    $_SESSION['pos_flash'] = $flash;
}

// ================================
// UPDATE QUANTITY (+ / −)
// ================================
if (isset($_POST['update_qty'])) {
    $product_id = $_POST['product_id'];
    $action = $_POST['action']; // 'increase' or 'decrease'

    if (isset($_SESSION['bill'][$product_id])) {
        if ($action === 'increase') {
            // check inventory available before increasing
            $invStmt = $conn->prepare("SELECT quantity FROM inventory WHERE product_id = ?");
            $invStmt->execute([$product_id]);
            $inv = $invStmt->fetch(PDO::FETCH_ASSOC);
            $available = $inv ? (int)$inv['quantity'] : 0;
            $currentQty = $_SESSION['bill'][$product_id]['qty'];

            if ($currentQty < $available) {
                $_SESSION['bill'][$product_id]['qty']++;
                $_SESSION['pos_flash'] = ['success' => "Quantity updated."];
            } else {
                $_SESSION['pos_flash'] = ['error' => "Cannot increase quantity — only {$available} in stock."];
            }
        } elseif ($action === 'decrease') {
            $_SESSION['bill'][$product_id]['qty']--;
            if ($_SESSION['bill'][$product_id]['qty'] <= 0) {
                unset($_SESSION['bill'][$product_id]);
            }
            $_SESSION['pos_flash'] = ['success' => "Quantity updated."];
        }
    }
    header("Location: pos.php");
    exit;
}

// ================================
// CHECKOUT (SAVE SALE)
// ================================
if (isset($_POST['checkout']) && !empty($_SESSION['bill'])) {

    // Validate inventory for all items first
    $insufficient = [];
    foreach ($_SESSION['bill'] as $product_id => $item) {
        $invStmt = $conn->prepare("SELECT quantity FROM inventory WHERE product_id = ?");
        $invStmt->execute([$product_id]);
        $inv = $invStmt->fetch(PDO::FETCH_ASSOC);
        $available = $inv ? (int)$inv['quantity'] : 0;
        if ($item['qty'] > $available) {
            $insufficient[] = "{$item['name']} (requested {$item['qty']}, available {$available})";
        }
    }

    if (!empty($insufficient)) {
        $msg = "Cannot complete sale. Insufficient stock for: " . implode(", ", $insufficient);
        $_SESSION['pos_flash'] = ['error' => $msg];
        header("Location: pos.php");
        exit;
    }

    // proceed to save sale
    $subtotal = 0;
    foreach ($_SESSION['bill'] as $item) {
        $subtotal += $item['qty'] * $item['price'];
    }

    $tax = $subtotal * $VAT_RATE;
    $grandTotal = $subtotal + $tax;
    $paymentMethod = trim($_POST['payment_method'] ?? 'CASH');
    if (!in_array($paymentMethod, ['CASH', 'CARD', 'MOBILE_MONEY'])) {
        $paymentMethod = 'CASH';
    }

    $stmt = $conn->prepare("
        INSERT INTO sale (user_id, total_amount, tax_amount, payment_method)
        VALUES (?, ?, ?, ?)
    ");
    $stmt->execute([
        $_SESSION['user_id'],
        $grandTotal,
        $tax,
        $paymentMethod
    ]);

    $sale_id = $conn->lastInsertId();

    foreach ($_SESSION['bill'] as $product_id => $item) {

        $stmt = $conn->prepare("
            INSERT INTO sale_item (sale_id, product_id, quantity, selling_price)
            VALUES (?, ?, ?, ?)
        ");
        $stmt->execute([
            $sale_id,
            $product_id,
            $item['qty'],
            $item['price']
        ]);

        $stmt = $conn->prepare("
            UPDATE inventory 
            SET quantity = quantity - ?
            WHERE product_id = ?
        ");
        $stmt->execute([
            $item['qty'],
            $product_id
        ]);
    }

    unset($_SESSION['bill']);
    $_SESSION['pos_flash'] = ['success' => 'Sale completed successfully.'];
    $_SESSION['last_sale_id'] = $sale_id;
    header("Location: print_receipt.php?sale_id=" . urlencode($sale_id) . "&payment=" . urlencode($paymentMethod));
    exit;
}

// ================================
// BILL TOTALS
// ================================
$subtotal = 0;
foreach ($_SESSION['bill'] as $item) {
    $subtotal += $item['qty'] * $item['price'];
}
$tax = $subtotal * $VAT_RATE;
$grandTotal = $subtotal + $tax;

// Retrieve flash to display on this render
$flash = $_SESSION['pos_flash'] ?? null;
unset($_SESSION['pos_flash']);
?>

<!DOCTYPE html>
<html>
<head>
    <title>SMMS POS</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>tailwind.config = { theme: { extend: { colors: { primary: '#10b981' } } } }</script>
<style>
/* ===== GLOBAL LAYOUT ===== */
body {
    font-family: 'Inter', sans-serif;
}

/* ===== HEADER ===== */
.header {
    background: #0f172a;
    color: white;
    padding: 16px 24px;
    font-size: 20px;
    font-weight: bold;
}

/* ===== CONTAINER ===== */
.container {
    display: flex;
    min-height: calc(100vh - 64px);
}

/* ===== SIDEBAR ===== */
.sidebar {
    width: 240px;
    background: #1e293b;
    padding: 20px;
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.sidebar a {
    color: #cbd5e1;
    text-decoration: none;
    padding: 10px 14px;
    border-radius: 8px;
    transition: 0.2s;
}

.sidebar a:hover {
    background: #334155;
    color: white;
}

.sidebar a.active {
    background: #10b981;
    color: white;
    font-weight: bold;
}

/* ===== MAIN CONTENT ===== */
.main-content {
    flex: 1;
    padding: 30px;
}

/* ===== FLASH MESSAGES ===== */
.flash {
    padding: 14px;
    border-radius: 10px;
    margin-bottom: 20px;
    font-weight: 500;
}

.flash.success {
    background: #dcfce7;
    color: #166534;
}

.flash.error {
    background: #fee2e2;
    color: #991b1b;
}

/* ===== POS FORM ===== */
.pos-form {
    display: flex;
    gap: 10px;
    margin-bottom: 25px;
}

.pos-form input[type="text"] {
    flex: 1;
    padding: 12px;
    border-radius: 10px;
    border: 1px solid #d1d5db;
}

.pos-form button {
    padding: 12px 18px;
    border-radius: 10px;
    border: none;
    background: #10b981;
    color: white;
    font-weight: bold;
    cursor: pointer;
    transition: 0.2s;
}

.pos-form button:hover {
    background: #059669;
}

/* ===== TABLE ===== */
.pos-table {
    width: 100%;
    border-collapse: collapse;
    background: white;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 4px 15px rgba(0,0,0,0.05);
}

.pos-table th {
    background: #f1f5f9;
    padding: 14px;
    text-align: left;
    font-weight: bold;
}

.pos-table td {
    padding: 14px;
    border-top: 1px solid #e5e7eb;
}

/* ===== TOTALS ===== */
.totals {
    margin-top: 25px;
    background: white;
    padding: 20px;
    border-radius: 12px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.05);
}

/* ===== CHECKOUT BUTTON ===== */
.checkout-btn {
    width: 100%;
    margin-top: 20px;
    padding: 14px;
    background: #10b981;
    color: white;
    border: none;
    border-radius: 12px;
    font-size: 16px;
    font-weight: bold;
    cursor: pointer;
    transition: 0.2s;
}

.checkout-btn:hover {
    background: #059669;
}

/* ===== LOW STOCK HIGHLIGHT (optional if you use it) ===== */
.low-stock {
    background: #fee2e2 !important;
}
</style>
</head>
<body class="bg-gray-50 min-h-screen font-sans text-gray-900">

<header class="header">
    <h1>SMMS – POS Billing</h1>
</header>

<div class="container">

    <aside class="sidebar">
        <a href="cashier_dashboard.php">Dashboard</a>
        <a href="pos.php" class="active">POS</a>
        <a href="logout.php">Logout</a>
    </aside>
    
    <main class="main-content">

        <?php if ($flash): ?>
            <?php if (isset($flash['success'])): ?>
                <div class="flash success"><?= htmlspecialchars($flash['success']) ?></div>
            <?php elseif (isset($flash['error'])): ?>
                <div class="flash error"><?= htmlspecialchars($flash['error']) ?></div>
            <?php endif; ?>
        <?php endif; ?>

        <!-- BARCODE INPUT -->
        <form method="post" class="pos-form">
            <input type="hidden" name="add" value="1">
            <input type="text" name="barcode" placeholder="Scan barcode" autofocus required value="<?= htmlspecialchars($_POST['barcode'] ?? '') ?>">
            <button type="submit">Add</button>
            <button type="button" id="camera-scan-btn">Scan with Camera</button>
        </form>

        <!-- CAMERA SCANNER MODAL -->
        <div id="camera-modal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.7);align-items:center;justify-content:center;z-index:1000;"> 
            <div style="background:#fff;padding:12px;border-radius:6px;max-width:640px;width:90%;">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">
                    <strong>Camera Scanner</strong>
                    <button id="camera-close-btn" style="background:#e74c3c;color:#fff;border:none;padding:6px 8px;border-radius:4px;cursor:pointer;">Close</button>
                </div>
                <div id="camera-viewport" style="width:100%;height:360px;background:#000;display:flex;align-items:center;justify-content:center;">
                    <p style="color:#fff">Starting camera…</p>
                </div>
                <div style="margin-top:8px;text-align:right;"></div>
            </div>
        </div>

        <!-- BILL TABLE -->
        <table class="pos-table">
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Qty</th>
                    <th>Price</th>
                    <th>Total</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($_SESSION['bill'] as $product_id => $item): ?>
                <tr>
                    <td><?= htmlspecialchars($item['name']) ?></td>
                    <td>
                        <form method="post" class="qty-form" style="display:inline;">
                            <input type="hidden" name="product_id" value="<?= $product_id ?>">
                            <button type="submit" name="action" value="decrease">−</button>
                            <?= $item['qty'] ?>
                            <button type="submit" name="action" value="increase">+</button>
                            <input type="hidden" name="update_qty" value="1">
                        </form>
                    </td>
                    <td><?= number_format($item['price']) ?></td>
                    <td><?= number_format($item['qty'] * $item['price']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>

        <!-- TOTALS -->
        <div class="totals">
            <p>Subtotal: <strong><?= number_format($subtotal) ?></strong></p>
            <p>VAT (18%): <strong>0.18</strong></p>
            <h3>Grand Total: <?= number_format($grandTotal) ?></h3>
        </div>

        <!-- CHECKOUT FORM -->
        <form method="post">
            <div style="margin-bottom:15px;">
                <label for="payment_method" style="font-weight:bold;">Payment Method:</label>
                <select name="payment_method" id="payment_method" required style="padding:8px;font-size:14px;width:100%;max-width:300px;border:1px solid #ccc;border-radius:4px;">
                    <option value="CASH" >💵 Cash</option>
                    <option value="CARD">💳 Card</option>
                    <option value="MOBILE_MONEY">📱 Mobile Money</option>
                </select>
            </div>
            <button type="submit" name="checkout" class="checkout-btn">
                COMPLETE SALE
            </button>
        </form>

    </main>

</div>

<script>
    // Always focus barcode input
    const barcodeInput = document.querySelector('input[name="barcode"]');
    if (barcodeInput) {
        barcodeInput.focus();
    }

    // Keep focus even after clicking elsewhere
    document.addEventListener('click', () => {
        if (barcodeInput) barcodeInput.focus();
    });

    // Sounds
    const successSound = new Audio('assets/sounds/success.aac');
    const errorSound   = new Audio('assets/sounds/failure.aac');

    // Play sound if last action requested it
    <?php if ($playSuccessSound): ?>
        successSound.play();
    <?php endif; ?>
    <?php if ($playErrorSound): ?>
        errorSound.play();
    <?php endif; ?>
</script>
<script src="assets/js/pos.js"></script>
<script src="assets/js/scanner_detector.js"></script>
</body>
</html>