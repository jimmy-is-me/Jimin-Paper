(()=>{
const q=(s,r=document)=>r.querySelector(s),all=(s,r=document)=>[...r.querySelectorAll(s)];
const make=(tag,text)=>{const n=document.createElement(tag);n.textContent=text;return n};
const btn=(label,fn)=>{let b=make('button',label);b.type='button';b.onclick=fn;return b};
const get=k=>{try{return localStorage.getItem('jp:'+k)}catch{}};
const put=(k,v)=>{try{localStorage.setItem('jp:'+k,v)}catch{}};
const launch=q('.wube-launch'),search=q('.wube-launch [data-open=search]');
if(search)all('[data-open="jp-find"]').forEach(b=>{
 b.onclick=()=>{if(q('#jp-side').classList.contains('jp-open'))q('#jp-hide').click();search.click()};
});
// Ignore trailing/leading extension and ad modules when measuring the text itself.
function readingBounds(root){
 const content=[...root.children].filter(el=>!el.matches('.wube,.jp-related,.jp-ad,.jp-code-tools,[hidden]')&&el.getClientRects().length);
 if(!content.length)return root.getBoundingClientRect();
 const top=content[0].getBoundingClientRect().top,bottom=content[content.length-1].getBoundingClientRect().bottom;
 return {top,height:Math.max(1,bottom-top)};
}
const historyKey='wube-history-v1';
const history=()=>{try{const rows=JSON.parse(localStorage.getItem(historyKey)||'[]');return Array.isArray(rows)?rows.filter(x=>x&&typeof x.title==='string'):[]}catch{return []}};
const cfg=window.WUBE,post=cfg?.post;
const resume=q('.jp-home-resume');
if(resume&&cfg?.history){
 const old=history().filter(x=>Number.isFinite(x.percent)&&x.percent>=10&&x.percent<95).sort((a,b)=>(b.when||0)-(a.when||0)).find(x=>{
  try{const u=new URL(x.url,location.href);return u.origin===location.origin&&['https:','http:'].includes(u.protocol)}catch{return false}
 });
 if(old){
  const text=make('div',''),title=make('strong','繼續閱讀'),name=make('span',old.title),detail=make('small','上次讀到 '+old.percent+'%'+(old.chapter?' · '+old.chapter:''));
  text.append(title,name,detail);
  const a=make('a','繼續閱讀 →'),url=new URL(old.url,location.href);url.hash='';url.searchParams.set('jp_resume','1');a.href=url.href;
  resume.append(text,a);resume.hidden=false;
 }
}
const bar=q('.jp-bar'),root=q('.jp-body');
if(!bar||!root||root.querySelector('.post-password-form'))return;
const panel=q('.jp-controls'),more=q('[aria-expanded]',bar);
if(panel&&!bar.hidden){
const close=()=>{panel.hidden=true;more.setAttribute('aria-expanded','false')};
const toggle=()=>{panel.hidden=!panel.hidden;more.setAttribute('aria-expanded',String(!panel.hidden))};
more.textContent='更多';more.onclick=toggle;
panel.setAttribute('aria-label','閱讀偏好與工具');
const sizes=make('div','');sizes.className='jp-sizes';
sizes.append(q('#jp-minus'),q('#jp-size'),q('#jp-plus'));
panel.prepend(sizes);
const toc=q('#jp-list');
if(toc&&!toc.hidden)bar.prepend(btn('目錄',()=>{close();toc.click()}));
const font=btn('字級',()=>{if(panel.hidden)toggle();q('#jp-plus').focus()});font.className='jp-dock-secondary';bar.insertBefore(font,q('#jp-play'));
const save=q('[data-save]',root);
if(save){
 const b=btn('收藏',()=>save.click());
 const sync=()=>b.textContent=save.getAttribute('aria-pressed')==='true'?'已收藏':'收藏';
 const extra=btn('收藏',()=>save.click());extra.className='jp-mobile-extra';b.className='jp-dock-secondary';
 new MutationObserver(()=>{sync();extra.textContent=b.textContent}).observe(save,{attributes:true,attributeFilter:['aria-pressed']});sync();extra.textContent=b.textContent;
 bar.insertBefore(b,more);panel.append(extra);
}
const stop=q('#jp-stop');
stop.textContent='停止';if(stop.onclick)stop.onclick=(fn=>()=>{fn();close()})(stop.onclick);
panel.append(q('a',bar));
if(q('#jp-here'))q('#jp-here').insertAdjacentHTML('beforebegin','<strong>朗讀設定</strong>');
const speed=q('#jp-rate');if(speed)for(const op of speed.options){const v=op.value;op.value=v;op.textContent=v+' 倍速'}

if(launch?.classList.contains('wube-floating')){
 launch.hidden=true;
 all('button',launch).forEach(b=>panel.append(btn(b.getAttribute('aria-label')||'搜尋',()=>{close();b.click()})));
}
panel.append(btn('分享',()=>q('#jp-share').click()));
const card=q('[data-wube-card]');
if(card)panel.append(btn('明信片',()=>{close();card.scrollIntoView({block:'center'})}));
document.addEventListener('keydown',e=>{if(e.key==='Escape')close()});
document.addEventListener('click',e=>{if(!bar.contains(e.target))close()});
// A compact dock remains discoverable instead of disappearing on down-scroll.
const slot=bar.closest('.jp-dock-slot');
const expand=btn('閱讀工具 ↑',()=>{bar.classList.remove('jp-compact');expand.hidden=true;more.focus()});
expand.className='jp-dock-expand';expand.hidden=true;bar.append(expand);
const auto=document.body.classList.contains('jp-dock-auto');
function compact(value){
 bar.classList.toggle('jp-compact',value);expand.hidden=!value;
}
let y=scrollY,frame=false;
function updateDock(){
 frame=false;const delta=scrollY-y,stop=q('#jp-stop'),focused=bar.matches(':focus-within')&&document.activeElement?.matches(':focus-visible');
 const inline=slot&&slot.getBoundingClientRect().top<=innerHeight-90;
 bar.classList.toggle('jp-dock-inline',!!inline);
 if(!auto||inline||!stop.hidden||!panel.hidden){compact(false)}
 else if(Math.abs(delta)>=10&&!focused){compact(delta>0&&scrollY>180)}
 if(Math.abs(delta)>=10)y=scrollY;
}
function dockFrame(){if(!frame){frame=true;requestAnimationFrame(updateDock)}}
addEventListener('scroll',dockFrame,{passive:true});addEventListener('resize',dockFrame);
new MutationObserver(dockFrame).observe(q('#jp-stop'),{attributes:true,attributeFilter:['hidden']});
updateDock();
function choice(name,key,values,apply){
 const l=make('label',name+' '),s=make('select','');
 values.forEach(v=>s.add(new Option(v,v)));s.value=values.includes(get(key))?get(key):values[0];
 s.onchange=()=>{put(key,s.value);apply(s.value)};
 l.append(s);panel.append(l);apply(s.value);
 return s;
}
const fields=[
 choice('行距','line',['1.9','1.6','2.2'],v=>root.style.lineHeight=v),
 choice('字距','spacing',['0.014em','0.06em','0.12em'],v=>root.style.letterSpacing=v),
 choice('寬度','width',['網站預設','720px','640px','860px'],v=>q('.jp-read').style.maxWidth=v==='網站預設'?'':v),
 choice('紙色','cream',['原色','米色'],v=>document.body.classList.toggle('jp-cream',v==='米色'))
];
panel.append(btn('重設版面',()=>{fields.forEach(s=>{s.selectedIndex=0;s.onchange()});q('#jp-size').click()}));
}
if(post&&cfg.history){
 const key=historyKey,list=()=>history().filter(x=>x?.id);
 const old=list().find(x=>x.id===post.id);
 const blocks=all('h2,h3,p,li,figure',root).filter(x=>!x.closest('.wube,.jp-related,.jp-ad,nav,form,[hidden]'));
 let timer,dirty=false;
 const capture=()=>{
 if(!dirty)return;
 const a=list(),v=a.find(x=>x.id===post.id);if(!v)return;
 const rect=readingBounds(root);
 v.percent=Math.max(0,Math.min(100,Math.round(100*(innerHeight-rect.top)/Math.max(1,rect.height))));
 v.block=Math.max(0,blocks.findIndex(b=>b.getBoundingClientRect().bottom>120));
 v.chapter=blocks.slice(0,v.block+1).reverse().find(b=>b.matches('h2,h3'))?.textContent.slice(0,80)||'';
 v.when=Date.now();
 try{localStorage.setItem(key,JSON.stringify(a))}catch{}dirty=false;
 };
 addEventListener('scroll',()=>{dirty=true;clearTimeout(timer);timer=setTimeout(capture,450)},{passive:true});
 addEventListener('pagehide',capture);
 if(old?.percent>=10&&old.percent<95&&!location.hash){
 const note=make('div','上次讀到 '+(old.chapter||'本文')+' · '+old.percent+'% ');note.className='jp-bio jp-resume-note';
 const go=()=>{
  note.remove();
  const target=old.modified===post.modified&&blocks[old.block]||blocks.find(b=>b.textContent===old.chapter);
  if(target)target.scrollIntoView({block:'center',behavior:'instant'});
  else scrollBy(0,readingBounds(root).top+readingBounds(root).height*old.percent/100-innerHeight);
 };
 note.append(btn('繼續閱讀',go),btn('從頭開始',()=>note.remove()));root.before(note);
 const url=new URL(location.href);
 if(url.searchParams.get('jp_resume')==='1'){
  url.searchParams.delete('jp_resume');
  try{window.history.replaceState(window.history.state,'',url)}catch{}
  // Restore only when the visitor explicitly used the homepage resume link.
  if(document.readyState==='complete')requestAnimationFrame(go);
  else addEventListener('load',go,{once:true});
 }
 }
}
// Code-copy is progressive enhancement, leaving Gutenberg markup and selections intact.
all('pre',root).filter(pre=>!pre.closest('.wube,.jp-ad,.jp-related')).forEach(pre=>{
 const holder=make('div','');holder.className='jp-code-tools';
 const copy=btn('複製程式碼',async()=>{
  const value=(pre.querySelector('code')||pre).textContent;
  try{await navigator.clipboard.writeText(value);copy.textContent='已複製';setTimeout(()=>copy.textContent='複製程式碼',1800)}
  catch{prompt('複製程式碼',value)}
 });
 holder.append(copy);pre.before(holder);
});
const cover=q('.jp-read > .jp-cover');
const photos=[...(cover?[cover]:[]),...all('figure img',root)].filter(x=>!x.closest('a,button,.wube,.jp-ad,.jp-related,.wp-lightbox-container,.wp-block-site-logo,[data-wp-interactive]')&&!x.closest('figure')?.querySelector('.lightbox-trigger'));
if(!photos.length)return;
const d=make('dialog','');d.className='jp-gallery';d.setAttribute('aria-label','文章圖片');document.body.append(d);
const pic=make('img',''),caption=make('p','');caption.setAttribute('aria-live','polite');let i=0,trigger=null;
const prev=btn('上一張',()=>open(i-1)),next=btn('下一張',()=>open(i+1)),dismiss=btn('關閉 ×',()=>d.close());
prev.disabled=next.disabled=photos.length===1;
function open(n){
 i=(n+photos.length)%photos.length;const photo=photos[i];
 pic.src=photo.currentSrc||photo.src;pic.alt=photo.alt;
 caption.textContent=(i+1)+' / '+photos.length+'　'+(photo.closest('figure')?.querySelector('figcaption')?.textContent||photo.alt||'');
 if(!d.open){trigger=photo;d.showModal();dismiss.focus();}
}
const galleryTools=make('div','');galleryTools.className='jp-gallery-tools';galleryTools.append(prev,next,dismiss);
d.append(galleryTools,pic,caption);
d.onkeydown=e=>{if(e.key==='ArrowLeft'||e.key==='ArrowRight'){e.preventDefault();open(i+(e.key==='ArrowLeft'?-1:1))}};
d.addEventListener('close',()=>trigger?.focus());
d.addEventListener('click',e=>{if(e.target===d){const b=d.getBoundingClientRect();if(e.clientX<b.left||e.clientX>b.right||e.clientY<b.top||e.clientY>b.bottom)d.close()}});
let start=null;
d.ontouchstart=e=>start=e.touches.length===1?e.touches[0].clientX:null;
d.ontouchmove=e=>{if(e.touches.length>1)start=null};
d.ontouchcancel=()=>start=null;
d.ontouchend=e=>{if(start==null||e.touches.length)return;let dx=e.changedTouches[0].clientX-start;if(Math.abs(dx)>70&&photos.length>1)open(i-Math.sign(dx));start=null};
photos.forEach((x,n)=>{x.tabIndex=0;x.setAttribute('role','button');x.setAttribute('aria-label','放大圖片 '+x.alt);x.onclick=()=>open(n);x.onkeydown=e=>{if(e.key==='Enter'||e.key===' '){e.preventDefault();open(n)}}});
})();
(()=>{
 const resize=()=>{
 document.querySelectorAll('.paper-widget iframe').forEach(f=>{
 const width=parseFloat(f.getAttribute('width')||f.style.width);
 const area=f.closest('.paper-widget').clientWidth;
 if(!width||width<150||!area)return;
 const scale=Math.min(1,area/width);
 f.style.maxWidth='none';
 f.style.zoom=String(scale);
 });
 };
 resize();addEventListener('resize',resize);addEventListener('load',resize);
 const widgets=document.querySelector('.paper-widgets');
 if(widgets)new MutationObserver(resize).observe(widgets,{childList:true,subtree:true});
})();
