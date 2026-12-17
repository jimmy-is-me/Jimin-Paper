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
