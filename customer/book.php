<?php

require_once __DIR__ . '/../includes/customer_auth.php';
require_once __DIR__ . '/../config/database.php';


function shTables(PDO $pdo) {
    $pdo->exec("CREATE TABLE IF NOT EXISTS sh_prefs (provider_id BIGINT PRIMARY KEY, women TINYINT DEFAULT 0, urgent TINYINT DEFAULT 0) ENGINE=InnoDB");
    $pdo->exec("CREATE TABLE IF NOT EXISTS sh_terms (booking_id BIGINT PRIMARY KEY, offer INT NULL, counter INT NULL, agreed DECIMAL(12,2) NULL, women TINYINT DEFAULT 0, urgent TINYINT DEFAULT 0, paypref VARCHAR(16) NOT NULL) ENGINE=InnoDB");
}

date_default_timezone_set('Asia/Karachi');
$serviceId = filter_input(INPUT_GET, 'service_id', FILTER_VALIDATE_INT);
if (!$serviceId) {
    http_response_code(400);
    exit('Invalid service.');
}

$stmt = $pdo->prepare(
    "SELECT s.id, s.service_name, s.description, s.price,
            c.category_name, pp.id AS provider_id, pp.business_name,
            pp.location, u.full_name AS provider_name
     FROM services s
     INNER JOIN categories c ON c.id = s.category_id
     INNER JOIN provider_profiles pp ON pp.id = s.provider_id
     INNER JOIN users u ON u.id = pp.user_id
     WHERE s.id = :service_id
       AND s.is_active = 1
       AND pp.approval_status = 'approved'
     LIMIT 1"
);
$stmt->execute(['service_id' => $serviceId]);
$service = $stmt->fetch();

require_once __DIR__.'/../includes/pilot.php';
if (!$service || pilotDemo($service)) {
    http_response_code(404);
    exit('This service is currently unavailable.');
}

function serviceHubExtras(PDO $pdo) {
    $pdo->exec("CREATE TABLE IF NOT EXISTS sh_voice (booking_id BIGINT PRIMARY KEY, mime VARCHAR(40) NOT NULL, clip MEDIUMBLOB NOT NULL) ENGINE=InnoDB");
    $pdo->exec("CREATE TABLE IF NOT EXISTS sh_contact (provider_id BIGINT PRIMARY KEY, phone VARCHAR(16) NOT NULL) ENGINE=InnoDB");
}

if (isset($_GET['sent'])) {
    $q=$pdo->prepare("SELECT c.phone FROM bookings b JOIN sh_contact c ON c.provider_id=b.provider_id WHERE b.id=? AND b.customer_id=? AND b.service_id=? AND b.status='pending'");
    $q->execute([(int)$_GET['sent'],(int)$_SESSION['user_id'],$serviceId]);
    $number=$q->fetchColumn();
    $pageTitle='Booking sent';
    require __DIR__.'/../includes/header.php';
    ?>
    <main class="container py-5">
    <h1>Booking request sent</h1>
    <p>Your request is waiting for the provider to respond.</p>
    <?php if ($number && preg_match('/^[1-9][0-9]{7,14}$/D',$number)):
        $body=rawurlencode('New ServiceHub booking #'.(int)$_GET['sent'].'. Please check your provider dashboard.');
    ?>
    <h2 class="h5">Notify the provider now · اطلاع دیں</h2>
    <p>Optional. Your phone number will be visible to the provider. Press Send in your messaging app. SMS charges may apply.</p>
    <a class="btn btn-success" rel="noreferrer" target="_blank" href="https://wa.me/<?= $number ?>?text=<?= $body ?>">WhatsApp</a>
    <a class="btn btn-outline-primary" href="sms:+<?= $number ?>?body=<?= $body ?>">SMS</a>
    <?php endif; ?>
    <p class="mt-4"><a href="<?= BASE_URL ?>/customer/dashboard.php">View my bookings</a></p>
    </main>
    <?php require __DIR__.'/../includes/footer.php';exit;
}
$pref=[];
try {
    $q=$pdo->prepare('SELECT women,urgent FROM sh_prefs WHERE provider_id=?');
    $q->execute([$service['provider_id']]);
    $pref=$q->fetch(PDO::FETCH_ASSOC) ?: [];
} catch (Throwable $ignored) {}
$catalog=[$service+$pref];
$offer=null;$paypref='Discuss';$women=0;$urgent=0;
$error = '';
$bookingDate = '';
$bookingTime = '';

