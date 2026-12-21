document.querySelectorAll('.jp-picker').forEach(box=>{
 const [choose,remove]=box.querySelectorAll('button'),field=box.querySelector('input'),slot=box.querySelector('span');
 choose.onclick=()=>{
 const frame=wp.media({title:'選擇網站圖片',library:{type:'image'},multiple:false});
 frame.on('select',()=>{const file=frame.state().get('selection').first().toJSON(),img=new Image(48,48);img.src=file.url;slot.replaceChildren(img);field.value=file.id});
 frame.open();
 };
 remove.onclick=()=>{field.value=0;slot.replaceChildren()};
});
document.querySelectorAll('[data-slot-choice]').forEach(s=>{
 const id=s.nextElementSibling;
 function refresh(){id.hidden=s.value!=='unit';id.required=!id.hidden;id.disabled=id.hidden}
 s.onchange=refresh;refresh();
});

document.querySelectorAll('[data-jp-preview]').forEach(preview=>{
 const form=preview.closest('form');if(!form)return;
 const presets=JSON.parse(preview.dataset.presets||'{}');
 const stored=JSON.parse(preview.dataset.values||'{}');
 const value=name=>form.elements.namedItem(name)?.value??String(stored[name]??'');
 const hex=v=>/^#(?:[0-9a-f]{3}|[0-9a-f]{6})$/i.test(v)?v:null;
 const six=v=>v.length===4?'#'+[...v.slice(1)].map(c=>c+c).join(''):v;
 const swatches=[...form.querySelectorAll('[data-jp-color-for]')];
 swatches.forEach(input=>input.addEventListener('input',()=>{const field=form.elements.namedItem(input.dataset.jpColorFor);if(field)field.value=input.value}));
 const luminance=v=>{
  let s=v.slice(1);if(s.length===3)s=[...s].map(c=>c+c).join('');
  const rgb=s.match(/../g).map(c=>{const x=parseInt(c,16)/255;return x<=.04045?x/12.92:((x+.055)/1.055)**2.4});
  return .2126*rgb[0]+.7152*rgb[1]+.0722*rgb[2];
 };
 const contrast=(a,b)=>{const x=luminance(a),y=luminance(b);return (Math.max(x,y)+.05)/(Math.min(x,y)+.05)};
 function refresh(){
  const base=presets[value('preset')]||presets.classic;if(!base)return;
  const p={...base};
  ['paper','card','ink','accent'].forEach(k=>{const v=value(k);if(hex(v))p[k]=v});
  swatches.forEach(input=>input.value=six(p[input.dataset.jpColorFor]));
  if(Math.min(contrast(p.ink,p.paper),contrast(p.ink,p.card))<4.5){
   const ink=[base.ink,'#18181b','#ffffff'].find(v=>Math.min(contrast(v,p.paper),contrast(v,p.card))>=4.5);
   if(ink)p.ink=ink;else ['paper','card','ink'].forEach(k=>p[k]=base[k]);
  }
  if(value('mode')==='dark'||(value('mode')==='auto'&&matchMedia('(prefers-color-scheme: dark)').matches))Object.assign(p,{paper:'#161618',card:'#1e1e21',ink:'#f4f4f5',accent:'#ebebeb'});
  for(const k of ['paper','card','ink','accent'])preview.style.setProperty('--preview-'+k,p[k]);
  preview.style.setProperty('--preview-fg',contrast(p.accent,'#000000')>=contrast(p.accent,'#ffffff')?'#000000':'#ffffff');
  const radius=value('radius');if(radius!=='')preview.style.setProperty('--preview-radius',Math.max(0,Math.min(28,Number(radius)||0))+'px');
  const font=value('font')==='preset'?base.font:value('font');
  preview.style.fontFamily=font==='serif'?'Georgia, "PMingLiU", serif':font==='huninn'?'"JP Studio Huninn", system-ui, sans-serif':'system-ui, sans-serif';
 }
 form.addEventListener('input',refresh);form.addEventListener('change',refresh);refresh();
});
document.querySelectorAll('.jp-setup-form').forEach(form=>{
 const steps=[...form.querySelectorAll('[data-jp-step]')],labels=[...form.querySelectorAll('[data-step-label]')],prev=form.querySelector('[data-jp-prev]'),next=form.querySelector('[data-jp-next]'),finish=form.querySelector('[data-jp-finish]');
 if(!steps.length||!prev||!next||!finish)return;
 let index=0;
 function show(i,focus=false){
  index=i;steps.forEach((el,n)=>el.hidden=n!==i);labels.forEach((el,n)=>{if(n===i)el.setAttribute('aria-current','step');else el.removeAttribute('aria-current')});
  prev.hidden=i===0;next.hidden=i===steps.length-1;finish.hidden=i!==steps.length-1;
  if(focus){const heading=steps[i].querySelector('h2');heading.tabIndex=-1;heading.focus();}
 }
 function valid(i){return [...steps[i].querySelectorAll('input,select,textarea')].find(el=>!el.checkValidity())}
 next.onclick=()=>{const invalid=valid(index);if(invalid){invalid.reportValidity();return}show(Math.min(index+1,steps.length-1),true)};
 prev.onclick=()=>show(Math.max(index-1,0),true);
 // Reveal any invalid field before the browser tries to focus it.
 form.addEventListener('invalid',e=>{const i=steps.findIndex(el=>el.contains(e.target));if(i>=0&&i!==index)show(i)},true);
 form.addEventListener('submit',e=>{if(e.submitter?.name!=='skip'&&index<steps.length-1){e.preventDefault();next.click()}});
 show(0);
});
