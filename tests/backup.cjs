const fs=require('fs'),assert=require('assert/strict');
const raw=fs.readFileSync('admin/records.php','utf8');
const backup=new Function(raw.slice(raw.indexOf('const encode='),raw.indexOf("g('save').onclick"))+'return {seal,unseal}')();
(async()=>{
const data={format:'ServiceHub-operations-1',records:{bookings:[{id:1,area:'مردان'}]}},pass=crypto.randomUUID();
const x=await backup.seal(JSON.stringify(data),pass);
assert.deepEqual(await backup.unseal(x,pass),data);
await assert.rejects(backup.unseal(x,pass+'x'));
const buf=new Uint8Array(await x.arrayBuffer());buf[40]^=1;
await assert.rejects(backup.unseal(new Blob([buf]),pass));
console.log('PASS export round trip, wrong passphrase and damaged file rejection');
})();
