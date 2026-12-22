const {JSDOM}=require('jsdom'),fs=require('fs'),assert=require('node:assert/strict');
for(const id of ['address','location','shCity']){
 const w=new JSDOM('<div id="shFields"><input id="'+id+'"></div>',{runScripts:'outside-only'}).window;
 w.eval(fs.readFileSync('assets/js/areas.js','utf8'));const d=w.document;
 d.dispatchEvent(new w.Event('DOMContentLoaded'));
 const [city,area,street]=d.querySelectorAll('select');
 city.value='Mardan';city.onchange();area.value='Sheikh Maltoon Town';area.onchange();
 if(id==='address')street.value='Sector C · Street 4';else assert(street.hidden);
 d.querySelector('button').click();assert.equal(d.getElementById(id).value,(id==='address'?'Sector C · Street 4, ':'')+'Sheikh Maltoon Town, Mardan');
 city.value='Swat';city.onchange();assert(!area.value&&!street.value);
 console.log('PASS area guide',id)
}
