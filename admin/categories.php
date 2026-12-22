<?php

require_once __DIR__ . '/../includes/admin_auth.php';
require_once __DIR__ . '/../config/database.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = '';
$messageType = 'info';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        http_response_code(403);
        exit('Invalid security token.');
    }

    $action = $_POST['action'] ?? '';
    $name = trim($_POST['category_name'] ?? '');
    $description = trim($_POST['description'] ?? '');

    try {

        if ($action === 'add') {

            if ($name === '') {
                throw new InvalidArgumentException(
                    'Category name is required.'
                );
            }

            $stmt = $pdo->prepare(
                "INSERT INTO categories (category_name, description)
                 VALUES (:name, :description)"
            );

            $stmt->execute([
                ':name' => $name,
                ':description' => $description
            ]);

            $message = 'Category added successfully.';

        } elseif ($action === 'update') {

            $id = filter_input(
                INPUT_POST,
                'category_id',
                FILTER_VALIDATE_INT
            );

            if (!$id || $name === '') {
                throw new InvalidArgumentException(
                    'Valid category ID and name are required.'
                );
            }

            $stmt = $pdo->prepare(
                "UPDATE categories
                 SET category_name = :name,
                     description = :description
                 WHERE id = :id"
            );

            $stmt->execute([
                ':name' => $name,
                ':description' => $description,
                ':id' => $id
            ]);

            $message = 'Category updated successfully.';

        } elseif ($action === 'delete') {

            $id = filter_input(
                INPUT_POST,
                'category_id',
                FILTER_VALIDATE_INT
            );

            if (!$id) {
                throw new InvalidArgumentException(
                    'Invalid category ID.'
                );
            }

            $stmt = $pdo->prepare(
                "DELETE FROM categories WHERE id = :id"
            );

            $stmt->execute([':id' => $id]);

            $message = $stmt->rowCount() > 0
                ? 'Category deleted successfully.'
                : 'Category not found.';

        } else {
            throw new InvalidArgumentException('Invalid action.');
        }

    } catch (InvalidArgumentException $e) {

        $message = $e->getMessage();
        $messageType = 'warning';

    } catch (PDOException $e) {

        // Category may be used by existing services
        if ($e->getCode() === '23000') {
            $message = 'Cannot delete or duplicate this category. '
                     . 'Check whether it already exists or is being used.';
        } else {
            $message = 'A database error occurred.';
        }

        $messageType = 'danger';
    }
}

// Fetch categories
$stmt = $pdo->query(
    "SELECT id, category_name, description
     FROM categories
     ORDER BY category_name ASC"
);

$categories = $stmt->fetchAll();

$pageTitle = 'Manage Categories';

require_once __DIR__ . '/../includes/header.php';

?>

<div class="container py-5">

    <h1 class="fw-bold">Manage Categories</h1>

    <p class="text-muted">
        Add, edit and manage ServiceHub service categories.
    </p>

    <?php if ($message): ?>
        <div class="alert alert-<?= $messageType ?>">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>

    <!-- Add Category Form -->
    <div class="card shadow-sm mb-4">

        <div class="card-body">

            <h5>Add New Category</h5>

            <form method="POST">

                <input type="hidden"
                       name="csrf_token"
                       value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                <input type="hidden" name="action" value="add">

                <div class="mb-3">
                    <label class="form-label">Category Name</label>

                    <input type="text"
                           name="category_name"
                           class="form-control"
                           maxlength="100"
                           required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Description</label>

                    <textarea name="description"
                              class="form-control"
                              rows="3"></textarea>
                </div>

                <button type="submit" class="btn btn-primary">
                    Add Category
                </button>

            </form>

        </div>

    </div>

    <!-- Existing Categories -->
    <div class="card shadow-sm">

        <div class="card-body">

            <h5 class="mb-3">Existing Categories</h5>

            <div class="table-responsive">

                <table class="table table-bordered align-middle">

                    <thead class="table-dark">
                        <tr>
                            <th>ID</th>
                            <th>Category</th>
                            <th>Description</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php foreach ($categories as $category): ?>

                        <tr>

                            <td><?= (int) $category['id'] ?></td>

                            <td>
                                <form method="POST">

                                    <input type="hidden"
                                           name="csrf_token"
                                           value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                                    <input type="hidden"
                                           name="category_id"
                                           value="<?= (int) $category['id'] ?>">

                                    <input type="hidden"
                                           name="action"
                                           value="update">

                                    <input type="text"
                                           name="category_name"
                                           class="form-control mb-2"
                                           maxlength="100"
                                           value="<?= htmlspecialchars($category['category_name']) ?>"
                                           required>

                                    <textarea name="description"
                                              class="form-control"
                                              rows="2"><?= htmlspecialchars($category['description'] ?? '') ?></textarea>

                                    <button class="btn btn-success btn-sm mt-2">
                                        Save Changes
                                    </button>

                                </form>
                            </td>

                            <td>
                                <?= htmlspecialchars($category['description'] ?? '') ?>
                            </td>

                            <td>

                                <form method="POST"
                                      onsubmit="return confirm('Delete this category?');">

                                    <input type="hidden"
                                           name="csrf_token"
                                           value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                                    <input type="hidden"
                                           name="category_id"
                                           value="<?= (int) $category['id'] ?>">

                                    <input type="hidden"
                                           name="action"
                                           value="delete">

                                    <button class="btn btn-danger btn-sm">
                                        Delete
                                    </button>

                                </form>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                    <?php if (count($categories) === 0): ?>

                        <tr>
                            <td colspan="4" class="text-center">
                                No categories found.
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
