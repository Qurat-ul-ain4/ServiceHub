<?php

require_once __DIR__ . '/../includes/customer_auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/booking_alerts.php';
shHandleAlerts($pdo);

$error = '';
$message = isset($_GET['booked']) ? 'Your booking request has been sent.'
    : (isset($_GET['reviewed']) ? 'Your review has been submitted.'
    : (isset($_GET['cancelled']) ? 'Booking cancelled. The provider has been notified in their dashboard.' : ''));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        http_response_code(403);
        exit('Invalid security token. Refresh the page and try again.');
    }

    $bookingId = filter_input(INPUT_POST, 'booking_id', FILTER_VALIDATE_INT);
    $action = $_POST['action'] ?? 'review';
    if ($action==='agree' && $bookingId) {
        try {
            shPrepareAlerts($pdo);
            $pdo->beginTransaction();
            $q=$pdo->prepare("SELECT id FROM bookings WHERE customer_id=? AND id=? AND status='pending' FOR UPDATE");
            $q->execute([(int)$_SESSION['user_id'],$bookingId]);
            if (!$q->fetchColumn()) throw new RuntimeException();
            $q=$pdo->prepare('UPDATE sh_terms SET agreed=counter,counter=NULL WHERE booking_id=? AND counter=? AND counter>0');
            $q->execute([$bookingId,(int)($_POST['expected']??0)]);
            if (!$q->rowCount()) throw new RuntimeException();
            $pdo->prepare("UPDATE bookings SET status='accepted' WHERE id=? AND customer_id=? AND status='pending'")->execute([$bookingId,(int)$_SESSION['user_id']]);
            shRecipients($pdo,(int)$bookingId,'customer','accepted');
            $pdo->commit();
            header('Location: '.BASE_URL.'/customer/dashboard.php');exit;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $error='Offer has changed. Review the current price.';
        }
    } elseif ($action === 'cancel' && $bookingId) {
        if (shChangeBooking($pdo,(int)$bookingId,'customer',(int)$_SESSION['user_id'],'cancelled')) {
            header('Location: ' . BASE_URL . '/customer/dashboard.php?cancelled=1');
            exit;
        }
        $error = 'Unable to cancel. Refresh to check the current booking status.';
    } else {
    $rating = filter_input(INPUT_POST, 'rating', FILTER_VALIDATE_INT);
    $comment = trim($_POST['comment'] ?? '');

    if ($action !== 'review' || !$bookingId || !$rating || $rating < 1 || $rating > 5) {
        $error = 'Choose a rating from 1 to 5.';
    } elseif (strlen($comment) > 5000) {
        $error = 'Review must not exceed 5,000 characters.';
    } else {
        $stmt = $pdo->prepare(
            "SELECT provider_id FROM bookings
             WHERE id = :booking_id AND customer_id = :customer_id
               AND status = 'completed'
               AND NOT EXISTS (SELECT 1 FROM reviews r WHERE r.booking_id = bookings.id)
             LIMIT 1"
        );
        $stmt->execute([
            'booking_id' => $bookingId,
            'customer_id' => (int) $_SESSION['user_id']
        ]);
        $booking = $stmt->fetch();

        if (!$booking) {
            $error = 'Only completed bookings without a review can be reviewed.';
        } else {
            try {
                $stmt = $pdo->prepare(
                    "INSERT INTO reviews (booking_id, customer_id, provider_id, rating, comment)
                     VALUES (:booking_id, :customer_id, :provider_id, :rating, :comment)"
                );
                $stmt->execute([
                    'booking_id' => $bookingId,
                    'customer_id' => (int) $_SESSION['user_id'],
                    'provider_id' => (int) $booking['provider_id'],
                    'rating' => $rating,
                    'comment' => $comment !== '' ? $comment : null
                ]);
                header('Location: ' . BASE_URL . '/customer/dashboard.php?reviewed=1');
                exit;
            } catch (PDOException $e) {
                error_log('Review submission failed: ' . $e->getMessage());
                $error = 'The review could not be saved. Please try again.';
            }
        }
    }
    }
}

$stmt = $pdo->prepare(
    "SELECT b.id, b.booking_date, b.booking_time, b.address, b.notes,
            b.status, b.created_at, s.service_name, s.price,
            pp.business_name, u.full_name AS provider_name,
            r.id AS review_id
     FROM bookings b
     INNER JOIN services s ON s.id = b.service_id
     INNER JOIN provider_profiles pp ON pp.id = b.provider_id
     INNER JOIN users u ON u.id = pp.user_id
     LEFT JOIN reviews r ON r.booking_id = b.id
     WHERE b.customer_id = :customer_id
     ORDER BY b.created_at DESC, b.id DESC"
);
$stmt->execute(['customer_id' => (int) $_SESSION['user_id']]);
$bookings = $stmt->fetchAll();
$terms=[];
try {
    $q=$pdo->prepare('SELECT t.booking_id,t.offer,t.counter,t.agreed,t.women,t.urgent,t.paypref FROM sh_terms t JOIN bookings b ON b.id=t.booking_id WHERE b.customer_id=?');
    $q->execute([(int)$_SESSION['user_id']]);
    $terms=$q->fetchAll(PDO::FETCH_UNIQUE|PDO::FETCH_ASSOC);
} catch (Throwable $ignored) {}


$pageTitle = 'My Bookings';
require_once __DIR__ . '/../includes/header.php';