$phoneStmt = $pdo->prepare(
    'SELECT phone FROM users WHERE id = :user_id LIMIT 1'
);
$phoneStmt->execute(['user_id' => (int) $_SESSION['user_id']]);
$phone = (string) ($phoneStmt->fetchColumn() ?: '');

$address = '';
$notes = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals($_SESSION['csrf_token'], $token)) {
        http_response_code(403);
        exit('Invalid security token. Refresh the page and try again.');
    }

    foreach (['booking_date','booking_time','phone','address','notes','offer'] as $field) {
        if (isset($_POST[$field]) && (!is_string($_POST[$field]) || strpos($_POST[$field],chr(0))!==false)) {
            http_response_code(400);exit('Invalid booking details.');
        }
    }
    $bookingDate = trim($_POST['booking_date'] ?? '');
    $bookingTime = trim($_POST['booking_time'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $notes = trim($_POST['notes'] ?? '');

    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $bookingDate);
    $validDate = $date && $date->format('Y-m-d') === $bookingDate;
    $validTime = preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $bookingTime) === 1;
    $phoneDigits = preg_replace('/\D/', '', $phone);

    $offerText=trim((string)($_POST['offer']??''));
    $offer=$offerText===''?null:filter_var($offerText,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>9999999]]);
    $paypref=$_POST['paypref']??'Discuss';
    $women=(int)isset($_POST['women']);
    $urgent=(int)isset($_POST['urgent']);
    if ($offer===false || !in_array($paypref,['Discuss','Cash','JazzCash','Easypaisa'],true)) $error='Check your offer and payment preference.';
    if (($women && empty($pref['women'])) || ($urgent && empty($pref['urgent']))) $error='Provider does not offer this option. Choose a different listing.';
    $audio=null;
    $upload=$_FILES['voice'] ?? null;
    if ($upload && $upload['error']!==UPLOAD_ERR_NO_FILE) {
        if ($upload['error']!==UPLOAD_ERR_OK || $upload['size']>1048576 || !is_uploaded_file($upload['tmp_name'])) {
            $error='Choose an audio file under 1 MB.';
        } else {
            if (!class_exists('finfo')) { $error='Audio unavailable. Please use text.'; } else {
            $audio=file_get_contents($upload['tmp_name']);
            $mime=(new finfo(FILEINFO_MIME_TYPE))->buffer($audio);
            $formats=['audio/webm'=>'audio/webm','video/webm'=>'audio/webm','audio/mp4'=>'audio/mp4','video/mp4'=>'audio/mp4','audio/x-m4a'=>'audio/mp4','audio/ogg'=>'audio/ogg','application/ogg'=>'audio/ogg','audio/mpeg'=>'audio/mpeg','audio/wav'=>'audio/wav','audio/x-wav'=>'audio/wav'];
            if (!$audio || !isset($formats[$mime])) $error='Unsupported recording. Try WebM, M4A, MP3, Ogg or WAV.';
            }
        }
    }
    if ($error!=='') {
        $audio=null;
    } elseif (!$validDate || $bookingDate < date('Y-m-d')) {
        $error = 'Choose a valid booking date today or later.';
    } elseif (!$validTime) {
        $error = 'Choose a valid booking time.';
    } elseif ($bookingDate===date('Y-m-d') && $bookingTime<=date('H:i')) {
        $error='Select a time in the future.';
    } elseif (
        !preg_match('/^[0-9+().\s-]{7,20}$/', $phone) ||
        strlen($phoneDigits) < 7 ||
        strlen($phoneDigits) > 15
    ) {
        $error = 'Enter a valid phone number (7 to 15 digits).';
    } elseif ($address === '' || strlen($address) > 255) {
        $error = 'Enter an address of no more than 255 characters.';
    } elseif (strlen($notes) > 5000) {
        $error = 'Notes must not exceed 5,000 characters.';
    } else {
        try {
        if ($audio!==null) serviceHubExtras($pdo);
        $hasTerms=$offer!==null||$women||$urgent||$paypref!=='Discuss';
        if ($hasTerms) shTables($pdo);
        $pdo->beginTransaction();
        // Serialize submissions for this customer so retries cannot duplicate an active request.
        $check=$pdo->prepare('SELECT id FROM users WHERE id=? FOR UPDATE');
        $check->execute([(int)$_SESSION['user_id']]);
        if(!$check->fetchColumn()) throw new RuntimeException();
        $check=$pdo->prepare("SELECT id FROM bookings WHERE customer_id=? AND service_id=? AND booking_date=? AND booking_time=? AND status IN ('pending','accepted') LIMIT 1 FOR UPDATE");
        $check->execute([(int)$_SESSION['user_id'],(int)$service['id'],$bookingDate,$bookingTime.':00']);
        if($check->fetchColumn()){
            $error='You already requested this service for that time. Check My Bookings before trying again.';
            throw new RuntimeException();
        }
        // Save the phone number to the customer's account.
        $phoneUpdate = $pdo->prepare(
            'UPDATE users SET phone = :phone WHERE id = :user_id'
        );
        $phoneUpdate->execute([
            'phone' => $phone,
            'user_id' => (int) $_SESSION['user_id']
        ]);

        // Save the booking against the provider whose service was selected.
        $stmt = $pdo->prepare(
            "INSERT INTO bookings
                (customer_id, provider_id, service_id, booking_date,
                 booking_time, address, notes, status)
             VALUES
                (:customer_id, :provider_id, :service_id, :booking_date,
                 :booking_time, :address, :notes, 'pending')"
        );
        $stmt->execute([
            'customer_id' => (int) $_SESSION['user_id'],
            'provider_id' => (int) $service['provider_id'],
            'service_id' => (int) $service['id'],
            'booking_date' => $bookingDate,
            'booking_time' => $bookingTime . ':00',
            'address' => $address,
            'notes' => $notes !== '' ? $notes : null
        ]);

        $id=(int)$pdo->lastInsertId();
        if ($hasTerms) {
            $pdo->prepare('INSERT INTO sh_terms (booking_id,offer,women,urgent,paypref) VALUES (?,?,?,?,?)')->execute([$id,$offer,$women,$urgent,$paypref]);
        }
        if ($audio!==null) {
            $pdo->prepare('INSERT INTO sh_voice (booking_id,mime,clip) VALUES (?,?,?)')->execute([$id,$formats[$mime],$audio]);
        }
        $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            if ($error==='') $error='Booking could not be saved. Please retry or use text instead.';
        }
        if ($error==='') {
            // Booking has committed. Notification failures must not duplicate it.
            try {
                require_once __DIR__.'/../includes/booking_alerts.php';
                shPrepareAlerts($pdo);
                shRecipients($pdo,$id,'customer','requested');
            } catch (Throwable $ignored) {error_log('Booking notification unavailable');}
            $contact=false;
            try {
                $q=$pdo->prepare('SELECT phone FROM sh_contact WHERE provider_id=?');
                $q->execute([$service['provider_id']]);
                $contact=$q->fetchColumn();
            } catch (Throwable $ignored) {}
            header('Location: '.BASE_URL.($contact ? '/customer/book.php?service_id='.(int)$serviceId.'&sent='.$id : '/customer/dashboard.php?booked=1'));
            exit;
        }
    }
}

