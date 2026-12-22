<?php
require_once __DIR__.'/config/app.php';
require_once __DIR__.'/config/database.php';
require_once __DIR__.'/includes/pilot.php';
if(session_status()!==PHP_SESSION_ACTIVE)session_start();
header('Cache-Control: private, no-store');
header('X-Frame-Options: SAMEORIGIN');
$uid=(int)($_SESSION['user_id']??0);
$role='guest';
if($uid){
    $u=pilotOne($pdo,'SELECT role FROM users WHERE id=?',[$uid]);
    if(!$u||$u['role']!==($_SESSION['role']??'')){http_response_code(403);exit('Please sign in again.');}
    $role=$u['role'];
}
$admin=$role==='admin';
$token=$_SESSION['csrf_token']??($_SESSION['csrf_token']=bin2hex(random_bytes(32)));
function pilotPost($action){
    global $token;
    echo '<input type="hidden" name="csrf_token" value="'.pilotEscape($token).'"><input type="hidden" name="op" value="'.pilotEscape($action).'">';
}
$ready=true;$error='';
if($uid)try{pilotSchema($pdo);}catch(Throwable $e){$ready=false;$error='Support is temporarily unavailable. Please retry later.';}
if($_SERVER['REQUEST_METHOD']==='POST'){
    if(!$uid||!$ready||!is_string($_POST['csrf_token']??null)||!hash_equals($token,$_POST['csrf_token'])){http_response_code(403);exit('Please refresh and sign in again.');}
    $ok=false;$section='tickets';
    try{
        $op=$_POST['op']??'';
        if($op==='report'&&!$admin&&pilotThrottle($pdo,'help-'.$uid,''))$ok=pilotReport($pdo,$uid,$role,$_POST);
        if($op==='verify'){$ok=pilotVerify($pdo,$uid,$role,$_POST);$section='checks';}
        if($op==='reply'&&$admin&&in_array($_POST['stage']??'', ['Open','Reviewing','Resolved'],true)){
            $answer=trim($_POST['reply']??'');
            if(strlen($answer)>=2 && strlen($answer)<=6000){
                $q=$pdo->prepare('UPDATE sh_support SET reply=?,staff=?,stage=? WHERE id=? AND stage=?');
                $q->execute([$answer,$uid,$_POST['stage'],(int)$_POST['ticket'],$_POST['old']]);
                $ok=$q->rowCount()===1;
            }
        }
        if($ok){$_SESSION['pilot_success']='Saved. Your update is shown below.';header('Location: /help.php#'.$section,true,303);exit;}
        $error='Could not save. Check the fields and refresh if the record changed. Frequent requests may be limited for 15 minutes.';
    }catch(Throwable $e){$error='Unable to save this update. Please check your details and try again.';}
}
$pageTitle='Help & trust · Khyber Pakhtunkhwa';
require __DIR__.'/includes/header.php';
?>
<style>
.pilot{max-width:1020px;margin:auto;padding:32px 16px 60px;overflow-wrap:anywhere}
.pilot section,.pilot details.policy{background:white;border:1px solid #d9e5ec;padding:clamp(16px,3vw,30px);border-radius:20px;margin:20px 0;scroll-margin-top:90px}
.pilot h2,.pilot details.policy summary{font-size:1.35rem;font-weight:800;color:#103453}
.pilot h3{font-size:1.06rem;margin-top:18px;font-weight:700}
.pilot label{display:block;margin:.6rem 0}
.pilot article{border-top:1px solid #e0e9ed;margin-top:18px;padding-top:16px}
.pilot article p{white-space:pre-wrap}
.pilot .welcome{padding:clamp(22px,4vw,44px);border-radius:22px;background:linear-gradient(110deg,#102841,#0b625b);color:#fff}
.pilot .welcome a{color:white;margin:5px 16px 0 0;display:inline-block}
.pilot summary{cursor:pointer}
</style>
<main class="pilot">
<div class="welcome">
<small style="color:#ffcf77">SERVICEHUB &nbsp; / &nbsp; KPK PILOT</small>
<h1 class="text-white my-3">Help &amp; trust</h1>
<p>Check a provider, report a problem or review a payment.</p>
<p lang="ur" dir="rtl">مسئلہ بتانے کے لیے سائن ان کریں۔ پن، پاس ورڈ، شناختی کارڈ نمبر یا او ٹی پی کبھی نہ بھیجیں۔</p>
<a href="#tickets">Support</a><a href="#checks">Provider checks</a>
<?php if($uid&&!$admin): ?><a href="#receipts">Payments</a><?php endif; ?>
<a href="#privacy">Privacy</a><a href="#terms">Terms</a>
<?php if($admin): ?><a href="/admin/records.php">Backup</a><?php endif; ?>
</div>
<?php if($error): ?><p class="alert alert-warning mt-3"><?= pilotEscape($error) ?></p><?php endif; ?>
<?php if(isset($_SESSION['pilot_success'])): ?><p class="alert alert-success mt-3"><?= pilotEscape($_SESSION['pilot_success']) ?></p><?php unset($_SESSION['pilot_success']);endif; ?>
<section id="tickets">
<h2><?= $admin?'Support inbox':'Support &amp; complaints' ?></h2>
<p>For urgent danger, contact local emergency services. This inbox is not monitored continuously.</p>
<?php if(!$uid): ?>
<a class="btn btn-primary" href="/auth/login.php">Sign in to contact support</a>
<?php elseif($ready):
if(!$admin):
$own=$role==='customer'?'b.customer_id':'pp.user_id';
$q=$pdo->prepare('SELECT b.id,b.status,b.booking_date,s.service_name FROM bookings b JOIN services s ON s.id=b.service_id JOIN provider_profiles pp ON pp.id=b.provider_id WHERE '.$own.'=? ORDER BY b.id DESC');
$q->execute([$uid]);$mine=$q->fetchAll(PDO::FETCH_ASSOC);
?>
<form method="post">
<?php pilotPost('report'); ?>
<div class="row"><div class="col-md-5">
<label>Topic<select name="topic" class="form-select"><option>Booking</option><option>Safety</option><option>Payment</option><option>Privacy</option><option>Account</option><option>Other</option></select></label></div>
<div class="col-md-7"><label>Booking<select class="form-select" name="booking"><option value="0">General question</option>
<?php foreach($mine as $b): ?><option value="<?= (int)$b['id'] ?>">#<?= (int)$b['id'].' · '.pilotEscape($b['service_name']).' · '.pilotEscape($b['booking_date']) ?></option><?php endforeach; ?>
</select></label></div></div>
<label>What happened? <textarea class="form-control" dir="auto" name="body" rows="3" minlength="5" maxlength="1500" required></textarea></label>
<p class="small text-muted">No ID photos, PINs, passwords or payment codes. Replies appear here under your ticket.</p>
<button class="btn btn-primary">Send to support</button>
</form>
<?php endif;
$sql='SELECT t.*,u.full_name FROM sh_support t JOIN users u ON u.id=t.owner '.($admin?'':'WHERE t.owner=? ')."ORDER BY (t.stage='Resolved'),t.id DESC";
$q=$pdo->prepare($sql);$q->execute($admin?[]:[$uid]);
$rows=$q->fetchAll(PDO::FETCH_ASSOC);
if(!$rows)echo '<p class="mt-3 text-muted">No tickets yet.</p>';
foreach($rows as $item): ?>
<article>
<strong>#<?= (int)$item['id'].' · '.pilotEscape($item['topic']).' · '.pilotEscape($item['stage']) ?></strong>
<div class="small text-muted"><?= pilotEscape($item['opened']).($item['booking_id']?' · Booking #'.(int)$item['booking_id']:'').($admin?' · '.pilotEscape($item['full_name']):'') ?></div>
<p dir="auto"><?= pilotEscape($item['body']) ?></p>
<?php if($item['reply']): ?><p class="alert alert-info" dir="auto"><?= pilotEscape($item['reply']) ?></p><?php endif; ?>
<?php if($admin): ?><form method="post"><?php pilotPost('reply') ?>
<input type="hidden" name="ticket" value="<?= (int)$item['id'] ?>"><input type="hidden" name="old" value="<?= pilotEscape($item['stage']) ?>">
<label>Status<select class="form-select" name="stage"><?php foreach(['Open','Reviewing','Resolved'] as $stage): ?><option <?= $item['stage']===$stage?'selected':'' ?>><?= $stage ?></option><?php endforeach; ?></select></label>
<label>Reply visible to the requester<textarea name="reply" dir="auto" class="form-control" required minlength="2" maxlength="1500"><?= pilotEscape($item['reply']) ?></textarea></label>
<button class="btn btn-primary">Save reply</button></form><?php endif; ?>
</article>
<?php endforeach;endif; ?>
</section>
<section id="checks">
<h2>Provider checks</h2>
<p>New providers must show their original CNIC before listing approval. An <strong>Identity checked</strong> badge means an administrator has also compared the provider’s name with their original ID in person, called their number and confirmed their service area. This is a manual review, not a government background check.</p>
<p>Do not upload an ID card. Registration automatically requests review. Earlier accounts may request it here. Changes to contact or business details require a fresh check.</p>
<?php if(!$uid): ?><a href="/auth/register.php">Register as a provider</a><?php endif; ?>
<?php if($ready&&($admin||$role==='provider')):
$q=$pdo->prepare('SELECT p.id AS provider_id,p.business_name,p.approval_status,p.location,u.full_name AS provider_name,u.email,u.phone,c.stage,c.fingerprint,c.changed FROM provider_profiles p JOIN users u ON u.id=p.user_id LEFT JOIN sh_checks c ON c.provider_id=p.id '.($admin?'':'WHERE p.user_id=? ')."ORDER BY (c.stage='requested') DESC,p.id DESC");
$q->execute($admin?[]:[$uid]);
foreach($q->fetchAll(PDO::FETCH_ASSOC) as $p):
if(pilotDemo($p))continue;
$checked=pilotChecked($p,$p);
?>
<article>
<strong><?= pilotEscape($p['business_name']).' · '.pilotEscape($p['location']) ?></strong>
<p><?= pilotEscape($p['provider_name']).' · '.pilotEscape($p['phone']).' · '.pilotEscape($p['approval_status']) ?></p>
<p><?= $checked?'Identity checked':($p['stage']==='requested'?'Review requested':'Identity not checked') ?></p>
<?php if(!pilotNumber((string)$p['phone']) || !trim($p['location']??'')): ?>
<p>Complete your service area and Pakistani mobile number before review. For phone changes open an account support ticket.</p>
<?php endif; ?>
<?php if($admin && shPrivateKey()):
try{
    $vaultRow=pilotOne($pdo,'SELECT payload FROM sh_provider_private WHERE provider_id=?',[$p['provider_id']]);
    if($vaultRow){
        $private=shReadPrivate(shPrivateKey(),$p['provider_id'],$vaultRow['payload']);
        echo $private?'<p>CNIC ending in '.pilotEscape(substr($private['cnic'],-4)).' · Easypaisa ending in '.pilotEscape(substr($private['wallet'],-4)).' (unverified)</p>':'<p>Unable to read private record. Hold approval.</p>';
        unset($private);
    }
}catch(Throwable $e){echo '<p>Private record unavailable.</p>';}
endif; ?>
<?php if($admin||!$checked): ?>
<form method="post"><?php pilotPost('verify'); ?>
<input type="hidden" name="provider" value="<?= (int)$p['provider_id'] ?>"><input type="hidden" name="current" value="<?= pilotFingerprint($p) ?>">
<?php if($admin&&$checked): ?>
<button class="btn btn-outline-danger" name="mark" value="revoked">Remove badge</button>
<?php elseif($admin&&in_array($p['approval_status'],['pending','approved'],true)): ?>
<label><input type="checkbox" name="identity" required> Original CNIC checked in person and legal name matched</label>
<label><input type="checkbox" name="called" required> Phone verified by call</label>
<label><input type="checkbox" name="area" required> Service area confirmed</label>
<button class="btn btn-primary" name="mark" value="checked">Confirm manual check</button>
<?php elseif(!$admin&&$p['stage']!=='requested'): ?>
<button class="btn btn-primary" name="mark" value="requested">Request identity check</button>
<?php endif; ?></form><?php endif; ?>
</article>
<?php endforeach;endif; ?>
</section>
<?php if($uid&&!$admin&&$ready): ?>
<section id="receipts">
<h2>Payment records</h2>
<p>Read-only history. These entries are statements by users. ServiceHub has not verified that funds moved. For a disagreement, open a Payment ticket with the booking number.</p>
<?php $count=0;
$q=$pdo->prepare('SELECT r.* FROM sh_receipts r JOIN bookings b ON b.id=r.booking_id JOIN provider_profiles pp ON pp.id=b.provider_id WHERE '.$own.'=?');
$q->execute([$uid]);$receipts=[];foreach($q as $r)$receipts[$r['booking_id']]=$r;
foreach($mine as $b): if($b['status']!=='completed')continue;$count++;
$r=$receipts[$b['id']]??null; ?>
<article>
<strong>#<?= (int)$b['id'].' · '.pilotEscape($b['service_name']).' · '.pilotEscape($b['booking_date']) ?></strong>
<?php if($r): ?><p><?= pilotEscape($r['state']).' · '.pilotEscape($r['channel']).' · PKR '.pilotEscape($r['amount']) ?></p><?php endif; ?>
<?php if(!$r): ?>No historical report.<?php endif; ?>
</article>
<?php endforeach;if(!$count)echo '<p class="text-muted">No completed visits yet.</p>'; ?>
</section>
<?php endif; ?>
<section id="privacy">
<h2>Privacy notice</h2>
<p>ServiceHub uses your name, email, phone and password hash to run your account. Login cookies maintain your session. Short-lived request counters limit repeated attempts. A voice booking draft can stay in your browser tab for up to 15 minutes of use.</p>
<p>Business names, service areas, prices, listings and review information are public. A review can show the customer’s first name. Keep private details out of public fields. A provider who enables WhatsApp or SMS contact shares their business number with customers who request a visit.</p>
<p>The assigned provider sees your name, current phone number and email, visit time, address, notes and any attached audio. Administrators manage accounts, bookings, verification records and support tickets. Providers should use customer information only to fulfil a booking.</p>
<p>Browser speech recognition may send audio to your browser’s speech service. Local Whisper mode downloads software and model files to your device. A separate voice attachment is saved with your booking. Optional alerts use a browser push subscription and the browser vendor’s delivery service. Turn alerts off on shared devices.</p>
<p>We use InfinityFree hosting and external providers for fonts, browser libraries and speech models. These providers can receive network information such as your IP address. Account, support, payment and booking records, including attachments, can remain stored after cancellation. There is no automatic deletion schedule. Administrators can keep encrypted operational backups.</p>
<p>Use the Privacy topic in Support to request access, correction or deletion. Do not submit identity documents or passwords. Manual review records its status and reviewer. We do not request ID photos. Where private storage is enabled, provider registration collects a CNIC number, private address and Easypaisa number with consent. These are encrypted separately for review and future payout setup. No payout is enabled. Request removal through Privacy support.</p>
</section>
<section id="terms">
<h2>Service terms</h2>
<p>ServiceHub is a local booking pilot. Use accurate details and only offer work you are qualified to perform. Confirm the scope, location, price and travel charges together. A pending request is not an appointment. Providers can decline requests. A counteroffer changes the agreed price only when accepted.</p>
<p>Customers may cancel pending or accepted bookings. Providers may cancel accepted visits. Check the dashboard for changes because device alerts may be delayed. Mark work complete only after the visit. Reviews must relate to genuine completed work.</p>
<h3>Test bookings and payments</h3>
<p>New bookings are previews only. Do not request or send cash, wallet transfers or deposits. Online checkout is unavailable. ServiceHub cannot verify or guarantee recovery of off-platform payments. Screenshots and personal claims are not payment verification. Existing bookings remain on your dashboard. Report concerns through Support. Your statutory rights are unaffected.</p>
<p lang="ur" dir="rtl">نئی بکنگ صرف مشق کے لیے ہے۔ نقد یا براہ راست رقم نہ دیں۔ ویب سائٹ سے باہر ادائیگی کی تصدیق یا واپسی کی ضمانت نہیں ہے۔</p>
<p lang="ps" dir="rtl">نوې بکینګ یوازې د تمرین لپاره دی. نغدې پیسې مه ورکوئ او پیسې مه لېږئ. له وېبپاڼې بهر د پیسو تایید یا بېرته ورکول تضمین نه دي.</p>
</section>
</main>
<?php require __DIR__.'/includes/footer.php'; ?>
