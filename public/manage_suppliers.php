<?php
require_once __DIR__ . "/../app/config/auth.php";

requireLogin();
requireRole('MANAGER');

require_once __DIR__ . "/../app/config/database.php";
$db = new Database();
$conn = $db->connect();

$successMsg = $_SESSION['supplier_success'] ?? null;
$errorMsg = $_SESSION['supplier_error'] ?? null;
unset($_SESSION['supplier_success'], $_SESSION['supplier_error']);

// Handle add supplier
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_supplier') {
    $supplierName = trim($_POST['supplier_name'] ?? '');
    $contactPerson = trim($_POST['contact_person'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $country = trim($_POST['country'] ?? '');

    if ($supplierName) {
        try {
            // Check if supplier already exists
            $stmt = $conn->prepare("SELECT supplier_id FROM suppliers WHERE supplier_name = ?");
            $stmt->execute([$supplierName]);
            if ($stmt->fetch()) {
                $_SESSION['supplier_error'] = 'Supplier name already exists.';
                header('Location: manage_suppliers.php');
                exit;
            }

            $stmt = $conn->prepare("
                INSERT INTO suppliers (supplier_name, contact_person, email, phone, address, city, country)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$supplierName, $contactPerson, $email, $phone, $address, $city, $country]);

            $_SESSION['supplier_success'] = 'Supplier added successfully.';
        } catch (PDOException $e) {
            $_SESSION['supplier_error'] = 'Error adding supplier.';
        }
        header('Location: manage_suppliers.php');
        exit;
    }
}

