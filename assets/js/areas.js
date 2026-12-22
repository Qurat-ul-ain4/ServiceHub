// Public place names only. No address is sent to a map service.
document.addEventListener('DOMContentLoaded',()=>{
 const by=id=>document.getElementById(id);
 const target=by('address')||by('location')||by('shCity');
 if(!target)return;
 const home=target.id==='shCity',business=target.id==='location';
 const areas={
 'Peshawar':{'University Town':['Circular Lane','Old Jamrud Road','Park Road'],'Hayatabad':['Phase 1 · D-3 · Street 12A','Phase 2 · H-3 · Street 1','Phase 4 · N-3 · Street 1'],'Gulbahar':[],'Jehangirabad':[],'Shahin Town':[]},
 'Mardan':{'Sheikh Maltoon Town':['Sector B · Street 4','Sector C · Street 4','Sector F · Street 1','Sector T · Street 4'],'Baghdada':[],'Hoti':[]},
 'Abbottabad':{'Mandian':[],'Jinnahabad':['PMA Link Road · Street 9'],'Nawanshehr':[]},
 'Swat':{'Mingora':[],'Saidu Sharif':[],'Amankot':[],'Rahimabad':[],'Kalam':[]},
 'Mingora':{'Saidu Sharif':[],'Amankot':[]},
 'Nowshera':{'Nowshera Kalan':[],'Nowshera Cantonment':[],'Pir Sabak':[],'Risalpur':[],'Pabbi':[]},
 'Bannu':{'Mandan':[],'Bannu Township Phase 2':[]},
 'Kohat':{'KDA':[],'Kohat Cantt':[]},
 'Dera Ismail Khan':{'Zafarabad Colony':[],'Cantonment':[]},
 'Haripur':{'Khalabat Township':[],'Panian':[]},
 'Charsadda':{'Rajjar':[],'Sardheri':[]},
 'Chitral':{'Balach':[],'Danin':[]},
 'Mansehra':{'Ghazikot':[],'Ghazikot Township':[]},
 'Swabi':{'Shah Mansur':[],'Maneri Bala':[]}
 };
 const cities=[...new Set([...Object.keys(areas),...('Bajaur|Batkhela|Battagram|Besham|Buner|Dargai|Dir|Hangu|Havelian|Jamrud|Kalam|Karak|Khyber|Kohistan|Kurram|Lakki Marwat|Malakand|Mohmand|Orakzai|Pabbi|Parachinar|Risalpur|Shabqadar|Shangla|Tank|Timergara|Torghar|Waziristan').split('|')])].sort();
 const panel=document.createElement('details');panel.className='my-2 rounded-3 border p-2 bg-white';panel.dir='ltr';
 panel.innerHTML='<summary class="fw-bold small">KPK area guide · علاقہ منتخب کریں · سیمه وټاکئ</summary><div class="d-grid gap-2 mt-2"></div>';
 const grid=panel.lastChild;
 const make=label=>{let el=document.createElement('select');el.className='form-select';el.setAttribute('aria-label',label);grid.append(el);return el};
 const city=make('City or district'),area=make('Locality'),street=make('Street or road');
 const options=(el,names,label)=>{el.replaceChildren(new Option(label,''),...names.map(n=>new Option(n,n)));el.hidden=!names.length};
 options(city,cities,'City / district · شہر');
 const resetStreet=()=>options(street,(home||business)?[]:areas[city.value]?.[area.value]||[],'Street / road · گلی');
 const resetArea=()=>{options(area,Object.keys(areas[city.value]||{}).sort(),'Area / mohalla · محلہ');resetStreet()};
 city.onchange=resetArea;area.onchange=resetStreet;
 const sync=()=>{const v=target.value.toLowerCase();city.value=cities.find(n=>v===n.toLowerCase()||v.endsWith(', '+n.toLowerCase()))||'';resetArea()};
 panel.ontoggle=()=>{if(panel.open)sync()};sync();
 const apply=document.createElement('button');apply.type='button';apply.className='btn btn-outline-primary btn-sm';apply.textContent=home?'Search this area':'Use this location';
 const note=document.createElement('small');note.className='text-muted';note.setAttribute('role','status');
 note.textContent=business?'Choose a service area. Keep your home address private.':home?'Only mapped suggestions are shown. Type any missing place in the city field.':'Add your house number or a missing street in the address field.';
 grid.append(apply,note);
 let last='';
 apply.onclick=()=>{
  if(!city.value){note.textContent='Choose a city or enter the location manually.';return}
  const place=[street.value,area.value,city.value].filter(Boolean).join(', ');
  let old=target.value.trim();
  if(old===last)old='';
  if(last&&old.endsWith(', '+last))old=old.slice(0,-last.length-2);
  if(!home&&old&&old!==city.value&&old!==place&&!confirm('Keep your existing text and append '+place+'?'))return;
  const value=!home&&old&&old!==city.value&&old!==place?old+', '+place:place;
  if(value.length>target.maxLength&&target.maxLength>0){note.textContent='Please shorten the existing text.';return}
  target.value=value;last=place;target.dispatchEvent(new Event('input',{bubbles:true}));panel.open=false;target.focus();
 };
 if(home){
  by('shFields').after(panel);
  const list=by('shList');
  if(!list)return;
  const info=document.createElement('small');info.className='text-muted d-block';info.setAttribute('role','status');list.before(info);
  const observer=new MutationObserver(()=>{
   const [name,town]=target.value.split(', ').map(x=>x.trim());
   info.textContent='';
   const cards=[...list.querySelectorAll('.tile')];
   if(!town||!areas[town]?.[name]||!cards.length)return;
   const nearby=cards.filter(card=>card.querySelector('.small')?.textContent.split(' · ').slice(1).join(' ').toLowerCase().includes(name.toLowerCase()));
   info.textContent=nearby.length?'Listings mentioning '+name+' appear first. Confirm coverage before booking.':'Showing city results. Confirm service in '+name+' before booking.';
   observer.disconnect();list.prepend(...nearby);observer.observe(list,{childList:true});
  });
  observer.observe(list,{childList:true});
 }else target.after(panel);
});
