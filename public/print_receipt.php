<?php
require_once __DIR__ . "/../app/config/auth.php";
require_once __DIR__ . "/../app/config/database.php";
require_once __DIR__ . "/../app/helpers/ReceiptPrinter.php";

requireLogin();
requireRole('CASHIER');

$db = new Database();
$conn = $db->connect();

$sale_id = (int)($_GET['sale_id'] ?? 0);
$payment_method = $_GET['payment'] ?? 'CASH';

if (!$sale_id) {
    die("Invalid sale ID");
}

// Fetch sale details
$stmt = $conn->prepare("
    SELECT s.*, u.username
    FROM sale s
    LEFT JOIN users u ON s.user_id = u.user_id
    WHERE s.sale_id = ?
");
$stmt->execute([$sale_id]);
$sale = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$sale) {
    die("Sale not found");
}

// Fetch sale items
$stmt = $conn->prepare("
    SELECT si.*, p.product_name
    FROM sale_item si
    LEFT JOIN product p ON si.product_id = p.product_id
    WHERE si.sale_id = ?
");
$stmt->execute([$sale_id]);
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Prepare receipt data
$receiptData = [
    'sale_id' => $sale['sale_id'],
    'sale_date' => $sale['sale_date'],
    'cashier_name' => $sale['username'] ?? 'Cashier',
    'payment_method' => $sale['payment_method'] ?? $payment_method,
    'total_amount' => $sale['total_amount'],
    'tax_amount' => $sale['tax_amount'],
    'items' => $items
];

// Generate receipt
$printer = new ReceiptPrinter(40); // 40 chars width (80mm thermal printer)
$receiptContent = $printer->generateReceipt($receiptData);

// Attempt to print
$printResult = $printer->printDirect($receiptContent);

// Handle print result
$printSuccess = $printResult['success'] ?? false;
$printMessage = $printResult['message'] ?? 'Unknown error';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Print Receipt</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
/* ===== GLOBAL ===== */
body {
    font-family: 'Inter', sans-serif;
    background: #f8fafc;
    color: #0f172a;
}

/* ===== HEADER ===== */
.header {
    background: #0f172a;
    color: white;
    padding: 16px 24px;
    font-size: 20px;
    font-weight: bold;
}

/* ===== RECEIPT CONTAINER ===== */
.receipt-container {
    max-width: 900px;
    margin: 40px auto;
    background: white;
    border-radius: 16px;
    padding: 30px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.05);
}

/* ===== RECEIPT HEADER ===== */
.receipt-header {
    text-align: center;
    margin-bottom: 20px;
}

.receipt-header h2 {
    margin: 0;
    font-size: 24px;
    font-weight: bold;
}

/* ===== STATUS ALERT ===== */
.status-alert {
    padding: 14px;
    border-radius: 12px;
    text-align: center;
    font-weight: 600;
    margin: 20px 0;
}

.status-success {
    background: #dcfce7;
    color: #166534;
}

.status-error {
    background: #fee2e2;
    color: #991b1b;
}

/* ===== RECEIPT INFO CARD ===== */
.receipt-info {
    background: #f1f5f9;
    padding: 15px;
    border-radius: 12px;
    margin: 20px 0;
    font-size: 14px;
}

/* ===== ITEMS TABLE ===== */
table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 15px;
    background: white;
    border-radius: 12px;
    overflow: hidden;
}

th {
    background: #f1f5f9;
    padding: 12px;
    text-align: left;
    font-weight: 600;
}

td {
    padding: 12px;
    border-top: 1px solid #e5e7eb;
}

/* ===== TOTALS SECTION ===== */
div[style*="border-top"] {
    background: #f8fafc;
    border-radius: 12px;
    padding: 15px;
    margin-top: 20px;
}

/* ===== PREVIEW BOX ===== */
.receipt-preview {
    background: #f5f6f8;
    color: #050505;
    padding: 20px;
    border-radius: 12px;
    font-family: monospace;
    font-size: 12px;
    white-space: pre-wrap;
    margin-top: 15px;
}

/* ===== BUTTON GROUP ===== */
.btn-group {
    display: flex;
    gap: 12px;
    justify-content: center;
    margin-top: 25px;
    flex-wrap: wrap;
}

