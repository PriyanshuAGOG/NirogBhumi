(function(){
var $=function(s){return [].slice.call(document.querySelectorAll(s))};
var basket=[];try{basket=JSON.parse(sessionStorage.getItem('nb')||'[]')}catch(e){}
function bar(){var t=basket.reduce(function(a,b){return a+b.p},0),n=basket.length;
 $('.basket').forEach(function(el){el.hidden=!n;el.querySelector('span').textContent=n+(n>1?' items':' item')+', \u20B9'+t});
 var o=document.getElementById('order');if(o)o.textContent=n?n+(n>1?' items':' item')+' in the basket, \u20B9'+t+'.':'Consultation, \u20B9590.'}
$('.menu').forEach(function(m){m.onclick=function(){var o=m.parentNode.classList.toggle('open');m.setAttribute('aria-expanded',o);m.textContent=o?'Close':'Menu'}});
$('.item .btn, button[data-price]').forEach(function(b){b.onclick=function(){
 var box=b.closest('.item'),p=box?Number(box.querySelector('.price').textContent.replace(/\D/g,'')):Number(b.dataset.price);
 basket.push({p:p});try{sessionStorage.setItem('nb',JSON.stringify(basket))}catch(e){}
 b.textContent='Added';setTimeout(function(){b.textContent='Add to basket'},1200);bar()}});
$('[data-filter]').forEach(function(t){t.onclick=function(e){e.preventDefault();var f=t.dataset.filter;
 $('[data-filter]').forEach(function(x){x.removeAttribute('aria-current')});t.setAttribute('aria-current','true');
 $('.shelf .item').forEach(function(i){var acu=/Acupressure/.test(i.querySelector('h3').textContent);i.hidden=!(f==='all'||(f==='Acupressure')===acu)})}});
$('form').forEach(function(f){f.removeAttribute('onsubmit');f.noValidate=true;f.onsubmit=function(e){e.preventDefault();
 var bad=[].slice.call(f.querySelectorAll('input')).filter(function(i){return i.type==='checkbox'?!i.checked:!i.value.trim()||(i.type==='email'&&!/.+@.+\..+/.test(i.value))})[0];
 var m=f.parentNode.querySelector('.msg');if(!m){m=document.createElement('p');m.className='msg';m.setAttribute('role','status');f.after(m)}
 if(bad){m.textContent=bad.type==='checkbox'?'Please tick both boxes to continue.':'Please fill in every field correctly.';bad.focus();return}
 if(f.querySelector('[type=checkbox]')){basket=[];try{sessionStorage.removeItem('nb')}catch(e){}location.href='checkout.html';return}
 m.textContent='Demo only: on the live site you would now be on the waiting list. Nothing was saved.';f.reset()}});
$('.notes-toggle').forEach(function(b){function set(h){document.body.classList.toggle('clean',h);b.textContent=h?'Show team notes':'Hide team notes'}
 var h=false;try{h=sessionStorage.getItem('nbclean')==='1'}catch(e){}set(h);
 b.onclick=function(){h=!h;try{sessionStorage.setItem('nbclean',h?'1':'0')}catch(e){}set(h)}});
bar()})();
