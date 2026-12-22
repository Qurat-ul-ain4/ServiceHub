// Offline reader. Supply the passphrase via standard input from a hidden prompt.
const {readFileSync,writeFileSync}=require('node:fs');
const {webcrypto}=require('node:crypto');
(async()=>{
 const buf=readFileSync(process.argv[2]);
 if(buf.length<48||buf.length>8000000||buf.subarray(0,4).toString()!=='SHB1')throw Error();
 const pass=readFileSync(0,'utf8').replace(/\r?\n$/,'');
 const k=await webcrypto.subtle.importKey('raw',new TextEncoder().encode(pass),'PBKDF2',false,['deriveKey']);
 const key=await webcrypto.subtle.deriveKey({name:'PBKDF2',salt:buf.subarray(4,20),iterations:600000,hash:'SHA-256'},k,{name:'AES-GCM',length:256},false,['decrypt']);
 const plain=await webcrypto.subtle.decrypt({name:'AES-GCM',iv:buf.subarray(20,32)},key,buf.subarray(32));
 const data=JSON.parse(new TextDecoder().decode(plain));
 if(data.format!=='ServiceHub-operations-1'||!Array.isArray(data.records.bookings))throw Error();
 if(process.argv[3])writeFileSync(process.argv[3],JSON.stringify(data,null,2),{mode:0o600,flag:'wx'});
 console.log('Verified',data.utc,Object.keys(data.records).length,'tables');
})().catch(()=>{console.error('Recovery failed. Check the passphrase, input file and output location.');process.exitCode=1});
