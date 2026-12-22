
<?php

require_once __DIR__ . '/../includes/admin_auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/booking_alerts.php';


if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$actionMessage = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        http_response_code(403);
        exit('Invalid security token.');
    }
    $bookingId = filter_input(INPUT_POST, 'booking_id', FILTER_VALIDATE_INT);
    $newStatus = $_POST['new_status'] ?? '';
    if (!$bookingId || !in_array($newStatus, ['pending', 'accepted', 'rejected', 'completed', 'cancelled'], true)) {
        $actionMessage = 'Choose a valid booking status.';
    } else {
        if (shChangeBooking($pdo,(int)$bookingId,'admin',0,$newStatus)) {
        header('Location: ' . BASE_URL . '/admin/bookings.php?updated=1&status=' . urlencode($_GET['status'] ?? 'all'));
        exit;
        }
        $actionMessage='No change saved. Refresh and check the booking status.';
    }
}
if (isset($_GET['updated'])) $actionMessage = 'Booking status updated.';

// Available booking statuses
$statuses = [
    'pending',
    'accepted',
    'rejected',
    'completed',
    'cancelled'
];

// Get selected status from URL
$selectedStatus = $_GET['status'] ?? 'all';

// Validate selected status
if (
    $selectedStatus !== 'all' &&
    !in_array($selectedStatus, $statuses, true)
) {
    $selectedStatus = 'all';
}

// Fetch bookings with related information
$sql = "
    SELECT
        b.id,
        b.booking_date,
        b.booking_time,
        b.address,
        b.notes,
        b.status,
        b.created_at,

        cu.full_name AS customer_name,
        cu.email AS customer_email,

        pu.full_name AS provider_name,
        pp.business_name,

        s.service_name

    FROM bookings b

    INNER JOIN users cu
        ON b.customer_id = cu.id

    INNER JOIN provider_profiles pp
        ON b.provider_id = pp.id

    INNER JOIN users pu
        ON pp.user_id = pu.id

    INNER JOIN services s
        ON b.service_id = s.id
";

// Apply status filter
if ($selectedStatus !== 'all') {
    $sql .= " WHERE b.status = :status";
}

// Show newest bookings first
$sql .= " ORDER BY b.created_at DESC";

$stmt = $pdo->prepare($sql);

if ($selectedStatus !== 'all') {
    $stmt->execute([
        'status' => $selectedStatus
    ]);
} else {
    $stmt->execute();
}

$bookings = $stmt->fetchAll();

$pageTitle = 'Booking Management';

require_once __DIR__ . '/../includes/header.php';

?>

<div class="container py-4">

    <!-- Page Heading -->
    <div class="d-flex justify-content-between align-items-center mb-4">

        <div>
            <h2>Booking Management</h2>

            <p class="text-muted">
                Review booking details, filter by status, and update booking status.
            </p>
        </div>

        <a href="dashboard.php" class="btn btn-secondary">
            Back to Dashboard
        </a>

    </div>

    <?php if ($actionMessage !== ''): ?><div class="alert alert-info"><?= htmlspecialchars($actionMessage, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>


    <!-- Status Filter -->
    <form method="GET" class="mb-4">

        <label for="status" class="form-label">
            Filter by Booking Status
        </label>

        <div class="d-flex gap-2">

            <select
                name="status"
                id="status"
                class="form-select"
            >

                <option
                    value="all"
                    <?= $selectedStatus === 'all' ? 'selected' : '' ?>
                >
                    All Bookings
                </option>

                <?php foreach ($statuses as $status): ?>

                    <option
                        value="<?= htmlspecialchars($status) ?>"
                        <?= $selectedStatus === $status ? 'selected' : '' ?>
                    >
                        <?= ucfirst($status) ?>
                    </option>

                <?php endforeach; ?>

            </select>

            <button type="submit" class="btn btn-primary">
                Filter
            </button>

        </div>

    </form>


    <!-- Total Results -->
    <p>
        <strong>Total Results:</strong>
        <?= count($bookings) ?>
    </p>


    <!-- Bookings Table -->
    <div class="table-responsive">

        <table class="table table-bordered table-striped align-middle">

            <thead class="table-dark">

                <tr>
                    <th>ID</th>
                    <th>Customer</th>
                    <th>Provider</th>
                    <th>Service</th>
                    <th>Date</th>
                    <th>Time</th>
                    <th>Address</th>
                    <th>Notes</th>
                    <th>Status</th>
                    <th>Created At</th>
                            <th>Actions</th>
                </tr>

            </thead>

            <tbody>

                <?php if (!empty($bookings)): ?>

                    <?php foreach ($bookings as $booking): ?>

                        <tr>

                            <!-- Booking ID -->
                            <td>
                                <?= (int) $booking['id'] ?>
                            </td>


                            <!-- Customer Details -->
                            <td>

                                <strong>
                                    <?= htmlspecialchars($booking['customer_name']) ?>
                                </strong>

                                <br>

                                <small>
                                    <?= htmlspecialchars($booking['customer_email']) ?>
                                </small>

                            </td>


                            <!-- Provider Details -->
                            <td>

                                <?= htmlspecialchars($booking['business_name']) ?>

                                <br>

                                <small>
                                    <?= htmlspecialchars($booking['provider_name']) ?>
                                </small>

                            </td>


                            <!-- Service -->
                            <td>
                                <?= htmlspecialchars($booking['service_name']) ?>
                            </td>


                            <!-- Booking Date -->
                            <td>
                                <?= htmlspecialchars($booking['booking_date']) ?>
                            </td>


                            <!-- Booking Time -->
                            <td>
                                <?= htmlspecialchars($booking['booking_time']) ?>
                            </td>


                            <!-- Address -->
                            <td>
                                <?= htmlspecialchars($booking['address']) ?>
                            </td>


                            <!-- Customer Notes -->
                            <td>
                                <?= htmlspecialchars($booking['notes'] ?? '') ?>
                            </td>


                            <!-- Booking Status -->
                            <td>

                                <?php

                                $badgeClasses = [
                                    'pending' => 'bg-warning text-dark',
                                    'accepted' => 'bg-primary',
                                    'rejected' => 'bg-danger',
                                    'completed' => 'bg-success',
                                    'cancelled' => 'bg-secondary'
                                ];

                                $badgeClass = $badgeClasses[$booking['status']]
                                    ?? 'bg-secondary';

                                ?>

                                <span class="badge <?= $badgeClass ?>">

                                    <?= htmlspecialchars(
                                        ucfirst($booking['status'])
                                    ) ?>

                                </span>

                            </td>


                            <!-- Booking Creation Date -->
                            <td>
                                <?= htmlspecialchars($booking['created_at']) ?>
                            </td>

                            <td>
                                <form method="POST" class="d-grid gap-2">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                                    <input type="hidden" name="booking_id" value="<?= (int) $booking['id'] ?>">
                                    <select class="form-select form-select-sm" name="new_status" aria-label="Booking status">
                                        <?php foreach ($statuses as $status): ?>
                                            <option value="<?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?>" <?= $booking['status'] === $status ? 'selected' : '' ?>><?= htmlspecialchars(ucfirst($status), ENT_QUOTES, 'UTF-8') ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button class="btn btn-sm btn-outline-primary">Save status</button>
                                </form>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>

                        <td colspan="11" class="text-center py-4">

                            No bookings found.

                        </td>

                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

</div>


<?php require_once __DIR__ . '/../includes/footer.php'; ?>

