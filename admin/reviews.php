<?php

require_once __DIR__ . '/../includes/admin_auth.php';
require_once __DIR__ . '/../config/database.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$message = isset($_GET['deleted']) ? 'Review removed.' : '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        http_response_code(403);
        exit('Invalid security token.');
    }
    $reviewId = filter_input(INPUT_POST, 'review_id', FILTER_VALIDATE_INT);
    if (!$reviewId) {
        $message = 'Invalid review.';
    } else {
        $delete = $pdo->prepare('DELETE FROM reviews WHERE id = :id');
        $delete->execute(['id' => $reviewId]);
        if ($delete->rowCount()) {
            header('Location: ' . BASE_URL . '/admin/reviews.php?deleted=1');
            exit;
        }
        $message = 'Review not found.';
    }
}

$sql = "SELECT
            r.id,
            r.rating,
            r.comment,
            r.created_at,
            b.id AS booking_id,
            b.booking_date,
            cu.full_name AS customer_name,
            pp.business_name,
            pu.full_name AS provider_name,
            s.service_name
        FROM reviews r
        INNER JOIN bookings b ON r.booking_id = b.id
        INNER JOIN users cu ON r.customer_id = cu.id
        INNER JOIN provider_profiles pp ON r.provider_id = pp.id
        INNER JOIN users pu ON pp.user_id = pu.id
        INNER JOIN services s ON b.service_id = s.id
        ORDER BY r.created_at DESC, r.id DESC";

$reviews = $pdo->query($sql)->fetchAll();

$pageTitle = 'Manage Reviews';

require_once __DIR__ . '/../includes/header.php';

?>

<div class="container py-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="fw-bold">Manage Reviews</h1>
            <p class="text-muted mb-0">View customer feedback for completed services.</p>
        </div>
        <a href="dashboard.php" class="btn btn-secondary">Back to Dashboard</a>
    </div>
    <?php if ($message !== ''): ?><div class="alert alert-info"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>

    <div class="card shadow-sm">
        <div class="card-body">
            <h5 class="mb-3">Customer Reviews (<?= count($reviews) ?>)</h5>

            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle">
                    <thead class="table-dark">
                        <tr>
                            <th>ID</th>
                            <th>Rating</th>
                            <th>Review</th>
                            <th>Customer</th>
                            <th>Provider</th>
                            <th>Service</th>
                            <th>Booking Date</th>
                            <th>Submitted</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if ($reviews): ?>
                        <?php foreach ($reviews as $review): ?>
                            <tr>
                                <td><?= (int) $review['id'] ?></td>
                                <td><?= (int) $review['rating'] ?>/5</td>
                                <td><?= nl2br(htmlspecialchars($review['comment'] ?? '', ENT_QUOTES, 'UTF-8')) ?></td>
                                <td><?= htmlspecialchars($review['customer_name'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td>
                                    <?= htmlspecialchars($review['business_name'], ENT_QUOTES, 'UTF-8') ?><br>
                                    <small><?= htmlspecialchars($review['provider_name'], ENT_QUOTES, 'UTF-8') ?></small>
                                </td>
                                <td><?= htmlspecialchars($review['service_name'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($review['booking_date'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($review['created_at'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                                <td>
                                    <form method="POST" onsubmit="return confirm('Remove this review?')">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="review_id" value="<?= (int) $review['id'] ?>">
                                        <button class="btn btn-sm btn-outline-danger">Remove</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="9" class="text-center py-4">No reviews found.</td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
