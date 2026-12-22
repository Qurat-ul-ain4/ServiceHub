<?php
// Public install assets are served without starting a login session.
if (realpath($_SERVER['SCRIPT_FILENAME']??'')===__FILE__) {
    $asset=$_GET['asset']??'';
    header('X-Content-Type-Options: nosniff');
    if ($asset==='manifest') {
        header('Content-Type: application/manifest+json');
        echo json_encode(['name'=>'ServiceHub','short_name'=>'ServiceHub','id'=>'/','scope'=>'/',
            'start_url'=>'/auth/login.php','display'=>'standalone','theme_color'=>'#102841','background_color'=>'#f4f7fb',
            'icons'=>[['src'=>'/servicehub-push.php?asset=small','sizes'=>'192x192','type'=>'image/png'],
                      ['src'=>'/servicehub-push.php?asset=big','sizes'=>'512x512','type'=>'image/png']]]);
        exit;
    }
    if ($asset==='small'||$asset==='big'){
        header('Content-Type: image/png');
        echo base64_decode($asset==='small'?'iVBORw0KGgoAAAANSUhEUgAAAMAAAADACAMAAABlApw1AAAALVBMVEUQKEFQU0twaVDnumT5x2eIeVRgXk7+ymiYhFcoOEWxlVvFo145REfUrWG/n13hevj0AAAD0ElEQVR42u2c23KrMAxFQyAxkKT//7kld8AilrCMxMxer52TajVBW7LbczgAAAAAAAAAAAAAAAAAADOqo3UFmfXXzcm6hhzOdQhN21mXsZrjUP9Av1eDUxPCng0+9YdwuVoXI6drv/WHcKus6xHX34cJezO4/oUZ9dm6JlH9lxBR7yjSqlsgaHZjUNWBpGmtK+NxXqh/L6F8XKx/H5F2akLYs0H7u37vody1IYnnSJvH794Mrqz6/YYyHV9kO3UZafz6BwOHe6akfo8GP+OLMnAWysdU+49xFWknef2uDJLxS+MllLt+Xf1eIo0XvzS1AwNu/C4YmIdydcmp335TlsUXhW2kVcL48mZwVqjfMpSl48OigVGkrYpfmt4i0lbGL832odyp1r99KOfEL822oXzNjC/SYMNQLlH/lqGcH780W0WaTnyRBpscX5erf5tQ1orfBYqHsmL8LhiUjTTl+KK4FTTgHD4rGBSLNP343dYgvvtdSd0mGkGZSFOLr+aYfK0Sx9d69Z8Y76Z+KGtsv0+eaZt6nrQN9OLrk1SJRNEN5RWHzwuMunzqRRVDWS9+J2tLaqpSM9CL39nalWoMOpuyYnxF3fGaMNCINM36o86SfLbyN+W8w+cp0brC6M25m7Lm9hg9k6wXzxwr9PIrHpOZRwOZa6baAhl9mpkPV/aarGQQf5Z5u4VCHqukcDxe8sJRZZ7QMJA30AdKWZxv0M9fktcc1GaJ3FloXQMNF71pbvrASXWiBtotNNDm9z/TMrgJhzt+A+3HX1A+Xvka3KqKFlgQEzTQtht/G9X6v0dCwwvTAsMXqGdF0kDb78WP/tHK632/j+ikwOM7Ej9bSQO9p+7ToMTR0MPgsWJQAq/dIzIQNdD2/QaVuW8aDJ5lEgKf3WlmIGugz7nn1JS6L7u+gj0W+Hbs6fEpu4GOBQ7H0ndNkcA4ccY9UjqBbvX3BXOBv8nn5FtkI51AjQTmn/O3gXwCtRGIf84vg6ic5FBo9A7Emf8wWDGBWj0DpEE0SqbOgAwFKINW1kCNBTiTI2eFtxNIn2KyVnhDgZQBc4U3FPhtcOatQKYCvwy453u2Ass7OKOBuhBYOgXhNFAfArSB4ILBXIA0EPx+hb0AYSA51nMgEBkwG6gfgZmB7ILEhcDEgN1APQmMyuA3UFcCnzrEN7ReBN6FiH9BzY3AsxL5vYgfgXspogbqTqBp19wwOxIIzZrbWU8Cq4AABCAAAQhAAAIQgAAEIAABCEAAAoUFCtW/nUBfhovL/z8PAAAAAAAAAAAAAAAAAAAAAAAm/AMgRgCHY0BqHAAAAABJRU5ErkJggg==':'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');exit;
    }
    if ($asset!=='worker'){http_response_code(404);exit;}
    header('Content-Type: application/javascript; charset=UTF-8');
    header('Cache-Control: no-cache');
    ?>
self.addEventListener('install',e=>e.waitUntil(self.skipWaiting()));
self.addEventListener('activate',e=>e.waitUntil(self.clients.claim()));
self.addEventListener('push',e=>e.waitUntil((async()=>{
 await self.registration.showNotification('ServiceHub',{
   body:'Booking alert · اپنی بکنگ دیکھیں · خپل بکینګ وګورئ',
   icon:'/servicehub-push.php?asset=small',tag:'sh-booking',renotify:true
 });
 for(const c of await self.clients.matchAll({type:'window',includeUncontrolled:true}))
   c.postMessage({type:'sh-notified'});
})()));
self.addEventListener('notificationclick',e=>{
 e.notification.close();
 e.waitUntil(self.clients.openWindow('/auth/login.php'));
});
<?php
    exit;
}