// Handle update supplier
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_supplier') {
    $supplierId = (int)($_POST['supplier_id'] ?? 0);
    $supplierName = trim($_POST['supplier_name'] ?? '');
    $contactPerson = trim($_POST['contact_person'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $country = trim($_POST['country'] ?? '');
    $status = trim($_POST['status'] ?? 'ACTIVE');

    if ($supplierId && $supplierName) {
        try {
            // Check if name is taken by another supplier
            $stmt = $conn->prepare("SELECT supplier_id FROM suppliers WHERE supplier_name = ? AND supplier_id != ?");
            $stmt->execute([$supplierName, $supplierId]);
            if ($stmt->fetch()) {
                $_SESSION['supplier_error'] = 'Supplier name already exists.';
                header('Location: manage_suppliers.php');
                exit;
            }

            $stmt = $conn->prepare("
                UPDATE suppliers 
                SET supplier_name = ?, contact_person = ?, email = ?, phone = ?, address = ?, city = ?, country = ?, status = ?
                WHERE supplier_id = ?
            ");
            $stmt->execute([$supplierName, $contactPerson, $email, $phone, $address, $city, $country, $status, $supplierId]);

            $_SESSION['supplier_success'] = 'Supplier updated successfully.';
        } catch (PDOException $e) {
            $_SESSION['supplier_error'] = 'Error updating supplier.';
        }
        header('Location: manage_suppliers.php');
        exit;
    }
}

// Handle delete supplier
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_supplier') {
    $supplierId = (int)($_POST['supplier_id'] ?? 0);

    if ($supplierId) {
        try {
            $stmt = $conn->prepare("DELETE FROM suppliers WHERE supplier_id = ?");
            $stmt->execute([$supplierId]);

            $_SESSION['supplier_success'] = 'Supplier deleted.';
        } catch (PDOException $e) {
            $_SESSION['supplier_error'] = 'Error deleting supplier.';
        }
        header('Location: manage_suppliers.php');
        exit;
    }
}

// Fetch all suppliers
try {
    $stmt = $conn->prepare("
        SELECT * FROM suppliers
        ORDER BY created_at DESC
    ");
    $stmt->execute();
    $suppliers = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $suppliers = [];
}

$editSupplier = null;
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $supplierId = (int)$_GET['edit'];
    try {
        $stmt = $conn->prepare("SELECT * FROM suppliers WHERE supplier_id = ?");
        $stmt->execute([$supplierId]);
        $editSupplier = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $editSupplier = null;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Suppliers</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-slate-100 font-sans">

<div class="flex min-h-screen">

    <!-- Sidebar -->
    <aside class="w-64 bg-slate-900 text-white flex flex-col">
        <div class="p-6 text-xl font-bold border-b border-slate-700">
            Manager Panel
        </div>

        <nav class="flex-1 px-4 py-6 space-y-2">
            <a href="manager_dashboard.php"
               class="block px-4 py-2 rounded hover:bg-slate-800 transition">
               Dashboard
            </a>

            <a href="manage_employees.php"
               class="block px-4 py-2 rounded hover:bg-slate-800 transition">
               Manage Employees
            </a>

            <a href="manage_suppliers.php"
               class="block px-4 py-2 rounded bg-blue-600 text-white">
               Manage Suppliers
            </a>

            <a href="approve_users.php"
               class="block px-4 py-2 rounded hover:bg-slate-800 transition">
               Approve Users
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
                Supplier Management
            </h1>
            <p class="text-slate-500">
                Add, update, and manage suppliers.
            </p>
        </div>

        <!-- Flash Messages -->
        <?php if ($successMsg): ?>
            <div class="mb-4 p-4 bg-green-100 text-green-700 rounded-lg">
                <?= htmlspecialchars($successMsg) ?>
            </div>
        <?php endif; ?>

        <?php if ($errorMsg): ?>
            <div class="mb-4 p-4 bg-red-100 text-red-700 rounded-lg">
                <?= htmlspecialchars($errorMsg) ?>
            </div>
        <?php endif; ?>

        <div class="grid lg:grid-cols-3 gap-8">

            <!-- Form Card -->
            <div class="bg-white p-6 rounded-xl shadow">

                <h2 class="text-lg font-semibold mb-4">
                    <?= $editSupplier ? 'Edit Supplier' : 'Add Supplier' ?>
                </h2>

                <form method="POST" class="space-y-4">
                    <input type="hidden" name="action"
                           value="<?= $editSupplier ? 'update_supplier' : 'add_supplier' ?>">

                    <?php if ($editSupplier): ?>
                        <input type="hidden" name="supplier_id"
                               value="<?= (int)$editSupplier['supplier_id'] ?>">
                    <?php endif; ?>

                    <input type="text" name="supplier_name"
                           placeholder="Supplier Name *"
                           required
                           value="<?= htmlspecialchars($editSupplier['supplier_name'] ?? '') ?>"
                           class="w-full px-3 py-2 border rounded-lg">

                    <input type="text" name="contact_person"
                           placeholder="Contact Person"
                           value="<?= htmlspecialchars($editSupplier['contact_person'] ?? '') ?>"
                           class="w-full px-3 py-2 border rounded-lg">

                    <input type="email" name="email"
                           placeholder="Email"
                           value="<?= htmlspecialchars($editSupplier['email'] ?? '') ?>"
                           class="w-full px-3 py-2 border rounded-lg">

                    <input type="tel" name="phone"
                           placeholder="Phone"
                           value="<?= htmlspecialchars($editSupplier['phone'] ?? '') ?>"
                           class="w-full px-3 py-2 border rounded-lg">

                    <input type="text" name="address"
                           placeholder="Address"
                           value="<?= htmlspecialchars($editSupplier['address'] ?? '') ?>"
                           class="w-full px-3 py-2 border rounded-lg">

                    <input type="text" name="city"
                           placeholder="City"
                           value="<?= htmlspecialchars($editSupplier['city'] ?? '') ?>"
                           class="w-full px-3 py-2 border rounded-lg">

                    <input type="text" name="country"
                           placeholder="Country"
                           value="<?= htmlspecialchars($editSupplier['country'] ?? '') ?>"
                           class="w-full px-3 py-2 border rounded-lg">

                    <?php if ($editSupplier): ?>
                        <select name="status"
                                class="w-full px-3 py-2 border rounded-lg">
                            <option value="ACTIVE"
                                <?= ($editSupplier['status'] ?? '') === 'ACTIVE' ? 'selected' : '' ?>>
                                Active
                            </option>
                            <option value="INACTIVE"
                                <?= ($editSupplier['status'] ?? '') === 'INACTIVE' ? 'selected' : '' ?>>
                                Inactive
                            </option>
                        </select>
                    <?php endif; ?>

                    <button type="submit"
                            class="w-full py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg">
                        <?= $editSupplier ? 'Update Supplier' : 'Add Supplier' ?>
                    </button>

                    <?php if ($editSupplier): ?>
                        <a href="manage_suppliers.php"
                           class="block text-center mt-2 text-sm text-slate-500 hover:underline">
                            Cancel
                        </a>
                    <?php endif; ?>

                </form>

            </div>

            <!-- Table Card -->
            <div class="lg:col-span-2 bg-white p-6 rounded-xl shadow">

                <h2 class="text-lg font-semibold mb-4">
                    Suppliers (<?= count($suppliers) ?>)
                </h2>

                <div class="overflow-x-auto">
                    <table class="w-full border-collapse">
                        <thead>
                            <tr class="bg-slate-100 text-left">
                                <th class="p-3">Name</th>
                                <th class="p-3">Phone</th>
                                <th class="p-3">Email</th>
                                <th class="p-3">Status</th>
                                <th class="p-3 text-center">Actions</th>
                            </tr>
                        </thead>

                        <tbody>
                        <?php foreach ($suppliers as $supplier): ?>
                            <tr class="border-t hover:bg-slate-50">

                                <td class="p-3 font-medium">
                                    <?= htmlspecialchars($supplier['supplier_name']) ?>
                                </td>

                                <td class="p-3">
                                    <?= htmlspecialchars($supplier['phone'] ?? '—') ?>
                                </td>

                                <td class="p-3">
                                    <?= htmlspecialchars($supplier['email'] ?? '—') ?>
                                </td>

                                <td class="p-3">
                                    <span class="px-2 py-1 text-xs rounded
                                        <?= ($supplier['status'] ?? 'ACTIVE') === 'ACTIVE'
                                            ? 'bg-green-100 text-green-700'
                                            : 'bg-red-100 text-red-700' ?>">
                                        <?= htmlspecialchars($supplier['status'] ?? 'ACTIVE') ?>
                                    </span>
                                </td>

                                <td class="p-3 text-center">
                                    <a href="manage_suppliers.php?edit=<?= (int)$supplier['supplier_id'] ?>"
                                       class="px-3 py-1 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm">
                                       Edit
                                    </a>

                                    <form method="POST"
                                          class="inline"
                                          onsubmit="return confirm('Delete this supplier?');">

                                        <input type="hidden" name="action" value="delete_supplier">
                                        <input type="hidden" name="supplier_id"
                                               value="<?= (int)$supplier['supplier_id'] ?>">

                                        <button type="submit"
                                                class="px-3 py-1 bg-red-600 hover:bg-red-700 text-white rounded-lg text-sm">
                                            Delete
                                        </button>

                                    </form>
                                </td>

                            </tr>
                        <?php endforeach; ?>
                        </tbody>

                    </table>
                </div>

            </div>

        </div>

    </main>
</div>

</body>
</html>