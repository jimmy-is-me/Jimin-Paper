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
const bar=q('.jp-bar'),root=q('.jp-body');
if(!bar||!root)return;
const panel=q('.jp-controls'),more=q('[aria-expanded]',bar);
if(!panel)return;
const close=()=>{panel.hidden=true;more.setAttribute('aria-expanded','false')};
const toggle=()=>{panel.hidden=!panel.hidden;more.setAttribute('aria-expanded',String(!panel.hidden))};
more.textContent='更多';more.onclick=toggle;
panel.setAttribute('aria-label','閱讀偏好與工具');
const sizes=make('div','');sizes.className='jp-sizes';
sizes.append(q('#jp-minus'),q('#jp-size'),q('#jp-plus'));
panel.prepend(sizes);
const toc=q('#jp-list');
if(toc&&!toc.hidden)bar.prepend(btn('目錄',()=>{close();toc.click()}));
bar.insertBefore(btn('字級',()=>{if(panel.hidden)toggle();q('#jp-plus').focus()}),q('#jp-play'));
const save=q('[data-save]',root);
if(save){
 const b=btn('收藏',()=>save.click());
 const sync=()=>b.textContent=save.getAttribute('aria-pressed')==='true'?'已收藏':'收藏';
 new MutationObserver(sync).observe(save,{attributes:true,attributeFilter:['aria-pressed']});sync();bar.insertBefore(b,more);
}
const stop=q('#jp-stop');
stop.textContent='停止';stop.onclick=(fn=>()=>{fn();close()})(stop.onclick);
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
let y=scrollY;
addEventListener('scroll',()=>{
 if(Math.abs(y-scrollY)<10)return;
 bar.classList.toggle('jp-down',scrollY>y&&scrollY>180&&panel.hidden&&q('#jp-stop').hidden&&!bar.matches(':focus-within')&&scrollY+innerHeight<document.documentElement.scrollHeight-40);y=scrollY;
},{passive:true});
bar.onfocusin=()=>bar.classList.remove('jp-down');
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
 choice('寬度','width',['720px','640px','860px'],v=>q('.jp-read').style.maxWidth=v),
 choice('紙色','cream',['原色','米色'],v=>document.body.classList.toggle('jp-cream',v==='米色'))
];
panel.append(btn('重設版面',()=>{fields.forEach(s=>{s.selectedIndex=0;s.onchange()});q('#jp-size').click()}));
const cfg=window.WUBE,post=cfg?.post;
if(post&&cfg.history){
 const key='wube-history-v1',list=()=>{try{return JSON.parse(localStorage.getItem(key)||'[]').filter(x=>x?.id)}catch{return []}};
 const old=list().find(x=>x.id===post.id);
 const blocks=all('h2,h3,p,li,figure',root).filter(x=>!x.closest('.wube,.jp-ad,nav,form'));
 let timer,dirty=false;
 const capture=()=>{
 if(!dirty)return;
 const a=list(),v=a.find(x=>x.id===post.id);if(!v)return;
 const rect=root.getBoundingClientRect();
 v.percent=Math.max(0,Math.min(100,Math.round(100*(innerHeight-rect.top)/Math.max(1,rect.height))));
 v.block=Math.max(0,blocks.findIndex(b=>b.getBoundingClientRect().bottom>120));
 v.chapter=blocks.slice(0,v.block+1).reverse().find(b=>b.matches('h2,h3'))?.textContent.slice(0,80)||'';
 v.when=Date.now();
 try{localStorage.setItem(key,JSON.stringify(a))}catch{}dirty=false;
 };
 addEventListener('scroll',()=>{dirty=true;clearTimeout(timer);timer=setTimeout(capture,450)},{passive:true});
 addEventListener('pagehide',capture);
 if(old?.percent>=10&&old.percent<95&&!location.hash){
 const note=make('div','上次讀到 '+(old.chapter||'本文')+' · '+old.percent+'% ');note.className='jp-bio';
 note.append(btn('繼續閱讀',()=>{note.remove();const target=old.modified===post.modified&&blocks[old.block]||blocks.find(b=>b.textContent===old.chapter);if(target)target.scrollIntoView({block:'center'});else scrollBy(0,root.getBoundingClientRect().top+root.offsetHeight*old.percent/100-innerHeight)}),btn('從頭開始',()=>note.remove()));
 root.before(note);
 }
}
const photos=all('figure img',root).filter(x=>!x.closest('a,button,.wube,.jp-ad,.wp-lightbox-container,.wp-block-site-logo')&&!x.closest('figure')?.querySelector('.lightbox-trigger'));
if(!photos.length)return;
const d=make('dialog','');d.className='jp-gallery';document.body.append(d);
const pic=make('img',''),caption=make('p','');let i=0;
function open(n){
 i=(n+photos.length)%photos.length;const photo=photos[i];
 pic.src=photo.currentSrc||photo.src;pic.alt=photo.alt;
 caption.textContent=(i+1)+' / '+photos.length+'　'+(photo.closest('figure').querySelector('figcaption')?.textContent||photo.alt);
 if(!d.open)d.showModal();
}
d.append(btn('上一張',()=>open(i-1)),btn('下一張',()=>open(i+1)),btn('關閉',()=>d.close()),pic,caption);
d.onkeydown=e=>{if(e.key==='ArrowLeft')open(i-1);if(e.key==='ArrowRight')open(i+1)};
let start;
d.ontouchstart=e=>start=e.touches.length===1?e.touches[0].clientX:null;
d.ontouchend=e=>{if(start==null)return;let dx=e.changedTouches[0].clientX-start;if(Math.abs(dx)>70)open(i-Math.sign(dx));start=null};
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
