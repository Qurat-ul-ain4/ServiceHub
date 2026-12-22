const {JSDOM}=require('jsdom'),fs=require('fs'),assert=require('node:assert/strict')
let code=fs.readFileSync('assets/js/guide.js','utf8').replace("const labels=","window.parse=parse;const labels=");
const service={id:42,service_name:"Water repair",business_name:"ABC",location:"Mardan",category_name:"Plumbing",price:1700,urgent:1,women:1};
let tests=0;
const eq=(a,b)=>{assert.deepEqual(a,b);tests++};
function dom(booking=false,items=[service],draft){
 let h='<section id="sh-guide"></section><script type="application/json" id="sh-data">'+JSON.stringify({items,customer:true,base:''})+'</script>';
 if(booking)h+='<form>'+['phone','address','booking_date','booking_time','offer','notes','paypref','clip','urgent','women'].map(a=>'<input id="'+a+'" type="'+(['urgent','women'].includes(a)?'checkbox':a==='clip'?'file':'text')+'">').join('')+'<button type=submit></button></form>';
 const w=new JSDOM(h,{runScripts:'outside-only',url:'https://example.org/?guide=1'}).window;
 if(draft)w.sessionStorage.setItem('sh.draft.1',draft)
 w.HTMLDialogElement.prototype.showModal=function(){this.open=true}
 w.HTMLDialogElement.prototype.close=function(){this.open=false}
 w.eval(code);return [w,id=>w.document.getElementById(id)]
}
let [w,$]=dom();
for(const text of ['کل صبح دس بجے مردان میں پلمبر چاہیے، بجٹ پندرہ سو روپے','سبا سهار لس بجې په مردان کې پلمبر غواړم، پنځلس سوه روپۍ','Kal subah 10 baje Mardan plumber 1500 rupay','Mardan plumber tomorrow at 10 am budget 1,500','کل صبح ۱۰ بجے مردان میں نل خراب ہے ۱۵۰۰ روپے']){
 let v=w.parse(text,new Date('2026-12-21T06:00Z'));eq([v.category,v.city,v.date,v.time,v.budget],['Plumbing','Mardan','2026-12-22','10:00','1500']);
}
for(let [text,time] of [['آج شام پانچ بجے','17:00'],['سبا ماښام شپږ بجې','18:00'],['کل دس بجے',''],['tomorrow 13:35','13:35'],['صبح ساڑھے نو بجے','09:30'],['12 pm','12:00'],['12 am','00:00']])eq(w.parse(text).time,time)
eq(w.parse('پلمبر یا بجلی').ambiguous,true);
eq(w.parse('فوری خاتون').women,true);
eq(w.parse('بیړنی').urgent,true);
eq(w.parse('میرا پتہ گلی نمبر تین، فون ۰۳۰۰۱۲۳۴۵۶۷').phone,'03001234567')
eq(w.parse('میرا پتہ گلی نمبر تین، فون ۰۳۰۰۱۲۳۴۵۶۷').address,'گلی نمبر تین')
$('shLang').value='ps';$('shLang').onchange();$('shDemo').click();eq($('shList').children.length,1);eq($('shBudget').value,'1500');
$('shList').querySelector('a').onclick();const draft=w.sessionStorage.getItem('sh.draft.1');
$('shText').value='Islamabad plumber';$('shFill').click();eq($('shList').querySelector('a'),null);
let [b,g]=dom(true,[service],draft);eq(g('booking_time').value,'10:00');eq(g('offer').value,'1500');
g('shText').value='پته کور ۳، ۰۳۰۰۱۲۳۴۵۶۷';g('shFill').click();eq(g('address').value,'کور 3');
let form=g('phone').form;
function submit(){return form.dispatchEvent(new b.Event('submit',{cancelable:true}))}
eq(submit(),false);eq(g('sh-confirm').open,true);g('sh-confirm').querySelector('button').click();eq(g('sh-confirm').open,false);
let sent=0;form.requestSubmit=()=>{if(submit())sent++};submit();eq(sent,0);g('sh-confirm').lastChild.click();eq(sent,1)
console.log(tests,'assertions passed')
;(async()=>{
 let [v,f]=dom();
 v.SpeechRecognition=class{start(){this.onresult({results:[[{transcript:'کل صبح دس بجے مردان میں پلمبر بجٹ ۱۵۰۰ روپے'}]]});this.onend()}}
 await f('shTalk').onclick();eq(f('shTime').value,'10:00');eq(f('shBudget').value,'1500');
 f('shLang').value='ps';f('shLang').onchange();f('shLocal').checked=false;
 v.SpeechRecognition=class{start(){this.onresult({results:[[{transcript:'سبا سهار لس بجې په مردان کې پلمبر غواړم، پنځلس سوه روپۍ'}]]});this.onend()}}
 await f('shTalk').onclick();eq(f('shCity').value,'Mardan');eq(f('shBudget').value,'1500');
 v.SpeechRecognition=class{start(){this.onerror()}};await f('shTalk').onclick();eq(f('shTalk').disabled,false);
 f('shWomen').checked=true;f('shWomen').dispatchEvent(new v.Event('input'));eq(f('shList').querySelectorAll('a').length,1);
 let [x,z]=dom(false,[{...service,women:0,urgent:0}]);z('shText').value='urgent female plumber';z('shFill').click();eq(z('shList').querySelectorAll('a').length,0);
 console.log(tests,'total UI checks, including simulated speech')
})();
for(const [a,b] of [['سوات','Swat'],['کوہاٹ','Kohat'],['ایبٹ آباد','Abbottabad'],['چترال','Chitral'],['په بنو کې','Bannu'],['D.I.Khan','Dera Ismail Khan'],['Peshawar','Peshawar'],['خیبر پختونخوا پشاور','Peshawar'],['Swabi','Swabi'],['مردان','Mardan'],['Haripur','Haripur'],['Mingora Swat','Mingora'],['Charsadda','Charsadda'],['Nowshera','Nowshera'],['Lahore','Lahore']])eq(w.parse(a+' plumber').city,b);

