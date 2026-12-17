(()=>{
const q=s=>document.querySelector(s),all=s=>document.querySelectorAll(s),html=document.documentElement;
function pref(k,v){try{if(v!==undefined)localStorage.setItem('paper-'+k,v);return localStorage.getItem('paper-'+k)}catch{return v}}
html.dataset.paper=pref('mode')||'light';
q('#jp-mode').onclick=()=>html.dataset.paper=pref('mode',html.dataset.paper==='dark'?'light':'dark');
const side=q('#jp-side'),menu=q('#jp-menu'),shade=q('#jp-shade'),mobile=matchMedia('(max-width:759px)');
function drawer(open){
 side.classList.toggle('jp-open',open);side.inert=mobile.matches&&!open;shade.hidden=!open;menu.setAttribute('aria-expanded',String(open));
 q('.jp-work').inert=open;
 if(open)q('#jp-hide').focus();
}
drawer(false);mobile.addEventListener('change',()=>drawer(false));
menu.onclick=()=>drawer(true);
shade.onclick=q('#jp-hide').onclick=()=>{drawer(false);menu.focus()};
function show(id){if(!shade.hidden){drawer(false);menu.focus()}q('#'+id).showModal();if(id==='jp-find')q('#jp-find input').select()}
all('[data-open^=jp-]').forEach(b=>b.onclick=()=>show(b.dataset.open));
all('dialog[id^=jp-] [data-close]').forEach(b=>b.onclick=()=>b.closest('dialog').close());
all('dialog').forEach(d=>d.addEventListener('click',e=>{if(e.target===d){let r=d.getBoundingClientRect();if(e.clientX<r.left||e.clientX>r.right||e.clientY<r.top||e.clientY>r.bottom)d.close()}}));
document.addEventListener('keydown',e=>{
 if(e.key==='Escape'&&!shade.hidden)shade.onclick();
 if(!e.defaultPrevented&&!window.WUBE?.search&&(e.metaKey||e.ctrlKey)&&e.key.toLowerCase()==='k'){e.preventDefault();if(!q('dialog[open]'))show('jp-find')}
});
const body=q('.jp-body');if(!body)return;
let size=Number(pref('size'))||18;
function adjust(n){
 size=Math.min(30,Math.max(16,n));pref('size',size);
 body.style.fontSize=size+'px';q('#jp-size').textContent='字級 '+size+' px';
 q('#jp-minus').disabled=size<=16;q('#jp-plus').disabled=size>=30;
}
adjust(size);q('#jp-minus').onclick=()=>adjust(size-2);q('#jp-plus').onclick=()=>adjust(size+2);q('#jp-size').onclick=()=>adjust(18);
const progress=()=>q('#jp-progress').style.width=Math.min(100,Math.max(0,100*scrollY/Math.max(1,html.scrollHeight-innerHeight)))+'%';
addEventListener('scroll',progress,{passive:true});addEventListener('resize',progress);progress();
all('.jp-body h2').forEach((el,i)=>{
 el.id=el.id||'part-'+(i+1);const a=document.createElement('a');a.href='#'+encodeURIComponent(el.id);a.textContent=el.textContent;a.onclick=()=>q('#jp-toc').close();q('#jp-toc nav').append(a);q('#jp-list').hidden=false
});
function notice(s){q('#jp-notice').textContent=s;setTimeout(()=>q('#jp-notice').textContent='',2700)}
q('#jp-share').onclick=async()=>{try{if(navigator.share)await navigator.share({title:document.title,url:location.href});else{await navigator.clipboard.writeText(location.href);notice('已複製文章網址')}}catch(e){if(e.name!=='AbortError')prompt('複製文章連結',location.href)}};
const bar=q('.jp-bar');
const nodes=[...body.querySelectorAll('h1,h2,h3,h4,h5,h6,p,li,td,th,figcaption,blockquote')]
 .filter(x=>!x.closest('.wube,[data-wube-article],nav,form,[hidden], [aria-hidden=true]')&&!x.querySelector('p,li,blockquote')&&x.innerText.trim()&&x.getClientRects().length);
if(!nodes.length)return;
const visible=()=>Math.max(0,nodes.findIndex(x=>x.getBoundingClientRect().bottom>Math.min(145,innerHeight*.25)));
const panel=document.createElement('div');
panel.className='jp-controls';
panel.innerHTML='<button type="button" id="jp-mark">記住位置</button><button type="button" id="jp-return" hidden>回書籤</button>';
const more=document.createElement("button");more.textContent="工具";more.setAttribute("aria-expanded","false");panel.hidden=true;bar.append(more,panel);more.onmousedown=e=>e.preventDefault();more.onclick=()=>{panel.hidden=!panel.hidden;more.setAttribute("aria-expanded",String(!panel.hidden))};
const markKey='bookmark:'+location.pathname+location.search;
function marked(){const key=pref(markKey);return key?nodes.find(x=>x.innerText.trim().slice(0,80)===key):null}
const back=q('#jp-return');
back.hidden=!marked();
back.onclick=()=>marked()?.scrollIntoView({block:'center'});
q('#jp-mark').onclick=()=>{
 pref(markKey,nodes[visible()].innerText.trim().slice(0,80));
 back.hidden=!marked();notice(back.hidden?'瀏覽器未允許儲存':'已在此裝置記住段落');
};
if(!('speechSynthesis' in window && 'SpeechSynthesisUtterance' in window))return;
const synth=window.speechSynthesis,play=q('#jp-play'),stop=q('#jp-stop'),label=play.querySelector('span');
panel.insertAdjacentHTML('afterbegin','<button id="jp-here">從這段讀</button><button id="jp-prev" aria-label="上一段">上段</button><button id="jp-next" aria-label="下一段">下段</button><select id="jp-rate" aria-label="朗讀速度"><option>0.8</option><option>1</option><option>1.2</option><option>1.5</option><option>2</option></select>');
const rate=q('#jp-rate'),here=q('#jp-here');
rate.value=pref('rate')||'1';
let index=0,queue=[],current=null,token=0,active=false,paused=false;
function selected(){
 const sel=getSelection();if(!sel.rangeCount||sel.isCollapsed)return;
 const range=sel.getRangeAt(0),i=nodes.findIndex(x=>x.contains(range.startContainer));
 if(i<0)return;
 const tail=range.cloneRange();tail.setEndAfter(nodes[i]);
 return {i,text:tail.toString()};
}
document.addEventListener('selectionchange',()=>here.textContent=selected()?'從選取處讀':'從這段讀');
function cancel(){
 token++;if(current)synth.cancel();current=null;
}
function reset(){
 cancel();active=paused=false;stop.hidden=true;label.textContent='朗讀';
 nodes[index]?.classList.remove('jp-speaking');
}
function speak(){
 if(!queue.length){if(index+1>=nodes.length)return reset();return start(index+1)}
 const id=++token,u=current=new SpeechSynthesisUtterance(queue[0]);
 u.lang='zh-TW';u.rate=Number(rate.value)||1;
 u.onend=()=>{if(token!==id)return;current=null;queue.shift();speak()};
 u.onerror=()=>{if(token===id){reset();notice('無法朗讀，請確認裝置語音設定')}};
 synth.speak(u);
}
function start(i,text){
 reset();index=Math.min(nodes.length-1,Math.max(0,i));
 const node=nodes[index],rect=node.getBoundingClientRect();
 if(rect.bottom<80||rect.top>innerHeight-160)node.scrollIntoView({block:'center'});
 node.classList.add('jp-speaking');
 queue=(text||node.innerText).match(/[^。！？!?\n]{1,90}[。！？!?]?|[。！？!?]/gu)||[];
 active=true;stop.hidden=false;label.textContent='暫停';speak();
}
function fromHere(){const sel=selected();if(sel)getSelection().removeAllRanges();start(sel?.i??visible(),sel?.text)}
here.onmousedown=e=>e.preventDefault();
here.onclick=fromHere;
play.hidden=false;play.onmousedown=e=>e.preventDefault();
play.onclick=()=>{
 if(!active)return fromHere();
 if(paused){paused=false;label.textContent='暫停';speak()}
 else{paused=true;cancel();label.textContent='繼續'}
};
stop.onclick=reset;
rate.onchange=()=>{pref('rate',rate.value);if(active&&!paused){cancel();speak()}};
q('#jp-prev').onclick=()=>start((active?index:visible())-1);
q('#jp-next').onclick=()=>start((active?index:visible())+1);
addEventListener('pagehide',reset);
})();
