<?php
require_once __DIR__ . "/../app/config/auth.php";
requireLogin();
requireRole('ADMIN');

require_once __DIR__ . "/../app/config/database.php";
$db = new Database();
$conn = $db->connect();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['inventory_id']) && isset($_POST['quantity'])) {
    $iid = (int)$_POST['inventory_id'];
    $qty = (int)$_POST['quantity'];
    $stmt = $conn->prepare("UPDATE inventory SET quantity = ?, last_updated = NOW() WHERE inventory_id = ?");
    $stmt->execute([$qty, $iid]);
    header("Location: inventory.php");
    exit;
}

$stmt = $conn->query("
    SELECT i.inventory_id, p.product_name, i.quantity, i.reorder_level
    FROM inventory i
    JOIN product p ON i.product_id = p.product_id
    ORDER BY p.product_name
");
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<?php
$totalProducts = count($rows);
$totalItems = 0;
$lowStockCount = 0;

foreach ($rows as $r) {
    $totalItems += (int)$r['quantity'];

    if ((int)$r['quantity'] <= (int)$r['reorder_level']) {
        $lowStockCount++;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Inventory — Admin</title>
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

            <a href="inventory.php"
               class="block px-4 py-2 rounded bg-blue-600 text-white">
               Inventory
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
                Inventory Management
            </h1>
            <p class="text-slate-500">
                Update product stock levels.
            </p>
        </div>

        <!-- Table Card -->
        <div class="bg-white rounded-xl shadow p-6">

            <div class="overflow-x-auto">
                <!-- Statistics Cards -->
<div class="grid md:grid-cols-3 gap-6 mb-8">

    <div class="bg-white p-6 rounded-xl shadow">
        <p class="text-sm text-slate-500">Total Products</p>
        <h2 class="text-2xl font-bold text-slate-800">
            <?= $totalProducts ?>
        </h2>
    </div>

    <div class="bg-white p-6 rounded-xl shadow">
        <p class="text-sm text-slate-500">Total Stock Items</p>
        <h2 class="text-2xl font-bold text-blue-600">
            <?= $totalItems ?>
        </h2>
    </div>

    <div class="bg-white p-6 rounded-xl shadow">
        <p class="text-sm text-slate-500">Low Stock Products</p>
        <h2 class="text-2xl font-bold text-red-600">
            <?= $lowStockCount ?>
        </h2>
    </div>

</div>
                <table class="w-full border-collapse">
                    <thead>
                        <tr class="bg-slate-100 text-left">
                            <th class="p-3">Product</th>
                            <th class="p-3 text-right">Quantity</th>
                            <th class="p-3 text-right">Reorder Level</th>
                            <th class="p-3 text-center">Actions</th>
                        </tr>
                    </thead>

                    <tbody>
                    <?php foreach ($rows as $r): ?>
                        <tr class="border-t 
    <?= ((int)$r['quantity'] <= (int)$r['reorder_level']) 
        ? 'bg-red-50' 
        : '' ?>">
                            <td class="p-3">
                                <?= htmlspecialchars($r['product_name']) ?>
                            </td>

                            <td class="p-3 text-right">
                                <?= (int)$r['quantity'] ?>
                            </td>

                            <td class="p-3 text-right">
                                <?= (int)$r['reorder_level'] ?>
                            </td>

                            <td class="p-3 text-center">
                                <form method="post"
                                      class="flex justify-center gap-2 items-center">

                                    <input type="hidden"
                                           name="inventory_id"
                                           value="<?= (int)$r['inventory_id'] ?>">

                                    <input type="number"
                                           name="quantity"
                                           value="<?= (int)$r['quantity'] ?>"
                                           min="0"
                                           class="w-24 px-2 py-1 border rounded-lg">

                                    <button type="submit"
                                            class="px-3 py-1 bg-blue-600 hover:bg-blue-700 text-white rounded-lg">
                                        Update
                                    </button>

                                </form>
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