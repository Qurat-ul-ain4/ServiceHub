<?php
require_once __DIR__ . '/../includes/provider_auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/booking_alerts.php';
shHandleAlerts($pdo);

$profileStmt = $pdo->prepare(
    'SELECT id, business_name, description, location, experience_years, approval_status
     FROM provider_profiles
     WHERE user_id = :user_id
     LIMIT 1'
);
$profileStmt->execute(['user_id' => (int) $_SESSION['user_id']]);
$profile = $profileStmt->fetch();

if (!$profile) {
    http_response_code(403);
    exit('Provider profile not found. Contact an administrator.');
}

function serviceHubExtras(PDO $pdo) {
    $pdo->exec("CREATE TABLE IF NOT EXISTS sh_voice (booking_id BIGINT PRIMARY KEY, mime VARCHAR(40) NOT NULL, clip MEDIUMBLOB NOT NULL) ENGINE=InnoDB");
    $pdo->exec("CREATE TABLE IF NOT EXISTS sh_contact (provider_id BIGINT PRIMARY KEY, phone VARCHAR(16) NOT NULL) ENGINE=InnoDB");
}


function shTables(PDO $pdo) {
    $pdo->exec("CREATE TABLE IF NOT EXISTS sh_prefs (provider_id BIGINT PRIMARY KEY, women TINYINT DEFAULT 0, urgent TINYINT DEFAULT 0) ENGINE=InnoDB");
    $pdo->exec("CREATE TABLE IF NOT EXISTS sh_terms (booking_id BIGINT PRIMARY KEY, offer INT NULL, counter INT NULL, agreed DECIMAL(12,2) NULL, women TINYINT DEFAULT 0, urgent TINYINT DEFAULT 0, paypref VARCHAR(16) NOT NULL) ENGINE=InnoDB");
}
$pid=(int)$profile['id'];
if (isset($_GET['alerts'])) {
    $q=$pdo->prepare("SELECT COUNT(*) AS total, COALESCE(MAX(id),0) AS newest FROM bookings WHERE provider_id=? AND status='pending'");
    $q->execute([$pid]);
    header('Content-Type: application/json');
    header('Cache-Control: private, no-store');
    echo json_encode($q->fetch(PDO::FETCH_ASSOC));exit;
}
$extras=true;
try {
    $contact=$pdo->prepare('SELECT phone FROM sh_contact WHERE provider_id=?');
    $contact->execute([$pid]);
    $number=$contact->fetchColumn();
    $q=$pdo->prepare('SELECT v.booking_id FROM sh_voice v JOIN bookings b ON b.id=v.booking_id WHERE b.provider_id=?');
    $q->execute([$pid]);
    $voices=array_flip($q->fetchAll(PDO::FETCH_COLUMN));
} catch (Throwable $e) {
    try {serviceHubExtras($pdo);} catch (Throwable $ignored) {$extras=false;}
    $voices=[];$number='';
}
if (isset($_GET['listen'])) {
    $bid=(int)$_GET['listen'];
    if (!isset($voices[$bid])) {http_response_code(404);exit;}
    $q=$pdo->prepare('SELECT v.mime,v.clip FROM sh_voice v JOIN bookings b ON b.id=v.booking_id WHERE b.provider_id=? AND b.id=?');
    $q->execute([$pid,$bid]);$audio=$q->fetch();
    if (!$audio) {http_response_code(404);exit;}
    session_write_close();
    header('Cache-Control: private, no-store');
    header('X-Content-Type-Options: nosniff');
    header('Content-Type: '.$audio['mime']);
    header('Content-Length: '.strlen($audio['clip']));
    echo $audio['clip'];exit;
}
$availability=[];
try {
    $q=$pdo->prepare('SELECT women,urgent FROM sh_prefs WHERE provider_id=?');
    $q->execute([$pid]);$availability=$q->fetch()?:[];
} catch (Throwable $ignored) {}
$message = '';
$error = '';

