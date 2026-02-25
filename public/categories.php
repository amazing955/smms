<?php
require_once __DIR__ . "/../app/config/auth.php";
requireLogin();
requireRole('ADMIN');

require_once __DIR__ . "/../app/config/database.php";
$db = new Database();
$conn = $db->connect();

$flash = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['category_name'])) {
    $name = trim($_POST['category_name']);
    if ($name === '') {
        $flash = ['error'=>'Category required'];
    } else {
        try {
            $stmt = $conn->prepare("INSERT INTO categories (category_name) VALUES (?)");
            $stmt->execute([$name]);
            $flash = ['success'=>'Category added'];
        } catch (PDOException $e) {
            $flash = ['error'=>'Unable to add category'];
        }
    }
    header("Location: categories.php");
    exit;
}

$stmt = $conn->query("SELECT category_id, category_name FROM categories ORDER BY category_name");
$cats = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Categories</title>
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

            <a href="categories.php"
               class="block px-4 py-2 rounded bg-blue-600 text-white">
               Categories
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
                Categories
            </h1>
            <p class="text-slate-500">
                Manage system product categories.
            </p>
        </div>

        <!-- Flash Messages -->
        <?php if ($flash): ?>
            <?php if (isset($flash['error'])): ?>
                <div class="mb-6 p-4 bg-red-100 text-red-700 rounded-lg">
                    <?= htmlspecialchars($flash['error']) ?>
                </div>
            <?php else: ?>
                <div class="mb-6 p-4 bg-green-100 text-green-700 rounded-lg">
                    <?= htmlspecialchars($flash['success']) ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">

            <!-- Add Category Card -->
            <div class="bg-white rounded-xl shadow p-6">
                <h2 class="text-xl font-semibold mb-4">
                    Add New Category
                </h2>

                <form method="post" class="space-y-4">
                    <div>
                        <label class="block text-sm text-slate-600 mb-1">
                            Category Name
                        </label>
                        <input name="category_name"
                               class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500 focus:outline-none">
                    </div>

                    <button type="submit"
                            class="px-5 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg">
                        Add Category
                    </button>
                </form>
            </div>

            <!-- Category List Card -->
            <div class="bg-white rounded-xl shadow p-6">
                <h2 class="text-xl font-semibold mb-4">
                    Existing Categories
                </h2>

                <?php if (empty($cats)): ?>
                    <div class="text-center text-slate-400 py-10">
                        No categories available.
                    </div>
                <?php else: ?>
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead>
                                <tr class="border-b">
                                    <th class="text-left py-3">ID</th>
                                    <th class="text-left py-3">Name</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($cats as $c): ?>
                                    <tr class="border-b hover:bg-slate-50">
                                        <td class="py-3">
                                            <?= (int)$c['category_id'] ?>
                                        </td>
                                        <td class="py-3">
                                            <?= htmlspecialchars($c['category_name']) ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

        </div>

    </main>

</div>

</body>
</html>