?>
<div class="container py-5">
    <h1 class="fw-bold">My Bookings</h1><?php shDrawAlerts($pdo); ?>
    <a id="sh-resume" hidden class="btn btn-primary my-2">🎙 Continue booking · بکنگ جاری رکھیں · دوام ورکړئ</a>
    <a class="btn btn-outline-primary my-2" href="<?= BASE_URL ?>/index.php#sh-guide">🎙 Voice booking · بولیں · خبرې وکړئ</a>
    <script defer src="<?= BASE_URL ?>/assets/js/guide.js?v=1"></script>
    <p class="text-muted">Track your service requests and review completed work.</p>
    <?php if ($message !== ''): ?><div class="alert alert-success"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
    <?php if ($error !== ''): ?><div class="alert alert-danger"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
    <?php if (!$bookings): ?>
        <div class="alert alert-info">You have no bookings yet. <a href="<?= BASE_URL ?>/index.php#services">Browse services</a>.</div>
    <?php else: ?>
        <div class="row g-4">
            <?php foreach ($bookings as $booking): ?>
                <div class="col-12">
                    <div class="card shadow-sm"><div class="card-body">
                        <div class="d-flex flex-wrap justify-content-between gap-2">
                            <div>
                                <h2 class="h5 mb-1"><?= htmlspecialchars($booking['service_name'], ENT_QUOTES, 'UTF-8') ?></h2>
                                <p class="text-muted mb-2"><?= htmlspecialchars($booking['business_name'], ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars($booking['provider_name'], ENT_QUOTES, 'UTF-8') ?></p>
                            </div>
                            <span class="badge text-bg-secondary align-self-start"><?= htmlspecialchars(ucfirst($booking['status']), ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                        <p class="mb-1"><strong>When:</strong> <?= htmlspecialchars($booking['booking_date'], ENT_QUOTES, 'UTF-8') ?> at <?= htmlspecialchars(substr($booking['booking_time'], 0, 5), ENT_QUOTES, 'UTF-8') ?></p>
                        <p class="mb-1"><strong>Address:</strong> <?= htmlspecialchars($booking['address'], ENT_QUOTES, 'UTF-8') ?></p>
                        <?php if (!empty($booking['notes'])): ?><p class="mb-1"><strong>Notes:</strong> <?= nl2br(htmlspecialchars($booking['notes'], ENT_QUOTES, 'UTF-8')) ?></p><?php endif; ?>
                        <p class="mb-0"><strong>Listed price:</strong> <?= number_format((float) $booking['price'], 2) ?></p>
                        <?php $t=$terms[$booking['id']]??[]; if ($t): ?>
<div class="my-2">
 <?php if ($t['urgent']): ?><span class="badge text-bg-danger">Urgent</span><?php endif; ?>
 <?php if ($t['women']): ?><span class="badge text-bg-primary">Female worker requested</span><?php endif; ?>
 <div>Payment preference · <?= htmlspecialchars($t['paypref'],ENT_QUOTES,'UTF-8') ?></div>
 <?php if ($t['agreed']!==null): ?><strong>Agreed · PKR <?= number_format((float)$t['agreed'],2) ?></strong>
 <?php elseif ($t['offer']): ?>Offer · PKR <?= (int)$t['offer'] ?>
 <?php if ($t['counter'] && $booking['status']==='pending'): ?><div>Counteroffer · PKR <?= (int)$t['counter'] ?></div><?php endif; ?>
 <?php endif; ?>
</div>
<?php endif; ?>
<?php if (!empty($t['counter']) && $booking['status']==='pending'): ?>
<form method="post">
<input type="hidden" name="action" value="agree">
<input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'],ENT_QUOTES,'UTF-8') ?>">
<input type="hidden" name="booking_id" value="<?= (int)$booking['id'] ?>">
<input type="hidden" name="expected" value="<?= (int)$t['counter'] ?>">
<button class="btn btn-primary">Accept PKR <?= (int)$t['counter'] ?></button>
</form>
<?php endif; ?>
<?php if ($booking['status'] === 'completed' && !$booking['review_id']): ?>
                            <hr>
                            <form method="post" class="row g-2 align-items-end">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                                <input type="hidden" name="booking_id" value="<?= (int) $booking['id'] ?>">
                                <div class="col-sm-3 col-md-2">
                                    <label class="form-label" for="rating-<?= (int) $booking['id'] ?>">Rating</label>
                                    <select class="form-select" id="rating-<?= (int) $booking['id'] ?>" name="rating" required>
                                        <option value="">Choose</option>
                                        <?php for ($score = 5; $score >= 1; $score--): ?><option value="<?= $score ?>"><?= $score ?>/5</option><?php endfor; ?>
                                    </select>
                                </div>
                                <div class="col-sm-7 col-md-8">
                                    <label class="form-label" for="comment-<?= (int) $booking['id'] ?>">Comment (optional)</label>
                                    <input class="form-control" type="text" maxlength="5000" id="comment-<?= (int) $booking['id'] ?>" name="comment">
                                </div>
                                <div class="col-sm-2"><button class="btn btn-primary" type="submit">Submit Review</button></div>
                            </form>
                        <?php elseif ($booking['review_id']): ?>
                            <p class="text-success mt-3 mb-0">You have reviewed this booking.</p>
                        <?php endif; ?>
                        <?php if (in_array($booking['status'],['pending','accepted'],true)): ?>
                            <form method="post" class="mt-3" onsubmit="return confirm('Cancel this booking and notify the provider?')">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                                <input type="hidden" name="booking_id" value="<?= (int) $booking['id'] ?>">
                                <input type="hidden" name="action" value="cancel">
                                <button class="btn btn-outline-danger btn-sm">Cancel booking</button>
                            </form>
                        <?php endif; ?>
                    </div></div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