$pageTitle = 'Book Service';
require_once __DIR__ . '/../includes/header.php';

?>
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <a href="<?= BASE_URL ?>/index.php" class="text-decoration-none">&larr; Back to services</a>

            <div class="card shadow-sm mt-3">
                <div class="card-body p-4">
                    <h1 class="h3">
                        Book <?= htmlspecialchars($service['service_name'], ENT_QUOTES, 'UTF-8') ?>
                    </h1>

                    <p class="text-muted">
                        <?= htmlspecialchars($service['business_name'], ENT_QUOTES, 'UTF-8') ?>
                        <?php if (!empty($service['location'])): ?>
                            · <?= htmlspecialchars($service['location'], ENT_QUOTES, 'UTF-8') ?>
                        <?php endif; ?>
                    </p>

                    <p>
                        <strong>Category:</strong>
                        <?= htmlspecialchars($service['category_name'], ENT_QUOTES, 'UTF-8') ?>
                        <span class="ms-3">
                            <strong>Price:</strong>
                            <?= number_format((float) $service['price'], 2) ?>
                        </span>
                    </p>

                    <?php if ($error !== ''): ?>
                        <div class="alert alert-danger">
                            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
                        </div>
                    <?php endif; ?>

                    <section id="sh-guide" aria-label="Voice booking"></section>
