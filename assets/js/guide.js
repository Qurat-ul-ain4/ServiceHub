(()=>{
'use strict';
const $=id=>document.getElementById(id);
const root=$('sh-guide'),key='sh.draft.1',getDraft=()=>{try{let d=JSON.parse(sessionStorage.getItem(key));if(d&&Date.now()-d.at<900000&&Number.isInteger(d.id)&&d.id>0)return d;sessionStorage.removeItem(key)}catch{}};
const draft=getDraft();
if($('sh-resume')&&draft){let a=$('sh-resume');a.hidden=false;a.href='book.php?service_id='+draft.id+'&guide=1#sh-guide';return}
if(!root)return;
const book=!!$('booking_date'),data=JSON.parse($('sh-data').textContent);
const services=data.items;
const dict={
Plumbing:/plumb|nalka|pipe|نل|پلمبر|پلمب|پائپ|پایپ|اوبه/,
Electrical:/electric|bijli|بجلی|برق|الیکٹری|بریښنا|بجلي|پنکھا/,
'AC Repair':/\bac\b|air condition|اے سی|ای سي|اې سي/,
Cleaning:/clean|safai|صفائی|صفایي|صفايي|پاکول/,
Carpentry:/wood|carpent|بڑھئی|ترکاڼ|لکڑی/,
Painting:/paint|رنگ/,
'Beauty Services':/beaut|salon|makeup|بیوٹی|میک اپ|سینګار/,
'Home Appliances':/fridge|washer|فریج|واشنگ|ماشین/
};
const cities={
'Abbottabad':/(?:^|[^\p{L}])(?:ایبٹ آباد|ایبٹ اباد|ایبٹاباد|abbottabad|abbotabad)(?=$|[^\p{L}])/iu,
'Bannu':/(?:^|[^\p{L}])(?:بنوں|بنو|bannu)(?=$|[^\p{L}])/iu,
'Kohat':/(?:^|[^\p{L}])(?:کوہاٹ|کوهاټ|kohat)(?=$|[^\p{L}])/iu,
'Haripur':/(?:^|[^\p{L}])(?:ہری پور|هري پور|haripur)(?=$|[^\p{L}])/iu,
'Mansehra':/(?:^|[^\p{L}])(?:مانسہرہ|مانسهره|mansehra)(?=$|[^\p{L}])/iu,
'Dera Ismail Khan':/(?:^|[^\p{L}])(?:ڈیرہ اسماعیل خان|ډېره اسماعیل خان|dera ismail khan|d[. ]*i[. ]*khan)(?=$|[^\p{L}])/iu,
'Chitral':/(?:^|[^\p{L}])(?:چترال|چترال|chitral)(?=$|[^\p{L}])/iu,
'Dir':/(?:^|[^\p{L}])(?:دیر بالا|دیر پائین|دیر لوئر|دير|dir)(?=$|[^\p{L}])/iu,
'Buner':/(?:^|[^\p{L}])(?:بونیر|بونېر|buner)(?=$|[^\p{L}])/iu,
'Shangla':/(?:^|[^\p{L}])(?:شانگلہ|شانګله|shangla)(?=$|[^\p{L}])/iu,
'Malakand':/(?:^|[^\p{L}])(?:ملاکنڈ|مالاکنڈ|ملاکنډ|malakand)(?=$|[^\p{L}])/iu,
'Mingora':/(?:^|[^\p{L}])(?:مینگورہ|مينګوره|منگورہ|mingora)(?=$|[^\p{L}])/iu,
'Timergara':/(?:^|[^\p{L}])(?:تیمرگرہ|تیمەرګره|timergara)(?=$|[^\p{L}])/iu,
'Batkhela':/(?:^|[^\p{L}])(?:بٹ خیلہ|بټ خېله|batkhela)(?=$|[^\p{L}])/iu,
'Hangu':/(?:^|[^\p{L}])(?:ہنگو|هنګو|hangu)(?=$|[^\p{L}])/iu,
'Karak':/(?:^|[^\p{L}])(?:کرک|karak)(?=$|[^\p{L}])/iu,
'Lakki Marwat':/(?:^|[^\p{L}])(?:لکی مروت|لکي مروت|lakki marwat)(?=$|[^\p{L}])/iu,
'Tank':/(?:^|[^\p{L}])(?:ضلع ٹانک|ټانک|tank district|district tank)(?=$|[^\p{L}])/iu,
'Khyber':/(?:^|[^\p{L}])(?:خیبر ضلع|ضلع خیبر|خېبر ضلع|khyber district|district khyber)(?=$|[^\p{L}])/iu,
'Kurram':/(?:^|[^\p{L}])(?:ضلع کرم|کرم ایجنسی|kurram)(?=$|[^\p{L}])/iu,
'Bajaur':/(?:^|[^\p{L}])(?:باجوڑ|باجوړ|bajaur)(?=$|[^\p{L}])/iu,
'Mohmand':/(?:^|[^\p{L}])(?:مہمند|مومند|mohmand)(?=$|[^\p{L}])/iu,
'Orakzai':/(?:^|[^\p{L}])(?:اورکزئی|اورکزی|orakzai)(?=$|[^\p{L}])/iu,
'Waziristan':/(?:^|[^\p{L}])(?:وزیرستان|وزيرستان|waziristan)(?=$|[^\p{L}])/iu,
'Battagram':/(?:^|[^\p{L}])(?:بٹگرام|بټګرام|battagram)(?=$|[^\p{L}])/iu,
'Kohistan':/(?:^|[^\p{L}])(?:کوہستان|کوهستان|kohistan)(?=$|[^\p{L}])/iu,
'Torghar':/(?:^|[^\p{L}])(?:تورغر|torghar)(?=$|[^\p{L}])/iu,
'Parachinar':/(?:^|[^\p{L}])(?:پاراچنار|parachinar)(?=$|[^\p{L}])/iu,
'Havelian':/(?:^|[^\p{L}])(?:حویلیاں|havelian)(?=$|[^\p{L}])/iu,
'Kalam':/(?:^|[^\p{L}])(?:کالام|kalam)(?=$|[^\p{L}])/iu,
'Jamrud':/(?:^|[^\p{L}])(?:جمرود|jamrud)(?=$|[^\p{L}])/iu,
'Shabqadar':/(?:^|[^\p{L}])(?:شبقدر|shabqadar)(?=$|[^\p{L}])/iu,
'Dargai':/(?:^|[^\p{L}])(?:درگئی|درګۍ|dargai)(?=$|[^\p{L}])/iu,
'Risalpur':/(?:^|[^\p{L}])(?:رسالپور|risalpur)(?=$|[^\p{L}])/iu,
'Pabbi':/(?:^|[^\p{L}])(?:پبی|پبۍ|pabbi)(?=$|[^\p{L}])/iu,
'Besham':/(?:^|[^\p{L}])(?:بشام|besham)(?=$|[^\p{L}])/iu,
'Mardan':/(?:^|[^\p{L}])(?:مردان|mardan)(?=$|[^\p{L}])/iu,
'Peshawar':/(?:^|[^\p{L}])(?:پشاور|پېښور|پیښور|peshawar)(?=$|[^\p{L}])/iu,
'Nowshera':/(?:^|[^\p{L}])(?:نوشہرہ|نوښار|نوشہرې|nowshera)(?=$|[^\p{L}])/iu,
'Swabi':/(?:^|[^\p{L}])(?:صوابی|صوابۍ|صوابې|swabi)(?=$|[^\p{L}])/iu,
'Swat':/(?:^|[^\p{L}])(?:سوات|swat)(?=$|[^\p{L}])/iu,
'Charsadda':/(?:^|[^\p{L}])(?:چارسدہ|چارسده|charsadda|charsada)(?=$|[^\p{L}])/iu,
'Lahore':/(?:^|[^\p{L}])(?:لاہور|لاهور|lahore)(?=$|[^\p{L}])/iu,
'Karachi':/(?:^|[^\p{L}])(?:کراچی|کراچۍ|کراچي|karachi)(?=$|[^\p{L}])/iu,
'Islamabad':/(?:^|[^\p{L}])(?:اسلام آباد|اسلام اباد|اسلاماباد|islamabad)(?=$|[^\p{L}])/iu,
'Rawalpindi':/(?:^|[^\p{L}])(?:راولپنڈی|راولپنډۍ|rawalpindi)(?=$|[^\p{L}])/iu,
'Quetta':/(?:^|[^\p{L}])(?:کوئٹہ|کوټه|quetta)(?=$|[^\p{L}])/iu,
'Multan':/(?:^|[^\p{L}])(?:ملتان|multan)(?=$|[^\p{L}])/iu,
'Faisalabad':/(?:^|[^\p{L}])(?:فیصل آباد|faisalabad)(?=$|[^\p{L}])/iu
};
const digits=t=>t.replace(/[۰-۹٠-٩]/g,x=>String(x.charCodeAt(0)&15));
const norm=t=>digits(t.toLowerCase().normalize('NFKC')).replace(/[َُِّْ]/g,'').replace(/[,٬](?=\d{3})/g,'').replace(/،/g,' ').replace(/\s+/g,' ').trim();
const words=[['zero','صفر'],['ایک','يو','یو','one','aik','ek'],['دو','دوه','two','do'],['تین','درې','three','teen'],['چار','څلور','four','char'],['پانچ','پنځه','five','panch'],['چھ','شپږ','six'],['سات','اووه','seven'],['آٹھ','اته','eight'],['نو','نهه','nine'],['دس','لس','ten','das'],['گیارہ','یوولس','eleven'],['بارہ','دولس','twelve'],[],[],['پندرہ','پنځلس','fifteen'],[],[],[],[],['بیس','شل','twenty']];
function parse(text,now=new Date()){
 let t=norm(text),raw=t;
 const matches=o=>Object.keys(o).filter(k=>o[k].test(t));
 let cats=matches(dict),locations=matches(cities);
 if(locations.includes('Mingora')&&locations.includes('Swat'))locations=locations.filter(x=>x!=='Swat');
 if(!cats.length)cats=[...new Set(services.filter(i=>i.service_name&&t.includes(norm(i.service_name))).map(i=>i.category_name))];
 t=t.replace(/[\p{L}]+/gu,w=>{let n=words.findIndex(a=>a.includes(w));return n<0?w:String(n)});
 t=t.replace(/1 ہزار 5 سو/g,'1500').replace(/ڈیڑھ ہزار|پنځلس سوه/g,'1500').replace(/(\d+)\s*(?:ہزار|زره|زر|thousand)\s*(?:او |اور |and )?(?:(\d+)\s*(?:سو|سوه|hundred))?/g,(_,a,b)=>String(+a*1000+Number(b||0)*100)).replace(/(\d+)\s*(?:سوه|سو|hundred)/g,(_,a)=>String(+a*100));
 const budget=t.match(/(?:بجٹ|بجټ|budget|pkr|rs\.?)\s*(?:ہے|میرا|is|د|مې)?\s*(\d{1,7})(?!\d)/)?.[1]||t.match(/(\d{1,7})\s*(?:روپ|کلدار|pkr|rupees|rupay|rs\b|افغانی)/)?.[1]||'';
 const day=/پرسوں|بل سبا|day after tomorrow|parson/.test(t)?2:/کل|سبا|tomorrow|\bkal\b/.test(t)?1:/آج|نن|today|\baaj\b|ابھی|اوس|right now/.test(t)?0:null;
 const date=new Date(now.valueOf()+5*3600000+(day||0)*86400000);
 let when=t.match(/\b20\d\d-\d\d-\d\d\b/)?.[0]||(day===null?'':date.toISOString().slice(0,10));
 const pm=/شام|دوپہر|ماښام|غرمه|ماسپښین|evening|afternoon|shaam|\bp\.?m\b/.test(t),am=/صبح|سهار|morning|subah|\ba\.?m\b/.test(t);
 const m=t.match(/\b(\d{1,2})(?::([0-5]\d))?\s*(?:بجے|بجي|بجې|بجو|بجه|baje|[ap]\.?m\b|o'clock)/)||t.match(/\b(\d{1,2}):([0-5]\d)\b/)||t.match(/(?:سهار|ماښام|صبح|شام|at)\s+(\d{1,2})\b/);
 let time='';
 if(m&&+m[1]<24&&!(am&&pm)){
  let h=+m[1],min=m[2]||(/ساڑھے|نیمې|نیم بج/.test(t)?'30':'00');
  if(/رات|شپه|night/.test(t)&&h===12)h=0;else if((pm||/رات|شپه|night/.test(t))&&h>0&&h<=12)h=h%12+12;
  else if(am&&h===12)h=0;
  if(am||pm||h>12||h===0||m[2]||/رات|شپه|night/.test(t))time=String(h).padStart(2,'0')+':'+min;
 }
 const address=digits(text).match(/(?:میرا پتہ|میرا پتا|پتہ|پتا|زما پته|پته|address|pata)\s*(?:ہے|ده|is|:)?\s*([^،,۔\n]+)/i)?.[1]?.split(/(?:فون|موبائل|شمېره|phone|budget|بجٹ|بجټ)/i)[0].trim()||'';
 const phone=digits(text).match(/(?:\+92|0)3(?:[ -]?\d){9}(?!\d)/)?.[0]?.replace(/[ -]/g,'')||'';
 const urgent=!/not urgent|فوری نہیں/.test(t)&&/urgent|emergency|فوری|جلدی|ابھی|بیړن|بېړن|ژر|فوراً/.test(t);
 return {category:cats.length===1?cats[0]:'',city:locations.length===1?locations[0]:'',date:when,time,budget,address,phone,urgent,women:/خاتون|لیڈیز|ښځینه|ښځه|female|woman|women|lady/.test(raw),payment:/jazz\s*cash|جاز کیش/.test(t)?'JazzCash':/easypaisa|easy paisa|ایزی پیسہ/.test(t)?'Easypaisa':'',ambiguous:cats.length>1||locations.length>1};
}
const labels={
ur:['بول کر بک کریں','مائیک دبائیں اور کام، شہر، دن، وقت اور بجٹ بتائیں۔','کل صبح دس بجے مردان میں پلمبر چاہیے، بجٹ پندرہ سو روپے','بولیں','روکیں','سمجھیں','سنیں','شہر یا علاقہ','فوری','خاتون ورکر','کوئی مناسب سروس نہیں ملی۔ شہر یا فلٹر تبدیل کریں۔','تفصیلات چیک کریں۔ ابھی بکنگ نہیں ہوئی۔','دوبارہ کوشش کریں یا لکھیں۔','سن رہا ہوں…','اگلا قدم','بکنگ کی تصدیق کریں','واپس','تاریخ','وقت','پتہ','فون','بجٹ','سروس','تمام سروسز','آواز دستیاب نہیں۔','اس سروس کا انتخاب نہیں ہوا۔ واپس جا کر صحیح سروس منتخب کریں۔','تفصیلات نامکمل ہیں۔ براہ کرم چیک کریں۔','آواز کا ماڈل لوڈ ہو رہا ہے…','براؤزر آواز آن لائن بھیج سکتا ہے۔ مقامی موڈ میں پہلی بار بڑا ڈاؤن لوڈ ہوگا۔','مقامی آواز','نمونہ','پہلے سروس اور شہر بتائیں۔','بکنگ بھیجیں'],
ps:['په غږ بک کول','مایک کېکاږئ، کار، ښار، ورځ، وخت او بودیجه ووایئ.','سبا سهار لس بجې په مردان کې پلمبر غواړم، پنځلس سوه روپۍ','خبرې وکړئ','ودرول','معلومات واخلئ','واورئ','ښار یا سیمه','بیړنی','ښځینه کارکوونکې','مناسب خدمت ونه موندل شو. ښار یا فلټر بدل کړئ.','معلومات وګورئ. غوښتنه لا نه ده لېږل شوې.','بیا هڅه وکړئ یا ولیکئ.','اورم…','بل ګام','غوښتنه تایید کړئ','شاته','نېټه','وخت','پته','ټیلیفون','بودیجه','خدمت','ټول خدمتونه','غږ نشته.','سم خدمت غوره کړئ.','نیمګړي معلومات وګورئ.','د غږ ماډل ډاونلوډ کېږي…','براوزر غږ انلاین لېږلی شي. په ځايي حالت کې لومړی لوی ډاونلوډ کېږي.','ځايي غږ','بېلګه','لومړی خدمت او ښار ووایئ.','غوښتنه ولېږئ'],
en:['Book by voice','Say the service, city, date, time and budget.','A plumber in Mardan tomorrow at 10 am, budget 1500 rupees','Speak','Stop','Fill details','Listen','City or area','Urgent','Female worker','No matching listings. Change the city or filters.','Check the details. Nothing sent yet.','Try again or type instead.','Listening…','Continue','Review your request','Back','Date','Time','Address','Phone','Budget','Service','All services','No matching voice on this device.','This is a different service. Choose the correct listing.','Check missing details.','Loading speech model…','Browser recognition may send speech online. Local mode downloads a large model on first use.','Local speech','Example','Give a service and city first.','Send booking']
};
const languages={ur:'ur-PK',ps:'ps-AF',en:'en-PK'};
let lang=['ur','ps','en'].includes(draft?.lang)?draft.lang:'ur',L=labels[lang];
const option=(v,t)=>new Option(t,v);
const el=(tag,text,cls)=>{const a=document.createElement(tag);a.textContent=text;a.className=cls;return a};
root.innerHTML=`<style>
#sh-guide{scroll-margin-top:90px;background:white;border:1px solid #d8e9ed;border-radius:22px;box-shadow:0 10px 32px #1336570c;overflow:hidden;margin-block:24px}
#sh-guide .cap{background:linear-gradient(115deg,#102841,#106961);color:white;padding:1.2rem;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px}
#sh-guide .cap strong{font-size:1.4rem;color:#ffda8f}
#sh-guide .cap select{max-width:145px}
#sh-guide .inside{padding:clamp(14px,3vw,32px)}
#sh-guide [dir=rtl],#sh-guide[dir=rtl]{line-height:1.95}
#sh-guide button,#sh-guide a{min-height:44px}
#sh-guide label{display:block;font-weight:600}
#sh-guide textarea{font-size:1.1rem;min-height:86px}
#sh-guide .tiles{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(220px,100%),1fr));gap:14px}
#sh-guide .tile{border-radius:16px;background:#f0f8f7;padding:18px;overflow-wrap:anywhere}
#sh-guide .sh-status{color:#125759;font-weight:700;margin-block:10px}
#sh-confirm{max-width:min(92vw,480px);border:none;border-radius:22px;padding:24px;white-space:pre-line;overflow-wrap:anywhere}
#sh-confirm::backdrop{background:#102841bb}
</style>
<div class="cap"><strong>◉ <span data-l="0"></span></strong><select id="shLang" class="form-select" aria-label="Language"><option value="ur">اردو</option><option value="ps">پښتو</option><option value="en">English</option></select></div>
<div class="inside">
<label for="shText" data-l="1"></label>
<div id="shTip" class="small text-muted"></div><textarea id="shText" class="form-control my-2" dir="auto" maxlength="650"></textarea>
<div class="d-flex gap-2 flex-wrap">
<button type="button" id="shTalk" class="btn btn-primary">🎙 <span data-l="3"></span></button>
<button type="button" id="shStop" class="btn btn-danger" hidden data-l="4"></button>
<button type="button" id="shFill" class="btn btn-outline-primary" data-l="5"></button>
<button type="button" id="shHear" class="btn btn-light">🔊 <span data-l="6"></span></button>
<button type="button" id="shDemo" class="btn btn-link" data-l="30"></button>
</div>
<div class="small text-muted my-2" data-l="28"></div>
<label><input type="checkbox" id="shLocal"> <span data-l="29"></span> · Whisper</label>
<div role="status" id="shStatus" class="sh-status"></div>
<div class="tiles" id="shFields">
<label><span data-l="22"></span><select class="form-select" id="shCat"></select></label>
<label><span data-l="7"></span><input id="shCity" class="form-control" maxlength="80"></label>
<label><span data-l="17"></span><input class="form-control" type="date" id="shDate"></label>
<label><span data-l="18"></span><input class="form-control" type="time" id="shTime"></label>
<label><span data-l="21"></span> · PKR<input class="form-control" type="number" min="1" max="9999999" id="shBudget"></label>
</div>
<div class="d-flex flex-wrap gap-3 my-3" id="shFilters"><label><input type="checkbox" id="shUrgent"> <span data-l="8"></span></label><label><input type="checkbox" id="shWomen"> <span data-l="9"></span></label></div>
<div id="shSummary" class="my-2" aria-live="polite"></div>
<div class="tiles" id="shList"></div></div>`;
const demoText=()=>{
 const loc=services.find(i=>i.category_name==='Plumbing')?.location;
 if(!loc||!cities.Peshawar.test(norm(loc)))return L[2];
 return L[2].replace('مردان',lang==='ps'?'پېښور':'پشاور').replace('Mardan','Peshawar');
};
const input=$('shText'),sayStatus=x=>$('shStatus').textContent=x;
const categoryNames={Plumbing:['پلمبر','پلمبر'],Electrical:['الیکٹریشن','بریښنا'],Cleaning:['صفائی','پاکول'],Carpentry:['بڑھئی','ترکاڼ'],Painting:['رنگ','رنګ'],'AC Repair':['اے سی','اې سي'],'Beauty Services':['بیوٹی','ښکلا'],'Home Appliances':['گھریلو آلات','کورني وسایل']};
const catName=x=>categoryNames[x]?.[lang==='ur'?0:lang==='ps'?1:2]||x;
const fieldMap=book?{date:'booking_date',time:'booking_time',budget:'offer',address:'address',phone:'phone',payment:'paypref',urgent:'urgent',women:'women'}:{date:'shDate',time:'shTime',budget:'shBudget',city:'shCity',category:'shCat',urgent:'shUrgent',women:'shWomen'};
if(book){$('shFields').remove();$('shFilters').remove()}
const read=()=>Object.fromEntries(Object.entries(fieldMap).map(([k,id])=>[k,$(id).type==='checkbox'?$(id).checked:$(id).value]));
function setFields(obj){for(const [k,id] of Object.entries(fieldMap)){
 const f=$(id),v=obj[k];if(v===undefined||v===null||v==='')continue;
 if(f.type==='checkbox'){if(v&&!f.disabled)f.checked=true}
 else f.value=v;
}}
function summary(){
 const v=read();return [book?services[0].service_name:catName(v.category),v.city,v.date,v.time,v.budget?'PKR '+v.budget:'',v.urgent?L[8]:'',v.women?L[9]:'',v.address,v.phone,v.payment].filter(Boolean).join(' · ');
}
function render(){
 const v=read(),list=$('shList');list.replaceChildren();
 $('shSummary').textContent=summary();
 if(book||!(v.city||v.category||v.urgent||v.women))return;
 const q=norm(v.city),city=Object.keys(cities).find(c=>cities[c].test(q))||q;
 const matched=services.filter(i=>(!v.category||i.category_name===v.category)&&(!city||norm(i.location||'').includes(norm(city))||cities[city]?.test?.(norm(i.location||'')))&&(!v.women||Number(i.women))&&(!v.urgent||Number(i.urgent)));
 matched.sort((a,b)=>Math.abs(+a.price-(+v.budget||0))-Math.abs(+b.price-(+v.budget||0)));
 if(!matched.length){list.append(el('p',L[10],'alert alert-warning'));return}
 if(matched.length===1){
 const hint={ur:'آگے بڑھنے کے لیے دوبارہ مائیک دبائیں اور کہیں «آگے»۔',ps:'د دوام لپاره مایک کېکاږئ او «بل ګام» ووایئ.',en:'Tap Speak again and say “Continue” to open this listing.'};
 $('shSummary').append(el('div',hint[lang],'small text-muted'));
 }
 for(const i of matched){
  const box=el('div','','tile'),a=el('a',L[14]+' →','btn btn-primary');
  box.append(el('strong',i.service_name,'d-block'),el('div',i.business_name+' · '+(i.location||'—'),'small my-2'),el('div','PKR '+i.price,'fw-bold mb-2'));
  a.href=data.base+(data.customer?'/customer/book.php?service_id='+Number(i.id)+'&guide=1#sh-guide':'/auth/login.php');
  a.onclick=()=>{try{sessionStorage.setItem(key,JSON.stringify({...read(),id:Number(i.id),at:Date.now(),lang}))}catch{}};
  box.append(a);list.append(box);
 }
}
function localize(){
 L=labels[lang];root.lang=lang;root.dir=lang==='en'?'ltr':'rtl';
 $('shLang').value=lang;input.placeholder=demoText();
 root.querySelectorAll('[data-l]').forEach(e=>e.textContent=L[e.dataset.l]);
 if(!book){const c=$('shCat'),old=c.value;c.replaceChildren(option('',L[23]));for(const item of new Set([...Object.keys(dict),...services.map(i=>i.category_name)]))c.add(option(item,catName(item)));c.value=old}
 else{
  for(const [id,i] of Object.entries({booking_date:17,booking_time:18,phone:20,address:19,offer:21})){
   const label=document.querySelector('label[for="'+id+'"]');if(label)label.textContent=L[i];
  }
  const tip={ur:'اپنا پتہ بتانے کے لیے کہیں، میرا پتہ گلی نمبر تین۔ فون نمبر ہندسوں میں بتائیں۔',ps:'د پتې لپاره ووایئ، زما پته کوڅه درې. د ټیلیفون شمېره په عددونو ووایئ.',en:'Say “address” followed by your street. Check your phone, address and the time before sending.'};
  $('shTip').textContent=tip[lang];
  $('phone').form.querySelector('[type=submit]').textContent=L[15];
 }
 sayStatus('');render()
}
$('shLang').onchange=()=>{lang=$('shLang').value;$('shLocal').checked=lang==='ps';localize()};
$('shLocal').checked=lang==='ps';
for(const id of Object.values(fieldMap))$(id).addEventListener('input',render);
function fill(){
 let v=parse(input.value);if(!input.value.trim())return sayStatus(L[12]);
 if(book&&v.city&&services[0].location&&!cities[v.city]?.test(norm(services[0].location))){sayStatus(L[10]);return}
 if(book&&((v.category&&v.category!==services[0].category_name)||v.ambiguous)){sayStatus(L[25]);return}
 if(book&&((v.women&&$('women').disabled)||(v.urgent&&$('urgent').disabled))){sayStatus(L[10]);return}
 if(!book){$('shCat').value='';$('shCity').value='';$('shDate').value='';$('shTime').value='';$('shBudget').value='';$('shWomen').checked=$('shUrgent').checked=false}
 setFields(v);render();
 if(!book&&$('shList').querySelector('.alert')){sayStatus('');return}
 sayStatus(v.ambiguous?L[26]:!book&&!v.category?L[31]:L[11]+' '+(!read().date?L[17]+'? ':'')+(!read().time?L[18]+'?':''));
}
$('shDemo').onclick=()=>{input.value=demoText();if(!book)fill()};
$('shFill').onclick=fill;
function speak(text){
 if(!window.speechSynthesis)return sayStatus(L[24]);
 const voice=speechSynthesis.getVoices().find(v=>v.lang.startsWith(lang));
 if(!voice){sayStatus(L[24]);return}
 const u=new SpeechSynthesisUtterance(text);u.lang=voice.lang;u.voice=voice;speechSynthesis.cancel();speechSynthesis.speak(u)
}
window.speechSynthesis?.getVoices();
$('shHear').onclick=()=>speak(summary()||L[1]+' '+demoText());
let stop,pipe,active=false;
const talk=$('shTalk'),end=$('shStop');
function busy(b){active=b;talk.disabled=$('shLang').disabled=$('shLocal').disabled=b;end.hidden=!b}
const result=text=>{if(!text.trim())throw Error();
 if(!book&&/^(continue|آگے|اگلا قدم|بل ګام)[.۔! ]*$/i.test(text.trim())&&$('shList').querySelectorAll('a').length===1){
  $('shList').querySelector('a').click();return;
 }
 input.value=text.trim();fill();
 if(window.speechSynthesis?.getVoices().some(v=>v.lang.startsWith(lang)))speak(($('shList').querySelector('.alert')?.textContent||$('shStatus').textContent)+' '+summary())};
async function localSpeech(){
 let stream,context,timeout;
 try{
  if(!pipe){
   sayStatus(L[27]);end.hidden=true;
   const {pipeline,env}=await import('https://cdn.jsdelivr.net/npm/@huggingface/transformers@3.7.2');
   env.allowLocalModels=false;env.backends.onnx.wasm.numThreads=1;
   pipe=await pipeline('automatic-speech-recognition','onnx-community/whisper-tiny',{device:'wasm',dtype:'q8'});
  }
  stream=await navigator.mediaDevices.getUserMedia({audio:true});
  let r=new MediaRecorder(stream),parts=[];
  await new Promise((resolve,reject)=>{
   r.ondataavailable=e=>parts.push(e.data);r.onerror=reject;r.onstop=resolve;
   stop=()=>{if(r.state==='recording')r.stop()};
   r.start();end.hidden=false;sayStatus('🔴 '+L[13]);timeout=setTimeout(stop,20000);
  });
  stream.getTracks().forEach(t=>t.stop());end.hidden=true;sayStatus('Whisper …');
  context=new AudioContext({sampleRate:16000});
  const raw=await context.decodeAudioData(await new Blob(parts).arrayBuffer());
  const samples=raw.getChannelData(0);
  if(!samples.some(x=>Math.abs(x)>.015))throw Error();
  const answer=await pipe(samples,{language:{ps:'pashto',ur:'urdu',en:'english'}[lang],task:'transcribe'});
  result(answer.text);
 }finally{clearTimeout(timeout);stream?.getTracks().forEach(t=>t.stop());if(context)await context.close()}
}
talk.onclick=async()=>{
 if(active)return;
 busy(true);
 try{
  if($('shLocal').checked){await localSpeech();return}
  const Rec=window.SpeechRecognition||window.webkitSpeechRecognition;
  if(!Rec){$('shLocal').checked=true;throw Error()}
  const rec=new Rec();rec.lang=languages[lang];rec.interimResults=false;
  let transcript='';
  await new Promise((resolve,reject)=>{
   stop=()=>rec.stop();rec.onresult=e=>transcript=e.results[0][0].transcript;
   rec.onend=resolve;rec.onerror=reject;rec.start();sayStatus(L[13]);
  });
  result(transcript);
 }catch{sayStatus(L[12]+' '+L[29]+' / '+L[30])}finally{busy(false);stop=null}
};
end.onclick=()=>stop?.();window.addEventListener('pagehide',()=>stop?.());
localize();
if(book){
 const form=$('phone').form;
 if(draft&&Number(services[0].id)===draft.id&&new URLSearchParams(location.search).has('guide')&&!data.post){
  setFields(draft);sayStatus(L[11]+' '+L[19]+'?');
  try{sessionStorage.removeItem(key)}catch{}
 }
 const dialog=document.createElement('dialog');dialog.id='sh-confirm';document.body.append(dialog);
 let confirmed=false;
 form.addEventListener('submit',e=>{
  if(e.defaultPrevented)return;
  if(confirmed){confirmed=false;return}
  e.preventDefault();if(active)return sayStatus(L[26]);
  const text=services[0].business_name+' · '+(services[0].location||'')+' · PKR '+services[0].price+'\n'+summary()+'\n'+$('notes').value+($('clip').files.length?' 🎙':'');
  dialog.dir=root.dir;dialog.lang=lang;
  const yes=el('button',L[32],'btn btn-primary'),no=el('button',L[16],'btn btn-light mx-2'),audio=el('button','🔊 '+L[6],'btn btn-light');
  for(const b of [yes,no,audio])b.type='button';
  dialog.replaceChildren(el('h3',L[15],'h5'),el('p',text,'my-3'),no,audio,yes);
  no.onclick=()=>dialog.close();audio.onclick=()=>speak(text);
  yes.onclick=()=>{dialog.close();confirmed=true;form.requestSubmit();confirmed=false};
  dialog.showModal();
 });
}
render();
})();
