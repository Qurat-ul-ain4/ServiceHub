import {PHP} from '@php-wasm/universal';
import {loadNodeRuntime} from '@php-wasm/node';
import fs from 'node:fs';
const php=new PHP(await loadNodeRuntime('8.3',{emscriptenOptions:{processId:1}}))
for(const name of fs.readdirSync('.',{recursive:true}).filter(f=>!f.includes('node_modules')&&!f.startsWith('.git/')).filter(f=>f.endsWith('.php'))){
 let src=fs.readFileSync(name,'utf8')
 for(const [,js] of src.matchAll(/<script>([\s\S]*?)<\/script>/g))new Function(js.replace(/<\?=.*?\?>/g,'0'))
 php.writeFile('/lint.php',src)
 let r=await php.run({code:'<?php try {token_get_all(file_get_contents("/lint.php"),TOKEN_PARSE);echo "OK";}catch(Throwable $e){echo $e->getMessage()," ",$e->getLine();}'})
 if(r.text!=='OK'||r.errors)throw Error(name+' '+r.text+r.errors); console.log(name,'OK')
}
const source=fs.readFileSync('includes/pilot.php','utf8').replaceAll(' FOR UPDATE','').replaceAll(' ENGINE=InnoDB','').replaceAll('BIGINT AUTO_INCREMENT PRIMARY KEY','INTEGER PRIMARY KEY AUTOINCREMENT').replaceAll(' ON UPDATE CURRENT_TIMESTAMP','').replace(', INDEX support_owner(owner,id)','')
const fixture=`
$db=new PDO("sqlite::memory:");$db->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);
$db->exec("CREATE TABLE users(id integer,role text,full_name text,email text,phone text);
INSERT INTO users VALUES(1,'provider','Akbar','p@example.org','03000000000'),(2,'customer','Test customer','c@example.org','03000000000'),(3,'admin','Admin','a@example.org','03000000000');
CREATE TABLE provider_profiles(id integer,user_id integer,business_name text,location text,approval_status text);
INSERT INTO provider_profiles VALUES(10,1,'ABC','Mardan','approved');
CREATE TABLE services(id int,service_name text,price int);INSERT INTO services VALUES(5,'Plumbing',1000);
CREATE TABLE bookings(id int,service_id int,provider_id int,customer_id int,status text,booking_date text);
INSERT INTO bookings VALUES(6,5,10,2,'completed','2026-11-11'),(7,5,10,2,'accepted','2026-12-31');");
pilotSchema($db);
`;
let result=await php.run({code:source+fixture+`
function test($ok,$name){echo ($ok?'PASS ':'FAIL ').$name.PHP_EOL;}
$p=pilotProvider($db,10);
$req=['provider'=>10,'current'=>pilotFingerprint($p),'mark'=>'requested'];
test(!pilotVerify($db,2,'customer',$req),'cannot self verify');
test(pilotVerify($db,1,'provider',$req),'request');
$req['mark']='checked';
test(!pilotVerify($db,3,'admin',$req),'incomplete');
$req+=['identity'=>1,'area'=>1,'called'=>1];
$db->exec("UPDATE provider_profiles SET approval_status='pending'");
test(!pilotVerify($db,1,'admin',$req),'no self approval');
test(pilotVerify($db,3,'admin',$req),'pending review before approval');
$db->exec("UPDATE provider_profiles SET approval_status='approved'");
test(pilotVerify($db,3,'admin',$req),'badge approved');
$sample=['cnic'=>'00000-0000000-0','wallet'=>'03000000000','private_address'=>'Sample address','private_consent'=>'1'];
test(!shPrivateFields([])&&!shPrivateFields(['wallet'=>'invalid']+$sample),'reject incomplete or invalid private details');
$fields=shPrivateFields($sample);
test($fields['cnic']==='0000000000000','normalize CNIC');
if(function_exists('openssl_encrypt')){
$key=random_bytes(32);
$sealed=shProtect($key,10,$fields);
test(shReadPrivate($key,10,$sealed)===$fields&&!shReadPrivate($key,11,$sealed)&&!shReadPrivate(random_bytes(32),10,$sealed),'private record roundtrip and owner binding');
}else test(shPrivateKey()===null,'no encryption disables collection');
$entry=pilotOne($db,'SELECT * FROM sh_checks');
test(pilotChecked($p,$entry),'valid badge');
$p['phone']='03111111111';test(!pilotChecked($p,$entry),'stale badge');
$req['mark']='revoked';test(pilotVerify($db,3,'admin',$req),'remove badge');
test(pilotDemo(['business_name'=>'Test Plumbing']) && pilotDemo(['service_name'=>'Demo Plumbing Visit'])&&!pilotDemo(['service_name'=>'Teaching']),'demo filter');
$t=['topic'=>'Booking','body'=>'Please help me','booking'=>6];
test(!pilotReport($db,4,'customer',$t),'other booking');
test(pilotReport($db,2,'customer',$t),'customer ticket');
test(pilotReport($db,1,'provider',$t),'provider ticket');
test(!pilotReport($db,2,'customer',['body'=>'','booking'=>0,'topic'=>'Other']),'empty ticket');
$m=['booking'=>7,'paid'=>1,'amount'=>'1500','channel'=>'Easypaisa'];
test(!pilotReceipt($db,2,'customer',$m),'pending receipt denied');
$m['booking']=6;test(pilotReceipt($db,2,'customer',$m),'report');
test(!pilotReceipt($db,2,'customer',$m),'no duplicates');
$m+=['decision'=>'Disputed','expected'=>'1500'];
test(!pilotReceipt($db,8,'provider',$m),'wrong provider');
test(pilotReceipt($db,1,'provider',$m),'disputed');
$m['amount']='1000';test(pilotReceipt($db,2,'customer',$m),'correction');
$m['decision']='Received';test(!pilotReceipt($db,1,'provider',$m),'stale confirmation');
$m['expected']='1000';test(pilotReceipt($db,1,'provider',$m),'received');
test(!pilotReceipt($db,2,'customer',$m),'confirmed protected');
`})
console.log(result.text,result.errors);if(result.text.includes('FAIL')||result.errors)throw Error('workflow test')
const fixtures=source+fixture;
const handler=fs.readFileSync('admin/providers.php','utf8').split('// Fetch providers')[0].replaceAll(/require.*?__DIR__.*?;/g,'').replaceAll(' FOR UPDATE','').replace("filter_input(INPUT_POST, 'provider_id', FILTER_VALIDATE_INT)",'10');
for(const stage of ['requested','checked','revoked','changed']){
 const gate=await php.run({code:fixtures+`
 $pdo=$db;$_SERVER['REQUEST_METHOD']='POST';$_SESSION=['csrf_token'=>'test','role'=>'admin','user_id'=>3];
 $_POST=['csrf_token'=>'test','approval_status'=>'approved'];
 $db->exec("UPDATE provider_profiles SET approval_status='pending'");
 $p=pilotProvider($db,10);
 $db->prepare('INSERT INTO sh_checks(provider_id,fingerprint,stage,reviewer) VALUES(10,?,?,3)')->execute([pilotFingerprint($p),'${stage==='changed'?'checked':stage}']);
 if('${stage}'==='changed')$db->exec("UPDATE users SET phone='03000000009' WHERE id=1");
 ?>`+handler+`echo pilotProvider($pdo,10)['approval_status'];`});
 if(gate.errors||gate.text.trim()!==(stage==='checked'?'approved':'pending'))throw Error(stage+gate.text+gate.errors);
 console.log('PASS admin approval gate',stage);
}
const content=fs.readFileSync('help.php','utf8').replaceAll(/require.*?__DIR__.*?;/g,'').replace('if(session_status()!==PHP_SESSION_ACTIVE)session_start();','').replace('pilotSchema($pdo);','');
for(const [id,role] of [[0,'guest'],[1,'provider'],[2,'customer'],[3,'admin']]){
 const code=fixtures+`
 $pdo=$db;$_SERVER['REQUEST_METHOD']='GET';$_SESSION=['user_id'=>${id},'role'=>'${role}'];
 pilotReport($pdo,2,'customer',['topic'=>'Account','body'=>'<script>doNotRender()</script>','booking'=>0]);
 ?>`+content
 const r=await php.run({code});
 const ok=r.text.includes('Privacy notice')&&r.text.includes('Service terms')&&!r.text.includes('<script>doNotRender()')&&r.text.includes('Support inbox')===(id===3)&&r.text.includes('doNotRender')===(id===2||id===3)&&!r.text.includes('>Report payment<')&&r.text.includes('Online checkout is unavailable')&&r.text.includes('Request identity check')===(id===1);
 if(!ok||r.errors)throw Error('view '+role);console.log(ok?'PASS':'FAIL','render',role,r.errors.slice(0,130))
}
const booking=fs.readFileSync('customer/book.php','utf8').replace(/^require_once .*;$/gm,'');
const denied=await php.run({code:"<?php $_SERVER['REQUEST_METHOD']='POST'; ?>"+booking});
if(denied.httpStatusCode!==405||!denied.text.includes('No booking was created')||denied.errors)throw Error('Unexpected booking POST result '+denied.httpStatusCode+' '+denied.errors);
console.log('PASS stale booking form rejected with 405');
process.exit()
