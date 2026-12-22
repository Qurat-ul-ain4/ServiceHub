<?php

require_once __DIR__ . '/../includes/admin_auth.php';
require_once __DIR__ . '/../config/database.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$actionMessage = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        http_response_code(403);
        exit('Invalid security token.');
    }
    $userId = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT);
    $fullName = trim($_POST['full_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    if (!$userId || $fullName === '' || strlen($fullName) > 100 || strlen($phone) > 20) {
        $actionMessage = 'Enter a valid name and phone number.';
    } else {
        try {
            $update = $pdo->prepare('UPDATE users SET full_name = :full_name, phone = :phone WHERE id = :id');
            $update->execute(['full_name' => $fullName, 'phone' => $phone !== '' ? $phone : null, 'id' => $userId]);
            header('Location: ' . BASE_URL . '/admin/users.php?updated=1');
            exit;
        } catch (PDOException $e) {
            error_log('Admin user update failed: ' . $e->getMessage());
            $actionMessage = 'Could not update this user.';
        }
    }
}
if (isset($_GET['updated'])) $actionMessage = 'User details updated.';

// Get search and filter values
$search = trim($_GET['search'] ?? '');
$role = $_GET['role'] ?? 'all';

// Allowed roles
$allowedRoles = ['all', 'customer', 'provider', 'admin'];

if (!in_array($role, $allowedRoles, true)) {
    $role = 'all';
}

// Build database query
$sql = "SELECT
            id,
            full_name,
            email,
            phone,
            role,
            created_at
        FROM users";

$conditions = [];
$params = [];

// Search by name or email
if ($search !== '') {

    $conditions[] = "(full_name LIKE :search_name
                      OR email LIKE :search_email)";

    $params[':search_name'] = '%' . $search . '%';
    $params[':search_email'] = '%' . $search . '%';
}

// Filter by role
if ($role !== 'all') {

    $conditions[] = "role = :role";
    $params[':role'] = $role;
}

// Apply conditions
if (!empty($conditions)) {
    $sql .= " WHERE " . implode(" AND ", $conditions);
}

$sql .= " ORDER BY created_at DESC";

// Execute query securely
$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$users = $stmt->fetchAll();

// Page layout
$pageTitle = 'Manage Users';

require_once __DIR__ . '/../includes/header.php';

?>


<div class="container py-5">

    <h1 class="fw-bold">Manage Users</h1>

    <p class="text-muted">
        Search accounts and update their name or phone details.
    </p>

    <?php if ($actionMessage !== ''): ?><div class="alert alert-info"><?= htmlspecialchars($actionMessage, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>

    <!-- Search and Filter -->
    <div class="card shadow-sm my-4">

        <div class="card-body">

            <form method="GET" class="row g-3">

                <div class="col-md-6">

                    <label class="form-label">Search Users</label>

                    <input type="text"
                           name="search"
                           class="form-control"
                           placeholder="Enter name or email"
                           value="<?= htmlspecialchars($search) ?>">

                </div>

                <div class="col-md-4">

                    <label class="form-label">Filter by Role</label>

                    <select name="role" class="form-select">

                        <option value="all"
                            <?= $role === 'all' ? 'selected' : '' ?>>
                            All Roles
                        </option>

                        <option value="customer"
                            <?= $role === 'customer' ? 'selected' : '' ?>>
                            Customers
                        </option>

                        <option value="provider"
                            <?= $role === 'provider' ? 'selected' : '' ?>>
                            Providers
                        </option>

                        <option value="admin"
                            <?= $role === 'admin' ? 'selected' : '' ?>>
                            Administrators
                        </option>

                    </select>

                </div>

                <div class="col-md-2 d-flex align-items-end">

                    <button type="submit"
                            class="btn btn-primary w-100">
                        Search
                    </button>

                </div>

            </form>

        </div>

    </div>

    <!-- Users Table -->
    <div class="card shadow-sm">

        <div class="card-body">

            <h5 class="mb-3">
                Registered Users (<?= count($users) ?>)
            </h5>

            <div class="table-responsive">

                <table class="table table-bordered table-hover">

                    <thead class="table-dark">

                        <tr>
                            <th>ID</th>
                            <th>Full Name</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Role</th>
                            <th>Registration Date</th>
                            <th>Actions</th>
                        </tr>

                    </thead>

                    <tbody>

                    <?php if (!empty($users)): ?>

                        <?php foreach ($users as $user): ?>

                            <tr>

                                <td>
                                    <?= (int) $user['id'] ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($user['full_name']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($user['email']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($user['phone'] ?? '') ?>
                                </td>

                                <td>
                                    <span class="badge bg-secondary">
                                        <?= htmlspecialchars(ucfirst($user['role'])) ?>
                                    </span>
                                </td>

                                <td>
                                    <?= htmlspecialchars($user['created_at']) ?>
                                </td>

                                <td>
                                    <form method="POST" class="d-grid gap-2">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="user_id" value="<?= (int) $user['id'] ?>">
                                        <input class="form-control form-control-sm" name="full_name" maxlength="100" aria-label="Full name" value="<?= htmlspecialchars($user['full_name'], ENT_QUOTES, 'UTF-8') ?>" required>
                                        <input class="form-control form-control-sm" name="phone" maxlength="20" aria-label="Phone" value="<?= htmlspecialchars($user['phone'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                                        <button class="btn btn-sm btn-outline-primary">Save details</button>
                                    </form>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="7" class="text-center">
                                No users found.
                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>

    </div>

</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
