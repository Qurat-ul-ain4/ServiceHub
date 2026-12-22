<?php

require_once __DIR__ . '/../includes/customer_auth.php';
require_once __DIR__ . '/../config/database.php';


// Preview only. Reject old forms before any booking, audio or alert writes.
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET');
    http_response_code(405);
    exit('Test mode. No booking was created. Do not pay anyone.');
}
if(isset($_GET['sent'])){header('Location: /customer/dashboard.php');exit;}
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

$phone='';$address='';$notes='';
$pageTitle = 'Test booking';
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
                                    Use a fictional phone number for this preview.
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
 <select id="paypref" disabled hidden><option value=""></option></select>
 <strong>Test only · No payment due</strong>
</div>
<div class="col-12">
 <label class="d-block"><input type="checkbox" id="urgent" name="urgent" <?= empty($pref['urgent'])?'disabled':'' ?> <?= $urgent?'checked':'' ?>> Urgent visit · فوری · بیړنی</label>
 <label class="d-block"><input type="checkbox" id="women" name="women" <?= empty($pref['women'])?'disabled':'' ?> <?= $women?'checked':'' ?>> Female worker requested · خاتون · ښځینه</label>
 <small>Options are declared by the provider. Availability is subject to confirmation. For emergencies use emergency services.</small>
</div>
<div class="col-12">
 <fieldset id="vn"  class="rounded-4 border p-3 bg-light">
  <legend class="float-none fs-6 fw-bold">🎙 Voice note · آواز میں پیغام (optional)</legend>
  <p class="small">Preview your recording here. Avoid private details. Up to 30 seconds or 1 MB.</p>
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
   player.src=url=URL.createObjectURL(f);player.hidden=false;tell('Ready for playback.');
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
 <strong>Use sample details only. No visit will be scheduled.</strong>
 <p lang="ur" dir="rtl">یہ صرف مشق ہے۔ کوئی بکنگ نہیں ہوگی۔ رقم نہ دیں۔</p>
 <p lang="ps" dir="rtl">دا یوازې تمرین دی. بکینګ نه کېږي. پیسې مه ورکوئ.</p>
</div>
<button hidden disabled type="submit">Preview</button>
<button class="btn btn-primary" id="tryBooking" type="button">Preview test booking · مشق · تمرین</button>
<output id="previewResult" class="d-block mt-3" aria-live="polite"></output>
<script>
(()=>{
 const btn=document.getElementById('tryBooking'), form=btn.form, out=document.getElementById('previewResult');
 function preview(){
  if(!form.reportValidity())return;
  const val=id=>document.getElementById(id).value;
  out.textContent=[val('booking_date'),val('booking_time'),val('address'),val('offer')?'Proposed PKR '+val('offer'):'','Preview only. No request sent or payment taken.'].filter(Boolean).join(' · ');
 }
 btn.onclick=preview;
 form.addEventListener('input',()=>out.textContent='');
 form.addEventListener('submit',e=>{e.preventDefault();preview()},true);
})();
</script>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