/* ===== BUTTONS ===== */
.btn {
    padding: 12px 20px;
    border-radius: 12px;
    font-weight: 600;
    text-decoration: none;
    display: inline-block;
    transition: 0.2s;
}

.btn-primary {
    background: #2b7cff;
    color: white;
}

.btn-primary:hover {
    background: #1e5fbf;
}

.btn-secondary {
    background: #64748b;
    color: white;
}

.btn-secondary:hover {
    background: #475569;
}

.btn-print {
    background: #10b981;
    color: white;
}

.btn-print:hover {
    background: #059669;
}
</style>
</head>
<body>
    <header class="header">
        <h1>Receipt - Sale #<?php echo str_pad($sale_id, 6, '0', STR_PAD_LEFT); ?></h1>
    </header>

    <div class="receipt-container">
        <div class="receipt-header">
            <h2>Receipt Printing</h2>
            <p>Sale ID: #<?php echo str_pad($sale_id, 6, '0', STR_PAD_LEFT); ?></p>
        </div>

        <!-- Status Alert -->
        <?php if ($printSuccess): ?>
            <div class="status-alert status-success">
                ✓ <?php echo htmlspecialchars($printMessage); ?>
            </div>
        <?php else: ?>
            <div class="status-alert status-error">
                ✗ <?php echo htmlspecialchars($printMessage); ?>
            </div>
        <?php endif; ?>

        <!-- Sale Information -->
        <div class="receipt-info">
            <p><strong>Cashier:</strong> <?php echo htmlspecialchars($sale['username'] ?? 'N/A'); ?></p>
            <p><strong>Date & Time:</strong> <?php echo date('Y-m-d H:i:s', strtotime($sale['sale_date'])); ?></p>
            <p><strong>Payment Method:</strong> 
                <?php 
                    $methods = ['CASH' => 'Cash', 'CARD' => 'Card', 'MOBILE_MONEY' => 'Mobile Money'];
                    echo htmlspecialchars($methods[$sale['payment_method']] ?? $sale['payment_method']);
                ?>
            </p>
        </div>

        <!-- Receipt Items Preview -->
        <h3 style="text-align:center;">Items Sold</h3>
        <table style="width:100%; border-collapse:collapse; margin: 10px 0;">
            <thead>
                <tr style="border-bottom: 1px solid #ddd;">
                    <th style="text-align:left; padding:5px;">Product</th>
                    <th style="text-align:center; padding:5px;">Qty</th>
                    <th style="text-align:right; padding:5px;">Total</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $item): ?>
                    <tr style="border-bottom: 1px solid #eee;">
                        <td style="padding:5px;"><?php echo htmlspecialchars($item['product_name']); ?></td>
                        <td style="text-align:center; padding:5px;"><?php echo (int)$item['quantity']; ?></td>
                        <td style="text-align:right; padding:5px;"><?php echo number_format($item['quantity'] * $item['selling_price'], 2); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <!-- Totals -->
        <div style="border-top: 2px solid #333; margin-top: 10px; padding-top: 10px;">
            <p style="text-align:right;">Subtotal: <strong><?php echo number_format($sale['total_amount'] - $sale['tax_amount'], 2); ?></strong></p>
            <p style="text-align:right;">Tax (18%): <strong><?php echo number_format($sale['tax_amount'], 2); ?></strong></p>
            <p style="text-align:right; font-size:16px;"><strong>Total: <?php echo number_format($sale['total_amount'], 2); ?></strong></p>
        </div>

        <!-- Receipt Preview -->
        <h3 style="text-align:center; margin-top:20px;">Receipt Preview</h3>
        <div class="receipt-preview"><?php echo htmlspecialchars($receiptContent); ?></div>

        <!-- Action Buttons -->
        <div class="btn-group">
            <button onclick="window.print();" class="btn btn-print">🖨️ Print from Browser</button>
            <a href="pos.php" class="btn btn-primary">New Sale</a>
            <a href="cashier_dashboard.php" class="btn btn-secondary">Dashboard</a>
        </div>
    </div>

    <script>
        // Auto-print if printer detected successfully
        <?php if ($printSuccess): ?>
            // Optional: auto-print to browser as backup
            // window.print();
        <?php endif; ?>
    </script>
</body>
</html>
