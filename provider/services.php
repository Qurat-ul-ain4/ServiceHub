<?php
require_once __DIR__ . '/../includes/provider_auth.php';
require_once __DIR__ . '/../config/database.php';

$profileStmt = $pdo->prepare('SELECT id, business_name, approval_status FROM provider_profiles WHERE user_id = :user_id LIMIT 1');
$profileStmt->execute(['user_id' => (int) $_SESSION['user_id']]);
$profile = $profileStmt->fetch();
if (!$profile) {
    http_response_code(403);
    exit('Provider profile not found. Contact an administrator.');
}

$error = '';
$message = isset($_GET['saved']) ? 'Service listing saved.' : '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        http_response_code(403);
        exit('Invalid security token.');
    }
    if ($profile['approval_status'] !== 'approved') {
        http_response_code(403);
        exit('Your provider account must be approved before managing listings.');
    }

    $action = $_POST['action'] ?? '';
    $serviceId = filter_input(INPUT_POST, 'service_id', FILTER_VALIDATE_INT);
    if ($action === 'toggle' && $serviceId) {
        $stmt = $pdo->prepare('UPDATE services SET is_active = IF(is_active = 1, 0, 1) WHERE id = :id AND provider_id = :provider_id');
        $stmt->execute(['id' => $serviceId, 'provider_id' => (int) $profile['id']]);
        if ($stmt->rowCount()) {
            header('Location: ' . BASE_URL . '/provider/services.php?saved=1');
            exit;
        }
        $error = 'Service not found or its status did not change.';
    } elseif (in_array($action, ['create', 'update'], true)) {
        $name = trim($_POST['service_name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $categoryId = filter_var($_POST['category_id'] ?? null, FILTER_VALIDATE_INT);
        $priceInput = trim($_POST['price'] ?? '');
        if ($name === '' || strlen($name) > 150 || !$categoryId || !is_numeric($priceInput) || (float) $priceInput < 0 || strlen($description) > 5000) {
            $error = 'Enter a service name, valid category, non-negative price, and description under 5,000 characters.';
        } else {
            $categoryCheck = $pdo->prepare('SELECT id FROM categories WHERE id = :id');
            $categoryCheck->execute(['id' => $categoryId]);
            if (!$categoryCheck->fetchColumn()) {
                $error = 'Select a valid category.';
            } else {
                try {
                    if ($action === 'create') {
                        $stmt = $pdo->prepare('INSERT INTO services (provider_id, category_id, service_name, description, price, is_active) VALUES (:provider_id, :category_id, :service_name, :description, :price, 1)');
                        $stmt->execute(['provider_id' => (int) $profile['id'], 'category_id' => $categoryId, 'service_name' => $name, 'description' => $description !== '' ? $description : null, 'price' => number_format((float) $priceInput, 2, '.', '')]);
                    } elseif ($serviceId) {
                        $stmt = $pdo->prepare('UPDATE services SET category_id = :category_id, service_name = :service_name, description = :description, price = :price WHERE id = :id AND provider_id = :provider_id');
                        $stmt->execute(['category_id' => $categoryId, 'service_name' => $name, 'description' => $description !== '' ? $description : null, 'price' => number_format((float) $priceInput, 2, '.', ''), 'id' => $serviceId, 'provider_id' => (int) $profile['id']]);
                    } else {
                        $error = 'Select a valid service to update.';
                    }
                    if ($error === '') {
                        header('Location: ' . BASE_URL . '/provider/services.php?saved=1');
                        exit;
                    }
                } catch (PDOException $e) {
                    error_log('Provider service save failed: ' . $e->getMessage());
                    $error = 'Could not save the service. Check the values and try again.';
                }
            }
        }
    } else {
        $error = 'Invalid service action.';
    }
}

$categories = $pdo->query('SELECT id, category_name FROM categories ORDER BY category_name')->fetchAll();
$stmt = $pdo->prepare('SELECT s.id, s.category_id, s.service_name, s.description, s.price, s.is_active, c.category_name FROM services s INNER JOIN categories c ON c.id = s.category_id WHERE s.provider_id = :provider_id ORDER BY s.created_at DESC, s.id DESC');
$stmt->execute(['provider_id' => (int) $profile['id']]);
$services = $stmt->fetchAll();
$pageTitle = 'Manage Services';
require_once __DIR__ . '/../includes/header.php';
?>
<main class="container py-5">
    <div class="d-flex justify-content-between align-items-center mb-4"><div><h1 class="fw-bold">Manage Services</h1><p class="text-muted mb-0"><?= htmlspecialchars($profile['business_name'], ENT_QUOTES, 'UTF-8') ?></p></div><a class="btn btn-outline-secondary" href="<?= BASE_URL ?>/provider/dashboard.php">Back to Dashboard</a></div>
    <?php if ($profile['approval_status'] !== 'approved'): ?><div class="alert alert-warning">Your application is <?= htmlspecialchars($profile['approval_status'], ENT_QUOTES, 'UTF-8') ?>. You can create service listings after approval.</div><?php endif; ?>
    <?php if ($message): ?><div class="alert alert-success"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
    <?php if ($profile['approval_status'] === 'approved'): ?>
    <section class="card shadow-sm mb-4"><div class="card-body"><h2 class="h5">Add a Service</h2>
        <?php if (!$categories): ?><p class="mb-0">No categories exist yet. Ask an administrator to add one.</p><?php else: ?>
        <form method="post" class="row g-3"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>"><input type="hidden" name="action" value="create">
            <div class="col-md-6"><label class="form-label" for="new_name">Service name</label><input class="form-control" id="new_name" name="service_name" maxlength="150" required></div>
            <div class="col-md-3"><label class="form-label" for="new_category">Category</label><select class="form-select" id="new_category" name="category_id" required><option value="">Choose</option><?php foreach ($categories as $category): ?><option value="<?= (int) $category['id'] ?>"><?= htmlspecialchars($category['category_name'], ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?></select></div>
            <div class="col-md-3"><label class="form-label" for="new_price">Price (PKR)</label><input class="form-control" type="number" min="0" step="0.01" id="new_price" name="price" required></div>
            <div class="col-12"><label class="form-label" for="new_description">Description</label><textarea class="form-control" id="new_description" name="description" maxlength="5000" rows="2"></textarea></div>
            <div class="col-12"><button class="btn btn-primary">Add Service</button></div>
        </form><?php endif; ?>
    </div></section><?php endif; ?>
    <h2 class="h4">Your Listings</h2>
    <?php if (!$services): ?><div class="alert alert-info">No service listings yet.</div><?php else: ?><div class="row g-3">
    <?php foreach ($services as $service): ?><div class="col-12"><div class="card shadow-sm"><div class="card-body">
        <div class="d-flex justify-content-between"><h3 class="h5"><?= htmlspecialchars($service['service_name'], ENT_QUOTES, 'UTF-8') ?></h3><span class="badge <?= $service['is_active'] ? 'text-bg-success' : 'text-bg-secondary' ?>"><?= $service['is_active'] ? 'Active' : 'Inactive' ?></span></div>
        <?php if ($profile['approval_status'] === 'approved'): ?><form method="post" class="row g-2"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>"><input type="hidden" name="service_id" value="<?= (int) $service['id'] ?>"><input type="hidden" name="action" value="update">
            <div class="col-md-5"><label class="form-label">Service name</label><input class="form-control" name="service_name" maxlength="150" value="<?= htmlspecialchars($service['service_name'], ENT_QUOTES, 'UTF-8') ?>" required></div>
            <div class="col-md-3"><label class="form-label">Category</label><select class="form-select" name="category_id" required><?php foreach ($categories as $category): ?><option value="<?= (int) $category['id'] ?>" <?= (int) $service['category_id'] === (int) $category['id'] ? 'selected' : '' ?>><?= htmlspecialchars($category['category_name'], ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?></select></div>
            <div class="col-md-2"><label class="form-label">Price (PKR)</label><input class="form-control" type="number" min="0" step="0.01" name="price" value="<?= htmlspecialchars($service['price'], ENT_QUOTES, 'UTF-8') ?>" required></div>
            <div class="col-md-2 d-flex align-items-end"><button class="btn btn-primary w-100">Save</button></div>
            <div class="col-12"><label class="form-label">Description</label><textarea class="form-control" name="description" maxlength="5000" rows="2"><?= htmlspecialchars($service['description'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea></div>
        </form>
        <form method="post" class="mt-2"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>"><input type="hidden" name="service_id" value="<?= (int) $service['id'] ?>"><input type="hidden" name="action" value="toggle"><button class="btn btn-outline-secondary btn-sm"><?= $service['is_active'] ? 'Deactivate listing' : 'Activate listing' ?></button></form><?php else: ?><p class="mb-0"><?= htmlspecialchars($service['category_name'], ENT_QUOTES, 'UTF-8') ?> · PKR <?= number_format((float) $service['price'], 2) ?></p><?php endif; ?>
    </div></div></div><?php endforeach; ?></div><?php endif; ?>
</main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
