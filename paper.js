(()=>{
const q=s=>document.querySelector(s),all=s=>document.querySelectorAll(s),html=document.documentElement;
function pref(k,v){try{if(v!==undefined)localStorage.setItem('paper-'+k,v);return localStorage.getItem('paper-'+k)}catch{return v}}
const defaultMode=window.JPDisplay?.mode||'light',systemMode=matchMedia('(prefers-color-scheme: dark)');
const savedMode=()=>['light','dark'].includes(pref('mode'))?pref('mode'):null;
const syncMode=()=>html.dataset.paper=savedMode()||(defaultMode==='auto'?(systemMode.matches?'dark':'light'):defaultMode);
syncMode();systemMode.addEventListener?.('change',syncMode);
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
// The server renders usable links in the default layout; JS only remembers visitor preferences.
const entries=q('.jp-entries'), layout=q('.jp-layout-switch');
if(entries&&layout){
 const select=layout.querySelector('select'),allowed=['mixed','cards','list','text'],key='layout:'+entries.dataset.layoutScope;
 function setLayout(value){
  if(!allowed.includes(value))return;
  for(const mode of allowed)entries.classList.toggle('jp-layout-'+mode,mode===value);
  select.value=value;
 }
 setLayout(pref(key)||select.value);
 select.addEventListener('change',()=>{setLayout(select.value);pref(key,select.value)});
 layout.hidden=false;
}
const body=q('.jp-body');if(!body)return;
const defaultSize=Number(window.JPDisplay?.size)||18;
let size=Number(pref('size'))||defaultSize;
function adjust(n,save=true){
 size=Math.min(30,Math.max(16,n));if(save)pref('size',size);
 body.style.fontSize=size+'px';q('#jp-size').textContent='字級 '+size+' px';
 q('#jp-minus').disabled=size<=16;q('#jp-plus').disabled=size>=30;
}
adjust(size,false);q('#jp-minus').onclick=()=>adjust(size-2);q('#jp-plus').onclick=()=>adjust(size+2);q('#jp-size').onclick=()=>{try{localStorage.removeItem('paper-size')}catch{}adjust(defaultSize,false)};
const excluded='.jp-ad,.wube,.wube-card,.jp-related,[data-wube-article],nav,form,[hidden],[aria-hidden=true]';
const toc=q('#jp-toc'),tocNav=toc.querySelector('nav'),tocButton=q('#jp-list');
const selector=window.JPDisplay?.tocH3===false?'h2':'h2,h3';
const headings=[...body.querySelectorAll(selector)].filter(el=>!el.closest(excluded)&&el.textContent.trim());
const usedIds=new Set([...document.querySelectorAll('[id]')].map(el=>el.id)),seen=new Set(),links=[];
let h2Count=0,h3Count=0;
headings.forEach((el)=>{
 const base=el.tagName==='H2'?'part-'+(++h2Count):'part-sub-'+(++h3Count);
 // Preserve valid author-provided anchors; generated anchors do not collide with any existing ID.
 if(!el.id||seen.has(el.id)||document.getElementById(el.id)!==el){
  let id=base,suffix=2;
  while(usedIds.has(id))id=base+'-'+suffix++;
  el.id=id;usedIds.add(id);
 }
 seen.add(el.id);
 const a=document.createElement('a');a.href='#'+encodeURIComponent(el.id);a.textContent=el.textContent.trim();
 a.className=el.tagName==='H3'?'jp-toc-sub':'jp-toc-main';
 a.addEventListener('click',()=>toc.close());tocNav.append(a);links.push(a);
});
tocButton.hidden=!links.length;
// Ignore trailing/leading extension and ad modules when measuring the text itself.
function readingBounds(root){
 const content=[...root.children].filter(el=>!el.matches('.wube,.jp-related,.jp-ad,.jp-code-tools,[hidden]')&&el.getClientRects().length);
 if(!content.length)return root.getBoundingClientRect();
 const top=content[0].getBoundingClientRect().top,bottom=content[content.length-1].getBoundingClientRect().bottom;
 return {top,height:Math.max(1,bottom-top)};
}
let scheduled=false,currentHeading=-1;
function updateReading(){
 scheduled=false;
 const rect=readingBounds(body),head=q('.jp-head').getBoundingClientRect();
 const percent=Math.min(100,Math.max(0,100*(innerHeight-rect.top)/Math.max(1,rect.height)));
 q('#jp-progress').style.width=percent+'%';
 let next=-1;
 const readingLine=Math.max(0,head.bottom)+36;
 for(let i=0;i<headings.length;i++){if(headings[i].getBoundingClientRect().top<=readingLine)next=i;else break}
 if(next!==currentHeading){
  if(links[currentHeading])links[currentHeading].removeAttribute('aria-current');
  currentHeading=next;if(links[currentHeading])links[currentHeading].setAttribute('aria-current','location');
 }
}
function scheduleReading(){if(!scheduled){scheduled=true;requestAnimationFrame(updateReading)}}
addEventListener('scroll',scheduleReading,{passive:true});addEventListener('resize',scheduleReading);addEventListener('load',scheduleReading);
if('ResizeObserver'in window)new ResizeObserver(scheduleReading).observe(body);
tocButton.addEventListener('click',()=>{updateReading();links[currentHeading]?.scrollIntoView({block:'nearest'})});
updateReading();
function notice(s){q('#jp-notice').textContent=s;setTimeout(()=>q('#jp-notice').textContent='',2700)}
q('#jp-share').onclick=async()=>{try{if(navigator.share)await navigator.share({title:document.title,url:location.href});else{await navigator.clipboard.writeText(location.href);notice('已複製文章網址')}}catch(e){if(e.name!=='AbortError')prompt('複製文章連結',location.href)}};
const bar=q('.jp-bar');
if(bar.hidden||body.querySelector('.post-password-form'))return;
const nodes=[...body.querySelectorAll('h1,h2,h3,h4,h5,h6,p,li,td,th,figcaption,blockquote')]
 .filter(x=>!x.closest(excluded)&&!x.querySelector('p,li,blockquote')&&x.innerText.trim()&&x.getClientRects().length);
if(!nodes.length){bar.hidden=true;return}
const visible=()=>Math.max(0,nodes.findIndex(x=>x.getBoundingClientRect().bottom>Math.min(145,innerHeight*.25)));
const panel=document.createElement('div');
panel.className='jp-controls';
panel.innerHTML='<button type="button" id="jp-mark">記住位置</button><button type="button" id="jp-return" hidden>回書籤</button>';
const more=document.createElement("button");more.textContent="工具";more.setAttribute("aria-expanded","false");panel.hidden=true;bar.append(more,panel);more.onmousedown=e=>e.preventDefault();more.onclick=()=>{panel.hidden=!panel.hidden;more.setAttribute("aria-expanded",String(!panel.hidden))};
const markKey='scrollmark:'+location.pathname;
if(body.querySelector('.post-password-form')||document.body?.classList?.contains('post-password-required'))q('#jp-mark').hidden=true;
function marked(){const key=pref(markKey);return key?nodes[Number(key)-1]:null}
const back=q('#jp-return');
back.hidden=!marked();
back.onclick=()=>marked()?.scrollIntoView({block:'center'});
q('#jp-mark').onclick=()=>{
 pref(markKey,String(visible()+1));
 back.hidden=!marked();notice(back.hidden?'瀏覽器未允許儲存':'已在此裝置記住段落');
};
if(!('speechSynthesis' in window && 'SpeechSynthesisUtterance' in window))return;
const synth=window.speechSynthesis,play=q('#jp-play'),stop=q('#jp-stop'),label=play.querySelector('span');
panel.insertAdjacentHTML('afterbegin','<button id="jp-here">從這段讀</button><button id="jp-prev" aria-label="上一段">上段</button><button id="jp-next" aria-label="下一段">下段</button><select id="jp-rate" aria-label="朗讀速度"><option>0.8</option><option>1</option><option>1.2</option><option>1.5</option><option>2</option></select>');
const rate=q('#jp-rate'),here=q('#jp-here');
rate.value=pref('rate')||'1';
panel.insertAdjacentHTML('beforeend','<select id="jp-voice" aria-label="語音"><option value="">系統語音</option></select><label><input id="jp-follow" type="checkbox">跟隨朗讀</label><button id="jp-pick">點段落朗讀</button><button id="jp-resume">上次朗讀</button>');
const voice=q('#jp-voice'),follow=q('#jp-follow'),lastKey='spoken:'+location.pathname;
const voices=()=>{if(!synth.getVoices)return;voice.length=1;for(const v of synth.getVoices().filter(x=>/^zh/i.test(x.lang)))voice.add(new Option(v.name,v.voiceURI));voice.value=pref('voice')||''};
voices();synth.addEventListener?.('voiceschanged',voices);
voice.onchange=()=>pref('voice',voice.value);
follow.checked=pref('follow')!=='0';follow.onchange=()=>pref('follow',follow.checked?'1':'0');
q('#jp-resume').hidden=!pref(lastKey);
q('#jp-resume').onclick=()=>start(Number(pref(lastKey))||0);
q('#jp-pick').onclick=()=>{panel.hidden=true;more.setAttribute('aria-expanded','false');notice('請點選文章中的段落');body.addEventListener('click',e=>{const i=nodes.findIndex(x=>x.contains(e.target));if(i>=0){e.preventDefault();start(i)}},{once:true})};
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
 cancel();active=paused=false;stop.hidden=true;label.textContent='開始朗讀';
 nodes[index]?.classList.remove('jp-speaking');
}
function speak(){
 if(!queue.length){if(index+1>=nodes.length)return reset();return start(index+1)}
 const id=++token,u=current=new SpeechSynthesisUtterance(queue[0]);
 u.lang='zh-TW';if(voice.value)u.voice=synth.getVoices().find(x=>x.voiceURI===voice.value)||null;u.rate=Number(rate.value)||1;
 u.onend=()=>{if(token!==id)return;current=null;queue.shift();speak()};
 u.onerror=()=>{if(token===id){reset();notice('無法朗讀，請確認裝置語音設定')}};
 synth.speak(u);
}
function start(i,text){
 reset();index=Math.min(nodes.length-1,Math.max(0,i));
 const node=nodes[index],rect=node.getBoundingClientRect();
 if(window.WUBE?.post&&window.WUBE.history){pref(lastKey,String(index));q('#jp-resume').hidden=false}if(follow.checked&&(rect.bottom<80||rect.top>innerHeight-160))node.scrollIntoView({block:'center'});
 node.classList.add('jp-speaking');
 queue=(text||node.innerText).match(/[^。！？!?\n]{1,90}[。！？!?]?|[。！？!?]/gu)||[];
 active=true;stop.hidden=false;label.textContent='暫停';speak();
}
function fromHere(){const sel=selected();if(sel)getSelection().removeAllRanges();start(sel?.i??visible(),sel?.text)}
here.onmousedown=e=>e.preventDefault();
here.onclick=fromHere;
play.hidden=false;label.textContent='開始朗讀';play.onmousedown=e=>e.preventDefault();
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
