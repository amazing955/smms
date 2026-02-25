<?php
require_once __DIR__ . "/../app/config/auth.php";
requireLogin();
requireRole('ADMIN');


require_once __DIR__ . "/../app/config/database.php";
$db = new Database();
$conn = $db->connect();

// Product controller for actions
require_once __DIR__ . "/../app/controllers/ProductController.php";
$productController = new ProductController();

// Handle deactivate POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['deactivate_product'])) {
    $pid = (int)($_POST['product_id'] ?? 0);
    if ($pid > 0) {
        $ok = $productController->delete($pid);
        $_SESSION['manage_products_flash'] = $ok ? ['success' => 'Product deactivated.'] : ['error' => 'Failed to deactivate product.'];
    }
    header('Location: manage_products.php');
    exit;
}

$stmt = $conn->query("
    SELECT p.product_id, p.product_name, p.barcode, p.selling_price, p.status, IFNULL(i.quantity,0) AS qty
    FROM product p
    LEFT JOIN inventory i ON p.product_id = i.product_id
    ORDER BY p.product_name
");
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Products — Admin</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-slate-100 font-sans">

<div class="flex min-h-screen">

    <!-- Sidebar -->
    <aside class="w-64 bg-slate-900 text-white flex flex-col">
        <div class="p-6 text-xl font-bold border-b border-slate-700">
            Admin Panel
        </div>

        <nav class="flex-1 px-4 py-6 space-y-2">
            <a href="admin_dashboard.php"
               class="block px-4 py-2 rounded hover:bg-slate-800 transition">
               Dashboard
            </a>

            <a href="manage_products.php"
               class="block px-4 py-2 rounded bg-blue-600 text-white">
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
                Product Management
            </h1>
            <p class="text-slate-500">
                View and manage system products.
            </p>
        </div>

        <!-- Flash Messages -->
        <?php $mpf = $_SESSION['manage_products_flash'] ?? null; unset($_SESSION['manage_products_flash']); ?>

        <?php if ($mpf): ?>
            <?php if (isset($mpf['success'])): ?>
                <div class="mb-4 p-4 bg-green-100 text-green-700 rounded-lg">
                    <?= htmlspecialchars($mpf['success']) ?>
                </div>
            <?php elseif (isset($mpf['error'])): ?>
                <div class="mb-4 p-4 bg-red-100 text-red-700 rounded-lg">
                    <?= htmlspecialchars($mpf['error']) ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <!-- Table Card -->
        <div class="bg-white p-6 rounded-xl shadow">

            <div class="overflow-x-auto">
                <table class="w-full border-collapse">
                    <thead>
                        <tr class="bg-slate-100 text-left">
                            <th class="p-3">Name</th>
                            <th class="p-3">Barcode</th>
                            <th class="p-3 text-right">Price</th>
                            <th class="p-3 text-right">Qty</th>
                            <th class="p-3">Status</th>
                            <th class="p-3 text-center">Actions</th>
                        </tr>
                    </thead>

                    <tbody>
                    <?php foreach ($products as $p): ?>
                        <tr class="border-t">
                            <td class="p-3">
                                <?= htmlspecialchars($p['product_name']) ?>
                            </td>

                            <td class="p-3">
                                <?= htmlspecialchars($p['barcode']) ?>
                            </td>

                            <td class="p-3 text-right">
                                <?= number_format($p['selling_price'],2) ?>
                            </td>

                            <td class="p-3 text-right">
                                <?= (int)$p['qty'] ?>
                            </td>

                            <td class="p-3">
                                <span class="px-2 py-1 text-xs rounded
                                    <?= strtoupper($p['status']) === 'ACTIVE'
                                        ? 'bg-green-100 text-green-700'
                                        : 'bg-red-100 text-red-700' ?>">
                                    <?= htmlspecialchars($p['status']) ?>
                                </span>
                            </td>

                            <td class="p-3 text-center">

                                <?php if (strtoupper($p['status']) === 'ACTIVE'): ?>
                                    <form method="post"
                                          class="inline"
                                          onsubmit="return confirm('Deactivate this product?');">

                                        <input type="hidden"
                                               name="product_id"
                                               value="<?= (int)$p['product_id'] ?>">

                                        <button type="submit"
                                                name="deactivate_product"
                                                class="px-3 py-1 bg-red-600 hover:bg-red-700 text-white rounded-lg text-sm">
                                            Remove
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <span class="text-slate-400 text-sm">
                                        Removed
                                    </span>
                                <?php endif; ?>

                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>

                </table>
            </div>

        </div>

    </main>
</div>

</body>
</html>