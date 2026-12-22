<?php
require_once __DIR__.'/../servicehub-push.php';
// Loaded only after the dashboard's role check.
function shPrepareAlerts(PDO $db) {
    $db->exec("CREATE TABLE IF NOT EXISTS sh_booking_alerts (
        id BIGINT AUTO_INCREMENT PRIMARY KEY,
        recipient BIGINT NOT NULL, booking_id BIGINT NOT NULL,
        actor VARCHAR(12) NOT NULL, event_name VARCHAR(24) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, seen TINYINT DEFAULT 0,
        INDEX inbox (recipient,seen,id)
    ) ENGINE=InnoDB");
}

function shRecipients(PDO $db, int $id, string $actor, string $event) {
    $q=$db->prepare('SELECT b.customer_id,p.user_id FROM bookings b JOIN provider_profiles p ON p.id=b.provider_id WHERE b.id=?');
    $q->execute([$id]);
    $parties=$q->fetch(PDO::FETCH_ASSOC);
    if (!$parties) throw new RuntimeException('Missing booking');
    $insert=$db->prepare('INSERT INTO sh_booking_alerts(recipient,booking_id,actor,event_name) VALUES(?,?,?,?)');
    foreach (['customer'=>$parties['customer_id'],'provider'=>$parties['user_id']] as $role=>$user) {
        if ($actor!==$role) {
            $insert->execute([(int)$user,$id,$actor,$event]);
            shSchedulePush($db,(int)$user,$id,$event);
        }
    }
}

function shChangeBooking(PDO $db,int $id,string $role,int $owner,string $next):bool {
    try {
        shPrepareAlerts($db);
        $db->beginTransaction();
        $q=$db->prepare('SELECT customer_id,provider_id,status FROM bookings WHERE id=? FOR UPDATE');
        $q->execute([$id]);
        $b=$q->fetch(PDO::FETCH_ASSOC);
        if (!$b || $b['status']===$next) throw new RuntimeException();
        $old=$b['status'];
        $allowed=false;
        if ($role==='customer' && $owner===(int)$b['customer_id']) {
            $allowed=$next==='cancelled' && in_array($old,['pending','accepted'],true);
        } elseif ($role==='provider' && $owner===(int)$b['provider_id']) {
            $allowed=($old==='pending' && $next==='rejected') ||
                ($old==='accepted' && in_array($next,['cancelled','completed'],true));
        } elseif ($role==='admin') {
            $allowed=in_array($next,['pending','accepted','rejected','cancelled','completed'],true);
        }
        if (!$allowed) throw new RuntimeException();
        $q=$db->prepare('UPDATE bookings SET status=? WHERE id=? AND status=?');
        $q->execute([$next,$id,$old]);
        if ($q->rowCount()!==1) throw new RuntimeException();
        shRecipients($db,$id,$role,$next);
        $db->commit();
        return true;
    } catch (Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        return false;
    }
}

function shInbox(PDO $db,int $user) {
    $sql="SELECT n.id,n.booking_id,n.actor,n.event_name,n.created_at,
          b.booking_date,b.booking_time,s.service_name FROM sh_booking_alerts n
          JOIN bookings b ON b.id=n.booking_id JOIN services s ON s.id=b.service_id
          WHERE n.recipient=? AND n.seen=0 ORDER BY n.id DESC LIMIT 20";
    try {
        $q=$db->prepare($sql);$q->execute([$user]);
    } catch (Throwable $e) {
        shPrepareAlerts($db);
        $q=$db->prepare($sql);$q->execute([$user]);
    }
    return $q->fetchAll(PDO::FETCH_ASSOC);
}

