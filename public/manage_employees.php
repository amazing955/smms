<?php
require_once __DIR__ . "/../app/config/auth.php";

requireLogin();
requireRole('MANAGER');

require_once __DIR__ . "/../app/config/database.php";
$db = new Database();
$conn = $db->connect();

$successMsg = $_SESSION['emp_success'] ?? null;
$errorMsg = $_SESSION['emp_error'] ?? null;
unset($_SESSION['emp_success'], $_SESSION['emp_error']);

// Handle add employee
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_employee') {
    $userId = (int)($_POST['user_id'] ?? 0);
    $empName = trim($_POST['emp_name'] ?? '');
    $empPhone = trim($_POST['emp_phone'] ?? '');
    $empEmail = trim($_POST['emp_email'] ?? '');
    $empSalary = (float)($_POST['emp_salary'] ?? 0);
    $role = trim($_POST['role'] ?? '');
    $shift = trim($_POST['shift'] ?? '');
    $hireDate = trim($_POST['hire_date'] ?? '');

    if ($userId && $empName && $role && $shift) {
        try {
            // Check if user exists
            $stmt = $conn->prepare("SELECT user_id FROM users WHERE user_id = ?");
            $stmt->execute([$userId]);
            if (!$stmt->fetch()) {
                $_SESSION['emp_error'] = 'Selected user does not exist.';
                header('Location: manage_employees.php');
                exit;
            }

            // Check if employee already exists
            $stmt = $conn->prepare("SELECT emp_id FROM employees WHERE user_id = ?");
            $stmt->execute([$userId]);
            if ($stmt->fetch()) {
                $_SESSION['emp_error'] = 'This user is already an employee.';
                header('Location: manage_employees.php');
                exit;
            }

            $stmt = $conn->prepare("
                INSERT INTO employees (user_id, emp_name, emp_phone, emp_email, emp_salary, role, shift, hire_date)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$userId, $empName, $empPhone, $empEmail, $empSalary, $role, $shift, $hireDate ?: null]);

            $_SESSION['emp_success'] = 'Employee added successfully.';
        } catch (PDOException $e) {
            $_SESSION['emp_error'] = 'Error adding employee.';
        }
        header('Location: manage_employees.php');
        exit;
    }
}

// Handle update employee
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_employee') {
    $empId = (int)($_POST['emp_id'] ?? 0);
    $empName = trim($_POST['emp_name'] ?? '');
    $empPhone = trim($_POST['emp_phone'] ?? '');
    $empEmail = trim($_POST['emp_email'] ?? '');
    $empSalary = (float)($_POST['emp_salary'] ?? 0);
    $role = trim($_POST['role'] ?? '');
    $shift = trim($_POST['shift'] ?? '');
    $status = trim($_POST['status'] ?? 'ACTIVE');

    if ($empId && $empName && $role && $shift) {
        try {
            $stmt = $conn->prepare("
                UPDATE employees 
                SET emp_name = ?, emp_phone = ?, emp_email = ?, emp_salary = ?, role = ?, shift = ?, status = ?
                WHERE emp_id = ?
            ");
            $stmt->execute([$empName, $empPhone, $empEmail, $empSalary, $role, $shift, $status, $empId]);

            $_SESSION['emp_success'] = 'Employee updated successfully.';
        } catch (PDOException $e) {
            $_SESSION['emp_error'] = 'Error updating employee.';
        }
        header('Location: manage_employees.php');
        exit;
    }
}

// Handle delete employee
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_employee') {
    $empId = (int)($_POST['emp_id'] ?? 0);

    if ($empId) {
        try {
            $stmt = $conn->prepare("DELETE FROM employees WHERE emp_id = ?");
            $stmt->execute([$empId]);

            $_SESSION['emp_success'] = 'Employee removed.';
        } catch (PDOException $e) {
            $_SESSION['emp_error'] = 'Error deleting employee.';
        }
        header('Location: manage_employees.php');
        exit;
    }
}

