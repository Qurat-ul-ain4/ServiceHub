<?php
function pilotEscape($v){return htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function pilotSchema(PDO $db){
    $db->exec("CREATE TABLE IF NOT EXISTS sh_checks (provider_id BIGINT PRIMARY KEY, fingerprint CHAR(64) NOT NULL, stage VARCHAR(16) NOT NULL, reviewer BIGINT NULL, changed TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP) ENGINE=InnoDB");
    $db->exec("CREATE TABLE IF NOT EXISTS sh_support (id BIGINT AUTO_INCREMENT PRIMARY KEY, owner BIGINT NOT NULL, booking_id BIGINT NULL, topic VARCHAR(36) NOT NULL, body TEXT NOT NULL, stage VARCHAR(16) NOT NULL, reply TEXT NULL, staff BIGINT NULL, opened TIMESTAMP DEFAULT CURRENT_TIMESTAMP, INDEX support_owner(owner,id)) ENGINE=InnoDB");
    $db->exec("CREATE TABLE IF NOT EXISTS sh_receipts (booking_id BIGINT PRIMARY KEY, channel VARCHAR(16) NOT NULL, amount DECIMAL(12,2) NOT NULL, state VARCHAR(16) NOT NULL, updated TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP) ENGINE=InnoDB");
}
function pilotFingerprint($row){
    return hash('sha256',json_encode(array_map(static function($field)use($row){return trim((string)($row[$field]??''));},['provider_id','provider_name','business_name','location','phone','email']),JSON_INVALID_UTF8_SUBSTITUTE));
}
function pilotChecked($row,$entry){
    return $entry && $entry['stage']==='checked' && hash_equals($entry['fingerprint'],pilotFingerprint($row));
}
function pilotDemo($row){
    foreach(['service_name','business_name','provider_name'] as $column){
        if(preg_match('/^(demo|sample|dummy|test)(?:[\s_-]|$)/i',trim((string)($row[$column]??''))))return true;
    }
    return false;
}
function pilotNumber($raw){
    $phone=preg_replace('/[\s()+-]+/','',trim($raw));
    return preg_match('/^(?:92|0)3[0-9]{9}$/D',$phone)===1;
}
function pilotThrottle(PDO $db,$kind,$email){
    $slot=intdiv(time(),900);
    $db->exec("CREATE TABLE IF NOT EXISTS sh_limits (bucket CHAR(64) PRIMARY KEY, slot BIGINT NOT NULL, hits INT NOT NULL) ENGINE=InnoDB");
    $key=hash('sha256',$kind.'|'.$slot.'|'.($_SERVER['REMOTE_ADDR']??'').'|'.($kind==='login'?strtolower(trim($email)):''));
    $q=$db->prepare('INSERT INTO sh_limits (bucket,slot,hits) VALUES (?,?,1) ON DUPLICATE KEY UPDATE hits=hits+1');
    $q->execute([$key,$slot]);
    if(random_int(1,30)===1)$db->prepare('DELETE FROM sh_limits WHERE slot<?')->execute([$slot-2]);
    $q=$db->prepare('SELECT hits FROM sh_limits WHERE bucket=?');$q->execute([$key]);
    return (int)$q->fetchColumn()<=($kind==='login'?12:8);
}
function pilotOne(PDO $db,$sql,$params=[]){
    $q=$db->prepare($sql);$q->execute($params);return $q->fetch(PDO::FETCH_ASSOC);
}
function pilotOwnBooking(PDO $db,$id,$uid,$role,$lock=false){
    if(!in_array($role,['customer','provider'],true))return false;
    $owner=$role==='provider'?'p.user_id':'b.customer_id';
    return pilotOne($db,"SELECT b.id,b.status,b.booking_date,s.service_name,s.price,p.business_name FROM bookings b JOIN provider_profiles p ON b.provider_id=p.id JOIN services s ON b.service_id=s.id WHERE b.id=? AND ".$owner."=?".($lock?' FOR UPDATE':''),[$id,$uid]);
}
function pilotReport(PDO $db,$uid,$role,$p){
    $topic=$p['topic']??'';
    $body=trim($p['body']??'');
    $booking=(int)($p['booking']??0);
    if(!in_array($topic,['Booking','Safety','Payment','Privacy','Account','Other'],true)||strlen($body)<5||strlen($body)>6000)return false;
    if($booking && !pilotOwnBooking($db,$booking,$uid,$role))return false;
    $q=$db->prepare("INSERT INTO sh_support(owner,booking_id,topic,body,stage) VALUES(?,?,?,?,'Open')");
    return $q->execute([$uid,$booking?:null,$topic,$body]);
}
function pilotProvider(PDO $db,$id){
    return pilotOne($db,'SELECT p.id AS provider_id,p.user_id,p.business_name,p.location,p.approval_status,u.full_name AS provider_name,u.phone,u.email FROM provider_profiles p JOIN users u ON u.id=p.user_id WHERE p.id=?',[$id]);
}
function pilotVerify(PDO $db,$uid,$role,$p){
    $id=(int)($p['provider']??0);
    $row=pilotProvider($db,$id);
    if(!$row||pilotDemo($row))return false;
    $mark=$p['mark']??'';
    $hash=pilotFingerprint($row);
    if(!hash_equals($hash,$p['current']??''))return false;
    if($role==='provider'){
        if($mark!=='requested'||$uid!==(int)$row['user_id']||!pilotNumber((string)$row['phone'])||!trim($row['location']??''))return false;
        $entry=pilotOne($db,'SELECT * FROM sh_checks WHERE provider_id=?',[$id]);
        if(pilotChecked($row,$entry))return false;
    }elseif($role==='admin'){
        if((int)$row['user_id']===(int)$uid||!in_array($mark,['checked','revoked'],true))return false;
        if($mark==='checked'&&(!in_array($row['approval_status'],['approved','pending'],true)||!pilotNumber((string)$row['phone'])||!trim($row['location']??'')||empty($p['identity'])||empty($p['called'])||empty($p['area'])))return false;
    }else return false;
    return $db->prepare('REPLACE INTO sh_checks(provider_id,fingerprint,stage,reviewer) VALUES(?,?,?,?)')->execute([$id,$hash,$mark,$role==='admin'?$uid:null]);
}
function pilotReceipt(PDO $db,$uid,$role,$p){
    $id=(int)($p['booking']??0);
    $db->beginTransaction();
    try{
        $b=pilotOwnBooking($db,$id,$uid,$role,true);
        if(!$b||$b['status']!=='completed')throw new RuntimeException();
        $row=pilotOne($db,'SELECT * FROM sh_receipts WHERE booking_id=? FOR UPDATE',[$id]);
        if($role==='customer' && (!$row||$row['state']==='Disputed')){
            $value=$p['amount']??'';$channel=$p['channel']??'';
            if(!preg_match('/^[0-9]{1,7}(?:[.][0-9]{1,2})?$/D',$value)||(float)$value<=0||!in_array($channel,['JazzCash','Easypaisa','Cash'],true)||empty($p['paid']))throw new RuntimeException();
            $db->prepare("REPLACE INTO sh_receipts(booking_id,channel,amount,state) VALUES(?,?,?,'Reported')")->execute([$id,$channel,$value]);
        }elseif($role==='provider'&&$row&&$row['state']==='Reported'&&in_array($p['decision']??'', ['Received','Disputed'],true)&&(string)$row['amount']===(string)$p['expected']&&$row['channel']===$p['channel']){
            $db->prepare('UPDATE sh_receipts SET state=? WHERE booking_id=?')->execute([$p['decision'],$id]);
        }else throw new RuntimeException();
        $db->commit();return true;
    }catch(Throwable $e){if($db->inTransaction())$db->rollBack();return false;}
}

// Separate from public profiles and the operational export.
function shPrivateKey(){
    $key=base64_decode((string)getenv('SERVICEHUB_PROVIDER_KEY'),true);
    if(!is_string($key)||strlen($key)!==32||!function_exists('openssl_encrypt')||!in_array('aes-256-gcm',openssl_get_cipher_methods(),true))return null;
    return $key;
}
function shPrivateFields($post){
    $id=trim($post['cnic']??'');
    $wallet=trim($post['wallet']??'');
    $address=trim($post['private_address']??'');
    if(!preg_match('/^[0-9]{5}-?[0-9]{7}-?[0-9]$/D',$id)||!preg_match('/^03[0-9]{9}$/D',$wallet)||strlen($address)<5||strlen($address)>600||empty($post['private_consent']))return null;
    return ['cnic'=>str_replace('-','',$id),'wallet'=>$wallet,'address'=>$address];
}
function shProtect($key,$provider,$fields){
    $iv=random_bytes(12);
    $cipher=openssl_encrypt(json_encode($fields,JSON_THROW_ON_ERROR),'aes-256-gcm',$key,OPENSSL_RAW_DATA,$iv,$tag,'provider:'.$provider);
    if($cipher===false)throw new RuntimeException();
    return base64_encode($iv.$tag.$cipher);
}
function shReadPrivate($key,$provider,$payload){
    $raw=base64_decode($payload,true);
    if(!$key||!$raw||strlen($raw)<29)return null;
    $json=openssl_decrypt(substr($raw,28),'aes-256-gcm',$key,OPENSSL_RAW_DATA,substr($raw,0,12),substr($raw,12,16),'provider:'.$provider);
    return $json===false?null:json_decode($json,true);
}