function shHandleAlerts(PDO $db) {
    $user=(int)($_SESSION['user_id']??0);
    if (!$user) {http_response_code(403);exit;}
    shPushAction($db,$user);
    if (isset($_GET['inbox']) && $_SERVER['REQUEST_METHOD']==='GET') {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: private, no-store');
        try {echo json_encode(shInbox($db,$user),JSON_INVALID_UTF8_SUBSTITUTE);}
        catch (Throwable $e) {http_response_code(503);echo '[]';}
        exit;
    }
    if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='seen'){
        if(empty($_SESSION['csrf_token']) || !is_string($_POST['csrf_token']??null) ||
           !hash_equals($_SESSION['csrf_token'],$_POST['csrf_token'])) {
            http_response_code(403);exit('Invalid security token.');
        }
        $id=(int)($_POST['notice']??0);
        $db->prepare('UPDATE sh_booking_alerts SET seen=1 WHERE id=? AND recipient=?')->execute([$id,$user]);
        header('Location: dashboard.php#shInbox',true,303);exit;
    }
}

function shDrawAlerts(PDO $db) {
    shPushControls();
    try {$items=shInbox($db,(int)$_SESSION['user_id']);}
    catch (Throwable $e) {echo '<p role="alert">Booking alerts unavailable. Refresh your bookings.</p>';return;}
?>
<section id="shInbox" class="card border-0 shadow-sm my-3 p-3" style="scroll-margin-top:95px">
 <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
  <strong><i class="bi bi-bell-fill"></i> Booking alerts · اطلاعات</strong>
  <a class="small" href="dashboard.php#shInbox">Refresh bookings</a>
 </div>
 <div id="inboxBody" aria-live="polite"></div>
 <small id="inboxState" class="text-muted"></small>
</section>
<script>
(()=>{
 const box=document.getElementById('inboxBody'),state=document.getElementById('inboxState');
 const csrf=<?= json_encode($_SESSION['csrf_token']??'',JSON_HEX_TAG) ?>;
 const add=(parent,tag,text,cls)=>{let e=document.createElement(tag);e.textContent=text;e.className=cls;parent.append(e);return e};
 const events={requested:'New booking request · نئی بکنگ',cancelled:'Cancelled · بکنگ منسوخ · بکینګ لغوه شو',rejected:'Declined · درخواست مسترد',accepted:'Accepted · منظور',completed:'Completed',pending:'Back to pending',counter:'New counteroffer'};
 let last='',busy=false;
 function draw(items){
  if(!Array.isArray(items))throw Error();
  const now=JSON.stringify(items);
  if(last===now)return;
  last=now;box.replaceChildren();
  if(!items.length)add(box,'div','No unread updates','small text-muted mt-2');
  for(const n of items){
   const item=add(box,'div','','alert mt-2 mb-1 '+(['cancelled','rejected'].includes(n.event_name)?'alert-danger':'alert-info'));
   add(item,'strong',(events[n.event_name]||n.event_name)+' · #'+n.booking_id,'d-block');
   add(item,'div',n.service_name+' · '+n.booking_date+' · '+n.booking_time.slice(0,5),'my-1');
   add(item,'div','Updated by '+n.actor+' · '+n.created_at,'small');
   const form=add(item,'form','','mt-2');form.method='post';form.action='dashboard.php';
   for(const [name,value] of Object.entries({csrf_token:csrf,action:'seen',notice:n.id})){
    const input=add(form,'input','','');input.type='hidden';input.name=name;input.value=value;
   }
   add(form,'button','Mark as read','btn btn-sm btn-outline-dark');
  }
 }
 draw(<?= json_encode($items,JSON_HEX_TAG|JSON_HEX_AMP|JSON_INVALID_UTF8_SUBSTITUTE) ?>);
 async function refresh(){
  if(document.hidden||busy)return;busy=true;
  try{
   const r=await fetch('dashboard.php?inbox=1',{cache:'no-store'});
   if(!r.ok)throw Error();
   draw(await r.json());state.textContent='';
  }catch{state.textContent='Live alerts paused. Refresh to reconnect.'}
  finally{busy=false}
 }
 setInterval(refresh,20000);document.addEventListener('visibilitychange',refresh);
})();
</script>
<?php
}