// Fetch all employees
try {
    $stmt = $conn->prepare("
        SELECT e.*, u.username
        FROM employees e
        LEFT JOIN users u ON e.user_id = u.user_id
        ORDER BY e.created_at DESC
    ");
    $stmt->execute();
    $employees = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $employees = [];
}

// Fetch available users (not yet employees)
try {
    $stmt = $conn->prepare("
        SELECT u.user_id, u.username, r.role_name
        FROM users u
        LEFT JOIN roles r ON u.role_id = r.role_id
        WHERE u.user_id NOT IN (SELECT user_id FROM employees)
        AND u.verification_status = 'APPROVED'
        ORDER BY u.username ASC
    ");
    $stmt->execute();
    $availableUsers = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $availableUsers = [];
}

$editEmployee = null;
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $empId = (int)$_GET['edit'];
    try {
        $stmt = $conn->prepare("SELECT * FROM employees WHERE emp_id = ?");
        $stmt->execute([$empId]);
        $editEmployee = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $editEmployee = null;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Employees</title>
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
               class="block px-4 py-2 rounded bg-blue-600 text-white">
               Manage Employees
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
                Employee Management
            </h1>
            <p class="text-slate-500">
                Add, update and manage employees.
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

            <!-- FORM CARD -->
            <div class="bg-white p-6 rounded-xl shadow">

                <h2 class="text-lg font-semibold mb-4">
                    <?= $editEmployee ? 'Edit Employee' : 'Add Employee' ?>
                </h2>

                <form method="POST" class="space-y-4">
                    <input type="hidden" name="action"
                           value="<?= $editEmployee ? 'update_employee' : 'add_employee' ?>">

                    <?php if ($editEmployee): ?>
                        <input type="hidden" name="emp_id"
                               value="<?= (int)$editEmployee['emp_id']; ?>">
                    <?php else: ?>
                        <div>
                            <label class="text-sm text-slate-600">Select User</label>
                            <select name="user_id" required
                                    class="w-full px-3 py-2 border rounded-lg">
                                <option value="">-- Choose User --</option>
                                <?php foreach ($availableUsers as $user): ?>
                                    <option value="<?= (int)$user['user_id']; ?>">
                                        <?= htmlspecialchars($user['username']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php endif; ?>

                    <input type="text" name="emp_name" required
                           placeholder="Full Name"
                           value="<?= htmlspecialchars($editEmployee['emp_name'] ?? '') ?>"
                           class="w-full px-3 py-2 border rounded-lg">

                    <input type="tel" name="emp_phone"
                           placeholder="Phone"
                           value="<?= htmlspecialchars($editEmployee['emp_phone'] ?? '') ?>"
                           class="w-full px-3 py-2 border rounded-lg">

                    <input type="email" name="emp_email"
                           placeholder="Email"
                           value="<?= htmlspecialchars($editEmployee['emp_email'] ?? '') ?>"
                           class="w-full px-3 py-2 border rounded-lg">

                    <input type="number" name="emp_salary" step="0.01"
                           placeholder="Salary"
                           value="<?= $editEmployee['emp_salary'] ?? '' ?>"
                           class="w-full px-3 py-2 border rounded-lg">

                    <select name="role" required
                            class="w-full px-3 py-2 border rounded-lg">
                        <option value="">-- Select Role --</option>
                        <?php foreach (['ADMIN','MANAGER','CASHIER','INVENTORY','ACCOUNTANT'] as $role): ?>
                            <option value="<?= $role ?>"
                                <?= ($editEmployee['role'] ?? '') === $role ? 'selected' : '' ?>>
                                <?= $role ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <select name="shift" required
                            class="w-full px-3 py-2 border rounded-lg">
                        <option value="">-- Select Shift --</option>
                        <?php foreach (['MORNING','AFTERNOON','EVENING','NIGHT'] as $shift): ?>
                            <option value="<?= $shift ?>"
                                <?= ($editEmployee['shift'] ?? '') === $shift ? 'selected' : '' ?>>
                                <?= $shift ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <input type="date" name="hire_date"
                           value="<?= $editEmployee['hire_date'] ?? '' ?>"
                           class="w-full px-3 py-2 border rounded-lg">

                    <button type="submit"
                            class="w-full py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg">
                        <?= $editEmployee ? 'Update Employee' : 'Add Employee' ?>
                    </button>

                    <?php if ($editEmployee): ?>
                        <a href="manage_employees.php"
                           class="block text-center mt-2 py-2 bg-slate-200 rounded-lg">
                            Cancel
                        </a>
                    <?php endif; ?>

                </form>
            </div>

            <!-- TABLE CARD -->
            <div class="lg:col-span-2 bg-white p-6 rounded-xl shadow">

                <h2 class="text-lg font-semibold mb-4">
                    Employees (<?= count($employees) ?>)
                </h2>

                <div class="overflow-x-auto">
                    <table class="w-full border-collapse">
                        <thead>
                            <tr class="bg-slate-100 text-left">
                                <th class="p-3">Name</th>
                                <th class="p-3">Role</th>
                                <th class="p-3">Shift</th>
                                <th class="p-3">Status</th>
                                <th class="p-3 text-right">Salary</th>
                                <th class="p-3 text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($employees as $emp): ?>
                            <tr class="border-t">
                                <td class="p-3">
                                    <?= htmlspecialchars($emp['emp_name']) ?>
                                </td>
                                <td class="p-3">
                                    <?= htmlspecialchars($emp['role']) ?>
                                </td>
                                <td class="p-3">
                                    <?= htmlspecialchars($emp['shift']) ?>
                                </td>
                                <td class="p-3">
                                    <span class="px-2 py-1 text-xs rounded
                                        <?= $emp['status']==='ACTIVE' ? 'bg-green-100 text-green-700' :
                                           ($emp['status']==='INACTIVE' ? 'bg-red-100 text-red-700' :
                                           'bg-yellow-100 text-yellow-700') ?>">
                                        <?= htmlspecialchars($emp['status'] ?? 'ACTIVE') ?>
                                    </span>
                                </td>
                                <td class="p-3 text-right">
                                    <?= $emp['emp_salary'] ? number_format($emp['emp_salary'],2) : '—' ?>
                                </td>
                                <td class="p-3 text-center space-x-2">
                                    <a href="manage_employees.php?edit=<?= (int)$emp['emp_id']; ?>"
                                       class="px-3 py-1 bg-blue-600 text-white rounded-lg text-sm">
                                       Edit
                                    </a>

                                    <form method="POST" class="inline"
                                          onsubmit="return confirm('Remove this employee?');">
                                        <input type="hidden" name="action" value="delete_employee">
                                        <input type="hidden" name="emp_id"
                                               value="<?= (int)$emp['emp_id']; ?>">
                                        <button type="submit"
                                                class="px-3 py-1 bg-red-600 text-white rounded-lg text-sm">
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