<script type="application/json" id="sh-data"><?= json_encode(['items'=>$catalog,'base'=>BASE_URL,'customer'=>($_SESSION['role']??'')==='customer','post'=>$_SERVER['REQUEST_METHOD']==='POST'],JSON_HEX_TAG|JSON_HEX_AMP|JSON_INVALID_UTF8_SUBSTITUTE) ?></script>
<script defer src="<?= BASE_URL ?>/assets/js/guide.js?v=3"></script>
                    <form method="post" enctype="multipart/form-data">
                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>"
                        >

                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label" for="phone">Contact phone number</label>
                                <input
                                    class="form-control"
                                    type="tel"
                                    id="phone"
                                    name="phone"
                                    maxlength="20"
                                    autocomplete="tel"
                                    pattern="[0-9+().\s-]{7,20}"
                                    value="<?= htmlspecialchars($phone, ENT_QUOTES, 'UTF-8') ?>"
                                    required
                                >
                                <div class="form-text">
                                    This number will be shared with the provider for this booking so they can contact you.
                                </div>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label" for="booking_date">Preferred date</label>
                                <input
                                    class="form-control"
                                    type="date"
                                    id="booking_date"
                                    name="booking_date"
                                    min="<?= date('Y-m-d') ?>"
                                    value="<?= htmlspecialchars($bookingDate, ENT_QUOTES, 'UTF-8') ?>"
                                    required
                                >
                            </div>

                            <div class="col-md-6">
                                <label class="form-label" for="booking_time">Preferred time</label>
                                <input
                                    class="form-control"
                                    type="time"
                                    id="booking_time"
                                    name="booking_time"
                                    value="<?= htmlspecialchars($bookingTime, ENT_QUOTES, 'UTF-8') ?>"
                                    required
                                >
                            </div>

                            <div class="col-12">
                                <label class="form-label" for="address">Service address</label>
                                <input
                                    class="form-control"
                                    type="text"
                                    id="address"
                                    name="address"
                                    maxlength="255"
                                    value="<?= htmlspecialchars($address, ENT_QUOTES, 'UTF-8') ?>"
                                    required
                                >
                            </div>

                            <div class="col-md-6">
 <label for="offer" class="form-label">Offer in PKR</label>
 <input type="number" id="offer" name="offer" min="1" max="9999999" class="form-control" value="<?= (int)$offer ?: '' ?>" placeholder="Optional · PKR">
</div>
<div class="col-md-6">
 <label for="paypref" class="form-label">Payment preference · ادائیگی</label>
 <select id="paypref" name="paypref" class="form-select">
 <?php foreach(['Discuss','Cash','JazzCash','Easypaisa'] as $mode): ?>
 <option <?= $mode===$paypref?'selected':'' ?>><?= $mode ?></option>
 <?php endforeach; ?>
 </select>
</div>
<div class="col-12">
 <small>No money is collected here. Agree on price and payment with the provider.</small>
 <label class="d-block"><input type="checkbox" id="urgent" name="urgent" <?= empty($pref['urgent'])?'disabled':'' ?> <?= $urgent?'checked':'' ?>> Urgent visit · فوری · بیړنی</label>
 <label class="d-block"><input type="checkbox" id="women" name="women" <?= empty($pref['women'])?'disabled':'' ?> <?= $women?'checked':'' ?>> Female worker requested · خاتون · ښځینه</label>
 <small>Options are declared by the provider. Availability is subject to confirmation. For emergencies use emergency services.</small>
</div>
<div class="col-12">
 <fieldset id="vn"  class="rounded-4 border p-3 bg-light">
  <legend class="float-none fs-6 fw-bold">🎙 Voice note · آواز میں پیغام (optional)</legend>
  <p class="small">Only your assigned provider can listen. Avoid private details. Up to 30 seconds or 1 MB.</p>
  <button type="button" class="btn btn-primary" id="mic">🎙 Record · بولیں</button>
  <button type="button" class="btn btn-danger" id="stopMic" disabled>■ Stop · روکیں</button>
  <div id="vnStatus" class="my-2" role="status"></div>
  <audio id="listen" controls hidden style="width:100%"></audio>
  <label for="clip" class="form-label">Or attach audio (WebM, M4A, MP3, Ogg, WAV)</label>
  <input type="file" name="voice" id="clip" class="form-control" accept="audio/*">
  <button type="button" class="btn btn-link" id="clearMic">Remove · ہٹائیں</button>
 </fieldset>