if (isset($_GET['profile'])) {
    $message = 'Business profile updated.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        http_response_code(403);
        exit('Invalid security token.');
    }

    $action = $_POST['action'] ?? '';

    if (in_array($action,['availability','counter','accept'],true)) {
        try {
            shTables($pdo);
            if ($action==='availability'){
                $pdo->prepare('REPLACE INTO sh_prefs(provider_id,women,urgent) VALUES (?,?,?)')->execute([$pid,(int)isset($_POST['women']),(int)isset($_POST['urgent'])]);
            } else {
                $id=(int)($_POST['booking_id']??0);
                shPrepareAlerts($pdo);
                $pdo->beginTransaction();
                $q=$pdo->prepare("SELECT b.id,s.price FROM bookings b JOIN services s ON s.id=b.service_id WHERE b.provider_id=? AND b.id=? AND b.status='pending' FOR UPDATE");
                $q->execute([$pid,$id]);$locked=$q->fetch();
                if (!$locked) throw new RuntimeException();
                $q=$pdo->prepare("SELECT offer,counter FROM sh_terms WHERE booking_id=? FOR UPDATE");
                $q->execute([$id]);$term=$q->fetch();
                if ($action==='counter'){
                    $amount=filter_var($_POST['amount']??'',FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>9999999]]);
                    if (!$amount || empty($term['offer'])) throw new RuntimeException();
                    $pdo->prepare("UPDATE sh_terms SET counter=? WHERE booking_id=?")->execute([$amount,$id]);
                } else {
                    if ($term) $pdo->prepare("UPDATE sh_terms SET agreed=?,counter=NULL WHERE booking_id=?")->execute([$term['offer']??$locked['price'],$id]);
                    $pdo->prepare("UPDATE bookings SET status='accepted' WHERE id=? AND provider_id=? AND status='pending'")->execute([$id,$pid]);
                }
                shRecipients($pdo,$id,'provider',$action==='counter'?'counter':'accepted');
                $pdo->commit();
            }
            header('Location: '.BASE_URL.'/provider/dashboard.php?updated=1#requests');exit;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $error='Could not save. Check your offer or refresh this page.';
        }
    } elseif ($action==='contact' && $extras) {
        $digits=preg_replace('/[ +()-]/','',(string)($_POST['contact_phone']??''));
        if (!isset($_POST['optin'])) {
            $pdo->prepare('DELETE FROM sh_contact WHERE provider_id=?')->execute([$pid]);
        } elseif (preg_match('/^[1-9][0-9]{7,14}$/D',$digits)) {
            $pdo->prepare('REPLACE INTO sh_contact (provider_id,phone) VALUES (?,?)')->execute([$pid,$digits]);
        } else $error='Enter your number with country code, e.g. +923001234567.';
        if ($error==='') {header('Location: '.BASE_URL.'/provider/dashboard.php?contact=1');exit;}
    } elseif ($action === 'profile') {
        $businessName = trim($_POST['business_name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $location = trim($_POST['location'] ?? '');
        $experience = filter_var($_POST['experience_years'] ?? null, FILTER_VALIDATE_INT);

        if (
            $businessName === '' ||
            strlen($businessName) > 150 ||
            strlen($description) > 5000 ||
            strlen($location) > 150 ||
            $experience === false ||
            $experience < 0 ||
            $experience > 100
        ) {
            $error = 'Check your business name, description, location, and experience details.';
        } else {
            $updateProfile = $pdo->prepare(
                'UPDATE provider_profiles
                 SET business_name = :business_name,
                     description = :description,
                     location = :location,
                     experience_years = :experience
                 WHERE id = :id AND user_id = :user_id'
            );
            $updateProfile->execute([
                'business_name' => $businessName,
                'description' => $description !== '' ? $description : null,
                'location' => $location !== '' ? $location : null,
                'experience' => $experience,
                'id' => (int) $profile['id'],
                'user_id' => (int) $_SESSION['user_id']
            ]);

            header('Location: ' . BASE_URL . '/provider/dashboard.php?profile=1');
            exit;
        }
    } else {
        $bookingId = filter_input(INPUT_POST, 'booking_id', FILTER_VALIDATE_INT);
        $next=['cancel'=>'cancelled','reject'=>'rejected','complete'=>'completed'][$action]??'';
        if ($bookingId && $next && shChangeBooking($pdo,(int)$bookingId,'provider',$pid,$next)) {
            header('Location: '.BASE_URL.'/provider/dashboard.php?updated=1&notified=1');exit;
        }
        $error='Unable to update. Refresh to check the current booking status.';
    }
}

if (isset($_GET['updated'])) {
    $message = isset($_GET['notified'])?'Booking updated. The customer has been notified in their dashboard.':'Booking settings updated.';
}

$serviceCount = $pdo->prepare(
    'SELECT COUNT(*) FROM services WHERE provider_id = :provider_id'
);
$serviceCount->execute(['provider_id' => (int) $profile['id']]);
$servicesTotal = (int) $serviceCount->fetchColumn();

$bookingStmt = $pdo->prepare(
    "SELECT b.id, b.booking_date, b.booking_time, b.address, b.notes,
            b.status, b.created_at,
            u.full_name AS customer_name,
            u.email AS customer_email,
            u.phone AS customer_phone,
            s.service_name
     FROM bookings b
     INNER JOIN users u ON u.id = b.customer_id
     INNER JOIN services s ON s.id = b.service_id
     WHERE b.provider_id = :provider_id
     ORDER BY b.created_at DESC, b.id DESC"
);
$bookingStmt->execute(['provider_id' => (int) $profile['id']]);
$bookings = $bookingStmt->fetchAll();
$terms=[];
try {
    $q=$pdo->prepare('SELECT t.booking_id,t.offer,t.counter,t.agreed,t.women,t.urgent,t.paypref FROM sh_terms t JOIN bookings b ON b.id=t.booking_id WHERE b.provider_id=?');
    $q->execute([$pid]);
    $terms=$q->fetchAll(PDO::FETCH_UNIQUE|PDO::FETCH_ASSOC);
} catch (Throwable $ignored) {}


$reviewStmt = $pdo->prepare(
    "SELECT r.rating, r.comment, b.booking_date,
            s.service_name, u.full_name AS customer_name
     FROM reviews r
     INNER JOIN bookings b ON b.id = r.booking_id
     INNER JOIN services s ON s.id = b.service_id
     INNER JOIN users u ON u.id = r.customer_id
     WHERE r.provider_id = :provider_id
     ORDER BY r.created_at DESC, r.id DESC"
);
$reviewStmt->execute(['provider_id' => (int) $profile['id']]);
$reviews = $reviewStmt->fetchAll();

$reviewCount = count($reviews);
$averageRating = $reviewCount
    ? array_sum(array_column($reviews, 'rating')) / $reviewCount
    : 0;

$pageTitle = 'Provider Dashboard';
require_once __DIR__ . '/../includes/header.php';
?>

<main class="container py-5">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
            <h1 class="fw-bold">Provider Dashboard</h1>
            <p class="text-muted mb-0">
                <?= htmlspecialchars($profile['business_name'], ENT_QUOTES, 'UTF-8') ?>
            </p>
        </div>
        <a class="btn btn-primary" href="<?= BASE_URL ?>/provider/services.php">
            Manage Services
        </a>
    </div>


    <?php shDrawAlerts($pdo); ?>
    <?php $pending=array_filter($bookings,static function($b){return $b['status']==='pending';}); ?>
    <section class="alert alert-info mt-3">
     <strong id="requestCount" role="status"><?= count($pending) ?> pending requests</strong>
     <a class="ms-2" href="#requests" id="seeRequests">View bookings</a>
     <span id="updateInfo" class="small d-block">Checks every 30 seconds while open.</span>
    </section>
    <details class="card p-3 mb-3">
     <summary class="fw-bold">Booking options · urgent visits and female staff</summary>
     <form method="post" class="mt-3">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'],ENT_QUOTES,'UTF-8') ?>">
      <input type="hidden" name="action" value="availability">
      <label class="d-block"><input type="checkbox" name="urgent" <?= !empty($availability['urgent'])?'checked':'' ?>> I accept urgent requests</label>
      <label class="d-block"><input type="checkbox" name="women" <?= !empty($availability['women'])?'checked':'' ?>> I can assign a female worker on request</label>
      <button class="btn btn-primary mt-2">Save options</button>
     </form>
    </details>
    <?php if ($extras): ?>
    <details class="card p-3 mb-3" <?= isset($_GET['contact'])?'open':'' ?>>
     <summary class="fw-bold">WhatsApp &amp; SMS contact · <?= $number?'On':'Off' ?></summary>
     <form method="post" class="mt-3">
      <input type="hidden" name="action" value="contact">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'],ENT_QUOTES,'UTF-8') ?>">
      <label for="contactPhone">Your business phone with country code</label>
      <input id="contactPhone" class="form-control my-2" type="tel" name="contact_phone" maxlength="22" placeholder="+92..." value="<?= htmlspecialchars((string)$number,ENT_QUOTES,'UTF-8') ?>">
      <label><input type="checkbox" name="optin" <?= $number?'checked':'' ?>> Share this number with customers who book my services so they can message me. Messages are sent manually. Uncheck and save to turn off.</label>
      <button class="btn btn-primary mt-2 d-block">Save contact preference</button>
     </form>
    </details>
    <?php endif; ?>
    <script>
    (()=>{
     const latest=<?= (int)max(array_merge([0],array_column($pending,'id'))) ?>;
     const count=document.getElementById('requestCount'),info=document.getElementById('updateInfo'),link=document.getElementById('seeRequests');
     let running=false;
     async function update(){
      if(running||document.hidden)return;
      running=true;
      try{
       const r=await fetch('dashboard.php?alerts=1',{cache:'no-store'});
       if(!r.ok)throw Error();
       const data=await r.json();
       if(!Number.isInteger(+data.total))throw Error();
       const fresh=+data.newest>latest;
       const label=(fresh?'New booking! ':'')+data.total+' pending requests';
       if(count.textContent!==label)count.textContent=label;
       info.textContent='Last checked '+new Date().toLocaleTimeString();
       link.href='dashboard.php#requests';link.textContent='Refresh bookings';
       document.title=(fresh?'● ':'')+'('+data.total+') Provider Dashboard';
      }catch{info.textContent='Live updates paused. Refresh to reconnect.'}
      finally{running=false}
     }
     setInterval(update,30000);document.addEventListener('visibilitychange',update);
    })();
    </script>
    <?php if ($profile['approval_status'] !== 'approved'): ?>
        <div class="alert alert-warning mt-4">
            Your provider application is
            <?= htmlspecialchars($profile['approval_status'], ENT_QUOTES, 'UTF-8') ?>.
            You can review bookings, but service listings are available after approval.
        </div>
    <?php endif; ?>

    <?php if ($message): ?>
        <div class="alert alert-success mt-3">
            <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-danger mt-3">
            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <details class="card shadow-sm mt-4">
        <summary class="card-header fw-semibold">Edit business profile</summary>
        <div class="card-body">
            <form method="post" class="row g-3">
                <input type="hidden" name="csrf_token"
                       value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="action" value="profile">

                <div class="col-md-6">
                    <label class="form-label" for="business_name">Business name</label>
                    <input class="form-control" id="business_name" name="business_name"
                           maxlength="150"
                           value="<?= htmlspecialchars($profile['business_name'], ENT_QUOTES, 'UTF-8') ?>"
                           required>
                </div>

                <div class="col-md-4">
                    <label class="form-label" for="location">Location</label>
                    <input class="form-control" id="location" name="location" maxlength="150"
                           value="<?= htmlspecialchars($profile['location'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                </div>

                <div class="col-md-2">
                    <label class="form-label" for="experience_years">Years experience</label>
                    <input class="form-control" type="number" min="0" max="100"
                           id="experience_years" name="experience_years"
                           value="<?= (int) $profile['experience_years'] ?>" required>
                </div>

                <div class="col-12">
                    <label class="form-label" for="description">Business description</label>
                    <textarea class="form-control" id="description" name="description"
                              maxlength="5000" rows="3"><?= htmlspecialchars($profile['description'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                </div>

                <div class="col-12">
                    <button class="btn btn-outline-primary">Save profile</button>
                </div>
            </form>
        </div>
    </details>

    <div class="row g-3 my-3">
        <div class="col-sm-4">
            <div class="card"><div class="card-body">
                <div class="text-muted">Services</div>
                <strong class="fs-3"><?= $servicesTotal ?></strong>
            </div></div>
        </div>
        <div class="col-sm-4">
            <div class="card"><div class="card-body">
                <div class="text-muted">Bookings</div>
                <strong class="fs-3"><?= count($bookings) ?></strong>
            </div></div>
        </div>
        <div class="col-sm-4">
            <div class="card"><div class="card-body">
                <div class="text-muted">Customer rating</div>
                <strong class="fs-3">
                    <?= $reviewCount ? number_format($averageRating, 1) . ' / 5' : '—' ?>
                </strong>
                <div class="small">
                    <?= $reviewCount ?> review<?= $reviewCount === 1 ? '' : 's' ?>
                </div>
            </div></div>
        </div>
    </div>

    <h2 class="h4 mt-4">Customer Reviews</h2>

    <?php if (!$reviews): ?>
        <div class="alert alert-info">
            No customer reviews yet. Reviews appear here after customers review completed bookings.
        </div>
    <?php else: ?>
        <div class="row g-3 mb-4">
            <?php foreach ($reviews as $review): ?>
                <div class="col-12 col-lg-6">
                    <article class="card h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between gap-2">
                                <strong>
                                    <?= htmlspecialchars($review['customer_name'], ENT_QUOTES, 'UTF-8') ?>
                                </strong>
                                <span class="text-warning"
                                      aria-label="<?= (int) $review['rating'] ?> out of 5 stars">
                                    <?= str_repeat('★', (int) $review['rating']) ?><?= str_repeat('☆', 5 - (int) $review['rating']) ?>
                                    <span class="text-dark"><?= (int) $review['rating'] ?>/5</span>
                                </span>
                            </div>
                            <p class="small text-muted mb-2">
                                <?= htmlspecialchars($review['service_name'], ENT_QUOTES, 'UTF-8') ?>
                                · <?= htmlspecialchars($review['booking_date'], ENT_QUOTES, 'UTF-8') ?>
                            </p>
                            <p class="mb-0">
                                <?= $review['comment'] !== null && $review['comment'] !== ''
                                    ? nl2br(htmlspecialchars($review['comment'], ENT_QUOTES, 'UTF-8'))
                                    : '<span class="text-muted">No written comment.</span>' ?>
                            </p>
                        </div>
                    </article>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <h2 id="requests" class="h4 mt-4">Bookings</h2>

    <?php if (!$bookings): ?>
        <div class="alert alert-info">No bookings yet.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-bordered align-middle">
                <thead class="table-dark">
                    <tr>
                        <th>Customer</th>
                        <th>Phone</th>
                        <th>Service</th>
                        <th>Schedule</th>
                        <th>Address / Notes</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($bookings as $booking): ?>
                        <tr>
                            <td>
                                <?= htmlspecialchars($booking['customer_name'], ENT_QUOTES, 'UTF-8') ?><br>
                                <small><?= htmlspecialchars($booking['customer_email'], ENT_QUOTES, 'UTF-8') ?></small>
                            </td>
                            <td>
                                <?php if (!empty($booking['customer_phone'])):
                                    $phoneHref = preg_replace('/[^0-9+]/', '', $booking['customer_phone']);
                                ?>
                                    <a href="tel:<?= htmlspecialchars($phoneHref, ENT_QUOTES, 'UTF-8') ?>">
                                        <?= htmlspecialchars($booking['customer_phone'], ENT_QUOTES, 'UTF-8') ?>
                                    </a>
                                <?php else: ?>
                                    <span class="text-muted">Not provided</span>
                                <?php endif; ?>
                            </td>
                            <td><?= htmlspecialchars($booking['service_name'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td>
                                <?= htmlspecialchars($booking['booking_date'], ENT_QUOTES, 'UTF-8') ?><br>
                                <?= htmlspecialchars(substr($booking['booking_time'], 0, 5), ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td>
                                <?= htmlspecialchars($booking['address'], ENT_QUOTES, 'UTF-8') ?>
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
<?php if (isset($voices[$booking['id']])): ?>
                                <div>Voice note</div>
                                <audio controls preload="none" style="width:240px" src="?listen=<?= (int)$booking['id'] ?>"></audio>
                                <?php endif; ?>
                                <?php if ($booking['notes']): ?>
                                    <br><small><?= nl2br(htmlspecialchars($booking['notes'], ENT_QUOTES, 'UTF-8')) ?></small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge text-bg-secondary">
                                    <?= htmlspecialchars(ucfirst($booking['status']), ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            </td>
                            <td>
                                <form method="post" class="d-flex flex-wrap gap-1">
                                    <input type="hidden" name="csrf_token"
                                           value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                                    <input type="hidden" name="booking_id"
                                           value="<?= (int) $booking['id'] ?>">

                                    <?php if ($booking['status'] === 'pending'): ?>
                                        <button class="btn btn-success btn-sm" name="action" value="accept">Accept <?= !empty($t['offer'])?'PKR '.(int)$t['offer']:'' ?></button>
<?php if (!empty($t['offer'])): ?>
<input class="form-control form-control-sm" inputmode="numeric" name="amount" placeholder="Counteroffer PKR" aria-label="Counteroffer PKR">
<button class="btn btn-outline-primary btn-sm" name="action" value="counter">Send counteroffer</button>
<?php endif; ?>
                                        <button class="btn btn-danger btn-sm" name="action" value="reject">Reject</button>
                                    <?php elseif ($booking['status'] === 'accepted'): ?>
                                        <button class="btn btn-primary btn-sm" name="action" value="complete">Complete</button>
                                        <button class="btn btn-outline-danger btn-sm" name="action" value="cancel" onclick="return confirm('Cancel this booking and notify the customer?')">Cancel</button>
                                    <?php else: ?>
                                        —
                                    <?php endif; ?>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