function sh64($x){return rtrim(strtr(base64_encode($x),'+/','-_'),'=');}
function shPushInit(PDO $db){
    $db->exec("CREATE TABLE IF NOT EXISTS sh_push_key (id INT PRIMARY KEY, pem TEXT NOT NULL, pub VARCHAR(120) NOT NULL) ENGINE=InnoDB");
    $db->exec("CREATE TABLE IF NOT EXISTS sh_devices (digest CHAR(64) PRIMARY KEY, uid BIGINT NOT NULL, endpoint TEXT NOT NULL, last_test BIGINT DEFAULT 0, enrolled BIGINT NOT NULL, INDEX devices_by_user (uid)) ENGINE=InnoDB");
}
function shPushKey(PDO $db){
    $sql='SELECT pem,pub FROM sh_push_key WHERE id=1';
    $pair=$db->query($sql)->fetch(PDO::FETCH_ASSOC);
    if ($pair) return $pair;
    $key=openssl_pkey_new(['private_key_type'=>OPENSSL_KEYTYPE_EC,'curve_name'=>'prime256v1']);
    if (!$key || !openssl_pkey_export($key,$pem)) throw new RuntimeException();
    $ec=openssl_pkey_get_details($key)['ec'];
    $pub=sh64(chr(4).str_pad($ec['x'],32,chr(0),STR_PAD_LEFT).str_pad($ec['y'],32,chr(0),STR_PAD_LEFT));
    $db->prepare('INSERT IGNORE INTO sh_push_key (id,pem,pub) VALUES (1,?,?)')->execute([$pem,$pub]);
    return $db->query($sql)->fetch(PDO::FETCH_ASSOC);
}
function shPushTarget($url){
    if(!is_string($url)||strlen($url)>2048)return false;
    return preg_match('~^https://(?:fcm\.googleapis\.com/(?:fcm|wp)/send/|updates\.push\.services\.mozilla\.com/wpush/v[0-9]+/|(?:[a-z0-9-]+\.)?push\.apple\.com/|[a-z0-9-]+\.notify\.windows\.com/w/)[A-Za-z0-9_.:%=?&/-]{12,}$~D',$url)===1;
}
function shPushAuth($pair,$url){
    $aud='https://'.parse_url($url,PHP_URL_HOST);
    $claims=['aud'=>$aud,'exp'=>time()+3600,'sub'=>getenv('PUSH_CONTACT') ?: 'https://example.org/'];
    $signed=sh64('{"typ":"JWT","alg":"ES256"}').'.'.sh64(json_encode($claims));
    if(!openssl_sign($signed,$der,$pair['pem'],OPENSSL_ALGO_SHA256))throw new RuntimeException();
    // Convert the OpenSSL signature to the fixed-width JOSE representation.
    $raw='';$offset=2;
    for($i=0;$i<2;$i++){
        if(ord($der[$offset++])!==2)throw new RuntimeException();
        $size=ord($der[$offset++]);
        $raw.=str_pad(ltrim(substr($der,$offset,$size),chr(0)),32,chr(0),STR_PAD_LEFT);
        $offset+=$size;
    }
    if(strlen($raw)!==64)throw new RuntimeException();
    return 'Authorization: vapid t='.$signed.'.'.sh64($raw).', k='.$pair['pub'];
}
function shDeliver(PDO $db,$device,$pair){
    $url=$device['endpoint'];
    if(!shPushTarget($url))return 0;
    $ch=curl_init($url);
    curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>'',CURLOPT_RETURNTRANSFER=>true,
        CURLOPT_FOLLOWLOCATION=>false,CURLOPT_CONNECTTIMEOUT=>3,CURLOPT_TIMEOUT=>5,
        CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,
        CURLOPT_HTTPHEADER=>[shPushAuth($pair,$url),'TTL: 43200','Urgency: high','Content-Length: 0','Content-Type:']]);
    curl_exec($ch);
    $status=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);
    if(in_array($status,[404,410],true))
        $db->prepare('DELETE FROM sh_devices WHERE digest=? AND uid=?')->execute([$device['digest'],$device['uid']]);
    return $status;
}
function shSchedulePush(PDO $db,int $user,int $booking,string $event){
    // Only dispatch after the booking transaction commits and the alert is visible.
    $notice=(int)$db->lastInsertId();
    register_shutdown_function(static function()use($db,$user,$booking,$event,$notice){
        try{
            if(!$notice||$db->inTransaction())return;
            if(session_status()===PHP_SESSION_ACTIVE)session_write_close();
            $q=$db->prepare("SELECT d.* FROM sh_devices d JOIN sh_booking_alerts a ON a.recipient=d.uid WHERE a.id=? AND a.recipient=? AND a.booking_id=? AND a.event_name=? AND a.seen=0 ORDER BY d.enrolled DESC LIMIT 4");
            $q->execute([$notice,$user,$booking,$event]);
            $devices=$q->fetchAll(PDO::FETCH_ASSOC);
            if(!$devices)return;
            $key=shPushKey($db);
            foreach($devices as $device)shDeliver($db,$device,$key);
        }catch(Throwable $e){error_log('ServiceHub push delivery unavailable');}
    });
}
function shPushAction(PDO $db,int $user){
    if(!isset($_GET['phone_alerts']))return;
    header('Content-Type: application/json');header('Cache-Control: private, no-store');
    $reply=static function($result){echo json_encode($result);exit;};
    if($_SERVER['REQUEST_METHOD']!=='POST'||empty($_SESSION['csrf_token'])||!is_string($_POST['csrf_token']??null)||!hash_equals($_SESSION['csrf_token'],$_POST['csrf_token'])){
        http_response_code(403);$reply(['error'=>'Refresh to reconnect.']);
    }
    try {
        if(!function_exists('openssl_pkey_new')||!function_exists('curl_init'))$reply(['error'=>'The host does not support push delivery.']);
        shPushInit($db);
        $action=$_POST['op']??'';
        if($action==='key')$reply(['key'=>shPushKey($db)['pub']]);
        $endpoint=$_POST['endpoint']??'';
        if(!shPushTarget($endpoint))$reply(['error'=>'Unsupported browser push service. Try Chrome or Safari.']);
        $hash=hash('sha256',$endpoint);
        if($action==='enable'){
            $q=$db->prepare('INSERT INTO sh_devices (digest,uid,endpoint,enrolled) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE uid=VALUES(uid),enrolled=VALUES(enrolled)');
            $q->execute([$hash,$user,$endpoint,time()]);
            $q=$db->prepare('SELECT digest FROM sh_devices WHERE uid=? ORDER BY enrolled DESC,digest DESC');
            $q->execute([$user]);
            foreach(array_slice($q->fetchAll(PDO::FETCH_COLUMN),4) as $old)
                $db->prepare('DELETE FROM sh_devices WHERE digest=? AND uid=?')->execute([$old,$user]);
            $reply(['ok'=>true]);
        }
        if($action==='disable'){
            $db->prepare('DELETE FROM sh_devices WHERE digest=? AND uid=?')->execute([$hash,$user]);
            $reply(['ok'=>true]);
        }
        $q=$db->prepare('SELECT * FROM sh_devices WHERE uid=? AND digest=?');
        $q->execute([$user,$hash]);$d=$q->fetch(PDO::FETCH_ASSOC);
        if($action==='status')$reply(['enabled'=>(bool)$d]);
        if($action==='test' && $d){
            $q=$db->prepare('UPDATE sh_devices SET last_test=? WHERE uid=? AND digest=? AND last_test<?');
            $q->execute([time(),$user,$hash,time()-30]);
            if(!$q->rowCount())$reply(['error'=>'Please wait 30 seconds between tests.']);
            $status=shDeliver($db,$d,shPushKey($db));
            if($status>=200&&$status<300)$reply(['ok'=>true]);
            $reply(['error'=>$status?'Push service returned '.$status.'. Try enabling alerts again.':'Could not reach the push service. Check hosting connectivity.']);
        }
        $reply(['error'=>'Enable alerts on this device first.']);
    } catch(Throwable $e){$reply(['error'=>'Push setup unavailable on this server. Dashboard alerts still work.']);}
}
function shPushControls(){
?>
<section id="phoneAlerts" class="card p-3 my-3">
 <strong>🔔 Phone alerts · فون پر اطلاع · د موبایل خبرتیاوې</strong>
 <p class="mb-2 small">Get private booking alerts even with ServiceHub closed. Use a personal device. One account per browser, up to four devices per account. Turn off before sharing this device.</p>
 <div class="d-flex gap-2 flex-wrap">
  <button type="button" disabled id="phEnable" class="btn btn-primary">Enable phone alerts</button>
  <button type="button" hidden id="phTest" class="btn btn-outline-primary">Send test alert</button>
  <button type="button" hidden id="phOff" class="btn btn-outline-secondary">Turn off</button>
 </div>
 <div class="small mt-2" id="phState" role="status">Checking support…</div>
 <details class="small mt-2"><summary>Phone setup · موبائل پر طریقہ</summary>
 Android: open this dashboard in Chrome, enable alerts and allow notifications. On iPhone or iPad with iOS 16.4+, use Safari → Share → Add to Home Screen. Open the icon, log in and enable alerts here. Internet access and system notifications are required.
 </details>
</section>
<script>
(()=>{
 const get=id=>document.getElementById(id),on=get('phEnable'),off=get('phOff'),test=get('phTest'),state=get('phState');
 const text=t=>state.textContent=t;
 const csrf=<?= json_encode($_SESSION['csrf_token']??'',JSON_HEX_TAG) ?>;
 let reg,key,sub,received=false;
 async function api(op,endpoint=''){
  const r=await fetch('dashboard.php?phone_alerts=1',{method:'POST',cache:'no-store',body:new URLSearchParams({op,endpoint,csrf_token:csrf})});
  if(!r.ok||!r.headers.get('content-type')?.includes('application/json'))throw Error('Refresh and sign in again.');
  const data=await r.json();if(data.error)throw Error(data.error);return data;
 }
 function show(enabled){on.hidden=enabled;off.hidden=test.hidden=!enabled;on.disabled=false}
 function fail(e){text(e.name==='Error'?e.message:'Unable to set up notifications. Check browser and phone permissions.')}
 const locked=async fn=>{on.disabled=test.disabled=off.disabled=true;try{await fn()}catch(e){fail(e)}finally{on.disabled=test.disabled=off.disabled=false}};
 async function init(){
  if(!('serviceWorker' in navigator)||!window.PushManager||!window.Notification){
   text('Push unavailable here. On iPhone, open ServiceHub from the Home Screen.');return;
  }
  navigator.serviceWorker.addEventListener('message',e=>{
    if(e.data?.type==='sh-notified'){received=true;text('Notification displayed by this browser.');}
  });
  const registration=await navigator.serviceWorker.register('/servicehub-push.php?asset=worker',{scope:'/',updateViaCache:'none'});
  reg=registration.active?registration:await Promise.race([navigator.serviceWorker.ready,new Promise((_,reject)=>setTimeout(()=>reject(Error('Service worker not ready. Refresh and try again.')),15000))]);
  key=(await api('key')).key;
  sub=await reg.pushManager.getSubscription();
  const enabled=!!(sub&&(await api('status',sub.endpoint)).enabled);
  show(enabled);
  text(enabled?'Alerts enabled on this device.':Notification.permission==='denied'?'Notifications blocked. Allow them in site settings.':'Off on this device. Enable to receive booking updates.');
 }
 on.onclick=()=>locked(async()=>{
  if(await Notification.requestPermission()!=='granted')throw Error('Notifications were not allowed. Check site settings.');
  text('Connecting…');
  const bytes=Uint8Array.from(atob(key.replace(/-/g,'+').replace(/_/g,'/')+'='.repeat((4-key.length%4)%4)),c=>c.charCodeAt(0));
  sub=await reg.pushManager.getSubscription();
  if(sub&&sub.options.applicationServerKey&&new Uint8Array(sub.options.applicationServerKey).some((v,i)=>v!==bytes[i])){
   await sub.unsubscribe();sub=null;
  }
  sub=sub||await reg.pushManager.subscribe({userVisibleOnly:true,applicationServerKey:bytes});
  await api('enable',sub.endpoint);show(true);text('Enabled. Send a test alert to check delivery.');
 });
 off.onclick=()=>locked(async()=>{
  if(sub){await api('disable',sub.endpoint);await sub.unsubscribe();sub=null}
  show(false);text('Alerts turned off on this device.');
 });
 test.onclick=()=>locked(async()=>{
  received=false;text('Sending test…');await api('test',sub.endpoint);
  if(!received)text('Test accepted by push service. Waiting for this device…');
 });
 init().catch(fail);
})();
</script>
<?php
}