</div>
<script>
(()=>{
 const get=id=>document.getElementById(id), file=get('clip'), mic=get('mic'), stop=get('stopMic'), clear=get('clearMic'), player=get('listen'), status=get('vnStatus');
 let recorder,stream,timer,url,busy=false;
 const tell=t=>status.textContent=t;
 function lock(v){
  busy=v;
  mic.disabled=file.disabled=clear.disabled=v;
  stop.disabled=!v;
 }
 function release(){
  clearInterval(timer);
  stream?.getTracks().forEach(t=>t.stop());
  lock(false);
 }
 function reset(){
  player.pause();player.removeAttribute('src');player.hidden=true;
  if(url)URL.revokeObjectURL(url);
  file.value='';tell('');
 }
 function preview(){
  const f=file.files[0];reset();
  if(!f)return;
  if(!f.size||f.size>1048576)return tell('Choose a smaller clip, up to 1 MB.');
  try{
   const data=new DataTransfer();data.items.add(f);file.files=data.files;
   player.src=url=URL.createObjectURL(f);player.hidden=false;tell('Ready. Listen before sending.');
  }catch{tell('Please attach an audio file instead.')}
 }
 file.onchange=()=>{const f=file.files[0];if(!f)return;
  if(!f.size||f.size>1048576){reset();return tell('Choose a clip up to 1 MB.');}
  if(url)URL.revokeObjectURL(url);
  player.src=url=URL.createObjectURL(f);player.hidden=false;tell('Audio attached.');
 };
 clear.onclick=reset;
 stop.onclick=()=>{if(recorder?.state==='recording'){recorder.stop();stop.disabled=true;}};
 file.form.addEventListener('submit',e=>{if(busy){e.preventDefault();tell('Stop recording before sending.');}});
 if(!navigator.mediaDevices?.getUserMedia||!window.MediaRecorder||!window.DataTransfer){
  mic.hidden=stop.hidden=true;return;
 }
 mic.onclick=async()=>{
  lock(true);stop.disabled=true;tell('Allow microphone access to record.');
  try{
   stream=await navigator.mediaDevices.getUserMedia({audio:true});
   recorder=new MediaRecorder(stream,{audioBitsPerSecond:48000});
   const chunks=[];let seconds=0,failed=false;
   recorder.ondataavailable=e=>{if(e.data.size)chunks.push(e.data)};
   recorder.onerror=()=>{failed=true;release();tell('Recording failed. Try attaching a file.');};
   recorder.onstop=()=>{
    release();if(failed)return;
    try{
     const type=recorder.mimeType.split(';')[0],ext=type.includes('mp4')?'m4a':type.includes('ogg')?'ogg':'webm';
     const data=new DataTransfer();
     data.items.add(new File(chunks,'note.'+ext,{type}));
     file.files=data.files;preview();
    }catch{tell('Recording unavailable. Attach a file.');}
   };
   reset();recorder.start();stop.disabled=false;tell('🔴 Recording 0 / 30');
   timer=setInterval(()=>{tell('🔴 Recording '+(++seconds)+' / 30');if(seconds>=30)stop.click();},1000);
  }catch{release();tell('Microphone unavailable. Attach a file or use text.');}
 };
 window.addEventListener('pagehide',()=>{stop.click();release()});
})();
</script>
<div class="col-12">
                                <label class="form-label" for="notes">Notes for the provider (optional)</label>
                                <textarea
                                    class="form-control"
                                    id="notes"
                                    name="notes"
                                    rows="3"
                                    maxlength="5000"
                                ><?= htmlspecialchars($notes, ENT_QUOTES, 'UTF-8') ?></textarea>
                            </div>

                            <div class="col-12">
                                <div class="rounded-3 bg-light p-3 mb-3 small">
 <strong>Before sending · بکنگ بھیجنے سے پہلے</strong>
 <p class="mb-1">The provider can see your name, phone, email, address, request details and attached audio. Leave out passwords, payment details and ID numbers. A request is not a confirmed visit until accepted.</p>
 <p dir="rtl" lang="ur" class="mb-1">آپ کا نام، فون، ای میل، پتہ اور منسلک آڈیو سروس دینے والے کو دکھائی دیں گے۔ تصدیق کا انتظار کریں۔</p>
 <a href="<?= BASE_URL ?>/customer/dashboard.php#phoneAlerts" target="_blank" rel="noopener">Set up optional phone alerts in My Bookings</a>
</div>
<button class="btn btn-primary" type="submit">
                                    Send Booking Request
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
