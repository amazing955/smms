<?php
require_once __DIR__ . "/../app/config/auth.php";
requireLogin();
requireRole('INVENTORY');

require_once __DIR__ . "/../app/controllers/InventoryController.php";
$controller = new InventoryController();
$alerts = $controller->lowStock();

// Handle add product POST
require_once __DIR__ . "/../app/config/database.php";
$db = new Database();
$conn = $db->connect();

$inventory_flash = $_SESSION['inventory_flash'] ?? null;
unset($_SESSION['inventory_flash']);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_product'])) {
    $name = trim($_POST['product_name'] ?? '');
    $barcode = trim($_POST['barcode'] ?? '');
    $selling = $_POST['selling_price'] ?? '';
    $cost = $_POST['cost_price'] ?? '0';
    $expiry = $_POST['expiry_date'] ?? null;
    $qty = (int)($_POST['quantity'] ?? 0);

    if ($name === '' || $selling === '' || $qty <= 0 || $barcode === '') {
        $_SESSION['inventory_flash'] = ['error' => 'Please provide product name, selling price, barcode and quantity (>=1).'];
        header('Location: inventory_dashboard.php');
        exit;
    }

    // Check barcode uniqueness
    $check = $conn->prepare("SELECT COUNT(*) AS cnt FROM product WHERE barcode = ? AND barcode IS NOT NULL AND barcode != ''");
    $check->execute([$barcode]);
    $rowc = $check->fetch(PDO::FETCH_ASSOC);
    if ($rowc && (int)$rowc['cnt'] > 0) {
        $_SESSION['inventory_flash'] = ['error' => 'Barcode already exists for another product.'];
        header('Location: inventory_dashboard.php');
        exit;
    }

    try {
        $conn->beginTransaction();
        $stmt = $conn->prepare("INSERT INTO product (product_name, barcode, category_id, supplier_name, cost_price, selling_price, tax_percent, expiry_date, status) VALUES (?, ?, NULL, NULL, ?, ?, 0, ?, 'ACTIVE')");
        $stmt->execute([$name, $barcode, $cost ?: 0, $selling, $expiry ?: null]);
        $pid = $conn->lastInsertId();

        $invStmt = $conn->prepare("INSERT INTO inventory (product_id, quantity, reorder_level) VALUES (?, ?, ?)");
        $invStmt->execute([$pid, $qty, (int)($_POST['reorder_level'] ?? 10)]);

        $conn->commit();
        $_SESSION['inventory_flash'] = ['success' => 'Product added successfully.'];
    } catch (Exception $e) {
        $conn->rollBack();
        $_SESSION['inventory_flash'] = ['error' => 'Failed to add product: ' . $e->getMessage()];
    }

    header('Location: inventory_dashboard.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Inventory Dashboard</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-slate-100 font-sans">

<div class="flex min-h-screen">

    <!-- Sidebar -->
    <aside class="w-64 bg-slate-900 text-white flex flex-col">
        <div class="p-6 text-xl font-bold border-b border-slate-700">
            Inventory Panel
        </div>

        <nav class="flex-1 px-4 py-6 space-y-2">
            <a href="inventory_dashboard.php"
               class="block px-4 py-2 rounded bg-blue-600 text-white">
               Dashboard
            </a>

            <a href="manage_products.php"
               class="block px-4 py-2 rounded hover:bg-slate-800 transition">
               Products
            </a>
        </nav>

        <div class="p-4 border-t border-slate-700">
            <a href="logout.php"
               class="block text-center bg-red-600 hover:bg-red-700 py-2 rounded">
               Logout
            </a>
        </div>
    </aside>

    <!-- Main Content -->
    <main class="flex-1 p-8">

        <div class="mb-8">
            <h1 class="text-3xl font-bold text-slate-800">
                Inventory Dashboard
            </h1>
            <p class="text-slate-500">
                Manage products and monitor low stock alerts.
            </p>
        </div>

        <!-- Flash Messages -->
        <?php if ($inventory_flash): ?>
            <div class="mb-6">
                <?php if (isset($inventory_flash['success'])): ?>
                    <div class="p-4 bg-green-100 text-green-700 rounded-lg">
                        <?= htmlspecialchars($inventory_flash['success']) ?>
                    </div>
                <?php elseif (isset($inventory_flash['error'])): ?>
                    <div class="p-4 bg-red-100 text-red-700 rounded-lg">
                        <?= htmlspecialchars($inventory_flash['error']) ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <!-- Add Product Card -->
        <div class="bg-white rounded-xl shadow p-6 mb-8">

            <h2 class="text-lg font-semibold mb-4">
                Add New Product
            </h2>

            <form method="post" class="grid md:grid-cols-3 gap-4">
                <input type="hidden" name="add_product" value="1">

                <input name="product_name" placeholder="Product Name"
                       required class="px-3 py-2 border rounded-lg">

                <div class="flex gap-2">
                    <input id="inv-barcode" name="barcode"
                           placeholder="Barcode"
                           required class="flex-1 px-3 py-2 border rounded-lg">
                    <button type="button" id="inventory-scan-btn"
                            class="px-3 py-2 bg-slate-200 rounded-lg">
                        Scan
                    </button>
                </div>

                <input name="selling_price" placeholder="Selling Price"
                       required class="px-3 py-2 border rounded-lg">

                <input name="cost_price" placeholder="Cost Price"
                       class="px-3 py-2 border rounded-lg">

                <input name="expiry_date" type="date"
                       class="px-3 py-2 border rounded-lg">

                <input name="quantity" type="number" min="1"
                       placeholder="Quantity"
                       required class="px-3 py-2 border rounded-lg">

                <input name="reorder_level" type="number" min="1"
                       value="10" placeholder="Reorder Level"
                       class="px-3 py-2 border rounded-lg">

                <div class="md:col-span-3">
                    <button type="submit"
                            class="px-5 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg">
                        Add Product
                    </button>
                </div>
            </form>
        </div>

        <!-- Low Stock Alerts -->
        <div class="bg-white rounded-xl shadow p-6">

            <h2 class="text-lg font-semibold mb-4">
                ⚠ Low Stock Alerts
            </h2>

            <?php if (count($alerts) === 0): ?>
                <p class="text-green-600">
                    All products are sufficiently stocked.
                </p>
            <?php else: ?>

                <div class="overflow-x-auto">
                    <table class="w-full border-collapse">
                        <thead>
                            <tr class="bg-slate-100">
                                <th class="p-3 text-left">Product</th>
                                <th class="p-3 text-right">Current Stock</th>
                                <th class="p-3 text-right">Reorder Level</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($alerts as $item): ?>
                            <tr class="border-t">
                                <td class="p-3">
                                    <?= htmlspecialchars($item['product_name']) ?>
                                </td>
                                <td class="p-3 text-right text-red-600 font-bold">
                                    <?= $item['quantity'] ?>
                                </td>
                                <td class="p-3 text-right">
                                    <?= $item['reorder_level'] ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

            <?php endif; ?>

        </div>

    </main>
</div>

</body>
</html>