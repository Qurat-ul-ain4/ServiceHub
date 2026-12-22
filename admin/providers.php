<?php

require_once __DIR__ . '/../includes/admin_auth.php';
require_once __DIR__ . '/../config/database.php';

require_once __DIR__.'/../includes/pilot.php';
header('Cache-Control: private, no-store');
// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = '';

// Handle approve/reject request
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        http_response_code(403);
        exit('Invalid security token.');
    }

    $providerId = filter_input(INPUT_POST, 'provider_id', FILTER_VALIDATE_INT);
    $action = $_POST['action'] ?? '';
    $newStatus = $_POST['approval_status'] ?? '';
    if ($action === 'approve') $newStatus = 'approved';
    if ($action === 'reject') $newStatus = 'rejected';
    if (!$providerId || !in_array($newStatus, ['pending', 'approved', 'rejected'], true)) {
        $message = 'Invalid provider request.';
    } else {
        try {
            pilotSchema($pdo);
            $pdo->beginTransaction();
            $profile=pilotOne($pdo,'SELECT id FROM provider_profiles WHERE id=? FOR UPDATE',[$providerId]);
            if(!$profile)throw new RuntimeException();
            if($newStatus==='approved'){
                $details=pilotProvider($pdo,$providerId);
                $check=pilotOne($pdo,'SELECT * FROM sh_checks WHERE provider_id=? FOR UPDATE',[$providerId]);
                if(!$check||empty($check['reviewer'])||!pilotChecked($details,$check)){
                    throw new RuntimeException();
                }
            }
            $pdo->prepare('UPDATE provider_profiles SET approval_status=? WHERE id=?')->execute([$newStatus,$providerId]);
            if($newStatus!=='approved'){
                $pdo->prepare("UPDATE sh_checks SET stage='revoked' WHERE provider_id=?")->execute([$providerId]);
            }
            $pdo->commit();
            $message='Provider status updated successfully.';
        } catch(Throwable $e) {
            if($pdo->inTransaction())$pdo->rollBack();
            $message='Status unchanged. Approval requires a current original CNIC, phone and service area check. Review the profile and retry.';
        }
    }
}

// Fetch providers and their account information
$sql = "SELECT
            pp.id,
            pp.business_name,
            pp.location,
            pp.experience_years,
            pp.approval_status,
            u.full_name,
            u.email
        FROM provider_profiles pp
        INNER JOIN users u ON pp.user_id = u.id
        ORDER BY pp.id DESC";

$providers = $pdo->query($sql)->fetchAll();

$pageTitle = 'Manage Providers';

require_once __DIR__ . '/../includes/header.php';

?>

<div class="container py-5">

    <h1 class="fw-bold mb-2">Manage Providers</h1>

    <p class="text-muted">
        Review provider applications and manage approval status.
    </p>

    <p><a href="/help.php#checks">Review original CNIC and contact details</a> before approving a listing.</p>
    <?php if ($message): ?>
        <div class="alert alert-info">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>

    <div class="card shadow-sm mt-4">

        <div class="card-body">

            <h5 class="mb-3">Provider Applications</h5>

            <div class="table-responsive">

                <table class="table table-bordered table-hover">

                    <thead class="table-dark">
                        <tr>
                            <th>Business</th>
                            <th>Provider</th>
                            <th>Location</th>
                            <th>Experience</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if (count($providers) > 0): ?>

                        <?php foreach ($providers as $provider): ?>

                            <tr>

                                <td>
                                    <?= htmlspecialchars($provider['business_name']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($provider['full_name']) ?>
                                    <br>
                                    <small>
                                        <?= htmlspecialchars($provider['email']) ?>
                                    </small>
                                </td>

                                <td>
                                    <?= htmlspecialchars($provider['location'] ?? '') ?>
                                </td>

                                <td>
                                    <?= (int) $provider['experience_years'] ?> years
                                </td>

                                <td>
                                    <span class="badge bg-secondary">
                                        <?= htmlspecialchars($provider['approval_status']) ?>
                                    </span>
                                </td>

                                <td>

                                        <form method="POST" class="d-flex gap-2">

                                            <input type="hidden"
                                                   name="csrf_token"
                                                   value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                                            <input type="hidden"
                                                   name="provider_id"
                                                   value="<?= (int) $provider['id'] ?>">

                                            <select name="approval_status" class="form-select form-select-sm" aria-label="Provider approval status">
                                                <?php foreach (['pending', 'approved', 'rejected'] as $status): ?>
                                                    <option value="<?= $status ?>" <?= $provider['approval_status'] === $status ? 'selected' : '' ?>><?= ucfirst($status) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                            <button type="submit" name="action" value="set_status" class="btn btn-primary btn-sm">Save</button>

                                        </form>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="6" class="text-center">
                                No provider applications found.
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