async function testAreaSearch(){
 const [win,get]=dom(false,[{...service,location:'Peshawar',price:300},{...service,id:43,location:'Hayatabad, Peshawar'},{...service,id:44}])
 const doc=win.document
 win.eval(fs.readFileSync('assets/js/areas.js','utf8'))
 await new Promise(resolve=>win.setTimeout(resolve,0))
 const [city,area,street]=doc.querySelectorAll('details select')
 assert.equal(city.options.length,43)
 city.value='Peshawar';city.onchange();area.value='Hayatabad';area.onchange()
 assert(street.hidden)
 city.closest('details').querySelector('button').click()
 await new Promise(resolve=>win.setTimeout(resolve,0))
 const results=get('shList')
 assert.equal(results.children.length,2)
 assert.match(results.firstChild.textContent,/Hayatabad/)
 assert(!results.textContent.includes('Mardan'))
 console.log('PASS integrated area ranking and city isolation')
 win.close()
}
testAreaSearch().catch(e=>{console.error(e);process.exitCode=1})

{
 const src=fs.readFileSync('customer/book.php','utf8');
 const js=[...src.matchAll(/<script>([\s\S]*?)<\/script>/g)].map(m=>m[1]).find(s=>s.includes('tryBooking'));
 const [win,get]=dom(true);
 const form=get('phone').form;
 form.insertAdjacentHTML('beforeend','<button type="button" id="tryBooking">Try</button><output id="previewResult"></output>');
 win.eval(js);
 get('address').value='Hayatabad, Peshawar';
 get('tryBooking').click();
 assert.match(get('previewResult').textContent,/Hayatabad, Peshawar.*No request sent/);
 assert.equal(form.dispatchEvent(new win.Event('submit',{cancelable:true})),false);
 assert.equal(get('sh-confirm').open,false);
 assert(!/INSERT INTO bookings|UPDATE users|shPush\(/i.test(src));
 assert(!fs.readFileSync('help.php','utf8').includes('pilotReceipt('));
 console.log('PASS test booking preview, implicit submit blocked, no manual receipt endpoint');
 win.close();
}
