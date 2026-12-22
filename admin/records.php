<?php
require_once __DIR__.'/../includes/admin_auth.php';
require_once __DIR__.'/../config/database.php';
require_once __DIR__.'/../includes/pilot.php';
header('Cache-Control: no-store, private');
header('X-Frame-Options: DENY');
header('Referrer-Policy: no-referrer');
$nonce=base64_encode(random_bytes(16));
header("Content-Security-Policy: default-src 'none'; style-src 'nonce-$nonce'; script-src 'nonce-$nonce'; connect-src 'self'; frame-ancestors 'none'; base-uri 'none'; form-action 'self'");
$admin=pilotOne($pdo,"SELECT id FROM users WHERE id=? AND role='admin'",[(int)$_SESSION['user_id']]);
if(!$admin){http_response_code(403);exit;}
$_SESSION['csrf_token']??=bin2hex(random_bytes(32));
if($_SERVER['REQUEST_METHOD']==='POST'){
    header('Content-Type: application/json');
    if(!is_string($_POST['csrf_token']??null)||!hash_equals($_SESSION['csrf_token'],$_POST['csrf_token'])){http_response_code(403);exit;}
    try{
        if(!pilotThrottle($pdo,'backup-'.$admin['id'],'')){http_response_code(429);exit;}
        $p=pilotOne($pdo,"SELECT password FROM users WHERE id=? AND role='admin'",[$admin['id']]);
        if(!is_string($_POST['pass']??null)||!password_verify($_POST['pass'],$p['password'])){http_response_code(403);exit;}
        $allowed=['users'=>'id,full_name,email,phone,role','categories'=>'*','provider_profiles'=>'*','services'=>'*','bookings'=>'*','reviews'=>'*','sh_terms'=>'*','sh_contact'=>'*','sh_prefs'=>'*','sh_checks'=>'*','sh_receipts'=>'*','sh_support'=>'*'];
        $tables=$pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
        $pdo->beginTransaction();
        $data=['format'=>'ServiceHub-operations-1','utc'=>gmdate('c'),'records'=>[]];
        $size=0;
        foreach($allowed as $table=>$fields){
            if(!in_array($table,$tables,true))continue;
            $q=$pdo->query("SELECT $fields FROM `$table`");
            $data['records'][$table]=[];
            while($row=$q->fetch(PDO::FETCH_ASSOC)){
                $size+=strlen(json_encode($row,JSON_THROW_ON_ERROR));
                if($size>6000000)throw new RuntimeException('Pilot export too large');
                $data['records'][$table][]=$row;
            }
        }
        $pdo->commit();
        echo json_encode($data,JSON_THROW_ON_ERROR);
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();http_response_code(503);}
    exit;
}
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Encrypted records · ServiceHub</title>
<style nonce="<?= $nonce ?>">
body{background:#eff7f6;font:16px/1.55 system-ui;color:#16324c;margin:auto;max-width:730px;padding:5vw}
article{background:white;padding:5%;border-radius:20px;margin:20px 0}
input,button{font:inherit;box-sizing:border-box;display:block;padding:.7em;border-radius:10px;border:1px solid #bfd0cf;width:100%;margin:5px 0 14px}button{cursor:pointer;background:#075e56;color:white;font-weight:700}a{color:#075e56}h2{font-size:1.25em}output{display:block;overflow-wrap:anywhere;font-weight:600}
</style></head><body>
<a href="dashboard.php">← Admin dashboard</a>
<h1>Encrypted records</h1>
<p>Manual export of contacts, providers, listings, bookings, reviews, support and payment records. Excludes passwords, push subscriptions, signing keys and audio. Use your hosting control panel for a complete database and website backup.</p>
<article>
<label>Backup passphrase · 16 or more characters<input id="phrase" type="password" autocomplete="new-password"></label>
<p>Use a unique passphrase and keep it separately. There is no recovery key. Only use a private device.</p>
<h2>1. Download a snapshot</h2>
<label>Repeat backup passphrase<input id="again" type="password" autocomplete="new-password"></label>
<label>Confirm admin password<input id="password" type="password" autocomplete="current-password"></label>
<button id="save">Encrypt and download</button>
<output id="result" role="status"></output>
</article>
<article><h2>2. Verify a saved snapshot</h2>
<p>Enter its passphrase above. This check runs on this device and makes no changes to your database.</p>
<input type="file" id="local" accept=".shbackup"><button id="check">Verify encrypted file</button>
<output id="verified" role="status"></output>
</article>
<script nonce="<?= $nonce ?>">
const g=id=>document.getElementById(id);
const encode=s=>new TextEncoder().encode(s);
async function backupKey(pass,salt){
 const key=await crypto.subtle.importKey('raw',encode(pass),'PBKDF2',false,['deriveKey']);
 return crypto.subtle.deriveKey({name:'PBKDF2',salt,iterations:600000,hash:'SHA-256'},key,{name:'AES-GCM',length:256},false,['encrypt','decrypt']);
}
async function seal(data,pass){
 const salt=crypto.getRandomValues(new Uint8Array(16)),iv=crypto.getRandomValues(new Uint8Array(12));
 const cipher=await crypto.subtle.encrypt({name:'AES-GCM',iv},await backupKey(pass,salt),encode(data));
 return new Blob(['SHB1',salt,iv,cipher],{type:'application/octet-stream'});
}
async function unseal(file,pass){
 if(!file||file.size>8000000||await file.slice(0,4).text()!=='SHB1')throw Error();
 const bytes=new Uint8Array(await file.arrayBuffer());
 const plain=await crypto.subtle.decrypt({name:'AES-GCM',iv:bytes.slice(20,32)},await backupKey(pass,bytes.slice(4,20)),bytes.slice(32));
 const data=JSON.parse(new TextDecoder().decode(plain));
 if(data.format!=='ServiceHub-operations-1'||!Array.isArray(data.records.bookings))throw Error();
 return data;
}
g('save').onclick=async()=>{
 const pass=g('phrase').value;
 if(pass.length<16||pass!==g('again').value||pass===g('password').value||!g('password').value){g('result').textContent='Check your admin password and matching, separate passphrases.';return}
 g('save').disabled=true;g('result').textContent='Preparing records…';
 try{
  const response=await fetch('records.php',{method:'POST',cache:'no-store',body:new URLSearchParams({pass:g('password').value,csrf_token:<?= json_encode($_SESSION['csrf_token'],JSON_HEX_TAG) ?>})});
  if(!response.ok)throw Error();
  const blob=await seal(await response.text(),pass);
  await unseal(blob,pass);
  const a=document.createElement('a');a.href=URL.createObjectURL(blob);a.download='ServiceHub-'+new Date().toISOString().slice(0,10)+'.shbackup';a.click();setTimeout(()=>URL.revokeObjectURL(a.href),30000);
  g('result').textContent='Encrypted snapshot prepared. Check your downloads and verify the saved file.';
 }catch{g('result').textContent='Export failed. Check login and password. For large databases use the host backup tools.'}
 finally{g('password').value=g('again').value=g('phrase').value='';g('save').disabled=false}
};
g('check').onclick=async()=>{
 try{const d=await unseal(g('local').files[0],g('phrase').value);g('verified').textContent='Verified · '+d.utc+' · '+Object.keys(d.records).length+' tables · '+d.records.bookings.length+' bookings'}
 catch{g('verified').textContent='Unable to verify. Check the file and passphrase.'}
 finally{g('phrase').value=''}
};
</script></body></html>
